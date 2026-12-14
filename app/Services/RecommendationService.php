<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RecommendationModel;
use App\Models\RecommendationResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    public const SOURCE_CF = 'cf';
    public const SOURCE_HYBRID = 'hybrid';
    public const SOURCE_BEST_SELLER = 'best_seller';
    public const SOURCE_CART = 'cart';
    public const SOURCE_BEST_RATED = 'best_rated';

    /** Ambang kemiripan konten minimal agar produk dianggap sesuai isi keranjang. */
    protected const CART_MATCH_THRESHOLD = 0.15;

    public function __construct(
        protected ColdStartService $coldStart,
        protected ContentSimilarityService $content,
        protected LocalRecommendationEngine $localEngine,
    ) {
    }

    /**
     * Mesin yang dipakai: "php" (bawaan, tanpa Python) atau "python"
     * (FastAPI pada RECOMMENDATION_API_URL).
     */
    public function driver(): string
    {
        return config('services.recommendation.driver', 'php') === 'python' ? 'python' : 'php';
    }

    /**
     * Ambil Top-5 rekomendasi.
     * - User tanpa history  → cold start best seller (dihitung web).
     * - User dengan history → hybrid 0,6 × CF (Python) + 0,4 × kemiripan konten.
     *   Bila engine tidak terjangkau, jatuh ke cold start seperti sebelumnya.
     *
     * @return array<int, array{product: Product, predicted_rating: float|null, source: string, total_sold?: int|null}>
     */
    public function forUser(?User $user, ?int $sourceProductId = null, int $limit = 5): array
    {
        if ($user && $user->hasPurchaseHistory()) {
            $items = $this->hybridFor($user, $sourceProductId, $limit);

            if ($items !== []) {
                return $items;
            }
        }

        return $this->coldStart->bestSellers($limit);
    }

    /**
     * Hybrid: kandidat dari engine CF digabung dengan skor kemiripan konten.
     * Saat rekomendasi berangkat dari satu produk (klik produk), sisi konten
     * diukur terhadap produk itu sehingga hasilnya tetap relevan dengan konteks
     * (“dasi → dasi”), bukan hanya selera umum pengguna. Tanpa konteks
     * produk, sisi konten memakai profil minat pengguna. Keduanya dinormalisasi
     * 0–1 lalu dibobot 0,6 (CF) dan 0,4 (konten).
     *
     * @return array<int, array{product: Product, predicted_rating: float|null, source: string, total_sold: null, hybrid_score: float, cf_score: float|null, content_score: float|null}>
     */
    protected function hybridFor(User $user, ?int $sourceProductId, int $limit): array
    {
        // Ambil kandidat CF lebih banyak dari yang ditampilkan agar penggabungan
        // skor punya ruang ranking, bukan hanya mengurutkan Top-N yang sama.
        $pool = max($limit * 4, 20);
        $cfItems = $this->fetchFromEngine($user, $sourceProductId, $pool, false);

        if ($cfItems === null || $cfItems === []) {
            return [];
        }

        $exclude = $this->content->ratedProductIds($user);
        $source = $sourceProductId
            ? Product::with(ContentSimilarityService::eagerLoad())->find($sourceProductId)
            : null;

        $candidates = Product::with(ContentSimilarityService::eagerLoad())
            ->where('is_active', true)
            ->whereNotIn('id', $exclude)
            ->when($sourceProductId, fn ($q) => $q->where('id', '!=', $sourceProductId))
            ->get();

        if ($candidates->isEmpty()) {
            return [];
        }

        $products = $candidates->keyBy('id');
        $cfScores = [];

        foreach ($cfItems as $item) {
            if ($products->has($item['product']->id)) {
                $cfScores[$item['product']->id] = (float) ($item['predicted_rating'] ?? 0.0);
            }
        }

        $contentScores = $source
            ? $this->content->scoresForSource($source, $candidates)
            : $this->content->scoresForProfile($this->content->profileFor($user), $candidates);
        $hybrid = HybridRanker::combine($cfScores, $contentScores);

        if ($hybrid === []) {
            return [];
        }

        arsort($hybrid);

        $items = [];
        foreach (array_keys($hybrid) as $productId) {
            $product = $products->get($productId);

            if (!$product) {
                continue;
            }

            $items[] = [
                'product' => $product,
                'predicted_rating' => isset($cfScores[$productId]) ? round($cfScores[$productId], 2) : null,
                'source' => self::SOURCE_HYBRID,
                'total_sold' => null,
                'hybrid_score' => round($hybrid[$productId], 4),
                'cf_score' => $cfScores[$productId] ?? null,
                'content_score' => $contentScores[$productId] ?? null,
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        $this->logResults($user, $sourceProductId, $items);

        return $items;
    }

    /**
     * Rekomendasi untuk keranjang dan checkout.
     *
     * Urutan prioritas:
     * 1. Produk yang paling sesuai dengan isi keranjang (sering dibeli bersama,
     *    lalu kemiripan konten).
     * 2. Produk terlaris (total penjualan pesanan selesai).
     * 3. Produk dengan rating tertinggi.
     *
     * Produk yang sudah ada di keranjang tidak pernah direkomendasikan kembali.
     *
     * @param  array<int, int>  $excludeProductIds
     * @return array<int, array{product: Product, predicted_rating: null, source: string, total_sold: int|null}>
     */
    public function forCart(?User $user, array $excludeProductIds = [], int $limit = 4): array
    {
        $excludeProductIds = array_values(array_unique(array_filter(
            array_map('intval', $excludeProductIds),
            fn (int $id) => $id > 0,
        )));

        if ($limit <= 0) {
            return [];
        }

        $candidates = Product::with(ContentSimilarityService::eagerLoad())
            ->where('is_active', true)
            ->when($excludeProductIds, fn ($query) => $query->whereNotIn('id', $excludeProductIds))
            ->get();

        if ($candidates->isEmpty()) {
            return [];
        }

        $items = [];
        $seen = $excludeProductIds;

        // 1. Sesuai isi keranjang: utamakan produk yang sering dibeli bersama
        //    produk di keranjang, lalu produk dengan kemiripan konten tinggi.
        if ($excludeProductIds !== []) {
            $cartProducts = Product::with(ContentSimilarityService::eagerLoad())
                ->whereIn('id', $excludeProductIds)
                ->get();

            // Frekuensi ko-pembelian pada pesanan selesai (market basket).
            $boughtTogether = DB::table('order_items as related')
                ->join('orders', 'orders.id', '=', 'related.order_id')
                ->join('order_items as anchor', 'anchor.order_id', '=', 'related.order_id')
                ->where('orders.status', 'completed')
                ->whereIn('anchor.product_id', $excludeProductIds)
                ->whereNotIn('related.product_id', $excludeProductIds)
                ->groupBy('related.product_id')
                ->selectRaw('related.product_id as product_id, COUNT(DISTINCT related.order_id) as orders_with')
                ->pluck('orders_with', 'product_id');

            $maxTogether = max(1, (int) ($boughtTogether->max() ?? 0));
            $scores = [];

            foreach ($candidates as $candidate) {
                $together = (int) ($boughtTogether[$candidate->id] ?? 0);
                $similarity = 0.0;

                foreach ($cartProducts as $cartProduct) {
                    $similarity = max($similarity, $this->content->pairScore($cartProduct, $candidate));
                }

                if ($together === 0 && $similarity < self::CART_MATCH_THRESHOLD) {
                    continue;
                }

                $scores[$candidate->id] = ($together / $maxTogether) * 0.6 + $similarity * 0.4;
            }

            arsort($scores);

            // Porsi terbesar tetap untuk kesesuaian dengan keranjang; sisa slot
            // dipakai produk terlaris dan rating tertinggi.
            $cartQuota = max(1, (int) ceil($limit / 2));

            foreach (array_keys($scores) as $productId) {
                $product = $candidates->firstWhere('id', $productId);

                if (!$product) {
                    continue;
                }

                $items[] = [
                    'product' => $product,
                    'predicted_rating' => null,
                    'source' => self::SOURCE_CART,
                    'total_sold' => null,
                ];
                $seen[] = $product->id;

                if (count($items) >= $cartQuota) {
                    break;
                }
            }
        }

        // 2. Lengkapi dengan produk terlaris (pesanan selesai) — ColdStart style:
        //     bulanan terlebih dahulu, lalu seluruh waktu jika kuota belum penuh.
        $now = now();

        $soldThisMonth = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->where('orders.order_date', '>=', $now->startOfMonth())
            ->where('orders.order_date', '<=', $now->endOfMonth())
            ->whereIn('order_items.product_id', $candidates->pluck('id'))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, SUM(order_items.quantity) as total_sold')
            ->pluck('total_sold', 'product_id');

        $soldAllTime = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->whereIn('order_items.product_id', $candidates->pluck('id'))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, SUM(order_items.quantity) as total_sold')
            ->pluck('total_sold', 'product_id');

        $soldCounts = [];
        foreach ($candidates as $product) {
            $thisMonth = (int) ($soldThisMonth[$product->id] ?? 0);
            $allTime = (int) ($soldAllTime[$product->id] ?? 0);
            $soldCounts[$product->id] = $thisMonth > 0 ? $thisMonth : $allTime;
        }

        $bestSellerQuota = max(1, (int) floor($limit / 4));

        $bestSellers = $candidates
            ->filter(fn (Product $product) => !in_array($product->id, $seen, true)
                && (int) ($soldCounts[$product->id] ?? 0) > 0)
            ->sortByDesc(fn (Product $product) => (int) $soldCounts[$product->id])
            ->take(min($bestSellerQuota, $limit - count($items)));

        foreach ($bestSellers as $product) {
            $items[] = [
                'product' => $product,
                'predicted_rating' => null,
                'source' => self::SOURCE_BEST_SELLER,
                'total_sold' => (int) $soldCounts[$product->id],
            ];
            $seen[] = $product->id;
        }

        if (count($items) >= $limit) {
            return array_slice($items, 0, $limit);
        }

        // 3. Rating tertinggi untuk melengkapi kuota sisa.
        $rated = Product::with(ContentSimilarityService::eagerLoad())
            ->where('is_active', true)
            ->whereNotIn('id', array_unique($seen))
            ->withAvg('ratings', 'rating')
            ->orderByDesc('ratings_avg_rating')
            ->latest()
            ->take(max(0, $limit - count($items)))
            ->get();

        foreach ($rated as $product) {
            $items[] = [
                'product' => $product,
                'predicted_rating' => null,
                'source' => self::SOURCE_BEST_RATED,
                'total_sold' => null,
            ];
        }

        return array_slice($items, 0, $limit);
    }

    /**
     * @return array<int, array{product: Product, predicted_rating: float|null, source: string}>|null
     */
    protected function fetchFromEngine(User $user, ?int $sourceProductId, int $limit, bool $logResults = true): ?array
    {
        $payload = $this->driver() === 'php'
            ? $this->localPayload($user, $sourceProductId, $limit)
            : $this->pythonPayload($user, $sourceProductId, $limit);

        if ($payload === null) {
            return null;
        }

        $modelId = RecommendationModel::activeModel()?->id;
        $items = [];

        foreach ($payload['recommendations'] ?? [] as $rec) {
            $product = Product::with(ContentSimilarityService::eagerLoad())
                ->where('is_active', true)
                ->find($rec['product_id'] ?? 0);

            if (!$product) {
                continue;
            }

            $predicted = round((float) ($rec['predicted_rating'] ?? 0), 2);

            $items[] = [
                'product' => $product,
                'predicted_rating' => $predicted,
                'source' => self::SOURCE_CF,
            ];

            if ($logResults && $modelId) {
                RecommendationResult::create([
                    'user_id' => $user->id,
                    'model_id' => $modelId,
                    'source_product_id' => $sourceProductId,
                    'recommended_product_id' => $product->id,
                    'predicted_rating' => $predicted,
                    'rank' => count($items),
                    'generated_at' => now(),
                ]);
            }

            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * Rekomendasi dari mesin PHP lokal (tanpa HTTP, tanpa Python).
     *
     * @return array<string, mixed>|null
     */
    protected function localPayload(User $user, ?int $sourceProductId, int $limit): ?array
    {
        try {
            $result = $this->localEngine->recommendations($user->id, $sourceProductId, $limit);
        } catch (\Throwable $e) {
            Log::warning('Mesin rekomendasi lokal gagal: ' . $e->getMessage());

            return null;
        }

        if ($result === null) {
            return null;
        }

        return [
            'success' => true,
            'model_version' => $result['model_version'],
            'algorithm' => $result['algorithm'],
            'recommendations' => $result['items'],
        ];
    }

    /**
     * Rekomendasi dari engine Python/FastAPI (opsional, lihat driver()).
     *
     * @return array<string, mixed>|null
     */
    protected function pythonPayload(User $user, ?int $sourceProductId, int $limit): ?array
    {
        $base = rtrim((string) config('services.recommendation.url'), '/');

        try {
            $response = Http::timeout(4)->post($base . '/api/v1/recommendations', [
                'user_id' => $user->id,
                'source_product_id' => $sourceProductId,
                'limit' => $limit,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Recommendation engine tidak terjangkau: ' . $e->getMessage());

            return null;
        }

        if (!$response->successful()) {
            Log::warning('Recommendation engine merespons ' . $response->status());

            return null;
        }

        $payload = $response->json();

        if (!is_array($payload) || ($payload['success'] ?? false) !== true) {
            return null;
        }

        return $payload;
    }

    /**
     * Simpan hasil hybrid (bukan kandidat mentah CF) ke riwayat rekomendasi.
     *
     * predicted_rating tetap prediksi CF skala 1–5, sedangkan hybrid_score
     * (0–1) adalah nilai yang menentukan urutan rank — keduanya disimpan agar
     * riwayat konsisten dengan urutan yang ditampilkan.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function logResults(User $user, ?int $sourceProductId, array $items): void
    {
        $modelId = RecommendationModel::activeModel()?->id;

        if (!$modelId || $items === []) {
            return;
        }

        foreach ($items as $index => $item) {
            RecommendationResult::create([
                'user_id' => $user->id,
                'model_id' => $modelId,
                'source_product_id' => $sourceProductId,
                'recommended_product_id' => $item['product']->id,
                'predicted_rating' => $item['predicted_rating'] ?? 0.0,
                'hybrid_score' => $item['hybrid_score'] ?? null,
                'rank' => $index + 1,
                'generated_at' => now(),
            ]);
        }
    }

    /**
     * Panggil endpoint status model (untuk dashboard admin).
     */
    /**
     * Kemajuan training lokal untuk halaman admin (null bila tidak ada).
     *
     * @return array<string, mixed>|null
     */
    public function trainingProgress(): ?array
    {
        if ($this->driver() !== 'php') {
            return null;
        }

        try {
            return $this->localEngine->progress();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca kemajuan training: ' . $e->getMessage());

            return null;
        }
    }

    public function engineStatus(): ?array
    {
        if ($this->driver() === 'php') {
            try {
                return $this->localEngine->status() + ['driver' => 'php'];
            } catch (\Throwable $e) {
                Log::warning('Gagal membaca status model lokal: ' . $e->getMessage());

                return null;
            }
        }

        $base = rtrim((string) config('services.recommendation.url'), '/');

        try {
            $response = Http::timeout(3)->get($base . '/api/v1/model/status');
        } catch (\Throwable) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }

    public function engineEvaluation(): ?array
    {
        if ($this->driver() === 'php') {
            try {
                return $this->localEngine->evaluation();
            } catch (\Throwable $e) {
                Log::warning('Gagal menghitung evaluasi lokal: ' . $e->getMessage());

                return null;
            }
        }

        $base = rtrim((string) config('services.recommendation.url'), '/');

        try {
            $response = Http::timeout(3)->get($base . '/api/v1/model/evaluation');
        } catch (\Throwable) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }

    public function triggerRetrain(int $adminId): ?array
    {
        if ($this->driver() === 'php') {
            try {
                $result = $this->localEngine->train($adminId);
            } catch (\Throwable $e) {
                Log::warning('Training model lokal gagal: ' . $e->getMessage());

                return ['success' => false, 'message' => $e->getMessage()];
            }

            return [
                'success' => true,
                'finished' => $result['finished'],
                'job_id' => 'php-' . $result['version'],
                'version' => $result['version'],
                'mae' => $result['mae'],
                'progress' => $result['progress'] ?? 0,
            ];
        }

        $base = rtrim((string) config('services.recommendation.url'), '/');

        try {
            $response = Http::timeout(5)->post($base . '/api/v1/model/retrain', [
                'triggered_by' => $adminId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal memicu retrain: ' . $e->getMessage());

            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        return $response->json();
    }
}

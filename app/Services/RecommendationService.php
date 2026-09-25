<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RecommendationModel;
use App\Models\RecommendationResult;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommendationService
{
    public const SOURCE_CF = 'cf';
    public const SOURCE_BEST_SELLER = 'best_seller';

    public function __construct(protected ColdStartService $coldStart)
    {
    }

    /**
     * Ambil Top-5 rekomendasi.
     * - User tanpa history  → cold start best seller (dihitung web).
     * - User dengan history → Item-Based CF via Python API (fallback best seller bila gagal).
     *
     * @return array<int, array{product: Product, predicted_rating: float|null, source: string, total_sold?: int}>
     */
    public function forUser(?User $user, ?int $sourceProductId = null, int $limit = 5): array
    {
        if ($user && $user->hasPurchaseHistory()) {
            $items = $this->fetchFromEngine($user, $sourceProductId, $limit);

            if ($items !== null && count($items) > 0) {
                return $items;
            }
        }

        return $this->coldStart->bestSellers($limit);
    }

    /**
     * @return array<int, array{product: Product, predicted_rating: float|null, source: string}>|null
     */
    protected function fetchFromEngine(User $user, ?int $sourceProductId, int $limit): ?array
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

        $modelId = RecommendationModel::activeModel()?->id;
        $items = [];

        foreach ($payload['recommendations'] ?? [] as $rec) {
            $product = Product::with('category')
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

            if ($modelId) {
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
     * Panggil endpoint status model (untuk dashboard admin).
     */
    public function engineStatus(): ?array
    {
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

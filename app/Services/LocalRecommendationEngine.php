<?php

namespace App\Services;

use App\Models\ItemSimilarity;
use App\Models\Product;
use App\Models\Rating;
use App\Models\RecommendationModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Mesin rekomendasi versi PHP — pengganti engine Python/FastAPI agar aplikasi
 * bisa berjalan penuh di shared hosting tanpa proses Python.
 *
 * Alur dan rumusnya sama dengan recommendation-engine/ (tetap disimpan sebagai
 * rujukan skripsi):
 *   Load rating → Data cleaning → User-Item Matrix → Adjusted Cosine Similarity
 *   → simpan offline similarity ke item_similarities → Weighted Sum → MAE.
 *
 * Training dijalankan BERTAHAP. Setiap permintaan hanya mengerjakan sebagian
 * pekerjaan (default 12 detik), menyimpan kemajuannya di cache, lalu berhenti.
 * Permintaan berikutnya melanjutkan dari titik terakhir. Dengan begitu batas
 * waktu PHP di shared hosting (sering 30–60 detik) tidak memotong training.
 *
 * Perbedaan kecil yang disengaja dibanding engine Python:
 * - Rating holdout untuk MAE dipilih dengan crc32(user_id) agar hasil sama
 *   setiap kali dan tetap bisa dilanjutkan antar permintaan.
 * - Berkas CSV matrix ditulis ke storage/app/recommendation/.
 */
class LocalRecommendationEngine
{
    public const ALGORITHM = 'Item-Based Collaborative Filtering';

    public const ALGORITHM_CODE = 'item_based_collaborative_filtering';

    public const SIMILARITY_METHOD = 'Adjusted Cosine Similarity';

    /** Minimum rating agar training bisa dijalankan (sama dengan engine Python). */
    public const MIN_RATINGS = 5;

    /** Penanda bahwa training sedang berjalan (dibaca halaman admin). */
    public const TRAINING_FLAG = 'recommendation:training:running';

    protected const STATE_KEY = 'recommendation:training:state';

    protected const LOCK_KEY = 'recommendation:training:lock';

    /** Jumlah produk yang diproses per langkah similarity. */
    protected const SIMILARITY_CHUNK = 8;

    /** Jumlah pengguna yang diproses per langkah evaluasi MAE. */
    protected const EVALUATE_CHUNK = 25;

    /** @var array<int, array<int, float>>|null */
    protected ?array $matrix = null;

    /** @var array<int, array<int, float>>|null */
    protected ?array $similarities = null;

    protected ?int $similaritiesModelId = null;

    /* ---------------------------------------------------------------------
     | Status & evaluasi
     | ------------------------------------------------------------------ */

    /**
     * Status model aktif, dengan bentuk yang sama seperti /api/v1/model/status.
     *
     * @return array<string, mixed>
     */
    public function status(): array
    {
        $model = RecommendationModel::activeModel();
        $progress = $this->progress();

        if ($model === null) {
            return [
                'status' => 'not_trained',
                'service' => 'laravel-php',
                'version' => null,
                'algorithm' => self::ALGORITHM,
                'similarity' => self::SIMILARITY_METHOD,
                'mae' => null,
                'trained_at' => null,
                'training_in_progress' => $this->isTraining(),
                'training_progress' => $progress['progress'] ?? 0,
                'training_phase' => $progress['phase'] ?? null,
                'total_users' => 0,
                'total_products' => 0,
                'total_ratings' => 0,
            ];
        }

        return [
            'status' => $model->status,
            'service' => 'laravel-php',
            'version' => $model->version,
            'algorithm' => $model->algorithm,
            'similarity' => $model->similarity_method,
            'mae' => $model->mae === null ? null : (float) $model->mae,
            'trained_at' => $model->training_finished_at?->toIso8601String(),
            'training_in_progress' => $this->isTraining(),
            'training_progress' => $progress['progress'] ?? 0,
            'training_phase' => $progress['phase'] ?? null,
            'total_users' => (int) $model->total_users,
            'total_products' => (int) $model->total_products,
            'total_ratings' => (int) $model->total_ratings,
        ];
    }

    /**
     * Evaluasi MAE dari data rating saat ini, memakai similarity model aktif.
     * Bentuknya sama dengan /api/v1/model/evaluation.
     *
     * @return array<string, mixed>|null
     */
    public function evaluation(): ?array
    {
        $model = RecommendationModel::activeModel();

        if ($model === null) {
            return null;
        }

        [$mae, $samples] = $this->evaluate($this->userItemMatrix(), $this->similarityMatrix((int) $model->id));

        if ($mae === null) {
            $mae = $model->mae === null ? null : (float) $model->mae;
        }

        return [
            'model_version' => $model->version,
            'metric' => 'MAE',
            'value' => $mae === null ? null : round($mae, 6),
            'total_samples' => $samples,
        ];
    }

    public function isTraining(): bool
    {
        return Cache::has(self::TRAINING_FLAG);
    }

    /**
     * Kemajuan training yang sedang berjalan (null bila tidak ada).
     *
     * @return array<string, mixed>|null
     */
    public function progress(): ?array
    {
        $state = $this->state();

        return $state === null ? null : $this->summary($state);
    }

    /* ---------------------------------------------------------------------
     | Rekomendasi
     | ------------------------------------------------------------------ */

    /**
     * Top-N rekomendasi untuk satu pengguna, dari model aktif di database.
     *
     * @return array{model_version: string, algorithm: string, items: array<int, array<string, mixed>>}|null
     *         null bila model belum siap (pemanggil memakai jalur best seller).
     */
    public function recommendations(int $userId, ?int $sourceProductId, int $limit): ?array
    {
        $model = RecommendationModel::activeModel();

        if ($model === null) {
            return null;
        }

        $matrix = $this->userItemMatrix();
        $similarity = $this->similarityMatrix((int) $model->id);

        if ($matrix === [] || $similarity === []) {
            return null;
        }

        $activeIds = $this->activeProductIds();

        if ($activeIds === []) {
            return null;
        }

        $active = array_fill_keys($activeIds, true);

        if (isset($matrix[$userId]) && $matrix[$userId] !== []) {
            $userRatings = $matrix[$userId];
            $candidates = array_values(array_diff($activeIds, array_keys($userRatings)));

            if ($sourceProductId !== null) {
                $candidates = array_values(array_diff($candidates, [$sourceProductId]));
            }

            sort($candidates);

            $items = [];
            foreach ($candidates as $productId) {
                if (!isset($similarity[$productId])) {
                    continue;
                }

                $predicted = $this->predict($userRatings, $similarity[$productId]);

                if ($predicted === null) {
                    continue;
                }

                $items[] = [
                    'product_id' => (int) $productId,
                    'predicted_rating' => round($predicted, 4),
                ];
            }

            usort($items, fn (array $a, array $b) => ($b['predicted_rating'] <=> $a['predicted_rating'])
                ?: ($a['product_id'] <=> $b['product_id']));

            $items = array_slice($items, 0, max(0, $limit));
        } else {
            // Pengguna belum ada di matriks: pakai kemiripan dengan produk yang
            // sedang dilihat (tetap item-based). Cold start best seller tetap
            // ditangani sisi web.
            $items = $this->similarityFallback($similarity, $matrix, $active, $sourceProductId, $limit);
        }

        foreach ($items as $index => $item) {
            $items[$index]['rank'] = $index + 1;
        }

        return [
            'model_version' => $model->version,
            'algorithm' => self::ALGORITHM_CODE,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, array<int, float>>  $similarity
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int, bool>  $active
     * @return array<int, array<string, mixed>>
     */
    protected function similarityFallback(
        array $similarity,
        array $matrix,
        array $active,
        ?int $sourceProductId,
        int $limit,
    ): array {
        if ($sourceProductId === null || !isset($similarity[$sourceProductId])) {
            return [];
        }

        $row = [];
        foreach ($similarity[$sourceProductId] as $productId => $score) {
            if ($productId === $sourceProductId || $score <= 0 || !isset($active[$productId])) {
                continue;
            }

            $row[$productId] = $score;
        }

        arsort($row);
        $row = array_slice($row, 0, max(0, $limit), true);

        $columnMeans = [];

        $items = [];
        foreach ($row as $productId => $score) {
            $columnMeans[$productId] ??= $this->columnMean($matrix, (int) $productId);

            $items[] = [
                'product_id' => (int) $productId,
                'predicted_rating' => round($columnMeans[$productId], 4),
                'similarity' => round($score, 4),
            ];
        }

        return $items;
    }

    /**
     * Rata-rata rating satu produk pada user-item matrix (0 bila belum dinilai).
     *
     * @param  array<int, array<int, float>>  $matrix
     */
    protected function columnMean(array $matrix, int $productId): float
    {
        $sum = 0.0;
        $count = 0;

        foreach ($matrix as $ratings) {
            if (isset($ratings[$productId])) {
                $sum += (float) $ratings[$productId];
                $count++;
            }
        }

        return $count === 0 ? 0.0 : $sum / $count;
    }

    /* ---------------------------------------------------------------------
     | Training bertahap
     | ------------------------------------------------------------------ */

    /**
     * Jalankan atau lanjutkan training selama $budget detik.
     *
     * Aman dipanggil berulang: bila state training masih ada, pekerjaan
     * dilanjutkan dari titik terakhir, bukan dimulai dari awal.
     *
     * @return array<string, mixed> ringkasan (lihat summary())
     */
    public function train(?int $triggeredBy = null, ?float $budgetSeconds = null): array
    {
        $budget = $budgetSeconds ?? (float) config('services.recommendation.train_budget', 12.0);

        // Shared hosting kadang membatasi waktu eksekusi; longgarkan bila boleh.
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $lock = Cache::lock(self::LOCK_KEY, 300);

        if (!$lock->get()) {
            // Permintaan lain sedang mengerjakan bagiannya; jangan dijalankan ganda.
            return $this->summary($this->state() ?? []);
        }

        try {
            $state = $this->state();

            // State bisa tertinggal dari database lain atau setelah migrate:fresh.
            // Bila modelnya tidak ada, mulai dari awal agar tidak gagal foreign key.
            if ($state !== null && !$this->stateIsUsable($state)) {
                $this->forgetState();
                $state = null;
            }

            if ($state === null) {
                $state = $this->beginTraining($triggeredBy);
            }

            return $this->advance($state, $budget);
        } catch (\Throwable $exception) {
            $this->failTraining($exception);

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * Siapkan model baru dan state awal training.
     *
     * @return array<string, mixed>
     */
    protected function beginTraining(?int $triggeredBy): array
    {
        $model = RecommendationModel::create([
            'version' => $this->nextVersion(),
            'algorithm' => self::ALGORITHM,
            'similarity_method' => self::SIMILARITY_METHOD,
            'training_started_at' => now(),
            'status' => 'training',
        ]);

        try {
            $ratings = $this->cleanRatings();

            if (count($ratings) < self::MIN_RATINGS) {
                throw new RuntimeException(sprintf(
                    'Data rating tidak mencukupi untuk training (minimum %d, tersedia %d).',
                    self::MIN_RATINGS,
                    count($ratings),
                ));
            }

            $matrix = $this->matrixFromRatings($ratings);

            if ($matrix === []) {
                throw new RuntimeException('Similarity matrix kosong — periksa data rating.');
            }

            $means = [];
            foreach ($matrix as $userId => $items) {
                $means[$userId] = array_sum($items) / max(1, count($items));
            }

            $vectors = [];
            foreach ($matrix as $userId => $items) {
                foreach ($items as $productId => $rating) {
                    $vectors[$productId][$userId] = $rating - $means[$userId];
                }
            }

            $norms = [];
            foreach ($vectors as $productId => $vector) {
                $sum = 0.0;
                foreach ($vector as $value) {
                    $sum += $value * $value;
                }
                $norms[$productId] = sqrt($sum);
            }

            $productIds = array_keys($vectors);
            sort($productIds);

            $state = [
                'model_id' => (int) $model->id,
                'version' => $model->version,
                'phase' => 'similarity',
                'cursor' => 0,
                'evaluate_cursor' => 0,
                'products' => $productIds,
                'product_count' => count($productIds),
                'user_count' => count($matrix),
                'ratings_count' => count($ratings),
                'pairs' => 0,
                'error_sum' => 0.0,
                'error_count' => 0,
                'mae' => null,
                'vectors' => $vectors,
                'norms' => $norms,
                'matrix' => $matrix,
                'triggered_by' => $triggeredBy,
                'started_at' => now()->toDateTimeString(),
            ];

            $this->saveState($state);

            return $state;
        } catch (\Throwable $exception) {
            $model->update([
                'status' => 'failed',
                'training_finished_at' => now(),
            ]);

            throw $exception;
        }
    }

    /**
     * Kerjakan sebagian training, lalu simpan kemajuan.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function advance(array $state, float $budget): array
    {
        $startedAt = microtime(true);

        while (true) {
            $state = match ($state['phase'] ?? 'done') {
                'similarity' => $this->stepSimilarity($state),
                'evaluate' => $this->stepEvaluate($state),
                'finalize' => $this->stepFinalize($state),
                default => $state,
            };

            if (($state['phase'] ?? 'done') === 'done') {
                return $this->summary($state);
            }

            $this->saveState($state);

            if (microtime(true) - $startedAt >= $budget) {
                return $this->summary($state);
            }
        }
    }

    /**
     * Satu potong perhitungan adjusted cosine (beberapa produk sekaligus).
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function stepSimilarity(array $state): array
    {
        $products = $state['products'];
        $total = count($products);
        $cursor = (int) $state['cursor'];
        $end = min($total, $cursor + self::SIMILARITY_CHUNK);

        $now = now();
        $rows = [];

        for ($i = $cursor; $i < $end && $i < $total; $i++) {
            $a = $products[$i];
            $normA = (float) ($state['norms'][$a] ?? 0.0);

            if ($normA <= 0.0) {
                continue;
            }

            for ($j = $i + 1; $j < $total; $j++) {
                $b = $products[$j];
                $normB = (float) ($state['norms'][$b] ?? 0.0);

                if ($normB <= 0.0) {
                    continue;
                }

                $dot = 0.0;
                foreach ($state['vectors'][$a] as $userId => $value) {
                    if (isset($state['vectors'][$b][$userId])) {
                        $dot += $value * $state['vectors'][$b][$userId];
                    }
                }

                $score = max(-1.0, min(1.0, $dot / ($normA * $normB)));

                if ($score <= 0.0) {
                    continue;
                }

                foreach ([[$a, $b], [$b, $a]] as [$productId, $otherId]) {
                    $rows[] = [
                        'model_id' => (int) $state['model_id'],
                        'product_id' => (int) $productId,
                        'similar_product_id' => (int) $otherId,
                        'similarity_score' => round($score, 8),
                        'created_at' => $now,
                    ];
                }
            }
        }

        if ($rows !== []) {
            // insertOrIgnore: aman bila permintaan sebelumnya sempat menyimpan
            // sebagian baris sebelum state terbaru tersimpan.
            DB::table('item_similarities')->insertOrIgnore($rows);
            $state['pairs'] = (int) $state['pairs'] + count($rows);
        }

        $state['cursor'] = $end;

        if ($end >= $total) {
            $state['phase'] = 'evaluate';
        }

        return $state;
    }

    /**
     * Satu potong evaluasi MAE (beberapa pengguna sekaligus).
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function stepEvaluate(array $state): array
    {
        $users = array_keys($state['matrix']);
        $total = count($users);
        $cursor = (int) $state['evaluate_cursor'];
        $end = min($total, $cursor + self::EVALUATE_CHUNK);

        $held = [];

        for ($index = $cursor; $index < $end; $index++) {
            $userId = (int) $users[$index];
            $ratings = $state['matrix'][$userId] ?? [];

            if (count($ratings) < 2) {
                continue;
            }

            $productIds = array_keys($ratings);
            $pick = crc32('mae:' . $userId) % count($productIds);
            $held[] = ['user_id' => $userId, 'product_id' => (int) $productIds[$pick]];
        }

        if ($held !== []) {
            $rows = ItemSimilarity::query()
                ->where('model_id', (int) $state['model_id'])
                ->whereIn('product_id', array_column($held, 'product_id'))
                ->get(['product_id', 'similar_product_id', 'similarity_score']);

            $similarity = [];
            foreach ($rows as $row) {
                $similarity[(int) $row->product_id][(int) $row->similar_product_id] = (float) $row->similarity_score;
            }

            foreach ($held as $item) {
                $ratings = $state['matrix'][$item['user_id']];
                $actual = (float) $ratings[$item['product_id']];

                if (!isset($similarity[$item['product_id']])) {
                    continue;
                }

                $remaining = $ratings;
                unset($remaining[$item['product_id']]);

                $predicted = $this->predict($remaining, $similarity[$item['product_id']]);

                if ($predicted === null) {
                    continue;
                }

                $state['error_sum'] = (float) $state['error_sum'] + abs($actual - $predicted);
                $state['error_count'] = (int) $state['error_count'] + 1;
            }
        }

        $state['evaluate_cursor'] = $end;

        if ($end >= $total) {
            $state['mae'] = $state['error_count'] > 0
                ? round((float) $state['error_sum'] / (int) $state['error_count'], 6)
                : null;
            $state['phase'] = 'finalize';
        }

        return $state;
    }

    /**
     * Simpan hasil akhir: CSV matrix, status model, bersihkan state.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function stepFinalize(array $state): array
    {
        $model = RecommendationModel::find((int) $state['model_id']);

        if ($model === null) {
            throw new RuntimeException('Model training tidak ditemukan.');
        }

        $matrixPath = $this->writeMatrixCsv((string) $state['version'], (int) $state['model_id']);

        $model->update([
            'mae' => $state['mae'] === null ? null : round((float) $state['mae'], 6),
            'total_users' => (int) $state['user_count'],
            'total_products' => (int) $state['product_count'],
            'total_ratings' => (int) $state['ratings_count'],
            'status' => 'active',
            'matrix_path' => $matrixPath,
            'training_finished_at' => now(),
        ]);

        $this->forgetState();

        $state['phase'] = 'done';

        return $state;
    }

    /**
     * Tandai model gagal dan bersihkan state training.
     */
    protected function failTraining(\Throwable $exception): void
    {
        $state = $this->state();

        if ($state !== null && isset($state['model_id'])) {
            RecommendationModel::where('id', (int) $state['model_id'])
                ->where('status', 'training')
                ->update([
                    'status' => 'failed',
                    'training_finished_at' => now(),
                ]);
        }

        $this->forgetState();
    }

    /**
     * State training hanya dipakai bila model training-nya masih ada.
     *
     * @param  array<string, mixed>  $state
     */
    protected function stateIsUsable(array $state): bool
    {
        $modelId = (int) ($state['model_id'] ?? 0);

        return $modelId > 0
            && RecommendationModel::query()->whereKey($modelId)->where('status', 'training')->exists();
    }

    protected function forgetState(): void
    {
        Cache::forget(self::STATE_KEY);
        Cache::forget(self::TRAINING_FLAG);
    }

    /**
     * Ringkasan state untuk UI dan command.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function summary(array $state): array
    {
        $phase = $state['phase'] ?? 'done';
        $progress = 0;

        if ($phase === 'done') {
            $progress = 100;
        } elseif ($state !== [] && isset($state['product_count'], $state['user_count'])) {
            $totalProducts = max(1, (int) $state['product_count']);
            $totalUsers = max(1, (int) $state['user_count']);

            if ($phase === 'similarity') {
                $progress = (int) floor(((int) ($state['cursor'] ?? 0) / $totalProducts) * 85);
            } elseif ($phase === 'evaluate') {
                $progress = 85 + (int) floor(((int) ($state['evaluate_cursor'] ?? 0) / $totalUsers) * 14);
            } else {
                $progress = 99;
            }
        }

        return [
            'finished' => $phase === 'done',
            'phase' => $phase,
            'progress' => max(0, min(100, $progress)),
            'model_id' => $state['model_id'] ?? null,
            'version' => $state['version'] ?? null,
            'mae' => $state['mae'] ?? null,
            'total_samples' => (int) ($state['error_count'] ?? 0),
            'total_users' => (int) ($state['user_count'] ?? 0),
            'total_products' => (int) ($state['product_count'] ?? 0),
            'total_ratings' => (int) ($state['ratings_count'] ?? 0),
            'similarity_pairs' => (int) ($state['pairs'] ?? 0),
            'triggered_by' => $state['triggered_by'] ?? null,
            'started_at' => $state['started_at'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function state(): ?array
    {
        $state = Cache::get(self::STATE_KEY);

        return is_array($state) && $state !== [] ? $state : null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function saveState(array $state): void
    {
        Cache::put(self::STATE_KEY, $state, 3600);
        Cache::put(self::TRAINING_FLAG, true, 3600);
    }

    protected function nextVersion(): string
    {
        return 'v' . (RecommendationModel::query()->count() + 1) . '.0.0';
    }

    /**
     * Rating eksplisit yang sudah dibersihkan: hanya produk aktif, nilai 1–5,
     * dan duplikat per (user, produk) dirata-ratakan lalu dibulatkan 2 desimal.
     *
     * @return array<int, array{user_id: int, product_id: int, rating: float}>
     */
    protected function cleanRatings(): array
    {
        $rows = Rating::query()
            ->join('products', 'products.id', '=', 'ratings.product_id')
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->get([
                'ratings.user_id as user_id',
                'ratings.product_id as product_id',
                'ratings.rating as rating',
            ]);

        $sums = [];
        $counts = [];

        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $productId = (int) $row->product_id;
            $value = $row->rating === null ? 0.0 : (float) $row->rating;

            if ($userId <= 0 || $productId <= 0 || $value < 1.0 || $value > 5.0) {
                continue;
            }

            $sums[$userId][$productId] = ($sums[$userId][$productId] ?? 0.0) + $value;
            $counts[$userId][$productId] = ($counts[$userId][$productId] ?? 0) + 1;
        }

        $clean = [];
        ksort($sums);

        foreach ($sums as $userId => $products) {
            ksort($products);
            foreach ($products as $productId => $sum) {
                $clean[] = [
                    'user_id' => (int) $userId,
                    'product_id' => (int) $productId,
                    'rating' => round($sum / $counts[$userId][$productId], 2),
                ];
            }
        }

        return $clean;
    }

    /**
     * @param  array<int, array{user_id: int, product_id: int, rating: float}>  $ratings
     * @return array<int, array<int, float>>
     */
    protected function matrixFromRatings(array $ratings): array
    {
        $matrix = [];

        foreach ($ratings as $row) {
            $matrix[$row['user_id']][$row['product_id']] = (float) $row['rating'];
        }

        ksort($matrix);

        return $matrix;
    }

    /**
     * Weighted Sum: pred(u, i) = Σ (sim(i, j) · r_uj) / Σ sim(i, j), dengan
     * hanya produk j yang sudah dinilai user dan similarity > 0.
     *
     * @param  array<int, float>  $userRatings
     * @param  array<int, float>  $itemSimilarities
     */
    protected function predict(array $userRatings, array $itemSimilarities): ?float
    {
        $numerator = 0.0;
        $denominator = 0.0;

        foreach ($userRatings as $productId => $rating) {
            if (!isset($itemSimilarities[$productId])) {
                continue;
            }

            $score = $itemSimilarities[$productId];
            if ($score <= 0.0) {
                continue;
            }

            $numerator += $score * $rating;
            $denominator += $score;
        }

        if ($denominator <= 0.0) {
            return null;
        }

        return max(1.0, min(5.0, $numerator / $denominator));
    }

    /**
     * MAE dengan holdout satu rating per pengguna. Pemilihan rating memakai
     * crc32 agar deterministik dan bisa dilanjutkan antar permintaan.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int, array<int, float>>  $similarity
     * @return array{0: float|null, 1: int}
     */
    protected function evaluate(array $matrix, array $similarity): array
    {
        if ($matrix === [] || $similarity === []) {
            return [null, 0];
        }

        $sum = 0.0;
        $count = 0;

        foreach ($matrix as $userId => $ratings) {
            if (count($ratings) < 2) {
                continue;
            }

            $productIds = array_keys($ratings);
            $held = $productIds[crc32('mae:' . $userId) % count($productIds)];
            $actual = (float) $ratings[$held];

            if (!isset($similarity[$held])) {
                continue;
            }

            $remaining = $ratings;
            unset($remaining[$held]);

            $predicted = $this->predict($remaining, $similarity[$held]);

            if ($predicted === null) {
                continue;
            }

            $sum += abs($actual - $predicted);
            $count++;
        }

        if ($count === 0) {
            return [null, 0];
        }

        return [$sum / $count, $count];
    }

    /**
     * Tulis matriks similarity ke CSV agar bisa dilampirkan di laporan.
     * Dibaca dari tabel item_similarities, bukan dari memori, sehingga aman
     * dijalankan di langkah terakhir training.
     */
    protected function writeMatrixCsv(string $version, int $modelId): ?string
    {
        try {
            $relative = 'recommendation/similarity-' . $version . '.csv';
            $path = storage_path('app/' . $relative);

            File::ensureDirectoryExists(dirname($path));

            $handle = fopen($path, 'w');
            if ($handle === false) {
                return null;
            }

            $productIds = Product::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            fputcsv($handle, array_merge(['product_id'], $productIds));

            $rows = ItemSimilarity::query()
                ->where('model_id', $modelId)
                ->get(['product_id', 'similar_product_id', 'similarity_score']);

            $map = [];
            foreach ($rows as $row) {
                $map[(int) $row->product_id][(int) $row->similar_product_id] = (float) $row->similarity_score;
            }

            foreach ($productIds as $productId) {
                $line = [(string) $productId];
                foreach ($productIds as $otherId) {
                    $line[] = isset($map[$productId][$otherId])
                        ? number_format($map[$productId][$otherId], 8, '.', '')
                        : '';
                }
                fputcsv($handle, $line);
            }

            fclose($handle);

            return 'storage/app/' . $relative;
        } catch (\Throwable) {
            return null;
        }
    }

    /* ---------------------------------------------------------------------
     | Pembacaan data
     | ------------------------------------------------------------------ */

    /**
     * User-item matrix dari rating saat ini (dipakai prediksi).
     *
     * @return array<int, array<int, float>>
     */
    protected function userItemMatrix(): array
    {
        $this->matrix ??= $this->matrixFromRatings($this->cleanRatings());

        return $this->matrix;
    }

    /**
     * @return array<int, array<int, float>>
     */
    protected function similarityMatrix(int $modelId): array
    {
        if ($this->similarities !== null && $this->similaritiesModelId === $modelId) {
            return $this->similarities;
        }

        $rows = ItemSimilarity::query()
            ->where('model_id', $modelId)
            ->get(['product_id', 'similar_product_id', 'similarity_score']);

        $matrix = [];
        foreach ($rows as $row) {
            $matrix[(int) $row->product_id][(int) $row->similar_product_id] = (float) $row->similarity_score;
        }

        $this->similarities = $matrix;
        $this->similaritiesModelId = $modelId;

        return $matrix;
    }

    /**
     * @return array<int, int>
     */
    protected function activeProductIds(): array
    {
        $ids = Product::query()
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        sort($ids);

        return $ids;
    }
}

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
 * Perbedaan kecil yang disengaja:
 * - Pemilihan rating holdout untuk MAE memakai mt_srand(42) + mt_rand(),
 *   karena numpy.random.default_rng(42) tidak bisa ditiru persis di PHP.
 * - Berkas CSV matrix ditulis ke storage/app/recommendation/.
 */
class LocalRecommendationEngine
{
    public const ALGORITHM = 'Item-Based Collaborative Filtering';

    public const ALGORITHM_CODE = 'item_based_collaborative_filtering';

    public const SIMILARITY_METHOD = 'Adjusted Cosine Similarity';

    /** Minimum rating agar training bisa dijalankan (sama dengan engine Python). */
    public const MIN_RATINGS = 5;

    protected const TRAINING_FLAG = 'recommendation:trained:running';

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
     | Training
     | ------------------------------------------------------------------ */

    /**
     * Latih model baru secara sinkron (aman dijalankan dari tombol admin,
     * command artisan, maupun cron di shared hosting).
     *
     * @return array<string, mixed>
     */
    public function train(?int $triggeredBy = null): array
    {
        if ($this->isTraining()) {
            throw new RuntimeException('Training sedang berjalan. Tunggu sampai selesai.');
        }

        Cache::put(self::TRAINING_FLAG, true, 900);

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
            $similarity = $this->computeSimilarity($matrix);

            if ($similarity === []) {
                throw new RuntimeException('Similarity matrix kosong — periksa data rating.');
            }

            [$mae, $samples] = $this->evaluate($matrix, $similarity);

            $pairs = $this->storeSimilarities((int) $model->id, $similarity);
            $matrixPath = $this->writeMatrixCsv($model->version, $similarity);

            $productIds = [];
            foreach ($ratings as $row) {
                $productIds[$row['product_id']] = true;
            }

            $model->update([
                'mae' => $mae === null ? null : round($mae, 6),
                'total_users' => count($matrix),
                'total_products' => count($productIds),
                'total_ratings' => count($ratings),
                'status' => 'active',
                'matrix_path' => $matrixPath,
                'training_finished_at' => now(),
            ]);

            return [
                'model_id' => (int) $model->id,
                'version' => $model->version,
                'mae' => $mae === null ? null : round($mae, 6),
                'total_samples' => $samples,
                'total_users' => count($matrix),
                'total_products' => count($productIds),
                'total_ratings' => count($ratings),
                'similarity_pairs' => $pairs,
                'matrix_path' => $matrixPath,
                'triggered_by' => $triggeredBy,
            ];
        } catch (\Throwable $exception) {
            $model->update([
                'status' => 'failed',
                'training_finished_at' => now(),
            ]);

            throw $exception;
        } finally {
            Cache::forget(self::TRAINING_FLAG);
        }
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
     * Adjusted Cosine Similarity antar produk.
     *
     * Hanya pasangan dengan skor > 0 yang disimpan; nilai 0 dan negatif tidak
     * dipakai Weighted Sum sehingga tidak perlu masuk database.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @return array<int, array<int, float>>
     */
    protected function computeSimilarity(array $matrix): array
    {
        if ($matrix === []) {
            return [];
        }

        $means = [];
        foreach ($matrix as $userId => $ratings) {
            $means[$userId] = array_sum($ratings) / max(1, count($ratings));
        }

        $vectors = [];
        foreach ($matrix as $userId => $ratings) {
            foreach ($ratings as $productId => $rating) {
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

        $similarity = [];
        $total = count($productIds);

        for ($i = 0; $i < $total; $i++) {
            $a = $productIds[$i];
            $similarity[$a][$a] = 1.0;

            for ($j = $i + 1; $j < $total; $j++) {
                $b = $productIds[$j];

                $denominator = $norms[$a] * $norms[$b];
                if ($denominator <= 0.0) {
                    continue;
                }

                $dot = 0.0;
                foreach ($vectors[$a] as $userId => $value) {
                    if (isset($vectors[$b][$userId])) {
                        $dot += $value * $vectors[$b][$userId];
                    }
                }

                $score = max(-1.0, min(1.0, $dot / $denominator));

                if ($score > 0.0) {
                    $similarity[$a][$b] = $score;
                    $similarity[$b][$a] = $score;
                }
            }
        }

        return $similarity;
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
     * MAE dengan holdout satu rating per pengguna (seed 42, bisa diulang).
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

        mt_srand(42);

        $errors = [];

        foreach ($matrix as $ratings) {
            if (count($ratings) < 2) {
                continue;
            }

            $productIds = array_keys($ratings);
            $held = $productIds[mt_rand(0, count($productIds) - 1)];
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

            $errors[] = abs($actual - $predicted);
        }

        if ($errors === []) {
            return [null, 0];
        }

        return [array_sum($errors) / count($errors), count($errors)];
    }

    /**
     * Simpan pasangan similarity ke tabel offline item_similarities.
     *
     * @param  array<int, array<int, float>>  $similarity
     */
    protected function storeSimilarities(int $modelId, array $similarity): int
    {
        $now = now();
        $buffer = [];
        $total = 0;

        foreach ($similarity as $productId => $row) {
            foreach ($row as $otherId => $score) {
                if ($productId === $otherId || $score <= 0.0) {
                    continue;
                }

                $buffer[] = [
                    'model_id' => $modelId,
                    'product_id' => (int) $productId,
                    'similar_product_id' => (int) $otherId,
                    'similarity_score' => round($score, 8),
                    'created_at' => $now,
                ];

                if (count($buffer) >= 500) {
                    DB::table('item_similarities')->insert($buffer);
                    $total += count($buffer);
                    $buffer = [];
                }
            }
        }

        if ($buffer !== []) {
            DB::table('item_similarities')->insert($buffer);
            $total += count($buffer);
        }

        return $total;
    }

    /**
     * Tulis matriks similarity ke CSV agar bisa dilampirkan di laporan.
     *
     * @param  array<int, array<int, float>>  $similarity
     */
    protected function writeMatrixCsv(string $version, array $similarity): ?string
    {
        try {
            $relative = 'recommendation/similarity-' . $version . '.csv';
            $path = storage_path('app/' . $relative);

            File::ensureDirectoryExists(dirname($path));

            $productIds = array_keys($similarity);
            sort($productIds);

            $handle = fopen($path, 'w');
            if ($handle === false) {
                return null;
            }

            fputcsv($handle, array_merge(['product_id'], $productIds));

            foreach ($productIds as $productId) {
                $line = [(string) $productId];
                foreach ($productIds as $otherId) {
                    $line[] = isset($similarity[$productId][$otherId])
                        ? number_format($similarity[$productId][$otherId], 8, '.', '')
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
     * User-item matrix dari rating saat ini (dipakai training & prediksi).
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

<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Rating;
use App\Services\ContentSimilarityService;
use App\Services\HybridRanker;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Membandingkan Precision@K mesin CF saja dengan hybrid 0,6 CF + 0,4 konten.
 *
 * Protokol (leave-one-out di level produk, read-only):
 * 1. Rating duplikat per (pengguna, produk) dirata-ratakan lebih dulu — sama
 *    dengan cleaner/transformer engine Python.
 * 2. Untuk setiap pengguna, sembunyikan satu produk yang dinilai positif
 *    (rata-rata >= 4) sebagai ground truth.
 * 3. Latih ulang Item-Based CF (adjusted cosine + weighted sum) dari rating
 *    tersisa — algoritma yang sama dengan engine Python.
 * 4. Susun Top-K dengan CF saja, lalu dengan hybrid.
 * 5. Precision@K = rata-rata (hit / K); HitRate@K = rata-rata (hit ? 1 : 0).
 *
 * Tidak ada baris rating yang ditulis, diubah, atau dihapus.
 */
class EvaluateHybridPrecision extends Command
{
    protected $signature = 'recommendation:precision
                            {--k=5 : Jumlah rekomendasi teratas yang dievaluasi}
                            {--json : Keluarkan hasil sebagai JSON}';

    protected $description = 'Bandingkan Precision@K CF saja vs hybrid 0,6 CF + 0,4 konten (read-only).';

    public function handle(ContentSimilarityService $content): int
    {
        $k = max(1, (int) $this->option('k'));

        $products = Product::with(ContentSimilarityService::eagerLoad())
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $ratings = Rating::query()->get(['user_id', 'product_id', 'rating']);
        $base = $this->aggregate($ratings);

        $evaluated = 0;
        $skipped = 0;
        $baselinePrecision = 0.0;
        $hybridPrecision = 0.0;
        $baselineHitRate = 0.0;
        $hybridHitRate = 0.0;

        foreach ($base as $userId => $userBase) {
            $relevantIds = [];
            foreach ($userBase as $productId => $value) {
                if ($value >= 4.0) {
                    $relevantIds[] = (int) $productId;
                }
            }

            if (count($userBase) < 3 || $relevantIds === []) {
                $skipped++;
                continue;
            }

            // Held-out deterministik: pengguna yang sama selalu diuji dengan
            // produk yang sama, sehingga hasil bisa direproduksi.
            sort($relevantIds);
            $heldProductId = $relevantIds[crc32('hybrid-eval:' . $userId) % count($relevantIds)];

            $matrix = $base;
            unset($matrix[$userId][$heldProductId]);
            $userRatings = $matrix[$userId] ?? [];

            if (count($userRatings) < 2) {
                $skipped++;
                continue;
            }

            // Produk held-out sengaja tetap menjadi kandidat: ia harus dinilai
            // oleh model, bukan dikeluarkan dari daftar.
            $candidateIds = $products->keys()
                ->reject(fn ($id) => isset($userRatings[$id]))
                ->values()
                ->all();

            if ($candidateIds === []) {
                $skipped++;
                continue;
            }

            $cfScores = $this->cfScores($matrix, $userRatings, $candidateIds);

            // Profil konten dari rating tersisa, memakai aturan yang sama
            // dengan ContentSimilarityService::profileFor().
            $profile = $content->profileFromRatings($userRatings);
            $contentScores = $content->scoresForProfile($profile, $products->only($candidateIds));

            // Produk tanpa skor CF diletakkan paling akhir pada baseline,
            // sedangkan pada hybrid ia tetap mendapat porsi dari skor konten.
            $baselineRanked = $this->rank($candidateIds, $cfScores, -1.0);
            $hybridRanked = $this->rank($candidateIds, HybridRanker::combine($cfScores, $contentScores), 0.0);

            $baselineHit = in_array($heldProductId, array_slice($baselineRanked, 0, $k), true);
            $hybridHit = in_array($heldProductId, array_slice($hybridRanked, 0, $k), true);

            $evaluated++;
            $baselinePrecision += $baselineHit ? 1 / $k : 0.0;
            $hybridPrecision += $hybridHit ? 1 / $k : 0.0;
            $baselineHitRate += $baselineHit ? 1.0 : 0.0;
            $hybridHitRate += $hybridHit ? 1.0 : 0.0;
        }

        $divisor = max(1, $evaluated);

        $result = [
            'total_ratings' => $ratings->count(),
            'total_users' => count($base),
            'users_evaluated' => $evaluated,
            'users_skipped' => $skipped,
            'k' => $k,
            'cf_only' => [
                'precision_at_k' => round($baselinePrecision / $divisor, 4),
                'hit_rate' => round($baselineHitRate / $divisor, 4),
            ],
            'hybrid_0_6_cf_0_4_content' => [
                'precision_at_k' => round($hybridPrecision / $divisor, 4),
                'hit_rate' => round($hybridHitRate / $divisor, 4),
            ],
            'delta_precision_at_k' => round(($hybridPrecision - $baselinePrecision) / $divisor, 4),
            'delta_hit_rate' => round(($hybridHitRate - $baselineHitRate) / $divisor, 4),
        ];

        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $this->info('Evaluasi leave-one-out — data rating dibaca saja, tidak diubah.');
        $this->line(sprintf(
            'Rating: %d · Pengguna: %d · Dievaluasi: %d · Dilewati: %d · K: %d',
            $result['total_ratings'],
            $result['total_users'],
            $evaluated,
            $skipped,
            $k,
        ));

        $this->newLine();
        $this->table(
            ['Metrik', 'CF saja', 'Hybrid 0,6/0,4', 'Selisih'],
            [
                [
                    'Precision@' . $k,
                    number_format($result['cf_only']['precision_at_k'], 4),
                    number_format($result['hybrid_0_6_cf_0_4_content']['precision_at_k'], 4),
                    sprintf('%+.4f', $result['delta_precision_at_k']),
                ],
                [
                    'HitRate@' . $k,
                    number_format($result['cf_only']['hit_rate'], 4),
                    number_format($result['hybrid_0_6_cf_0_4_content']['hit_rate'], 4),
                    sprintf('%+.4f', $result['delta_hit_rate']),
                ],
            ],
        );

        return self::SUCCESS;
    }

    /**
     * Rata-ratakan rating duplikat per (pengguna, produk).
     *
     * @param  Collection<int, Rating>  $ratings
     * @return array<int, array<int, float>> user_id => [product_id => rata-rata]
     */
    protected function aggregate(Collection $ratings): array
    {
        $sums = [];
        $counts = [];

        foreach ($ratings as $rating) {
            $userId = (int) $rating->user_id;
            $productId = (int) $rating->product_id;

            $sums[$userId][$productId] = ($sums[$userId][$productId] ?? 0.0) + (float) $rating->rating;
            $counts[$userId][$productId] = ($counts[$userId][$productId] ?? 0) + 1;
        }

        $base = [];
        foreach ($sums as $userId => $items) {
            foreach ($items as $productId => $sum) {
                $base[$userId][$productId] = $sum / $counts[$userId][$productId];
            }
        }

        return $base;
    }

    /**
     * Skor CF (adjusted cosine + weighted sum) untuk kandidat, dilatih ulang
     * dari matriks rating yang sudah dikurangi produk held-out.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int, float>  $userRatings
     * @param  array<int, int>  $candidateIds
     * @return array<int, float> product_id => prediksi rating 1–5
     */
    protected function cfScores(array $matrix, array $userRatings, array $candidateIds): array
    {
        $means = [];
        foreach ($matrix as $userId => $items) {
            $means[$userId] = array_sum($items) / count($items);
        }

        $vectors = [];
        foreach ($matrix as $userId => $items) {
            foreach ($items as $productId => $value) {
                $vectors[$productId][$userId] = $value - $means[$userId];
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

        $scores = [];

        foreach ($candidateIds as $productId) {
            if (!isset($vectors[$productId]) || $norms[$productId] <= 0.0) {
                continue;
            }

            $numerator = 0.0;
            $denominator = 0.0;

            foreach ($userRatings as $ratedId => $value) {
                if (!isset($vectors[$ratedId]) || $norms[$ratedId] <= 0.0) {
                    continue;
                }

                $dot = 0.0;
                foreach ($vectors[$productId] as $userId => $component) {
                    if (isset($vectors[$ratedId][$userId])) {
                        $dot += $component * $vectors[$ratedId][$userId];
                    }
                }

                $similarity = $dot / ($norms[$productId] * $norms[$ratedId]);

                if ($similarity > 0.0) {
                    $numerator += $similarity * $value;
                    $denominator += $similarity;
                }
            }

            if ($denominator > 0.0) {
                $scores[$productId] = max(1.0, min(5.0, $numerator / $denominator));
            }
        }

        return $scores;
    }

    /**
     * Urutkan kandidat menurun berdasarkan skor; produk tanpa skor memakai
     * $missing, dan seri dipecah dengan id agar deterministik.
     *
     * @param  array<int, int>  $candidateIds
     * @param  array<int, float>  $scores
     * @return array<int, int>
     */
    protected function rank(array $candidateIds, array $scores, float $missing): array
    {
        usort($candidateIds, fn (int $a, int $b) => (($scores[$b] ?? $missing) <=> ($scores[$a] ?? $missing)) ?: ($a <=> $b));

        return $candidateIds;
    }
}

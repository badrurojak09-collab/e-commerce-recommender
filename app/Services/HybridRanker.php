<?php

namespace App\Services;

/**
 * Penggabung skor Collaborative Filtering dan kemiripan konten.
 *
 * Kedua skor dinormalisasi min–max ke rentang 0–1 lalu digabung:
 * 0,6 × CF + 0,4 × konten. Normalisasi dilakukan per sisi pada himpunan skor
 * yang tersedia, sehingga kandidat terbaik tiap sisi bernilai 1,0 dan
 * terburuk 0,0. Produk yang tidak punya skor pada salah satu sisi dihitung 0
 * pada sisi tersebut; bila seluruh nilai satu sisi sama, sisi itu menjadi 0,5
 * agar tetap netral.
 */
class HybridRanker
{
    public const CF_WEIGHT = 0.6;

    public const CONTENT_WEIGHT = 0.4;

    /**
     * Normalisasi min–max ke 0–1.
     *
     * @param  array<int, float>  $scores
     * @return array<int, float>
     */
    public static function normalize(array $scores): array
    {
        if ($scores === []) {
            return [];
        }

        $min = min($scores);
        $max = max($scores);
        $span = $max - $min;

        if ($span <= 1e-9) {
            return array_map(fn () => 0.5, $scores);
        }

        return array_map(fn (float $score) => ($score - $min) / $span, $scores);
    }

    /**
     * Gabungkan skor CF dan konten untuk seluruh kandidat.
     *
     * @param  array<int, float>  $cfScores  product_id => skor CF
     * @param  array<int, float>  $contentScores  product_id => skor konten 0–1
     * @return array<int, float> product_id => skor hybrid 0–1
     */
    public static function combine(array $cfScores, array $contentScores): array
    {
        $cf = self::normalize($cfScores);
        $content = self::normalize($contentScores);

        $productIds = array_unique(array_merge(array_keys($cfScores), array_keys($contentScores)));

        $hybrid = [];
        foreach ($productIds as $id) {
            $hybrid[$id] = self::CF_WEIGHT * ($cf[$id] ?? 0.0)
                + self::CONTENT_WEIGHT * ($content[$id] ?? 0.0);
        }

        return $hybrid;
    }
}

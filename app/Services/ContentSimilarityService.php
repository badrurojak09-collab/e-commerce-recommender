<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Kemiripan konten antar produk (content-based filtering).
 *
 * Setiap komponen dibatasi bobotnya sehingga skor satu pasangan produk selalu
 * berada pada rentang 0–1 dan skor maksimumnya tepat 1,0:
 * - kategori sama            0,30
 * - jenis produk sama        0,25
 * - merk sama / merk lain    0,10 / 0,03
 * - tingkat sekolah sama     0,10
 * - irisan warna             0,10
 * - irisan kata pada nama    0,10
 * - kedekatan harga          0,05
 *
 * Skor profil pengguna = rata-rata berbobot dari 3 kemiripan tertinggi
 * terhadap produk yang pernah ia beri rating baik (atau beli bila belum ada
 * rating), sehingga tetap 0–1.
 *
 * Rating ganda untuk satu produk dirata-ratakan lebih dulu, sama seperti
 * cleaner.py di engine Python, agar bobot minat tidak dilebih-lebihkan.
 */
class ContentSimilarityService
{
    /** Jenis produk yang dikenali dari nama, sama dengan mesin kata kunci. */
    protected const TYPES = [
        'kaus kaki', 'ikat pinggang', 'hasduk', 'kemeja', 'celana', 'rok', 'dasi', 'topi', 'sepatu', 'kaus',
    ];

    /** Bobot maksimum tiap komponen; totalnya 1,0. */
    protected const W_CATEGORY = 0.30;

    protected const W_TYPE = 0.25;

    protected const W_BRAND_SAME = 0.10;

    protected const W_BRAND_OTHER = 0.03;

    protected const W_LEVEL = 0.10;

    protected const W_COLOR = 0.10;

    protected const W_NAME = 0.10;

    protected const W_PRICE = 0.05;

    /**
     * Kemiripan konten dua produk, 0–1.
     */
    public function pairScore(Product $a, Product $b): float
    {
        $this->load($a);
        $this->load($b);

        $score = 0.0;

        if ($a->category_id && $a->category_id === $b->category_id) {
            $score += self::W_CATEGORY;
        }

        $type = $this->typeOf($a->name);
        if ($type !== null && $type === $this->typeOf($b->name)) {
            $score += self::W_TYPE;
        }

        if ($a->brand_id && $a->brand_id === $b->brand_id) {
            $score += self::W_BRAND_SAME;
        } elseif ($a->brand_id && $b->brand_id) {
            $score += self::W_BRAND_OTHER;
        }

        if ($a->school_level && $a->school_level === $b->school_level) {
            $score += self::W_LEVEL;
        }

        $score += self::W_COLOR * $this->jaccard($a->colors(), $b->colors());
        $score += self::W_NAME * $this->jaccard($this->tokens($a->name), $this->tokens($b->name));

        $priceA = (float) $a->price;
        $priceB = (float) $b->price;
        $maxPrice = max($priceA, $priceB, 1.0);
        $score += self::W_PRICE * max(0.0, 1.0 - abs($priceA - $priceB) / $maxPrice);

        return round(min(1.0, $score), 4);
    }

    /**
     * Skor konten kandidat terhadap profil minat pengguna.
     *
     * @param  array<int, float>  $profile  product_id => bobot minat
     * @param  Collection<int, Product>  $candidates
     * @return array<int, float> product_id => skor 0–1
     */
    public function scoresForProfile(array $profile, Collection $candidates): array
    {
        if ($profile === [] || $candidates->isEmpty()) {
            return [];
        }

        $profileProducts = Product::with($this->relations())
            ->whereIn('id', array_keys($profile))
            ->get()
            ->keyBy('id');

        if ($profileProducts->isEmpty()) {
            return [];
        }

        $scores = [];

        foreach ($candidates as $candidate) {
            $this->load($candidate);

            if ($profileProducts->has($candidate->id)) {
                continue;
            }

            $pairs = [];
            foreach ($profileProducts as $profileId => $product) {
                if ($profileId === $candidate->id) {
                    continue;
                }

                $pairs[] = [
                    'score' => $this->pairScore($product, $candidate),
                    'weight' => (float) ($profile[$profileId] ?? 1.0),
                ];
            }

            if ($pairs === []) {
                continue;
            }

            usort($pairs, fn (array $a, array $b) => $b['score'] <=> $a['score']);
            $pairs = array_slice($pairs, 0, 3);

            $weightSum = array_sum(array_column($pairs, 'weight'));
            if ($weightSum <= 0.0) {
                continue;
            }

            $weighted = 0.0;
            foreach ($pairs as $pair) {
                $weighted += $pair['score'] * $pair['weight'];
            }

            $scores[$candidate->id] = round(min(1.0, $weighted / $weightSum), 4);
        }

        return $scores;
    }

    /**
     * Skor konten kandidat terhadap satu produk acuan (konteks klik/lihat).
     *
     * @param  Collection<int, Product>  $candidates
     * @return array<int, float> product_id => skor 0–1
     */
    public function scoresForSource(Product $source, Collection $candidates): array
    {
        $this->load($source);

        $scores = [];

        foreach ($candidates as $candidate) {
            if ($candidate->id === $source->id) {
                continue;
            }

            $scores[$candidate->id] = $this->pairScore($source, $candidate);
        }

        return $scores;
    }

    /**
     * Profil minat pengguna: rating baik (>= 3) atau, bila belum ada, produk
     * yang pernah dibeli pada pesanan selesai.
     *
     * @return array<int, float> product_id => bobot
     */
    public function profileFor(User $user): array
    {
        $ratings = Rating::query()
            ->where('user_id', $user->id)
            ->get(['product_id', 'rating']);

        $sums = [];
        $counts = [];

        foreach ($ratings as $rating) {
            $productId = (int) $rating->product_id;
            $sums[$productId] = ($sums[$productId] ?? 0.0) + (float) $rating->rating;
            $counts[$productId] = ($counts[$productId] ?? 0) + 1;
        }

        $averages = [];
        foreach ($sums as $productId => $sum) {
            $averages[$productId] = $sum / $counts[$productId];
        }

        $profile = $this->profileFromRatings($averages);

        if ($profile !== []) {
            return $profile;
        }

        $profile = [];

        $purchased = OrderItem::query()
            ->whereHas('order', fn ($query) => $query
                ->where('user_id', $user->id)
                ->where('status', 'completed'))
            ->pluck('product_id')
            ->unique();

        foreach ($purchased as $productId) {
            $profile[(int) $productId] = 1.0;
        }

        return $profile;
    }

    /**
     * Profil minat dari rating yang sudah diagregasi per produk.
     *
     * @param  array<int, float>  $ratings  product_id => rata-rata rating
     * @return array<int, float> product_id => bobot minat
     */
    public function profileFromRatings(array $ratings): array
    {
        $profile = [];

        foreach ($ratings as $productId => $value) {
            $weight = (float) $value - 2.0;

            if ($weight <= 0.0) {
                continue;
            }

            $productId = (int) $productId;
            $profile[$productId] = max($profile[$productId] ?? 0.0, $weight);
        }

        return $profile;
    }

    /**
     * Semua produk yang sudah pernah dinilai pengguna — tidak boleh muncul
     * lagi sebagai rekomendasi.
     *
     * @return array<int, int>
     */
    public function ratedProductIds(User $user): array
    {
        return Rating::query()
            ->where('user_id', $user->id)
            ->pluck('product_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    protected function load(Product $product): void
    {
        $product->loadMissing($this->relations());
    }

    /**
     * Relasi produk yang dibutuhkan perhitungan konten; dipakai bersama oleh
     * layanan rekomendasi dan perintah evaluasi agar eager-load seragam.
     *
     * @return array<int, mixed>
     */
    public static function eagerLoad(): array
    {
        return [
            'category',
            'brand',
            'variants' => fn ($query) => $query->where('is_active', true),
        ];
    }

    /** @return array<int, mixed> */
    protected function relations(): array
    {
        return self::eagerLoad();
    }

    /**
     * Jaccard similarity dua himpunan (0 bila keduanya kosong).
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    protected function jaccard(array $a, array $b): float
    {
        $a = array_values(array_unique(array_filter($a)));
        $b = array_values(array_unique(array_filter($b)));

        if ($a === [] || $b === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));

        return $union === 0 ? 0.0 : $intersection / $union;
    }

    /** @return array<int, string> */
    protected function tokens(string $name): array
    {
        $normalized = Str::lower(Str::ascii($name));
        $parts = preg_split('/[^a-z0-9]+/', $normalized) ?: [];

        return array_values(array_filter(
            $parts,
            fn (string $part) => strlen($part) > 2,
        ));
    }

    protected function typeOf(string $name): ?string
    {
        $name = Str::lower($name);

        foreach (self::TYPES as $type) {
            if (str_contains($name, $type)) {
                return $type;
            }
        }

        return null;
    }
}

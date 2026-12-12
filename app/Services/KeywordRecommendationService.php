<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Rating;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Rekomendasi berbasis konten kata kunci (content-based filtering).
 *
 * Meniru cara marketplace mengurutkan hasil pencarian:
 * - relevansi teks (nama, kategori, merk, tingkat, deskripsi, warna),
 * - pemekaran maksud kata kunci (jenis, kegunaan, fungsi, tujuan),
 * - sinyal popularitas (terjual & rating) sebagai penentu urutan.
 *
 * Dipakai untuk (1) mengurutkan hasil pencarian katalog, dan (2) merekomendasikan
 * produk yang berhubungan setelah pengunjung mengklik produk dari hasil pencarian.
 */
class KeywordRecommendationService
{
    public const SESSION_QUERY = 'catalog.last_query';
    public const SESSION_QUERY_AT = 'catalog.last_query_at';
    public const SOURCE = 'keyword';

    protected const STOPWORDS = [
        'dan', 'atau', 'untuk', 'yang', 'dengan', 'di', 'ke', 'dari', 'pada', 'dalam',
        'adalah', 'ini', 'itu', 'saya', 'aku', 'mau', 'cari', 'butuh', 'the', 'a', 'an',
        'ukuran', 'size', 'warna', 'merk', 'merek', 'brand', 'produk', 'barang', 'toko',
        'beli', 'harga', 'murah', 'mahal', 'bagus', 'terbaik', 'original', 'ori',
        'sebuah', 'para', 'buat', 'punya', 'ada', 'juga', 'biar', 'supaya', 'biar',
    ];

    /**
     * Pemekaran maksud: kata kunci pelanggan → istilah jenis/fungsi/tujuan yang
     * setara di katalog. Hanya dicocokkan ke nama & kategori agar tetap relevan.
     */
    protected const SYNONYMS = [
        'olahraga' => ['olahraga', 'kaus', 'training', 'dry-fit', 'jersey', 'pjok'],
        'pramuka' => ['pramuka', 'hasduk', 'coklat'],
        'atribut' => ['dasi', 'topi', 'ikat pinggang', 'kaus kaki', 'hasduk'],
        'seragam' => ['seragam', 'kemeja', 'celana', 'rok', 'dasi'],
        'baju' => ['kemeja', 'kaus', 'seragam', 'pramuka'],
        'kemeja' => ['kemeja', 'seragam', 'lengan panjang'],
        'celana' => ['celana', 'training', 'ikat pinggang'],
        'kaus' => ['kaus', 'kaos', 'olahraga', 'kaus kaki'],
        'rok' => ['rok', 'seragam', 'siswi'],
        'siswi' => ['rok'],
        'putri' => ['rok'],
        'putra' => ['celana', 'ikat pinggang', 'dasi'],
        'dasi' => ['dasi', 'atribut'],
        'topi' => ['topi', 'atribut'],
        'sepatu' => ['sepatu', 'hitam', 'sekolah'],
        'kaki' => ['kaus kaki'],
        'pinggang' => ['ikat pinggang'],
        'dingin' => ['lengan panjang'],
        'panjang' => ['lengan panjang'],
        'sekolah' => ['seragam', 'sekolah'],
    ];

    protected const TYPES = [
        'kaus kaki', 'ikat pinggang', 'hasduk', 'kemeja', 'celana', 'rok', 'dasi', 'topi', 'sepatu', 'kaus',
    ];

    protected ?array $soldMap = null;

    protected ?array $ratingMap = null;

    public function rememberQuery(?string $keyword): void
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return;
        }

        session()->put(self::SESSION_QUERY, $keyword);
        session()->put(self::SESSION_QUERY_AT, now()->timestamp);
    }

    public function recentQuery(int $minutes = 60): ?string
    {
        $keyword = session(self::SESSION_QUERY);
        $at = (int) session(self::SESSION_QUERY_AT, 0);

        if (!$keyword || $at === 0 || now()->timestamp - $at > $minutes * 60) {
            return null;
        }

        return $keyword;
    }

    /**
     * Urutkan kandidat produk berdasarkan relevansi kata kunci (skor tertinggi dulu).
     *
     * @param  Collection<int, Product>  $products
     * @return Collection<int, array{product: Product, score: float}>
     */
    public function rank(Collection $products, string $keyword): Collection
    {
        $tokens = $this->tokens($keyword);
        $phrase = $this->phrase($keyword);
        $expansions = $this->expansions($tokens);

        return $products
            ->map(function (Product $product) use ($tokens, $phrase, $expansions) {
                $this->loadRelations($product);

                return [
                    'product' => $product,
                    'score' => $this->scoreProduct($product, $tokens, $phrase, $expansions),
                ];
            })
            ->sortByDesc(fn (array $row) => [$row['score'], $row['product']->name])
            ->values();
    }

    /**
     * Cari produk aktif yang relevan dengan kata kunci.
     *
     * @return Collection<int, array{product: Product, score: float}>
     */
    public function search(string $keyword, ?int $limit = null): Collection
    {
        $products = Product::with($this->relations())->where('is_active', true)->get();
        $ranked = $this->rank($products, $keyword)->filter(fn (array $row) => $row['score'] > 0);

        return $limit ? $ranked->take($limit)->values() : $ranked;
    }

    /**
     * Produk yang berhubungan dengan produk yang diklik (konteks pencarian tetap dipakai).
     * Skor gabungan: relevansi kata kunci + kemiripan atribut (jenis, kategori, tingkat,
     * merk, warna, rentang harga) + popularitas.
     *
     * @param  array<int, int>  $excludeIds
     * @return array<int, array{product: Product, predicted_rating: null, source: string, total_sold: null, match_score: float, reason: string}>
     */
    public function related(Product $source, ?string $keyword, int $limit = 5, array $excludeIds = []): array
    {
        $this->loadRelations($source);

        $keyword = trim((string) $keyword);
        $tokens = $keyword !== '' ? $this->tokens($keyword) : [];
        $phrase = $keyword !== '' ? $this->phrase($keyword) : '';
        $expansions = $keyword !== '' ? $this->expansions($tokens) : [];

        $sourceType = $this->typeOf($source->name);
        $sourceTokens = $this->nameTokens($source->name);
        $sourceColors = $this->colorsOf($source);
        $sourcePrice = max(1.0, (float) $source->price);

        $candidates = Product::with($this->relations())
            ->where('is_active', true)
            ->where('id', '!=', $source->id)
            ->when($excludeIds, fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->get();

        $rows = $candidates->map(function (Product $candidate) use (
            $source,
            $sourceType,
            $sourceTokens,
            $sourceColors,
            $sourcePrice,
            $tokens,
            $phrase,
            $expansions
        ) {
            $keywordScore = $tokens ? $this->scoreProduct($candidate, $tokens, $phrase, $expansions) : 0.0;
            $reason = $keywordScore > 0 ? 'kata kunci' : 'atribut serupa';

            $score = $keywordScore * 0.75;

            $candidateType = $this->typeOf($candidate->name);
            if ($sourceType && $sourceType === $candidateType) {
                $score += 3.4;
                $reason = 'jenis sama';
            }

            if ($candidate->category_id === $source->category_id) {
                $score += 3.6;
                $reason = $reason === 'kata kunci' ? $reason : 'kategori sama';
            }

            if ($candidate->school_level === $source->school_level) {
                $score += 1.5;
            }

            if ($source->brand_id && $candidate->brand_id === $source->brand_id) {
                $score += 1.0; // merk yang sama
            } elseif ($candidate->brand_id) {
                $score += 0.5; // alternatif merk lain tetap ditampilkan
            }

            $score += count(array_intersect($sourceColors, $this->colorsOf($candidate))) * 1.0;

            $overlap = count(array_intersect($sourceTokens, $this->nameTokens($candidate->name)));
            $score += $overlap * 1.3;

            $score += max(0.0, 1.6 - (abs((float) $candidate->price - $sourcePrice) / $sourcePrice) * 1.6);

            $score += min(1.2, $this->popularity($candidate) * 0.15);

            return [
                'product' => $candidate,
                'score' => $score,
                'reason' => $reason,
            ];
        });

        return $rows
            ->sortByDesc(fn (array $row) => [$row['score'], $row['product']->name])
            ->take($limit)
            ->map(fn (array $row) => [
                'product' => $row['product'],
                'predicted_rating' => null,
                'source' => self::SOURCE,
                'total_sold' => null,
                'match_score' => round($row['score'], 2),
                'reason' => $row['reason'],
            ])
            ->values()
            ->all();
    }

    /**
     * Produk yang melengkapi kata kunci pencarian (berdasarkan hasil paling relevan).
     *
     * @param  array<int, int>  $excludeIds
     * @return array<int, array<string, mixed>>
     */
    public function suggestionsFor(string $keyword, int $limit = 4, array $excludeIds = []): array
    {
        $top = $this->search($keyword, 1)->first();

        if (!$top) {
            return [];
        }

        return $this->related($top['product'], $keyword, $limit, $excludeIds);
    }

    /**
     * @param  array<int, string>  $tokens
     * @param  array<int, string>  $expansions
     */
    protected function scoreProduct(Product $product, array $tokens, string $phrase, array $expansions): float
    {
        $name = Str::lower($product->name);
        $category = Str::lower($product->category->name ?? '');
        $brand = Str::lower($product->brand->name ?? '');
        $level = Str::lower((string) $product->school_level);
        $description = Str::lower((string) $product->description);
        $colors = array_map(fn ($color) => Str::lower($color), $this->colorsOf($product));
        $nameCategory = $name . ' ' . $category;

        $score = 0.0;
        $matched = false;

        foreach ($tokens as $token) {
            if (str_contains($name, $token)) {
                $score += 6.0;
                $matched = true;
            }
            if (str_contains($category, $token)) {
                $score += 3.2;
                $matched = true;
            }
            if ($brand !== '' && str_contains($brand, $token)) {
                $score += 2.6;
                $matched = true;
            }
            if ($level === $token) {
                $score += 2.2;
                $matched = true;
            }
            if (str_contains($description, $token)) {
                $score += 1.4;
                $matched = true;
            }
            foreach ($colors as $color) {
                if (str_contains($color, $token)) {
                    $score += 1.2;
                    $matched = true;
                }
            }
        }

        if (!$matched) {
            return 0.0;
        }

        foreach ($expansions as $expansion) {
            if (str_contains($nameCategory, $expansion)) {
                $score += 1.8;
            }
        }

        if ($phrase !== '') {
            if (str_contains($name, $phrase)) {
                $score += 8.0;
            } elseif (str_contains($nameCategory, $phrase)) {
                $score += 3.0;
            }
        }

        // Popularitas: urutan hasil tidak hanya teks, tetapi juga sinyal penjualan.
        $score += $this->popularity($product);

        return $score;
    }

    protected function popularity(Product $product): float
    {
        $sold = $this->soldMap()[$product->id] ?? 0;
        $rating = $this->ratingMap()[$product->id] ?? 0.0;

        return min(1.8, log1p($sold) * 0.45) + (min(5.0, $rating) * 0.12);
    }

    /** @return array<int, int> */
    protected function soldMap(): array
    {
        if ($this->soldMap !== null) {
            return $this->soldMap;
        }

        $this->soldMap = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'completed')
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, SUM(order_items.quantity) as total')
            ->pluck('total', 'product_id')
            ->map(fn ($total) => (int) $total)
            ->all();

        return $this->soldMap;
    }

    /** @return array<int, float> */
    protected function ratingMap(): array
    {
        if ($this->ratingMap !== null) {
            return $this->ratingMap;
        }

        $this->ratingMap = Rating::query()
            ->groupBy('product_id')
            ->selectRaw('product_id, AVG(rating) as avg_rating')
            ->pluck('avg_rating', 'product_id')
            ->map(fn ($avg) => (float) $avg)
            ->all();

        return $this->ratingMap;
    }

    /** @return array<int, string> */
    protected function tokens(string $keyword): array
    {
        $normalized = Str::lower(Str::ascii($keyword));
        $normalized = preg_replace('/[^a-z0-9\s\-]/', ' ', $normalized) ?? '';
        $parts = preg_split('/\s+/', trim($normalized)) ?: [];

        $tokens = [];
        foreach ($parts as $part) {
            if ($part === '' || strlen($part) < 2 || in_array($part, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[$part] = true;
        }

        return array_keys($tokens);
    }

    protected function phrase(string $keyword): string
    {
        $normalized = Str::lower(Str::ascii($keyword));

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s\-]/', ' ', $normalized) ?? '') ?? '');
    }

    /**
     * @param  array<int, string>  $tokens
     * @return array<int, string>
     */
    protected function expansions(array $tokens): array
    {
        $extra = [];
        foreach ($tokens as $token) {
            foreach (self::SYNONYMS[$token] ?? [] as $synonym) {
                $synonym = Str::lower($synonym);
                if ($synonym !== $token) {
                    $extra[$synonym] = true;
                }
            }
        }

        return array_keys($extra);
    }

    /** @return array<int, string> */
    protected function nameTokens(string $name): array
    {
        $normalized = Str::lower(Str::ascii($name));
        $parts = preg_split('/[^a-z0-9]+/', $normalized) ?: [];

        return array_values(array_filter($parts, fn ($part) => strlen($part) > 2 && !in_array($part, self::STOPWORDS, true)));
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

    /** @return array<int, string> */
    protected function colorsOf(Product $product): array
    {
        $this->loadRelations($product);

        return $product->variants
            ->where('is_active', true)
            ->pluck('color')
            ->filter(fn ($color) => $color && $color !== 'Standar')
            ->unique()
            ->values()
            ->all();
    }

    protected function loadRelations(Product $product): void
    {
        $product->loadMissing([
            'category',
            'brand',
            'variants' => fn ($q) => $q->where('is_active', true),
        ]);
    }

    /** @return array<int, string> */
    protected function relations(): array
    {
        return [
            'category',
            'brand',
            'variants' => fn ($q) => $q->where('is_active', true),
        ];
    }
}

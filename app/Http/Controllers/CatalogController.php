<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\KeywordRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CatalogController extends Controller
{
    public function index(Request $request, KeywordRecommendationService $keywords)
    {
        $filters = [
            'q' => $request->query('q'),
            'level' => $request->query('level'),
            'kategori' => $request->query('kategori'),
            'merk' => $request->query('merk'),
            'ukuran' => $request->query('ukuran'),
            'warna' => $request->query('warna'),
        ];

        $query = Product::with([
            'category',
            'brand',
            'variants' => fn ($q) => $q->where('is_active', true)->ordered(),
        ])->where('is_active', true);

        if ($filters['level'] && in_array($filters['level'], ['SD', 'SMP', 'SMA', 'Umum'], true)) {
            $query->where('school_level', $filters['level']);
        }

        if ($filters['kategori']) {
            $query->whereHas('category', function ($sub) use ($filters) {
                $sub->where('slug', $filters['kategori']);
            });
        }

        if ($filters['merk']) {
            $query->whereHas('brand', function ($sub) use ($filters) {
                $sub->where('slug', $filters['merk']);
            });
        }

        if ($filters['ukuran'] && in_array($filters['ukuran'], ProductVariant::SIZES, true)) {
            $query->whereHas('variants', function ($sub) use ($filters) {
                $sub->where('size', $filters['ukuran'])
                    ->where('is_active', true)
                    ->where('stock', '>', 0);
            });
        }

        if ($filters['warna'] && in_array($filters['warna'], ProductVariant::COLORS, true)) {
            $query->whereHas('variants', function ($sub) use ($filters) {
                $sub->where('color', $filters['warna'])
                    ->where('is_active', true)
                    ->where('stock', '>', 0);
            });
        }

        $products = $query->get();
        $keyword = trim((string) $filters['q']);
        $related = collect();

        if ($keyword !== '') {
            // Hasil pencarian diurutkan berdasarkan relevansi kata kunci (gaya marketplace).
            $products = $keywords->rank($products, $keyword)
                ->filter(fn (array $row) => $row['score'] > 0)
                ->pluck('product')
                ->values();

            $keywords->rememberQuery($keyword);

            $related = collect($keywords->suggestionsFor(
                $keyword,
                4,
                $products->pluck('id')->all(),
            ));
        } else {
            $products = $products->sortBy('name')->values();
        }

        // Paginasi katalog agar 111 produk tidak tampil dalam satu halaman.
        $perPage = 12;
        $page = max(1, (int) $request->query('page', 1));
        $total = $products->count();
        $items = $products->forPage($page, $perPage)->values();

        $products = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]
        );

        return view('catalog', [
            'products' => $products,
            'related' => $related,
            'keyword' => $keyword,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'levels' => ['SD', 'SMP', 'SMA'],
            'sizes' => ProductVariant::SIZES,
            'colors' => ProductVariant::COLORS,
        ]);
    }
}
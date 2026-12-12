<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\KeywordRecommendationService;
use App\Services\RecommendationService;

class ProductController extends Controller
{
    public function __construct(protected RecommendationService $recommendation)
    {
    }

    /**
     * Data varian untuk pemilih cepat di daftar produk (tanpa pindah halaman).
     */
    public function variants(string $slug)
    {
        $product = Product::with(['variants' => function ($q) {
            $q->where('is_active', true)->ordered();
        }])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $variants = $product->variants
            ->filter(fn ($variant) => $variant->is_active && $variant->color && $variant->color !== 'Standar')
            ->values();

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'url' => route('products.show', $product->slug),
            'colors' => $variants->groupBy('color')->map(function ($group, $color) {
                return [
                    'name' => $color,
                    'hex' => \App\Models\ProductVariant::colorHex($color),
                    'stock' => (int) $group->sum('stock'),
                ];
            })->values(),
            'sizes' => $variants->map(fn ($variant) => [
                'id' => $variant->id,
                'color' => $variant->color,
                'size' => $variant->size,
                'stock' => (int) $variant->stock,
                'price' => (float) ($variant->price ?? $product->price),
            ])->values(),
        ]);
    }

    public function show(string $slug, KeywordRecommendationService $keywords)
    {
        $product = Product::with(['category', 'brand', 'variants' => function ($q) {
            $q->where('is_active', true)->ordered();
        }, 'ratings' => function ($q) {
            $q->with('user')->latest()->limit(20);
        }])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $keyword = $keywords->recentQuery();
        $user = auth()->user();

        if ($keyword) {
            // Setelah pelanggan mencari lalu mengklik produk: rekomendasi mengikuti
            // kata kunci (jenis, kegunaan, fungsi) sekaligus kemiripan atribut produk.
            $recommendations = $keywords->related($product, $keyword, 5);
            $label = 'Terkait pencarian "' . $keyword . '"';
            $subtitle = 'Dipilih dari jenis, kegunaan, dan tujuan kata kunci pencarian Anda, lalu dicocokkan dengan kategori, merk, warna, dan harga produk ini.';
        } elseif ($user && $user->hasPurchaseHistory()) {
            // Klik produk oleh pelanggan dengan riwayat: CF berjangkar pada produk
            // ini (source_product_id) digabung kemiripan konten terhadap produk ini.
            $recommendations = $this->recommendation->forUser($user, $product->id, 5);
            $label = $product->name . ' — Top 5 Rekomendasi';
            $subtitle = 'Top 5 rekomendasi berdasarkan Item-Based Collaborative Filtering yang berjangkar pada produk ini, digabung kemiripan kategori, jenis, warna, dan harga.';
        } else {
            // Tanpa riwayat (pengunjung baru): tetap kontekstual, mengikuti atribut
            // produk yang sedang dilihat — bukan best seller acak.
            $recommendations = $keywords->related($product, null, 5);
            $label = 'Serupa dengan ' . $product->name;
            $subtitle = 'Produk lain dengan jenis, kategori, tingkat, warna, atau rentang harga yang mirip dengan produk ini.';
        }

        // Produk dengan nama yang sama dari merek lain, agar pilihan merek
        // untuk satu jenis produk tampil jelas di halaman detail.
        $brandAlternatives = Product::with('brand')
            ->where('is_active', true)
            ->where('name', $product->name)
            ->where('id', '!=', $product->id)
            ->orderBy('price')
            ->get();

        return view('products.show', [
            'product' => $product,
            'brandAlternatives' => $brandAlternatives,
            'recommendations' => $recommendations,
            'recommendationLabel' => $label,
            'recommendationSubtitle' => $subtitle,
            'searchKeyword' => $keyword,
        ]);
    }
}

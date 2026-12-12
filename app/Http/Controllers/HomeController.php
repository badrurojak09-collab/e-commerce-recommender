<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    /**
     * Beranda hanya menampilkan katalog. Rekomendasi sengaja tidak dihitung di
     * sini karena pengunjung belum menunjukkan interaksi apa pun — rekomendasi
     * baru muncul setelah pencarian, klik produk, keranjang, atau transaksi.
     */
    public function __invoke()
    {
        return view('home', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'newest' => Product::with(['category', 'brand', 'variants' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->latest()
                ->take(8)
                ->get(),
        ]);
    }
}

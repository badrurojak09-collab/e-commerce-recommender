<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'q' => $request->query('q'),
            'level' => $request->query('level'),
            'kategori' => $request->query('kategori'),
            'ukuran' => $request->query('ukuran'),
        ];

        $query = Product::with('category')->where('is_active', true);

        if ($filters['q']) {
            $q = trim($filters['q']);
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        if ($filters['level'] && in_array($filters['level'], ['SD', 'SMP', 'SMA', 'Umum'], true)) {
            $query->where('school_level', $filters['level']);
        }

        if ($filters['kategori']) {
            $query->whereHas('category', function ($sub) use ($filters) {
                $sub->where('slug', $filters['kategori']);
            });
        }

        if ($filters['ukuran'] && in_array($filters['ukuran'], ['S', 'M', 'L', 'XL', 'XXL'], true)) {
            $query->whereHas('variants', function ($sub) use ($filters) {
                $sub->where('size', $filters['ukuran'])
                    ->where('is_active', true)
                    ->where('stock', '>', 0);
            });
        }

        return view('catalog', [
            'products' => $query->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'levels' => ['SD', 'SMP', 'SMA'],
            'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\RecommendationService;

class ProductController extends Controller
{
    public function __construct(protected RecommendationService $recommendation)
    {
    }

    public function show(string $slug)
    {
        $product = Product::with(['category', 'variants' => function ($q) {
            $q->orderByRaw("FIELD(size,'S','M','L','XL','XXL')");
        }, 'ratings' => function ($q) {
            $q->with('user')->latest()->limit(20);
        }])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $recommendations = $this->recommendation->forUser(auth()->user(), $product->id, 5);

        return view('products.show', [
            'product' => $product,
            'recommendations' => $recommendations,
            'recommendationLabel' => $product->name . ' — Top 5 Rekomendasi',
        ]);
    }
}

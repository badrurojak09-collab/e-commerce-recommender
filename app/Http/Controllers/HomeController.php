<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\RecommendationService;

class HomeController extends Controller
{
    public function __construct(protected RecommendationService $recommendation)
    {
    }

    public function __invoke()
    {
        $recommendations = $this->recommendation->forUser(auth()->user(), null, 5);

        return view('home', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'newest' => Product::with('category')
                ->where('is_active', true)
                ->latest()
                ->take(8)
                ->get(),
            'recommendations' => $recommendations,
            'recommendationLabel' => $this->labelFor($recommendations),
        ]);
    }

    protected function labelFor(array $items): string
    {
        $first = $items[0]['source'] ?? 'best_seller';

        return $first === RecommendationService::SOURCE_CF
            ? 'Rekomendasi Personal Untukmu (Item-Based Collaborative Filtering)'
            : 'Terlaris Bulan Ini (Rekomendasi Cold Start)';
    }
}

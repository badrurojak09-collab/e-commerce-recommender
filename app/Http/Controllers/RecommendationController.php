<?php

namespace App\Http\Controllers;

use App\Models\RecommendationModel;
use App\Services\RecommendationService;

class RecommendationController extends Controller
{
    public function __construct(protected RecommendationService $recommendation)
    {
    }

    public function index()
    {
        $items = $this->recommendation->forUser(auth()->user(), null, 5);

        $isColdStart = ($items[0]['source'] ?? 'best_seller') !== RecommendationService::SOURCE_CF;

        return view('recommendations.index', [
            'items' => $items,
            'isColdStart' => $isColdStart,
            'model' => RecommendationModel::activeModel(),
        ]);
    }
}

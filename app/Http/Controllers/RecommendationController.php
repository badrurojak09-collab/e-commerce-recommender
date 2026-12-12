<?php

namespace App\Http\Controllers;

use App\Models\RecommendationModel;
use App\Services\RecommendationService;

class RecommendationController extends Controller
{
    public function __construct(protected RecommendationService $recommendation)
    {
    }

    /**
     * Rekomendasi personal hanya bermakna setelah ada interaksi. Pengunjung
     * tanpa rating/pembelian selesai diarahkan menjelajah dulu, bukan diberi
     * best seller yang tidak mengikuti konteks apa pun.
     */
    public function index()
    {
        $user = auth()->user();
        $hasHistory = $user !== null && $user->hasPurchaseHistory();

        $items = $hasHistory ? $this->recommendation->forUser($user, null, 5) : [];

        return view('recommendations.index', [
            'items' => $items,
            'isColdStart' => !$hasHistory,
            'model' => RecommendationModel::activeModel(),
        ]);
    }
}

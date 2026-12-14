<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemSimilarity;
use App\Models\Product;
use App\Models\Rating;
use App\Models\RecommendationModel;
use App\Models\User;
use App\Services\DensityService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecommendationController extends Controller
{
    public function __construct(
        protected RecommendationService $service,
        protected DensityService $density,
    ) {
    }

    public function index()
    {
        $activeModel = RecommendationModel::activeModel();

        return view('admin.recommendations.index', [
            'activeModel' => $activeModel,
            'models' => RecommendationModel::latest('id')->take(8)->get(),
            'engine' => $this->service->engineStatus(),
            'evaluation' => $this->service->engineEvaluation(),
            'training' => $this->service->trainingProgress(),
            'density' => $this->density->report(),
            'stats' => [
                'users' => User::where('role', 'customer')->count(),
                'users_with_ratings' => Rating::distinct()->count('user_id'),
                'products' => Product::where('is_active', true)->count(),
                'ratings' => Rating::count(),
                'pairs' => $activeModel ? ItemSimilarity::where('model_id', $activeModel->id)->count() : 0,
            ],
        ]);
    }

    public function retrain(Request $request)
    {
        $result = $this->service->triggerRetrain($request->user()->id);

        if ($result === null || ($result['success'] ?? false) !== true) {
            $pesan = $result['message'] ?? 'Gagal memicu retraining. Pastikan recommendation engine berjalan.';

            return back()->with('error', $pesan);
        }

        if ($result['finished'] ?? false) {
            $mae = $result['mae'] === null ? '-' : number_format((float) $result['mae'], 6);

            return back()->with('success', 'Model dilatih ulang: versi ' . ($result['version'] ?? '-') . ', MAE ' . $mae . '.');
        }

        if ($this->service->driver() === 'php') {
            return back()->with('success', 'Training sedang berjalan (' . ($result['progress'] ?? 0) . '%). Halaman ini melanjutkan otomatis — biarkan tab terbuka sampai selesai.');
        }

        return back()->with('success', 'Retraining dimulai (' . ($result['job_id'] ?? '-') . '). Muat ulang halaman untuk melihat status.');
    }

    public function export(): StreamedResponse
    {
        $model = RecommendationModel::activeModel();

        if (!$model) {
            return back()->with('error', 'Belum ada model aktif untuk diekspor.');
        }

        $filename = 'similarity-matrix-' . $model->version . '.csv';

        return response()->streamDownload(function () use ($model) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['product_id', 'product_name', 'similar_product_id', 'similar_product_name', 'similarity_score']);

            $rows = ItemSimilarity::with(['product', 'similarProduct'])
                ->where('model_id', $model->id)
                ->orderByDesc('similarity_score')
                ->get();

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->product_id,
                    $row->product?->name,
                    $row->similar_product_id,
                    $row->similarProduct?->name,
                    number_format($row->similarity_score, 8, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}

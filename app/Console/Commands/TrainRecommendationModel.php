<?php

namespace App\Console\Commands;

use App\Models\RecommendationModel;
use App\Services\LocalRecommendationEngine;
use Illuminate\Console\Command;

/**
 * Melatih model Item-Based CF langsung di Laravel (tanpa Python).
 *
 * Dipakai di shared hosting: jalankan sekali dari Terminal cPanel atau dari
 * menu Cron Jobs setelah data rating tersedia.
 */
class TrainRecommendationModel extends Command
{
    protected $signature = 'recommendation:train
                            {--triggered-by= : ID admin yang memicu training}
                            {--budget=0 : Batas detik per proses (0 = sampai selesai)}';

    protected $description = 'Latih model rekomendasi (Adjusted Cosine + Weighted Sum + MAE) langsung di PHP.';

    public function handle(LocalRecommendationEngine $engine): int
    {
        $triggeredBy = $this->option('triggered-by');
        $triggeredBy = $triggeredBy === null || $triggeredBy === '' ? null : (int) $triggeredBy;

        $this->info('Training model rekomendasi (PHP)...');

        $budget = (float) $this->option('budget');
        $budget = $budget > 0 ? $budget : PHP_INT_MAX;
        $result = [];

        try {
            do {
                $result = $engine->train($triggeredBy, $budget);

                if (!$result['finished']) {
                    $this->line('  ' . $result['progress'] . '% — ' . $result['phase']);
                }
            } while (!$result['finished']);
        } catch (\Throwable $exception) {
            $this->error('Training gagal: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Versi', 'MAE', 'Sampel evaluasi', 'User', 'Produk', 'Rating', 'Pasangan similarity'],
            [[
                $result['version'],
                $result['mae'] === null ? '-' : number_format((float) $result['mae'], 6),
                $result['total_samples'],
                $result['total_users'],
                $result['total_products'],
                $result['total_ratings'],
                $result['similarity_pairs'],
            ]],
        );

        $matrixPath = $result['model_id'] ? RecommendationModel::find($result['model_id'])?->matrix_path : null;

        if ($matrixPath) {
            $this->line('Matriks similarity: ' . $matrixPath);
        }

        $this->info('Selesai. Model ' . $result['version'] . ' aktif.');

        return self::SUCCESS;
    }
}

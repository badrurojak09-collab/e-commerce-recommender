<?php

namespace App\Console\Commands;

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
                            {--triggered-by= : ID admin yang memicu training}';

    protected $description = 'Latih model rekomendasi (Adjusted Cosine + Weighted Sum + MAE) langsung di PHP.';

    public function handle(LocalRecommendationEngine $engine): int
    {
        $triggeredBy = $this->option('triggered-by');
        $triggeredBy = $triggeredBy === null || $triggeredBy === '' ? null : (int) $triggeredBy;

        $this->info('Training model rekomendasi (PHP)...');

        try {
            $result = $engine->train($triggeredBy);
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

        if ($result['matrix_path']) {
            $this->line('Matriks similarity: ' . $result['matrix_path']);
        }

        $this->info('Selesai. Model ' . $result['version'] . ' aktif.');

        return self::SUCCESS;
    }
}

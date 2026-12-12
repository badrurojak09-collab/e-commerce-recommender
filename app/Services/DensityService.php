<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DensityService
{
    /**
     * Kerapatan matriks interaksi user x produk.
     *
     * Definisi sengaja dibuat sama dengan matriks yang dipakai model
     * (lihat recommendation-engine/app/data/density.py):
     *
     *   users        = jumlah user yang punya minimal satu rating pada produk aktif
     *   products     = jumlah produk aktif yang punya minimal satu rating
     *   interactions = jumlah SEL UNIK (user, produk) — duplikat rating pada
     *                  produk yang sama dihitung satu sel
     *   density      = interactions / (users x products) x 100%
     *   sparsity     = 100% - density
     *
     * @return array{users: int, products: int, interactions: int, possible_interactions: int, density_percent: float, sparsity_percent: float, label: string}
     */
    public function report(): array
    {
        $row = DB::selectOne(
            <<<'SQL'
            SELECT COUNT(*) AS interactions,
                   COUNT(DISTINCT cells.user_id) AS users,
                   COUNT(DISTINCT cells.product_id) AS products
            FROM (
                SELECT DISTINCT r.user_id, r.product_id
                FROM ratings r
                JOIN products p ON p.id = r.product_id
                WHERE p.is_active = 1 AND p.deleted_at IS NULL
            ) cells
            SQL
        );

        $users = (int) ($row->users ?? 0);
        $products = (int) ($row->products ?? 0);
        $interactions = (int) ($row->interactions ?? 0);

        $possible = $users * $products;
        $density = $possible > 0 ? round($interactions / $possible * 100, 4) : 0.0;

        return [
            'users' => $users,
            'products' => $products,
            'interactions' => $interactions,
            'possible_interactions' => $possible,
            'density_percent' => $density,
            'sparsity_percent' => round(100 - $density, 4),
            'label' => $this->labelFor($density),
        ];
    }

    /**
     * Kategori kerapatan (sama dengan aturan pada engine Python).
     */
    public function labelFor(float $densityPercent): string
    {
        if ($densityPercent >= 20) {
            return 'Padat';
        }

        if ($densityPercent >= 5) {
            return 'Sedang';
        }

        if ($densityPercent >= 1) {
            return 'Rendah';
        }

        return 'Sangat rendah (sparse)';
    }
}

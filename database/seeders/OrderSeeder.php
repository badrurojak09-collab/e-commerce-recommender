<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\Concerns\SeedsOrderHistory;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    use SeedsOrderHistory;

    public function run(): void
    {
        mt_srand(20260925);

        $customers = User::where('role', 'customer')->get();

        if ($customers->isEmpty() || ProductVariant::count() === 0) {
            return;
        }

        $variants = $this->activeVariants();

        // 60 pesanan tersebar 120 hari terakhir
        for ($i = 0; $i < 60; $i++) {
            $daysAgo = mt_rand(1, 119);
            $date = now()->subDays($daysAgo)->setTime(mt_rand(8, 17), mt_rand(0, 59));

            $this->placeOrder($customers->random(), $date, $this->randomOrderStatus(), $variants);
        }

        // + 12 pesanan selesai di bulan berjalan (untuk best seller bulan ini)
        $maxDaysBack = max(0, now()->day - 1);
        for ($i = 0; $i < 12; $i++) {
            $date = now()->subDays(mt_rand(0, min(24, $maxDaysBack)))->setTime(mt_rand(8, 17), mt_rand(0, 59));

            $this->placeOrder($customers->random(), $date, 'completed', $variants);
        }
    }
}

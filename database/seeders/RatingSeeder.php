<?php

namespace Database\Seeders;

use App\Models\Order;
use Database\Seeders\Concerns\SeedsOrderHistory;
use Illuminate\Database\Seeder;

class RatingSeeder extends Seeder
{
    use SeedsOrderHistory;

    public function run(): void
    {
        mt_srand(9911);

        $orders = Order::with(['items', 'user'])
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->get();

        foreach ($orders as $order) {
            $this->rateOrder($order);
        }
    }
}

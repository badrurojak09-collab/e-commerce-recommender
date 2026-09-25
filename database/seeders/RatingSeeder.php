<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Rating;
use Illuminate\Database\Seeder;

class RatingSeeder extends Seeder
{
    protected const SCORE_POOL = [5, 5, 4, 4, 4, 4, 3, 3, 3, 2, 1];

    protected const REVIEWS = [
        'Bahannya adem dan jahitannya rapi, anak saya suka.',
        'Ukuran pas sesuai tabel ukuran, pengiriman cepat.',
        'Produk sesuai deskripsi, warna tidak pudar setelah dicuci.',
        'Cukup baik, bahan tipis tapi masih nyaman dipakai.',
        'Kurang puas dengan jahitannya, ada benang yang lepas.',
        'Recommended! Harga bersahabat untuk kualitas segini.',
        'Anak saya cocok, akan beli lagi untuk ukuran berikutnya.',
        'Pengiriman lambat tapi produk oke.',
        'Sablon dan bordir rapi, sesuai seragam sekolah.',
        'Produk original, stok lengkap dari ukuran S sampai XXL.',
    ];

    public function run(): void
    {
        mt_srand(9911);

        $orders = Order::with('items')
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->get();

        foreach ($orders as $order) {
            $seenProducts = [];

            foreach ($order->items as $item) {
                if (isset($seenProducts[$item->product_id])) {
                    continue;
                }
                $seenProducts[$item->product_id] = true;

                // 80% item selesai diberi rating
                if (mt_rand(1, 100) > 80) {
                    continue;
                }

                $already = Rating::where('user_id', $order->user_id)
                    ->where('product_id', $item->product_id)
                    ->where('order_id', $order->id)
                    ->exists();

                if ($already) {
                    continue;
                }

                Rating::create([
                    'user_id' => $order->user_id,
                    'product_id' => $item->product_id,
                    'order_id' => $order->id,
                    'rating' => self::SCORE_POOL[array_rand(self::SCORE_POOL)],
                    'review' => mt_rand(1, 100) <= 65 ? self::REVIEWS[array_rand(self::REVIEWS)] : null,
                ]);
            }
        }
    }
}

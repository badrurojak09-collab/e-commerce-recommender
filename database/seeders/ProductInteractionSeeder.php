<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Rating;
use App\Models\User;
use Database\Seeders\Concerns\SeedsOrderHistory;
use Illuminate\Database\Seeder;

/**
 * Melengkapi interaksi untuk produk yang belum punya riwayat sama sekali.
 *
 * Item-Based Collaborative Filtering hanya bisa menghitung produk yang muncul
 * di matriks user–item, yaitu produk yang pernah dinilai/dibeli. Produk baru
 * dari ProductSeeder karena itu diberi beberapa pesanan selesai beserta
 * ratingnya agar ikut masuk matriks saat model dilatih ulang — tanpa menyentuh
 * rating lama. Seeder ini deterministik dan idempoten: produk yang sudah punya
 * rating atau pembelian dilewati.
 */
class ProductInteractionSeeder extends Seeder
{
    use SeedsOrderHistory;

    /** Jumlah pesanan selesai per produk yang belum punya interaksi. */
    protected const ORDERS_PER_PRODUCT = 4;

    public function run(): void
    {
        mt_srand(20261201);

        $customers = User::where('role', 'customer')->orderBy('id')->pluck('id');

        if ($customers->isEmpty()) {
            return;
        }

        $purchased = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->pluck('product_id')
            ->all();

        $products = Product::with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->whereDoesntHave('ratings')
            ->whereNotIn('id', $purchased)
            ->orderBy('id')
            ->get();

        foreach ($products as $product) {
            $variants = $product->variants;

            if ($variants->isEmpty()) {
                continue;
            }

            for ($i = 0; $i < self::ORDERS_PER_PRODUCT; $i++) {
                $customerId = (int) $customers->get(mt_rand(0, $customers->count() - 1));
                $variant = $variants->get($i % $variants->count());
                $quantity = mt_rand(1, 2);
                $price = (float) ($variant->price ?? $product->price);
                $date = now()->subDays(mt_rand(5, 300))->setTime(mt_rand(8, 20), mt_rand(0, 59));

                $order = Order::create([
                    'user_id' => $customerId,
                    'invoice_number' => Order::generateInvoiceNumber(),
                    'order_date' => $date,
                    'status' => 'completed',
                    'subtotal' => $price * $quantity,
                    'total' => $price * $quantity,
                    'shipping_address' => 'Alamat pelanggan',
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $price * $quantity,
                ]);

                Rating::firstOrCreate(
                    [
                        'user_id' => $customerId,
                        'product_id' => $product->id,
                        'order_id' => $order->id,
                    ],
                    [
                        'rating' => self::RATING_SCORE_POOL[
                            $this->ratingRoll($order->id, $product->id, 'score') % count(self::RATING_SCORE_POOL)
                        ],
                        'review' => $this->ratingRoll($order->id, $product->id, 'review') < self::REVIEW_CHANCE
                            ? self::RATING_REVIEWS[
                                $this->ratingRoll($order->id, $product->id, 'review-text') % count(self::RATING_REVIEWS)
                            ]
                            : null,
                    ]
                );
            }
        }
    }
}

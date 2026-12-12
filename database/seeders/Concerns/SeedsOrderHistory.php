<?php

namespace Database\Seeders\Concerns;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Logika bersama untuk seeder riwayat belanja: memilih varian, membuat pesanan
 * beserta itemnya, dan memberi rating pada pesanan yang selesai. Dipakai oleh
 * OrderSeeder, RatingSeeder, dan CustomerHistorySeeder agar aturannya satu
 * sumber dan hasil seed konsisten.
 */
trait SeedsOrderHistory
{
    /** Nilai rating acak, berulang agar distribusinya condong ke 3–4. */
    protected const RATING_SCORE_POOL = [5, 5, 4, 4, 4, 4, 3, 3, 3, 2, 1];

    protected const RATING_REVIEWS = [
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

    /** Persentase item pada pesanan selesai yang diberi rating. */
    protected const RATING_CHANCE = 80;

    /** Persentase rating yang juga diberi ulasan. */
    protected const REVIEW_CHANCE = 65;

    /**
     * Angka 0–99 yang deterministik untuk satu kombinasi pesanan + produk.
     * Dipakai agar hasil rating selalu sama setiap seeder dijalankan ulang,
     * sehingga seeder benar-benar idempoten (bukan menambah rating baru tiap
     * kali dijalankan).
     */
    protected function ratingRoll(int $orderId, int $productId, string $salt = ''): int
    {
        return crc32($orderId . ':' . $productId . ':' . $salt) % 100;
    }

    /** Varian produk aktif yang boleh muncul di riwayat belanja. */
    protected function activeVariants(): Collection
    {
        return ProductVariant::with('product')
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->get();
    }

    /** Status pesanan acak: mayoritas selesai, sisanya tersebar. */
    protected function randomOrderStatus(): string
    {
        $roll = mt_rand(1, 100);

        if ($roll <= 75) {
            return 'completed';
        }
        if ($roll <= 85) {
            return 'pending';
        }
        if ($roll <= 95) {
            return 'processed';
        }

        return 'cancelled';
    }

    /**
     * Membuat satu pesanan berisi 1–3 produk berbeda (qty 1–3 per produk).
     * Mengembalikan null bila tidak ada varian yang bisa dipakai.
     */
    protected function placeOrder(
        User $customer,
        \DateTimeInterface $date,
        string $status,
        Collection $variants
    ): ?Order {
        if ($variants->isEmpty()) {
            return null;
        }

        $picked = $variants->random(mt_rand(1, 3))->unique('product_id');

        $subtotal = 0;
        $lines = [];

        foreach ($picked as $variant) {
            $qty = mt_rand(1, 3);
            $price = (float) ($variant->price ?? $variant->product->price);
            $subtotal += $price * $qty;
            $lines[] = [
                'variant' => $variant,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $price * $qty,
            ];
        }

        if ($lines === []) {
            return null;
        }

        $order = Order::create([
            'user_id' => $customer->id,
            'invoice_number' => Order::generateInvoiceNumber(),
            'order_date' => $date,
            'status' => $status,
            'subtotal' => $subtotal,
            'total' => $subtotal,
            'shipping_address' => $customer->address ?: 'Alamat pelanggan',
        ]);

        foreach ($lines as $line) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $line['variant']->product_id,
                'product_variant_id' => $line['variant']->id,
                'quantity' => $line['qty'],
                'price' => $line['price'],
                'subtotal' => $line['subtotal'],
            ]);
        }

        return $order;
    }

    /**
     * Memberi rating untuk semua pesanan selesai milik pelanggan. Rating yang
     * sudah ada tidak ditimpa, jadi aman dipanggil berulang kali.
     */
    protected function rateCompletedOrders(User $customer): int
    {
        $orders = $customer->orders()
            ->where('status', 'completed')
            ->with('items')
            ->get();

        $created = 0;

        foreach ($orders as $order) {
            $created += $this->rateOrder($order);
        }

        return $created;
    }

    /**
     * Memberi rating pada produk di satu pesanan selesai (satu rating per
     * produk per pesanan). Mengembalikan jumlah rating baru.
     */
    protected function rateOrder(Order $order): int
    {
        if ($order->user_id === null) {
            return 0;
        }

        $created = 0;
        $seen = [];

        foreach ($order->items as $item) {
            if (isset($seen[$item->product_id])) {
                continue;
            }
            $seen[$item->product_id] = true;

            if ($this->ratingRoll($order->id, $item->product_id, 'rating') >= self::RATING_CHANCE) {
                continue;
            }

            $exists = Rating::where('user_id', $order->user_id)
                ->where('product_id', $item->product_id)
                ->where('order_id', $order->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $hasReview = $this->ratingRoll($order->id, $item->product_id, 'review') < self::REVIEW_CHANCE;

            Rating::create([
                'user_id' => $order->user_id,
                'product_id' => $item->product_id,
                'order_id' => $order->id,
                'rating' => self::RATING_SCORE_POOL[
                    $this->ratingRoll($order->id, $item->product_id, 'score') % count(self::RATING_SCORE_POOL)
                ],
                'review' => $hasReview
                    ? self::RATING_REVIEWS[
                        $this->ratingRoll($order->id, $item->product_id, 'review-text') % count(self::RATING_REVIEWS)
                    ]
                    : null,
            ]);

            $created++;
        }

        return $created;
    }
}

<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20260925);

        $customers = User::where('role', 'customer')->get();

        if ($customers->isEmpty() || ProductVariant::count() === 0) {
            return;
        }

        // 60 pesanan tersebar 120 hari terakhir
        for ($i = 0; $i < 60; $i++) {
            $daysAgo = mt_rand(1, 119);
            $date = now()->subDays($daysAgo)->setTime(mt_rand(8, 17), mt_rand(0, 59));

            $this->createOrder($customers->random(), $date, $this->randomStatus());
        }

        // + 12 pesanan selesai di bulan berjalan (untuk best seller bulan ini)
        $maxDaysBack = max(0, now()->day - 1);
        for ($i = 0; $i < 12; $i++) {
            $date = now()->subDays(mt_rand(0, min(24, $maxDaysBack)))->setTime(mt_rand(8, 17), mt_rand(0, 59));

            $this->createOrder($customers->random(), $date, 'completed');
        }
    }

    protected function randomStatus(): string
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

    protected function createOrder(User $customer, \DateTimeInterface $date, string $status): void
    {
        $variants = ProductVariant::with('product')
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->inRandomOrder()
            ->limit(mt_rand(1, 3))
            ->get();

        if ($variants->isEmpty()) {
            return;
        }

        $subtotal = 0;
        $lines = [];

        foreach ($variants as $variant) {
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
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Checkout: buat invoice, potong stok variant, simpan order + item.
     *
     * @param array<int, int> $variantQuantities [variant_id => qty]
     */
    public function placeOrder(User $user, array $variantQuantities, string $shippingAddress): Order
    {
        return DB::transaction(function () use ($user, $variantQuantities, $shippingAddress) {
            $subtotal = 0;
            $lines = [];

            foreach ($variantQuantities as $variantId => $qty) {
                $qty = (int) $qty;
                if ($qty < 1) {
                    continue;
                }

                $variant = ProductVariant::with('product')
                    ->whereKey($variantId)
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->product || !$variant->product->is_active) {
                    throw new \InvalidArgumentException('Produk tidak tersedia.');
                }

                if ($variant->stock < $qty) {
                    throw new \InvalidArgumentException('Stok ' . $variant->product->name . ' ukuran ' . $variant->size . ' tidak mencukupi.');
                }

                $price = $variant->price ?? $variant->product->price;
                $price = (float) $price;
                $lineSubtotal = $price * $qty;

                $lines[] = [
                    'variant' => $variant,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $lineSubtotal,
                ];

                $subtotal += $lineSubtotal;
            }

            if (empty($lines)) {
                throw new \InvalidArgumentException('Keranjang kosong.');
            }

            $order = Order::create([
                'user_id' => $user->id,
                'invoice_number' => Order::generateInvoiceNumber(),
                'order_date' => now(),
                'status' => 'pending',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'shipping_address' => $shippingAddress,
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

                $line['variant']->decrement('stock', $line['qty']);
            }

            return $order;
        });
    }

    /**
     * Batalkan pesanan: kembalikan stok dan ubah status.
     */
    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            if ($order->status === 'cancelled') {
                return;
            }

            if (in_array($order->status, ['pending', 'processed'], true)) {
                foreach ($order->items as $item) {
                    ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);
        });
    }
}

<?php

namespace App\Services;

use App\Models\ProductVariant;

class CartService
{
    protected const SESSION_KEY = 'cart';

    /**
     * @return array<int, array{variant: ProductVariant, qty: int, subtotal: float}>
     */
    public function items(): array
    {
        $cart = session()->get(self::SESSION_KEY, []);
        if (empty($cart)) {
            return [];
        }

        $variants = ProductVariant::with(['product.category', 'product.ratings'])
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($cart as $variantId => $qty) {
            $variant = $variants->get($variantId);
            if (!$variant) {
                session()->forget([self::SESSION_KEY . '.' . $variantId]);
                continue;
            }

            $items[$variantId] = [
                'variant' => $variant,
                'qty' => (int) $qty,
                'subtotal' => ((float) ($variant->price ?? $variant->product->price)) * (int) $qty,
            ];
        }

        return $items;
    }

    public function add(int $variantId, int $qty = 1): void
    {
        $variant = ProductVariant::with('product')->find($variantId);

        if (!$variant || !$variant->is_active || !$variant->product || !$variant->product->is_active) {
            throw new \InvalidArgumentException('Produk tidak tersedia.');
        }

        $cart = session()->get(self::SESSION_KEY, []);
        $current = (int) ($cart[$variantId] ?? 0);
        $newQty = $current + max(1, $qty);

        if ($newQty > $variant->stock) {
            throw new \InvalidArgumentException('Jumlah melebihi stok yang tersedia (' . $variant->stock . ').');
        }

        $cart[$variantId] = $newQty;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function update(int $variantId, int $qty): void
    {
        $cart = session()->get(self::SESSION_KEY, []);

        if (!array_key_exists($variantId, $cart)) {
            return;
        }

        if ($qty < 1) {
            unset($cart[$variantId]);
        } else {
            $variant = ProductVariant::find($variantId);
            $cart[$variantId] = $variant ? min($qty, $variant->stock) : $qty;
        }

        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(int $variantId): void
    {
        $cart = session()->get(self::SESSION_KEY, []);
        unset($cart[$variantId]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum(session()->get(self::SESSION_KEY, []));
    }

    public function total(): float
    {
        return array_sum(array_column($this->items(), 'subtotal'));
    }
}

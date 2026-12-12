<?php

namespace App\Services;

use App\Models\ProductVariant;

class CartService
{
    public const SESSION_KEY = 'cart';
    public const BUY_NOW_KEY = 'buy_now';

    /**
     * @return array<int, array{variant: ProductVariant, qty: int, subtotal: float}>
     */
    public function items(string $key = self::SESSION_KEY): array
    {
        $cart = session()->get($key, []);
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
                session()->forget([$key . '.' . $variantId]);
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

    public function total(string $key = self::SESSION_KEY): float
    {
        return array_sum(array_column($this->items($key), 'subtotal'));
    }

    /**
     * Simpan satu produk untuk dibeli langsung (Beli Sekarang), tanpa mengubah keranjang.
     */
    public function buyNow(int $variantId, int $qty = 1): void
    {
        $variant = ProductVariant::with('product')->find($variantId);

        if (!$variant || !$variant->is_active || !$variant->product || !$variant->product->is_active) {
            throw new \InvalidArgumentException('Produk tidak tersedia.');
        }

        $qty = max(1, $qty);
        if ($qty > $variant->stock) {
            throw new \InvalidArgumentException('Jumlah melebihi stok yang tersedia (' . $variant->stock . ').');
        }

        session()->put(self::BUY_NOW_KEY, [$variantId => $qty]);
    }

    public function clearBuyNow(): void
    {
        session()->forget(self::BUY_NOW_KEY);
    }

    public function hasBuyNow(): bool
    {
        return !empty(session()->get(self::BUY_NOW_KEY, []));
    }
}

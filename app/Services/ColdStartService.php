<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Carbon;

class ColdStartService
{
    /**
     * Cold-start: 5 produk terlaris bulan berjalan (dari order berstatus selesai).
     * Bila bulan berjalan belum ada penjualan, isi dengan terlaris sepanjang waktu
     * supaya selalu ada rekomendasi untuk user baru.
     *
     * @return array<int, array{product: Product, predicted_rating: null, source: string, total_sold: int}>
     */
    public function bestSellers(int $limit = 5): array
    {
        $items = $this->topSellers(now()->startOfMonth(), now()->endOfMonth(), $limit);

        if (count($items) < $limit) {
            $seen = array_column($items, 'product.id');
            foreach ($this->topSellers(null, null, $limit) as $item) {
                if (in_array($item['product']->id, $seen, true)) {
                    continue;
                }
                $items[] = $item;
                if (count($items) >= $limit) {
                    break;
                }
            }
        }

        return array_slice($items, 0, $limit);
    }

    /**
     * @return array<int, array{product: Product, predicted_rating: null, source: string, total_sold: int}>
     */
    protected function topSellers(?Carbon $from, ?Carbon $to, int $limit): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'completed')
            ->whereNull('products.deleted_at')
            ->where('products.is_active', true)
            ->when($from, fn ($q) => $q->where('orders.order_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('orders.order_date', '<=', $to))
            ->groupBy('products.id')
            ->selectRaw('products.id as product_id, SUM(order_items.quantity) as total_sold')
            ->orderByDesc('total_sold')
            ->orderBy('product_id')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $products = Product::with(['category', 'brand', 'variants' => fn ($q) => $q->where('is_active', true)])
            ->whereIn('id', $rows->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($rows as $row) {
            $product = $products->get($row->product_id);
            if (!$product) {
                continue;
            }
            $items[] = [
                'product' => $product,
                'predicted_rating' => null,
                'source' => 'best_seller',
                'total_sold' => (int) $row->total_sold,
            ];
        }

        return $items;
    }
}

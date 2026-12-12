<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    public function index()
    {
        $orders = auth()->user()->orders()->withCount('items')->latest('order_date')->get();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load(['items.product', 'items.variant']);

        $ratings = auth()->user()->ratings()
            ->where('order_id', $order->id)
            ->get()
            ->keyBy('product_id');

        return view('orders.show', [
            'order' => $order,
            'ratings' => $ratings,
        ]);
    }
}

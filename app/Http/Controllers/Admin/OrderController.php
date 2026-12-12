<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $q = $request->query('q');

        $orders = Order::with('user')
            ->withCount('items')
            ->when($status && array_key_exists($status, Order::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($q, fn ($query) => $query->where('invoice_number', 'like', "%{$q}%"))
            ->latest('order_date')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'q' => $q,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'items.variant']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processed,completed,cancelled'],
        ]);

        $newStatus = $validated['status'];

        if ($newStatus === 'cancelled') {
            $this->orderService->cancelOrder($order);

            return back()->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
        }

        $order->update(['status' => $newStatus]);

        return back()->with('success', 'Status pesanan menjadi "' . $order->statusLabel() . '".');
    }
}

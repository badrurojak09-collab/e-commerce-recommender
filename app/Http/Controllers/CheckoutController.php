<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
    ) {
    }

    public function show()
    {
        $items = $this->cart->items();

        if (empty($items)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        return view('checkout.show', [
            'items' => $items,
            'total' => $this->cart->total(),
            'defaultAddress' => auth()->user()->address,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $order = $this->orders->placeOrder(
                auth()->user(),
                session()->get('cart', []),
                $validated['shipping_address'],
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        $this->cart->clear();

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan ' . $order->invoice_number . ' berhasil dibuat.');
    }
}

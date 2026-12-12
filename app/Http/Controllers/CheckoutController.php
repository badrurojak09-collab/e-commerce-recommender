<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
        protected RecommendationService $recommendation,
    ) {
    }

    public function show()
    {
        $buyNow = session()->get(\App\Services\CartService::BUY_NOW_KEY, []);
        $key = !empty($buyNow) ? \App\Services\CartService::BUY_NOW_KEY : \App\Services\CartService::SESSION_KEY;
        $items = $this->cart->items($key);

        if (empty($items)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $user = auth()->user();

        return view('checkout.show', [
            'items' => $items,
            'total' => $this->cart->total($key),
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest()->get(),
            'defaultAddress' => $user->address,
            'recommendations' => $this->recommendation->forCart(
                auth()->user(),
                array_map(fn (array $item) => $item['variant']->product_id, $items),
                4,
            ),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'address_id' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required_without:address_id', 'nullable', 'string', 'max:150'],
            'phone' => ['required_without:address_id', 'nullable', 'string', 'max:30'],
            'address' => ['required_without:address_id', 'nullable', 'string', 'max:1000'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'landmark' => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth()->user();

        if (!empty($validated['address_id'])) {
            $address = $user->addresses()->find($validated['address_id']);

            if (!$address) {
                return back()->with('error', 'Alamat tidak ditemukan. Pilih alamat lain.')->withInput();
            }
        } else {
            $address = $user->addresses()->create([
                'label' => $validated['label'] ?? 'Rumah',
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'village' => $validated['village'] ?? null,
                'district' => $validated['district'] ?? null,
                'city' => $validated['city'] ?? null,
                'province' => $validated['province'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'landmark' => $validated['landmark'] ?? null,
                'is_default' => !$user->addresses()->exists(),
            ]);
        }

        $buyNow = session()->get(\App\Services\CartService::BUY_NOW_KEY, []);
        $cartData = !empty($buyNow) ? $buyNow : session()->get(\App\Services\CartService::SESSION_KEY, []);

        try {
            $order = $this->orders->placeOrder(
                $user,
                $cartData,
                $address->summary(),
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        if (!empty($buyNow)) {
            $this->cart->clearBuyNow();
        } else {
            $this->cart->clear();
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan ' . $order->invoice_number . ' berhasil dibuat.');
    }
}

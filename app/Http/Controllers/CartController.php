<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected RecommendationService $recommendation,
    ) {
    }

    public function index()
    {
        $items = $this->cart->items();

        return view('cart.index', [
            'items' => $items,
            'total' => $this->cart->total(),
            'recommendations' => empty($items) ? [] : $this->recommendation->forCart(
                auth()->user(),
                array_map(fn (array $item) => $item['variant']->product_id, $items),
                4,
            ),
        ]);
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $this->cart->add((int) $validated['variant_id'], (int) $validated['qty']);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'count' => $this->cart->count(),
                    'message' => 'Ditambahkan ke keranjang.',
                ]);
            }

            // Tetap di halaman produk agar pembeli bisa lanjut memilih produk lain.
            return back()->with('success', 'Produk ditambahkan ke keranjang.');
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function buyNow(Request $request)
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $this->cart->buyNow((int) $validated['variant_id'], (int) $validated['qty']);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect' => route('checkout.show', [], false),
                    'message' => 'Menuju checkout.',
                ]);
            }

            return redirect()->route('checkout.show');
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $variantId)
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cart->update($variantId, (int) $validated['qty']);

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(int $variantId)
    {
        $this->cart->remove($variantId);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}

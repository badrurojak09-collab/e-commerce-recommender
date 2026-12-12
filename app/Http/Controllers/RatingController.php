<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate(Rating::validationRules($user->id));

        $order = Order::where('user_id', $user->id)
            ->where('status', 'completed')
            ->findOrFail($validated['order_id']);

        $hasItem = $order->items()->where('product_id', $validated['product_id'])->exists();

        if (!$hasItem) {
            return back()->with('error', 'Produk ini bukan bagian dari pesanan tersebut.');
        }

        $already = Rating::where('user_id', $user->id)
            ->where('product_id', $validated['product_id'])
            ->where('order_id', $order->id)
            ->exists();

        if ($already) {
            return back()->with('error', 'Anda sudah memberikan rating untuk produk ini pada pesanan ini.');
        }

        Rating::create([
            'user_id' => $user->id,
            'product_id' => $validated['product_id'],
            'order_id' => $order->id,
            'rating' => (int) $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih, rating Anda tersimpan.');
    }

    /**
     * Memperbarui rating yang sudah di-submit konsumen. Baris rating tidak
     * ditambah maupun dibuat ulang, hanya nilai dan ulasannya yang diubah.
     */
    public function update(Request $request, Rating $rating)
    {
        abort_unless($rating->user_id === auth()->id(), 403);

        $validated = $request->validate(Rating::updateValidationRules());

        $rating->update([
            'rating' => (int) $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return back()->with('success', 'Rating Anda berhasil diperbarui.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index()
    {
        $products = Product::with('variants')
            ->orderBy('name')
            ->get();

        return view('admin.stocks.index', compact('products'));
    }

    public function update(Request $request, ProductVariant $variant)
    {
        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $variant->update(['stock' => $validated['stock']]);

        return back()->with('success', 'Stok ' . $variant->product->name . ' (' . $variant->size . ') diperbarui menjadi ' . $validated['stock'] . '.');
    }
}

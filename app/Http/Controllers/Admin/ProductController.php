<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public function index(Request $request)
    {
        $q = $request->query('q');

        $products = Product::with('category', 'variants')
            ->when($q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->get();

        return view('admin.products.index', compact('products', 'q'));
    }

    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(),
            'sizes' => self::SIZES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'school_level' => ['required', 'in:SD,SMP,SMA,Umum'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ] + $this->stockRules($request));

        DB::transaction(function () use ($request, $validated) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'slug' => '',
                'description' => $validated['description'],
                'price' => $validated['price'],
                'school_level' => $validated['school_level'],
                'is_active' => $request->boolean('is_active', true),
                'image' => $this->storeImage($request),
            ]);

            foreach (self::SIZES as $size) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'size' => $size,
                    'stock' => (int) $request->input('stock_' . $size, 0),
                    'is_active' => true,
                ]);
            }
        });

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $product->load('variants');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'sizes' => self::SIZES,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku,' . $product->id],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'school_level' => ['required', 'in:SD,SMP,SMA,Umum'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:2048'],
        ] + $this->stockRules($request));

        DB::transaction(function () use ($request, $validated, $product) {
            $oldImage = $product->image;
            $newImage = $this->storeImage($request);

            $product->update([
                'category_id' => $validated['category_id'],
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price' => $validated['price'],
                'school_level' => $validated['school_level'],
                'is_active' => $request->boolean('is_active', true),
                'image' => $newImage ?? $oldImage,
            ]);

            if ($newImage && $oldImage && !str_starts_with($oldImage, 'http')) {
                Storage::disk('public')->delete($oldImage);
            }

            foreach (self::SIZES as $size) {
                $variant = ProductVariant::firstOrNew([
                    'product_id' => $product->id,
                    'size' => $size,
                ]);
                $variant->stock = (int) $request->input('stock_' . $size, $variant->stock ?? 0);
                $variant->is_active = true;
                $variant->save();
            }
        });

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.produk.index')->with('success', 'Produk dihapus.');
    }

    protected function stockRules(Request $request): array
    {
        $rules = [];
        foreach (self::SIZES as $size) {
            $rules['stock_' . $size] = ['nullable', 'integer', 'min:0'];
        }

        return $rules;
    }

    protected function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image') || !$request->file('image')->isValid()) {
            return null;
        }

        return $request->file('image')->store('products', 'public');
    }
}

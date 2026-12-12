<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');

        $products = Product::with('category', 'brand', 'variants')
            ->when($q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'q'));
    }

    public function create()
    {
        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'sizes' => ProductVariant::SIZES,
            'colors' => ProductVariant::COLORS,
        ]);
    }

    public function store(Request $request)
    {
        if ($request->filled('new_brand_name')) {
            $brand = Brand::firstOrCreate(['name' => $request->new_brand_name], ['is_active' => true]);
            $request->merge(['brand_id' => $brand->id]);
        }

        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $validated) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'],
                'sku' => $validated['sku'],
                'name' => $validated['name'],
                'slug' => '',
                'description' => $validated['description'],
                'price' => $validated['price'],
                'school_level' => $validated['school_level'],
                'is_active' => $request->boolean('is_active', true),
                'image' => $this->storeImage($request),
            ]);

            $this->syncVariants($product, $request, $validated['colors']);
        });

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $product->load('variants');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'sizes' => ProductVariant::SIZES,
            'colors' => ProductVariant::COLORS,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        if ($request->filled('new_brand_name')) {
            $brand = Brand::firstOrCreate(['name' => $request->new_brand_name], ['is_active' => true]);
            $request->merge(['brand_id' => $brand->id]);
        }

        $validated = $this->validateProduct($request, $product);

        DB::transaction(function () use ($request, $validated, $product) {
            $oldImage = $product->image;
            $newImage = $this->storeImage($request);

            $product->update([
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'],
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

            $this->syncVariants($product, $request, $validated['colors']);
        });

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.produk.index')->with('success', 'Produk dihapus.');
    }

    protected function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'school_level' => ['required', 'in:SD,SMP,SMA,Umum'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'colors' => ['required', 'array', 'min:1'],
            'colors.*' => [Rule::in(ProductVariant::COLORS)],
            'stock' => ['nullable', 'array'],
            'stock.*' => ['array'],
            'stock.*.*' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * Simpan stok setiap kombinasi warna × ukuran untuk warna yang dijual saja.
     * Warna yang tidak dicentang tidak dibuatkan baris baru; baris lamanya
     * dinonaktifkan (soft delete) agar riwayat pesanan tetap utuh.
     *
     * @param  array<int, string>  $selectedColors
     */
    protected function syncVariants(Product $product, Request $request, array $selectedColors): void
    {
        foreach (ProductVariant::COLORS as $color) {
            if (!in_array($color, $selectedColors, true)) {
                ProductVariant::where('product_id', $product->id)
                    ->where('color', $color)
                    ->get()
                    ->each(function (ProductVariant $variant) {
                        $variant->stock = 0;
                        $variant->is_active = false;
                        $variant->save();
                        $variant->delete();
                    });

                continue;
            }

            foreach (ProductVariant::SIZES as $size) {
                $variant = ProductVariant::withTrashed()->firstOrNew([
                    'product_id' => $product->id,
                    'color' => $color,
                    'size' => $size,
                ]);

                $variant->stock = (int) $request->input("stock.{$color}.{$size}", 0);
                $variant->is_active = true;

                if ($variant->trashed()) {
                    $variant->restore();
                }

                $variant->save();
            }
        }
    }

    protected function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image') || !$request->file('image')->isValid()) {
            return null;
        }

        return $request->file('image')->store('products', 'public');
    }
}

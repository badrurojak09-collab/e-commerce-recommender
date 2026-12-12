@extends('layouts.admin')

@section('title', 'Kelola Stok')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Persediaan</span>
            <h1>Kelola Stok</h1>
            <p class="muted">Perbarui stok setiap kombinasi warna dan ukuran (S, M, L, XL, XXL) langsung dari sini.</p>
        </div>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Produk</th>
                <th>Warna</th>
                <th>Ukuran</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            @foreach($products as $product)
                @foreach($product->variants->where('is_active', true) as $variant)
                    <tr>
                        <td>
                            <div class="cell-product">
                                <x-uniform-art :product="$product" compact />
                                <span>{{ $product->name }}</span>
                            </div>
                        </td>
                        <td class="nowrap">
                            @if($variant->color && $variant->color !== 'Standar')
                                <span class="color-dot" style="background: {{ \App\Models\ProductVariant::colorHex($variant->color) }}"></span>
                                {{ $variant->color }}
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td class="nowrap"><span class="stock-pill {{ $variant->stock > 0 ? '' : 'out' }}">{{ $variant->size }}</span></td>
                        <td class="nowrap">{{ $variant->stock }} pcs</td>
                        <td>
                            <form method="post" action="{{ route('admin.stok.update', $variant) }}" class="inline-form row-form">
                                @csrf
                                @method('PATCH')
                                <input class="input input-qty" type="number" name="stock" min="0" value="{{ $variant->stock }}">
                                <button class="btn btn-sm" type="submit">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>

        <div class="table-foot">{{ $products->links() }}</div>
    </div>
@endsection

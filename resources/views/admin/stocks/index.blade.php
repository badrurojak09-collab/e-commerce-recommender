@extends('layouts.admin')

@section('title', 'Kelola Stok')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kelola Stok</h1>
            <p class="muted">Perbarui stok setiap ukuran (S, M, L, XL, XXL) langsung dari sini.</p>
        </div>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Produk</th>
                <th>Ukuran</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            @foreach($products as $product)
                @foreach($product->variants->sortBy('size') as $variant)
                    <tr>
                        @if($loop->parent->first)
                            <td rowspan="{{ $product->variants->count() }}">
                                <div class="cell-product">
                                    <img src="{{ $product->imageUrl() ?: asset('images/placeholder.svg') }}" alt="">
                                    <span>{{ $product->name }}</span>
                                </div>
                            </td>
                        @endif
                        <td><span class="stock-pill {{ $variant->stock > 0 ? '' : 'out' }}">{{ $variant->size }}</span></td>
                        <td>{{ $variant->stock }} pcs</td>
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
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Kelola Produk')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Katalog</span>
            <h1>Kelola Produk</h1>
            <p class="muted">{{ $products->total() }} produk terdaftar</p>
        </div>
        <div class="page-actions">
            <form method="get" class="inline-form">
                <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Cari nama / SKU...">
                <button class="btn btn-sm" type="submit">Cari</button>
            </form>
            <a class="btn btn-primary" href="{{ route('admin.produk.create') }}">+ Tambah Produk</a>
        </div>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Produk</th>
                <th>SKU</th>
                <th>Kategori</th>
                <th>Tingkat</th>
                <th>Harga</th>
                <th>Stok S–XXL</th>
                <th>Status</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td>
                        <div class="cell-product">
                            <x-uniform-art :product="$product" compact />
                            <span>{{ $product->name }}</span>
                        </div>
                    </td>
                    <td class="nowrap">{{ $product->sku }}</td>
                    <td>{{ $product->category->name ?? '-' }}</td>
                    <td class="nowrap">{{ $product->school_level }}</td>
                    <td class="nowrap">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                    <td>
                        @foreach($product->variants->where('is_active', true)->sortBy('size') as $variant)
                            <span class="stock-pill {{ $variant->stock > 0 ? '' : 'out' }}">{{ $variant->color !== 'Standar' ? $variant->color . ' ' : '' }}{{ $variant->size }}:{{ $variant->stock }}</span>
                        @endforeach
                    </td>
                    <td>
                        <span class="badge {{ $product->is_active ? 'badge-completed' : 'badge-cancelled' }}">
                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="cell-actions">
                        <a class="btn btn-sm" href="{{ route('admin.produk.edit', $product) }}">Edit</a>
                        <form method="post" action="{{ route('admin.produk.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-link danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="table-foot">{{ $products->links() }}</div>
    </div>
@endsection

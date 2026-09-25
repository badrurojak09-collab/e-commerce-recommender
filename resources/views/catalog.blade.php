@extends('layouts.app')

@section('title', 'Katalog Produk — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Katalog Produk</h1>
                <p class="muted">{{ $products->count() }} produk ditemukan</p>
            </div>
        </div>

        <form class="filter-bar" method="get" action="{{ route('products.index') }}">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari produk..." class="input">

            <select name="level" class="input">
                <option value="">Semua Tingkat</option>
                @foreach($levels as $level)
                    <option value="{{ $level }}" @selected($filters['level'] === $level)>{{ $level }}</option>
                @endforeach
            </select>

            <select name="kategori" class="input">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected($filters['kategori'] === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>

            <select name="ukuran" class="input">
                <option value="">Semua Ukuran</option>
                @foreach($sizes as $size)
                    <option value="{{ $size }}" @selected($filters['ukuran'] === $size)>Ukuran {{ $size }}</option>
                @endforeach
            </select>

            <button class="btn btn-primary" type="submit">Terapkan Filter</button>
            <a class="btn btn-ghost" href="{{ route('products.index') }}">Reset</a>
        </form>

        @if($products->isEmpty())
            <div class="empty-state">
                <p>Tidak ada produk yang cocok dengan filter Anda.</p>
                <a class="btn" href="{{ route('products.index') }}">Lihat semua produk</a>
            </div>
        @else
            <div class="grid grid-4">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    </div>
@endsection

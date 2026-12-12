@extends('layouts.app')

@section('title', 'Koleksi Seragam — Toko Sinar Jaya')

@php
    $baseFilters = array_filter([
        'q' => $filters['q'],
        'kategori' => $filters['kategori'],
        'merk' => $filters['merk'],
        'ukuran' => $filters['ukuran'],
        'warna' => $filters['warna'],
    ]);
@endphp

@section('content')
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> / Koleksi
        </nav>

        <div class="page-head">
            <div>
                <span class="eyebrow">Koleksi toko</span>
                <h1>Semua untuk <em style="font-style: italic; color: var(--green);">hari sekolah.</em></h1>
                <p class="section-sub">Seragam harian, pramuka, olahraga, dan atribut dari berbagai merk — saring sesuai tingkat sekolah, merk, warna, dan ukuran.</p>
            </div>
            <div class="section-aside">{{ $products->total() }} produk</div>
        </div>

        <div class="collection-tabs">
            <a class="tab {{ !$filters['level'] ? 'is-active' : '' }}" href="{{ route('products.index', $baseFilters) }}">
                Semua koleksi
            </a>
            @foreach($levels as $level)
                <a class="tab {{ $filters['level'] === $level ? 'is-active' : '' }}"
                   href="{{ route('products.index', $baseFilters + ['level' => $level]) }}">
                    Seragam {{ $level }}
                </a>
            @endforeach
        </div>

        <form class="filter-bar" method="get" action="{{ route('products.index') }}">
            @if($filters['level'])
                <input type="hidden" name="level" value="{{ $filters['level'] }}">
            @endif

            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari seragam, mis. kemeja putih" class="input" aria-label="Cari produk">

            <select name="kategori" class="input" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected($filters['kategori'] === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>

            <select name="merk" class="input" aria-label="Merk">
                <option value="">Semua merk</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->slug }}" @selected($filters['merk'] === $brand->slug)>Merk {{ $brand->name }}</option>
                @endforeach
            </select>

            <select name="warna" class="input" aria-label="Warna">
                <option value="">Semua warna</option>
                @foreach($colors as $color)
                    <option value="{{ $color }}" @selected($filters['warna'] === $color)>Warna {{ $color }}</option>
                @endforeach
            </select>

            <select name="ukuran" class="input" aria-label="Ukuran">
                <option value="">Semua ukuran</option>
                @foreach($sizes as $size)
                    <option value="{{ $size }}" @selected($filters['ukuran'] === $size)>Ukuran {{ $size }}</option>
                @endforeach
            </select>

            <button class="btn btn-primary btn-sm" type="submit">Terapkan</button>
            <a class="btn btn-ghost btn-sm" href="{{ route('products.index') }}">Reset</a>
        </form>

        @if($keyword !== '')
            <div class="note-bar">
                <span class="note-bar-text">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
                    Hasil untuk <strong>&ldquo;{{ $keyword }}&rdquo;</strong> diurutkan berdasarkan relevansi kata kunci, popularitas, dan kedekatan atribut.
                </span>
                <span class="note-badge">{{ $products->total() }} produk cocok</span>
            </div>
        @endif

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

            <div class="mt-2">{{ $products->links() }}</div>
        @endif

        @if($related->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Melengkapi pencarian</span>
                        <h2 class="section-title">Masih terkait <em>&ldquo;{{ $keyword }}&rdquo;.</em></h2>
                        <p class="section-sub">Produk lain dengan jenis, kegunaan, atau kategori yang berhubungan dengan kata kunci Anda.</p>
                    </div>
                </div>

                <div class="grid grid-4">
                    @foreach($related as $item)
                        @include('partials.product-card', ['product' => $item['product'], 'extra' => $item])
                    @endforeach
                </div>
            </section>
        @endif

    </div>
@endsection

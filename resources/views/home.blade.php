@extends('layouts.app')

@section('title', 'Toko Sinar Jaya — Seragam Sekolah')

@section('content')
    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-copy">
                <span class="eyebrow">Seragam Sekolah Lengkap</span>
                <h1>Belanja seragam jadi lebih mudah, dengan rekomendasi yang tepat untuk Anda</h1>
                <p class="lead">
                    Kemeja, celana, rok, dasi, topi, dan perlengkapan sekolah SD, SMP, hingga SMA —
                    lengkap dengan ukuran dan stok yang selalu terpantau.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="{{ route('products.index') }}">Lihat Katalog</a>
                    <a class="btn btn-ghost" href="{{ auth() ? route('recommendations.index') : route('register') }}">
                        {{ auth() ? 'Rekomendasi Untukmu' : 'Daftar & Dapatkan Rekomendasi' }}
                    </a>
                </div>
            </div>
            <div class="hero-stats">
                <div class="stat-card"><strong>{{ $categories->count() }}</strong><span>Kategori</span></div>
                <div class="stat-card"><strong>5</strong><span>Ukuran (S–XXL)</span></div>
                <div class="stat-card"><strong>Top 5</strong><span>Rekomendasi personal</span></div>
            </div>
        </div>
    </section>

    <div class="container">
        <section class="section">
            <div class="section-head"><h2>Belanja per Kategori</h2></div>
            <div class="chip-row">
                @foreach($categories as $category)
                    <a class="chip chip-link" href="{{ route('products.index', ['kategori' => $category->slug]) }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>

        @include('partials.recommendation-grid', [
            'label' => $recommendationLabel,
            'items' => $recommendations,
            'subtitle' => 'Sistem menampilkan 5 produk teratas: Item-Based Collaborative Filtering bagi pengguna dengan riwayat, best seller bulan berjalan untuk pengguna baru.',
        ])

        <section class="section">
            <div class="section-head">
                <h2>Produk Terbaru</h2>
                <a href="{{ route('products.index') }}" class="btn btn-sm">Semua produk</a>
            </div>
            <div class="grid grid-4">
                @foreach($newest as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    </div>
@endsection

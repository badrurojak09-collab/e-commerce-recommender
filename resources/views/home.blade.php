@extends('layouts.app')

@section('title', 'Toko Sinar Jaya — Seragam Sekolah')

@php
    $heroProduct = $newest->first();
    $ctaProduct = $newest->slice(1, 1)->first() ?? $heroProduct;
@endphp

@section('content')
    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-copy">
                <span class="eyebrow">Tahun ajaran baru, persiapan lebih tenang</span>
                <h1>
                    Seragam yang pas,
                    <em>semangat pun lepas.</em>
                </h1>
                <p class="lead">
                    Temukan seragam sekolah dan perlengkapannya dengan mudah. Pilihan yang relevan
                    untuk kebutuhan si kecil, dari hari pertama hingga seterusnya.
                </p>

                <div class="hero-actions">
                    <a class="btn btn-primary" href="{{ route('products.index') }}">Jelajahi koleksi</a>
                </div>

                <div class="hero-proof">
                    <div class="avatar-stack">
                        <span class="avatar">RS</span>
                        <span class="avatar">AD</span>
                        <span class="avatar">DP</span>
                    </div>
                    <div class="proof-text">
                        <strong>Dipercaya keluarga Serang</strong>
                        <span>Belanja seragam jauh lebih praktis</span>
                    </div>
                    <div class="hero-rating">
                        <span class="stars">&#9733;</span>
                        <strong>4,9</strong>
                        <span>(ulasan konsumen)</span>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="cover-frame">
                    <x-uniform-art :product="$heroProduct" />
                </div>

                <div class="float-card float-card--left">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m12 3 1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8Z"/></svg>
                    <div>
                        <strong>Siap masuk sekolah</strong>
                        <span>Stok dan ukuran terpantau</span>
                    </div>
                </div>

                <div class="float-card float-card--right">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 11a8 8 0 1 0-8 8"/><path d="M20 5v6h-6"/></svg>
                    <div>
                        <strong>Pilihan yang pas</strong>
                        <span>Disesuaikan dengan kebutuhanmu</span>
                    </div>
                </div>

                <div class="hero-index">
                    01 / 04 <span></span> Etalase kebutuhan sekolah
                </div>
            </div>
        </div>
    </section>

    <section class="trust-bar">
        <div class="container trust-inner">
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h12l-1 9H7Z"/><circle cx="8.5" cy="19" r="1.3"/><circle cx="15" cy="19" r="1.3"/><path d="M17 8h2.5l1 3"/></svg>
                </span>
                <div>
                    <strong>Siap bantu pilih ukuran</strong>
                    <span>Temukan kebutuhan seragam dengan mudah</span>
                </div>
            </div>

            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3 4.5 6v6c0 4.2 3.1 7.4 7.5 9 4.4-1.6 7.5-4.8 7.5-9V6Z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>
                </span>
                <div>
                    <strong>Belanja lebih terarah</strong>
                    <span>Katalog sesuai tingkat sekolah</span>
                </div>
            </div>

            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.5 11 15l4.5-5"/></svg>
                </span>
                <div>
                    <strong>Lengkap dalam satu tempat</strong>
                    <span>Seragam harian, olahraga, atribut</span>
                </div>
            </div>

            <div class="trust-cta">
                <small>Toko perlengkapan sekolah</small>
                <strong>pilihan keluarga Serang.</strong>
            </div>
        </div>
    </section>

    <div class="container">
        <section class="section">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Temukan yang dibutuhkan</span>
                    <h2 class="section-title">Semua untuk <em>hari sekolah.</em></h2>
                    <p class="section-sub">Pilih tingkat sekolahnya, lalu sesuaikan ukuran pada halaman produk.</p>
                </div>
                <div class="section-aside">
                    {{ $newest->count() }} produk terbaru
                </div>
            </div>

            <div class="collection-tabs">
                <a class="tab is-active" href="{{ route('products.index') }}">Semua koleksi</a>
                @foreach($levels ?? ['SD', 'SMP', 'SMA'] as $level)
                    <a class="tab" href="{{ route('products.index', ['level' => $level]) }}">Seragam {{ $level }}</a>
                @endforeach
            </div>

            <div class="chip-row mb-1">
                @foreach($categories as $category)
                    <a class="chip chip-link" href="{{ route('products.index', ['kategori' => $category->slug]) }}">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>

            <div class="grid grid-4 mt-2">
                @foreach($newest as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>

        <section class="cta-banner">
            <div class="cta-copy">
                <span class="eyebrow">Awal tahun ajaran</span>
                <h2>
                    Persiapan kecil hari ini,
                    <em>kenangan besar nanti.</em>
                </h2>
                <p>
                    Lengkapi kebutuhan sekolah satu per satu. Mulai dari seragam utama sampai
                    atribut yang sering terlupa.
                </p>
                <a class="btn" href="{{ route('products.index') }}">
                    Lihat perlengkapannya
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" width="14" height="14" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </a>
            </div>
            <div class="cta-media">
                <x-uniform-art :product="$ctaProduct" />
            </div>
        </section>
    </div>
@endsection

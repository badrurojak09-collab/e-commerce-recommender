@extends('layouts.app')

@section('title', 'Rekomendasi — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <div>
                <span class="eyebrow">Personal · Item-Based CF</span>
                <h1>Rekomendasi <em>untukmu</em></h1>
                <p class="lead">
                    @if($isColdStart)
                        Rekomendasi personal muncul setelah ada interaksi: produk yang Anda cari,
                        klik, beli, atau nilai. Mulai dari katalog atau pencarian dulu.
                    @else
                        Lima produk dengan prediksi rating tertinggi, dihitung dari kemiripan produk
                        yang pernah Anda nilai dan beli.
                    @endif
                </p>
            </div>
            @if($model && !$isColdStart)
                <div class="page-actions">
                    <span class="chip chip-predicted">Model {{ $model->version }} · {{ $model->algorithm }}</span>
                </div>
            @endif
        </div>

        <div class="note-bar">
            <span class="note-bar-text">
                @if($isColdStart)
                    Belum ada interaksi tercatat — cari atau beli produk dulu agar sistem mengenal kebutuhan Anda.
                @else
                    Rekomendasi personal dari Adjusted Cosine Similarity + Weighted Sum, diproses recommendation engine.
                @endif
            </span>
            <span class="note-badge">{{ $isColdStart ? 'Menunggu interaksi' : 'Collaborative filtering' }}</span>
        </div>

        <div class="grid grid-5">
            @forelse($items as $item)
                @include('partials.product-card', ['product' => $item['product'], 'extra' => $item])
            @empty
                <div class="empty-state">
                    @if($isColdStart)
                        <p>Belum ada rekomendasi personal. Mulai dari pencarian atau katalog, lalu klik produk yang Anda butuhkan.</p>
                        <a class="btn btn-primary" href="{{ route('products.index') }}">Jelajahi koleksi</a>
                    @else
                        <p>Belum ada rekomendasi tersedia.</p>
                    @endif
                </div>
            @endforelse
        </div>

        <section class="section">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Metode</span>
                    <h2 class="section-title">Bagaimana sistem <em>bekerja</em></h2>
                    <p class="section-sub">Empat langkah dari rating konsumen sampai daftar produk yang Anda lihat di atas.</p>
                </div>
                <span class="section-aside">Item-Based Collaborative Filtering</span>
            </div>

            <div class="grid grid-2">
                <div class="card callout">
                    <h3>Alur perhitungan</h3>
                    <ol class="plain-list small-list">
                        <li>Rating 1–5 dari pesanan <em>Selesai</em> membentuk user–item matrix.</li>
                        <li>Adjusted Cosine Similarity menghitung kemiripan antar produk (offline similarity matrix).</li>
                        <li>Weighted Sum memprediksi rating Anda untuk produk yang belum Anda beli.</li>
                        <li>5 produk dengan prediksi tertinggi ditampilkan sebagai Top-5 rekomendasi.</li>
                    </ol>
                </div>

                <div class="card">
                    <h3>Agar rekomendasi makin akurat</h3>
                    <ul class="plain-list small-list">
                        <li>Selesaikan pesanan, lalu beri rating pada setiap produk yang diterima.</li>
                        <li>Rating konsisten membantu similarity antar produk lebih stabil.</li>
                        <li>Model diperbarui lewat retraining di panel admin setelah cukup rating masuk.</li>
                    </ul>
                    <a class="link-arrow mt-2" href="{{ route('products.index') }}">Jelajahi katalog</a>
                </div>
            </div>
        </section>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Rekomendasi — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Rekomendasi Untukmu</h1>
                <p class="muted">
                    @if($isColdStart)
                        Anda belum memiliki riwayat rating atau pembelian selesai, sehingga sistem menampilkan
                        <strong>best seller bulan berjalan</strong> (strategi cold start).
                    @else
                        Rekomendasi personal dihasilkan oleh <strong>Item-Based Collaborative Filtering</strong>
                        (Adjusted Cosine Similarity + Weighted Sum) dan diproses oleh recommendation engine.
                    @endif
                </p>
            </div>
            @if($model && !$isColdStart)
                <span class="chip">Model {{ $model->version }} · {{ $model->algorithm }}</span>
            @endif
        </div>

        <div class="grid grid-5">
            @forelse($items as $item)
                @include('partials.product-card', ['product' => $item['product'], 'extra' => $item])
            @empty
                <div class="empty-state"><p>Belum ada rekomendasi tersedia.</p></div>
            @endforelse
        </div>

        <section class="section">
            <div class="card callout">
                <h3>Bagaimana sistem bekerja?</h3>
                <ol class="plain-list">
                    <li>Rating 1–5 dari pesanan <em>Selesai</em> membentuk user–item matrix.</li>
                    <li>Adjusted Cosine Similarity menghitung kemiripan antar produk (offline similarity matrix).</li>
                    <li>Weighted Sum memprediksi rating Anda untuk produk yang belum Anda beli.</li>
                    <li>5 produk dengan prediksi tertinggi ditampilkan sebagai Top-5 rekomendasi.</li>
                </ol>
            </div>
        </section>
    </div>
@endsection

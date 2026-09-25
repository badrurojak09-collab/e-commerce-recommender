@extends('layouts.app')

@section('title', $product->name . ' — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> /
            <a href="{{ route('products.index') }}">Katalog</a> /
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-detail">
            <div class="product-media">
                <img src="{{ $product->imageUrl() ?: asset('images/placeholder.svg') }}" alt="{{ $product->name }}">
            </div>

            <div class="product-info">
                <span class="muted small">{{ $product->category->name ?? 'Tanpa kategori' }} · Tingkat {{ $product->school_level }}</span>
                <h1>{{ $product->name }}</h1>

                <div class="rating-line">
                    @php($avg = $product->averageRating())
                    @if($avg !== null)
                        <span class="stars">{{ number_format($avg, 1) }} ★</span>
                        <span class="muted">({{ $product->ratings()->count() }} ulasan)</span>
                    @else
                        <span class="muted">Belum ada rating</span>
                    @endif
                </div>

                <div class="price-lg">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
                <p class="muted small">SKU: {{ $product->sku }}</p>

                <p class="product-desc">{{ $product->description }}</p>

                @auth
                    <form class="add-form" method="post" action="{{ route('cart.add') }}">
                        @csrf
                        <div class="size-picker">
                            <label class="field-label">Pilih Ukuran</label>
                            <div class="size-options">
                                @foreach($product->variants as $variant)
                                    <label class="size-option {{ $variant->isAvailable() ? '' : 'disabled' }}">
                                        <input type="radio" name="variant_id" value="{{ $variant->id }}"
                                               {{ $variant->isAvailable() ? '' : 'disabled' }}
                                               {{ $loop->first && $variant->isAvailable() ? 'checked' : '' }}>
                                        <span>{{ $variant->size }}</span>
                                        <small>{{ $variant->stock > 0 ? $variant->stock . ' pcs' : 'Habis' }}</small>
                                    </label>
                                @endforeach
                            </div>
                            @error('variant_id')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="qty-row">
                            <label class="field-label" for="qty">Jumlah</label>
                            <input class="input input-qty" type="number" id="qty" name="qty" value="1" min="1" max="99">
                            <button class="btn btn-primary" type="submit">Tambah ke Keranjang</button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-info">
                        <a href="{{ route('login') }}">Masuk</a> untuk memilih ukuran dan menambahkan ke keranjang.
                    </div>
                @endauth
            </div>
        </div>

        <section class="section">
            <div class="section-head"><h2>Ulasan Pembeli</h2></div>
            @if($product->ratings->isEmpty())
                <p class="muted">Belum ada ulasan untuk produk ini.</p>
            @else
                <div class="review-list">
                    @foreach($product->ratings as $rating)
                        <div class="review-item">
                            <div class="review-head">
                                <strong>{{ $rating->user->name ?? 'Pengguna' }}</strong>
                                <span class="stars">{{ $rating->rating }} ★</span>
                                <span class="muted small">{{ $rating->created_at->format('d M Y') }}</span>
                            </div>
                            @if($rating->review)<p>{{ $rating->review }}</p>@endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @include('partials.recommendation-grid', [
            'label' => $recommendationLabel,
            'items' => $recommendations,
            'subtitle' => 'Top 5 rekomendasi berdasarkan Item-Based Collaborative Filtering (atau best seller bila Anda pengguna baru).',
        ])
    </div>
@endsection

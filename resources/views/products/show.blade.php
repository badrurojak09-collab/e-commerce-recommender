@extends('layouts.app')

@section('title', $product->name . ' — Toko Sinar Jaya')

@php
    $variants = $product->variants
        ->where('is_active', true)
        ->filter(fn ($variant) => $variant->color && $variant->color !== 'Standar');
    // Judul yang sudah menyebut warna mengunci pilihan warna produk tersebut,
    // sehingga pelanggan tidak ditawari warna yang bertentangan dengan judul.
    $titleColor = $product->titleColor();
    if ($titleColor !== null) {
        $variants = $variants->where('color', $titleColor);
    }
    $colorGroups = $variants->groupBy('color');
    // Warna default harus yang ada stoknya, supaya picker tidak terbuka tanpa
    // ukuran terpilih ketika warna pertama sudah habis.
    $firstColor = $colorGroups
        ->filter(fn ($group) => $group->contains(fn ($variant) => $variant->isAvailable()))
        ->keys()
        ->first() ?? $colorGroups->keys()->first();
    $defaultVariant = $variants->first(fn ($variant) => $variant->color === $firstColor && $variant->isAvailable());
    $totalStock = (int) $variants->sum('stock');
    $hasStock = $variants->contains(fn ($variant) => $variant->isAvailable());
@endphp

@section('content')
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> /
            <a href="{{ route('products.index') }}">Katalog</a> /
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-detail">
            <div class="product-media">
                <x-uniform-art :product="$product" />
            </div>

            <div class="product-info">
                <div class="product-brand-row">
                    @if($product->brand)
                        <a class="brand-pill" href="{{ route('products.index', ['merk' => $product->brand->slug]) }}">
                            Merk {{ $product->brand->name }}
                        </a>
                    @endif
                    <span class="muted small">{{ $product->category->name ?? 'Tanpa kategori' }} · Tingkat {{ $product->school_level }}</span>
                </div>

                @if(isset($brandAlternatives) && $brandAlternatives->isNotEmpty())
                    <div class="mt-1">
                        <span class="muted small">Pilihan merek lain untuk produk ini:</span>
                        <div class="chip-row mt-1">
                            @foreach($brandAlternatives as $alternative)
                                <a class="chip chip-link" href="{{ route('products.show', $alternative->slug) }}">
                                    {{ $alternative->brand->name ?? 'Tanpa merk' }} · Rp {{ number_format((float) $alternative->price, 0, ',', '.') }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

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
                <p class="muted small">SKU: {{ $product->sku }} · Stok total {{ $totalStock }} pcs</p>

                <p class="product-desc">{{ $product->description }}</p>

                @auth
                    @if($variants->isEmpty())
                        <div class="alert alert-info">Varian warna dan ukuran belum tersedia untuk produk ini.</div>
                    @else
                        <form class="add-form" method="post" action="{{ route('cart.add') }}" data-variant-picker>
                            @csrf

                            <div class="picker-block">
                                <label class="field-label">
                                    Pilih Warna:
                                    <span class="picker-value" data-color-name>{{ $firstColor }}</span>
                                </label>
                                @if($titleColor !== null && $colorGroups->count() === 1)
                                    <p class="muted small">Warna mengikuti nama produk. Ubah nama produk di admin bila ingin menjual warna lain.</p>
                                @endif

                                <div class="color-options">
                                    @foreach($colorGroups as $color => $group)
                                        @php($colorStock = (int) $group->sum('stock'))
                                        <label class="color-option {{ $colorStock > 0 ? '' : 'is-out' }}">
                                            <input type="radio" name="color_choice" value="{{ $color }}" data-color="{{ $color }}"
                                                   {{ $colorStock > 0 ? '' : 'disabled' }}
                                                   @checked($color === $firstColor && $defaultVariant)>
                                            <span class="color-swatch" style="background: {{ \App\Models\ProductVariant::colorHex($color) }}"></span>
                                            <span class="color-name">{{ $color }}</span>
                                            <small>{{ $colorStock > 0 ? $colorStock . ' pcs' : 'Habis' }}</small>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="picker-block">
                                <label class="field-label">Pilih Ukuran</label>
                                <div class="size-options" data-size-options>
                                    @foreach($variants as $variant)
                                        <label @class([
                                                   'size-option',
                                                   'disabled' => ! $variant->isAvailable(),
                                                   'is-hidden' => $variant->color !== $firstColor,
                                               ])
                                               data-variant-color="{{ $variant->color }}">
                                            <input type="radio" name="variant_id" value="{{ $variant->id }}"
                                                   data-color="{{ $variant->color }}"
                                                   data-stock="{{ $variant->stock }}"
                                                   {{ $variant->isAvailable() ? '' : 'disabled' }}
                                                   @checked($defaultVariant && $defaultVariant->id === $variant->id)>
                                            <span>{{ $variant->size }}</span>
                                            <small>{{ $variant->stock > 0 ? $variant->stock . ' pcs' : 'Habis' }}</small>
                                        </label>
                                    @endforeach
                                </div>
                                @error('variant_id')<p class="field-error">{{ $message }}</p>@enderror
                            </div>

                            <div class="qty-row">
                                <label class="field-label" for="qty">Jumlah</label>
                                <input class="input input-qty" type="number" id="qty" name="qty" value="1" min="1" max="99"
                                       data-qty-input>
                                <button class="btn" type="submit" @disabled(!$hasStock) data-add-submit>
                                    Tambah ke Keranjang
                                </button>
                                <button class="btn btn-primary" type="submit" formaction="{{ route('buy.now') }}" @disabled(!$hasStock) data-buy-now>
                                    Beli Sekarang
                                </button>
                            </div>
                            <p class="field-error {{ $hasStock ? 'is-hidden' : '' }}" data-stock-note>
                                Stok produk ini sedang habis. Silakan pilih produk lain.
                            </p>
                        </form>
                    @endif
                @else
                    <div class="alert alert-info">
                        <a href="{{ route('login') }}">Login</a> untuk memilih warna, ukuran, dan menambahkan ke keranjang.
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
            'subtitle' => $recommendationSubtitle,
        ])
    </div>
@endsection

@php
    $avg = $product->averageRating();
    $predicted = $extra['predicted_rating'] ?? null;
    $source = $extra['source'] ?? null;
    $sold = $extra['total_sold'] ?? null;
    $variants = $product->relationLoaded('variants')
        ? $product->variants->where('is_active', true)
        : $product->variants()->where('is_active', true)->get();
    $stock = (int) $variants->sum('stock');
    $colors = $product->colors();
@endphp
<article class="card product-card">
    <a class="thumb" href="{{ route('products.show', $product->slug) }}">
        <x-uniform-art :product="$product" />

        @if($source === 'cf' && $predicted !== null)
            <span class="card-flag">Prediksi {{ number_format($predicted, 1) }} &#9733;</span>
        @elseif($source === 'hybrid' && $predicted !== null)
            <span class="card-flag">Hybrid &middot; {{ number_format($predicted, 1) }} &#9733;</span>
        @elseif($source === 'hybrid')
            <span class="card-flag">Mirip pilihanmu</span>
        @elseif($source === 'keyword')
            <span class="card-flag">Sesuai pencarian</span>
        @elseif($source === 'best_seller' && $sold !== null)
            <span class="card-flag">Terjual {{ $sold }} bulan ini</span>
        @elseif($source === 'cart')
            <span class="card-flag">Pelengkap keranjang</span>
        @elseif($source === 'best_rated')
            <span class="card-flag">Rating tertinggi</span>
        @endif

        <span class="level-tag level-{{ strtolower($product->school_level) }}">{{ $product->school_level }}</span>
    </a>

    <div class="card-body">
        <div class="card-brand-row">
            <span class="card-kicker">{{ $product->category->name ?? 'Tanpa kategori' }}</span>
            @if($product->brand)
                <span class="brand-badge">{{ $product->brand->name }}</span>
            @endif
        </div>
        <h3 class="card-title"><a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>

        @if(!empty($colors))
            <div class="color-dots" aria-label="Pilihan warna: {{ implode(', ', $colors) }}">
                @foreach(array_slice($colors, 0, 5) as $color)
                    <span class="color-dot" style="background: {{ \App\Models\ProductVariant::colorHex($color) }}" title="{{ $color }}"></span>
                @endforeach
                @if(count($colors) > 5)
                    <span class="color-more">+{{ count($colors) - 5 }}</span>
                @endif
                <span class="color-dots-label">{{ count($colors) }} warna</span>
            </div>
        @endif

        <div class="card-meta">
            <span class="price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
            <span class="rating-line">
                @if($avg !== null)
                    <span class="stars">{{ number_format($avg, 1) }} &#9733;</span>
                @else
                    <span class="muted small">Belum dinilai</span>
                @endif
            </span>
        </div>

        <div class="card-foot">
            <span class="availability {{ $stock > 0 ? '' : 'is-out' }}">
                {{ $stock > 0 ? 'Tersedia ' . $stock . ' pcs' : 'Stok habis' }}
            </span>
            @auth
                <button class="quick-add" type="button"
                        data-quick-add="{{ route('products.variants', $product->slug) }}"
                        data-quick-add-name="{{ $product->name }}"
                        aria-label="Tambah {{ $product->name }} ke keranjang"
                        title="Pilih warna & ukuran"
                        @disabled($stock < 1)>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" width="15" height="15"><path d="M4 7h16l-1.4 11.2a2 2 0 0 1-2 1.8H7.4a2 2 0 0 1-2-1.8Z"/><path d="M8.5 7V6a3.5 3.5 0 0 1 7 0v1"/></svg>
                </button>
            @else
                <a class="quick-add" href="{{ route('login') }}" aria-label="Login untuk membeli {{ $product->name }}" title="Login untuk membeli">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" width="15" height="15"><path d="M4 7h16l-1.4 11.2a2 2 0 0 1-2 1.8H7.4a2 2 0 0 1-2-1.8Z"/><path d="M8.5 7V6a3.5 3.5 0 0 1 7 0v1"/></svg>
                </a>
            @endauth
        </div>
    </div>
</article>

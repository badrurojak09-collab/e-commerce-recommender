@php
    $avg = $product->averageRating();
    $predicted = $extra['predicted_rating'] ?? null;
    $source = $extra['source'] ?? null;
    $sold = $extra['total_sold'] ?? null;
@endphp
<article class="card product-card">
    <a class="thumb" href="{{ route('products.show', $product->slug) }}">
        <img src="{{ $product->imageUrl() ?: asset('images/placeholder.svg') }}" alt="{{ $product->name }}" loading="lazy">
        <span class="level-tag level-{{ strtolower($product->school_level) }}">{{ $product->school_level }}</span>
    </a>
    <div class="card-body">
        <span class="muted small">{{ $product->category->name ?? 'Tanpa kategori' }}</span>
        <h3 class="card-title"><a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>

        <div class="rating-line">
            @if($avg !== null)
                <span class="stars">{{ number_format($avg, 1) }} ★</span>
                <span class="muted small">({{ $product->ratings()->count() }} ulasan)</span>
            @else
                <span class="muted small">Belum ada rating</span>
            @endif
        </div>

        @if($source === 'cf' && $predicted !== null)
            <span class="chip chip-predicted">Prediksi rating {{ number_format($predicted, 2) }}</span>
        @elseif($source === 'best_seller' && $sold !== null)
            <span class="chip chip-sold">Terjual {{ $sold }} bulan ini</span>
        @endif

        <div class="price-row">
            <span class="price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
            <a class="btn btn-sm" href="{{ route('products.show', $product->slug) }}">Pilih Ukuran</a>
        </div>
    </div>
</article>

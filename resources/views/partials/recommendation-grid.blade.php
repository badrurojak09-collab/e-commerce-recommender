@php
    $firstSource = $items[0]['source'] ?? null;
    $sourceLabel = match ($firstSource) {
        'cf' => 'Collaborative filtering',
        'hybrid' => 'Hybrid CF + konten (0,6/0,4)',
        'best_seller' => 'Cold start',
        'keyword' => 'Berbasis kata kunci',
        'cart' => 'Sesuai isi keranjang',
        'best_rated' => 'Rating tertinggi',
        default => 'Belum ada data',
    };
@endphp

<section class="section">
    <div class="section-head">
        <div>
            <span class="eyebrow">Dikurasi dari pola pilihan</span>
            <h2 class="section-title">Teman belanja <em>pilihanmu.</em></h2>
            @isset($subtitle)
                <p class="section-sub">{{ $subtitle }}</p>
            @endisset
        </div>

        @isset($model)
            @if($model)
                <div class="section-aside">
                    <span class="chip">Model {{ $model->version }}</span>
                    <span class="chip">MAE {{ $model->mae !== null ? number_format((float) $model->mae, 4) : '-' }}</span>
                </div>
            @endif
        @endisset
    </div>

    <div class="note-bar">
        <span class="note-bar-text">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m12 3 1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8Z"/></svg>
            {{ $label }}
        </span>
        <span class="note-badge">{{ $sourceLabel }} &middot; Top {{ count($items) }}</span>
    </div>

    <div class="grid grid-5">
        @forelse($items as $item)
            @include('partials.product-card', ['product' => $item['product'], 'extra' => $item])
        @empty
            <div class="empty-state">
                <p>Belum ada rekomendasi untuk ditampilkan.</p>
            </div>
        @endforelse
    </div>
</section>

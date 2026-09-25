<section class="section">
    <div class="section-head">
        <div>
            <h2>{{ $label }}</h2>
            @isset($subtitle)
                <p class="muted">{{ $subtitle }}</p>
            @endisset
        </div>
        @isset($model)
            @if($model)
                <span class="chip">Model {{ $model->version }} · MAE {{ $model->mae !== null ? number_format((float) $model->mae, 4) : '-' }}</span>
            @endif
        @endisset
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

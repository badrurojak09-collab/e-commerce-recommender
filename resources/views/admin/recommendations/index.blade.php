@extends('layouts.admin')

@section('title', 'Recommendation Engine')

@section('content')
    <div class="page-head">
        <div>
            <h1>Recommendation Engine</h1>
            <p class="muted">Item-Based Collaborative Filtering · Adjusted Cosine Similarity · Weighted Sum · Evaluasi MAE</p>
        </div>
        <div class="page-actions">
            <form method="post" action="{{ route('admin.rekomendasi.retrain') }}">
                @csrf
                <button class="btn btn-primary" type="submit">Retrain Model</button>
            </form>
            <a class="btn" href="{{ route('admin.rekomendasi.export') }}">Export Matrix (CSV)</a>
        </div>
    </div>

    <div class="grid grid-4 stat-grid">
        <div class="card stat"><span class="muted small">Jumlah User</span><strong>{{ $stats['users'] }}</strong><span class="muted small">{{ $stats['users_with_ratings'] }} memberi rating</span></div>
        <div class="card stat"><span class="muted small">Jumlah Produk</span><strong>{{ $stats['products'] }}</strong><span class="muted small">aktif</span></div>
        <div class="card stat"><span class="muted small">Jumlah Rating</span><strong>{{ $stats['ratings'] }}</strong></div>
        <div class="card stat"><span class="muted small">Pasangan Similarity</span><strong>{{ $stats['pairs'] }}</strong></div>
    </div>

    <div class="grid grid-2 mt-2">
        <div class="card">
            <h2>Model Status (Web ↔ Engine)</h2>

            @if($activeModel)
                <div class="summary-row"><span>Versi</span><strong>{{ $activeModel->version }}</strong></div>
                <div class="summary-row"><span>Algoritma</span><strong>{{ $activeModel->algorithm }}</strong></div>
                <div class="summary-row"><span>Metode Similarity</span><strong>{{ $activeModel->similarity_method }}</strong></div>
                <div class="summary-row"><span>Status</span><strong>{{ $activeModel->status }}</strong></div>
                <div class="summary-row"><span>Training mulai</span><strong>{{ $activeModel->training_started_at?->format('d M Y H:i') ?? '-' }}</strong></div>
                <div class="summary-row"><span>Training selesai</span><strong>{{ $activeModel->training_finished_at?->format('d M Y H:i') ?? '-' }}</strong></div>
                <div class="summary-row"><span>MAE</span><strong>{{ $activeModel->mae !== null ? number_format((float) $activeModel->mae, 6) : '-' }}</strong></div>
                <div class="summary-row"><span>Data training</span><strong>{{ $activeModel->total_users }} user · {{ $activeModel->total_products }} produk · {{ $activeModel->total_ratings }} rating</strong></div>
            @else
                <p class="muted">Belum ada model aktif di database. Klik <strong>Retrain Model</strong> untuk membangun similarity matrix pertama.</p>
            @endif

            <h3 class="mt-2">Status API Engine</h3>
            @if($engine)
                <div class="summary-row"><span>Service</span><strong>{{ $engine['service'] ?? '-' }}</strong></div>
                <div class="summary-row"><span>Versi aktif engine</span><strong>{{ $engine['version'] ?? '-' }}</strong></div>
                <div class="summary-row"><span>MAE (evaluasi)</span><strong>{{ isset($evaluation['value']) && $evaluation['value'] !== null ? number_format((float) $evaluation['value'], 6) : '-' }}</strong></div>
                <div class="summary-row"><span>Sample evaluasi</span><strong>{{ $evaluation['total_samples'] ?? '-' }}</strong></div>
            @else
                <div class="alert alert-error">Engine tidak terjangkau — pastikan FastAPI recommendation engine berjalan.</div>
            @endif
        </div>

        <div class="card">
            <h2>Riwayat Versi Model</h2>
            <table class="table">
                <thead><tr><th>Versi</th><th>Status</th><th>MAE</th><th>Selesai</th></tr></thead>
                <tbody>
                @forelse($models as $model)
                    <tr>
                        <td><strong>{{ $model->version }}</strong></td>
                        <td><span class="badge badge-{{ $model->status === 'active' ? 'completed' : ($model->status === 'failed' ? 'cancelled' : 'pending') }}">{{ $model->status }}</span></td>
                        <td>{{ $model->mae !== null ? number_format((float) $model->mae, 6) : '-' }}</td>
                        <td>{{ $model->training_finished_at?->format('d M Y H:i') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum pernah training.</td></tr>
                @endforelse
                </tbody>
            </table>

            <h3 class="mt-2">Alur Singkat</h3>
            <ol class="plain-list small-list">
                <li>Konsumen memberi rating 1–5 pada pesanan Selesai.</li>
                <li>Engine membangun user–item matrix → Adjusted Cosine Similarity.</li>
                <li>Similarity matrix disimpan offline di <code>item_similarities</code>.</li>
                <li>Prediksi Weighted Sum → Top-5 rekomendasi per konsumen.</li>
                <li>Evaluasi MAE dihitung dari holdout rating.</li>
            </ol>
        </div>
    </div>
@endsection

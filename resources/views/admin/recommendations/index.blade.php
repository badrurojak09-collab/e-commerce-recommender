@extends('layouts.admin')

@section('title', 'Recommendation Engine')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Penelitian · Item-Based CF</span>
            <h1>Recommendation Engine</h1>
            <p class="muted">Adjusted Cosine Similarity · Weighted Sum · Evaluasi MAE</p>
        </div>
        <div class="page-actions">
            <form method="post" action="{{ route('admin.rekomendasi.retrain') }}">
                @csrf
                <button class="btn btn-primary" type="submit">Retrain Model</button>
            </form>
            <a class="btn" href="{{ route('admin.rekomendasi.export') }}">Export Matrix (CSV)</a>
        </div>
    </div>

    @if($training)
        <div class="alert alert-info">
            Training model sedang berjalan: <strong>{{ $training['progress'] }}%</strong> (tahap {{ $training['phase'] }}).
            Halaman ini melanjutkan otomatis setiap 3 detik — biarkan tab ini terbuka sampai muncul pesan selesai.
        </div>
        <form id="form-lanjutkan-training" method="post" action="{{ route('admin.rekomendasi.retrain') }}">
            @csrf
        </form>
        <script>
            setTimeout(function () {
                var form = document.getElementById('form-lanjutkan-training');
                if (form) { form.submit(); }
            }, 3000);
        </script>
    @endif

    <div class="grid grid-4 stat-grid">
        <div class="stat">
            <span class="stat-kicker">Jumlah user</span>
            <strong>{{ $stats['users'] }}</strong>
            <span class="stat-note">{{ $stats['users_with_ratings'] }} memberi rating</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Jumlah produk</span>
            <strong>{{ $stats['products'] }}</strong>
            <span class="stat-note">Produk aktif di katalog</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Jumlah rating</span>
            <strong>{{ $stats['ratings'] }}</strong>
            <span class="stat-note">Sampel user–item matrix</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Pasangan similarity</span>
            <strong>{{ $stats['pairs'] }}</strong>
            <span class="stat-note">Hasil adjusted cosine</span>
        </div>
    </div>

    <div class="admin-section-head">
        <div>
            <span class="eyebrow">Tahap 3 · pengujian data</span>
            <h2>Kerapatan data interaksi</h2>
            <p>Density = sel terisi / (pelanggan × produk aktif). Semakin kecil nilainya, semakin sparse matriks interaksi.</p>
        </div>
        <span class="chip">{{ $density['label'] }}</span>
    </div>

    <div class="grid grid-4 stat-grid">
        <div class="stat">
            <span class="stat-kicker">Sel terisi</span>
            <strong>{{ number_format($density['interactions'], 0, ',', '.') }}</strong>
            <span class="stat-note">dari {{ number_format($density['possible_interactions'], 0, ',', '.') }} sel mungkin</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Density</span>
            <strong>{{ number_format($density['density_percent'], 4, ',', '.') }}%</strong>
            <span class="stat-note">{{ $density['users'] }} pelanggan × {{ $density['products'] }} produk aktif</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Sparsity</span>
            <strong>{{ number_format($density['sparsity_percent'], 4, ',', '.') }}%</strong>
            <span class="stat-note">sel kosong pada matriks</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Kategori</span>
            <strong>{{ $density['label'] }}</strong>
            <span class="stat-note">Padat ≥ 20% · Sedang ≥ 5% · Rendah ≥ 1%</span>
        </div>
    </div>

    <div class="admin-section-head">
        <div>
            <span class="eyebrow">Status &amp; evaluasi</span>
            <h2>Model yang sedang berjalan</h2>
            <p>Data di database dan status mesin rekomendasi yang aktif.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Model status</h2>
                    <p>Web ↔ Engine</p>
                </div>
                @if($activeModel)
                    <span class="status-line">{{ $activeModel->status }}</span>
                @else
                    <span class="status-line is-off">Belum aktif</span>
                @endif
            </div>

            @if($activeModel)
                <div class="summary-row"><span>Versi</span><strong>{{ $activeModel->version }}</strong></div>
                <div class="summary-row"><span>Algoritma</span><strong>{{ $activeModel->algorithm }}</strong></div>
                <div class="summary-row"><span>Metode similarity</span><strong>{{ $activeModel->similarity_method }}</strong></div>
                <div class="summary-row"><span>Training mulai</span><strong>{{ $activeModel->training_started_at?->format('d M Y H:i') ?? '-' }}</strong></div>
                <div class="summary-row"><span>Training selesai</span><strong>{{ $activeModel->training_finished_at?->format('d M Y H:i') ?? '-' }}</strong></div>
                <div class="summary-row"><span>MAE</span><strong>{{ $activeModel->mae !== null ? number_format((float) $activeModel->mae, 6) : '-' }}</strong></div>
                <div class="summary-row"><span>Data training</span><strong>{{ $activeModel->total_users }} user · {{ $activeModel->total_products }} produk · {{ $activeModel->total_ratings }} rating</strong></div>
            @else
                <p class="muted">Belum ada model aktif di database. Klik <strong>Retrain Model</strong> untuk membangun similarity matrix pertama.</p>
            @endif

            <div class="panel-head mt-2">
                <div>
                    <h2>Status mesin rekomendasi</h2>
                    <p>{{ config('services.recommendation.driver') === 'python' ? 'FastAPI engine (Python)' : 'Dihitung di Laravel (PHP)' }}</p>
                </div>
                @if($engine)
                    <span class="status-line">Terhubung</span>
                @else
                    <span class="status-line is-off">Tidak terjangkau</span>
                @endif
            </div>

            @if($engine)
                <div class="summary-row"><span>Service</span><strong>{{ $engine['service'] ?? '-' }}</strong></div>
                <div class="summary-row"><span>Versi aktif engine</span><strong>{{ $engine['version'] ?? '-' }}</strong></div>
                <div class="summary-row"><span>MAE (evaluasi)</span><strong>{{ isset($evaluation['value']) && $evaluation['value'] !== null ? number_format((float) $evaluation['value'], 6) : '-' }}</strong></div>
                <div class="summary-row"><span>Sample evaluasi</span><strong>{{ $evaluation['total_samples'] ?? '-' }}</strong></div>
            @else
                <div class="alert alert-error">Mesin rekomendasi belum siap — klik <strong>Retrain Model</strong> untuk membangun model pertama.</div>
            @endif
        </div>

        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Riwayat versi model</h2>
                    <p>Jejak training dan nilai MAE setiap versi.</p>
                </div>
            </div>
            <div class="table-wrap">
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
            </div>

            <div class="panel-head mt-2">
                <div>
                    <h2>Alur singkat</h2>
                    <p>Dari rating konsumen sampai Top-5 recommendation.</p>
                </div>
            </div>
            <ol class="plain-list small-list">
                <li>Transaksi selesai dikonversi menjadi rating implisit; rating eksplisit konsumen tetap diutamakan.</li>
                <li>Engine mengukur kerapatan matriks, lalu membangun user–item matrix → Adjusted Cosine Similarity.</li>
                <li>Similarity matrix disimpan offline di <code>item_similarities</code>.</li>
                <li>Prediksi Weighted Sum → Top-5 rekomendasi per konsumen.</li>
                <li>Evaluasi MAE dihitung dari holdout rating.</li>
            </ol>
        </div>
    </div>
@endsection

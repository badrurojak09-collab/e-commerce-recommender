@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Ringkasan toko</span>
            <h1>Dashboard</h1>
            <p class="muted">Operasional harian dan performa model rekomendasi dalam satu tampilan.</p>
        </div>
        <div class="page-actions">
            <a class="btn" href="{{ route('admin.transaksi.index') }}">Lihat transaksi</a>
            <a class="btn btn-primary" href="{{ route('admin.produk.create') }}">+ Tambah produk</a>
        </div>
    </div>

    <div class="grid grid-4 stat-grid">
        <div class="stat">
            <span class="stat-kicker">Total produk</span>
            <strong>{{ $totalProducts }}</strong>
            <span class="stat-note">Seluruh katalog terdaftar</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Pelanggan</span>
            <strong>{{ $totalCustomers }}</strong>
            <span class="stat-note">Akun konsumen aktif</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Transaksi</span>
            <strong>{{ $totalOrders }}</strong>
            <span class="stat-note">{{ $pendingOrders }} menunggu diproses</span>
        </div>
        <div class="stat">
            <span class="stat-kicker">Rating masuk</span>
            <strong>{{ $totalRatings }}</strong>
            <span class="stat-note">Input utama collaborative filtering</span>
        </div>
    </div>

    <div class="admin-section-head">
        <div>
            <span class="eyebrow">Analitik</span>
            <h2>Penjualan &amp; produk</h2>
            <p>Rekap {{ $year }} dan produk paling sering dipesan.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Penjualan bulanan</h2>
                    <p>Total nilai transaksi per bulan, {{ $year }}.</p>
                </div>
            </div>
            <div class="bar-chart">
                @php($maxSales = max(1, $monthlySales->max('total')))
                @foreach($monthlySales as $row)
                    <div class="bar-row">
                        <span class="bar-label">{{ $row['label'] }}</span>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ ($row['total'] / $maxSales) * 100 }}%"></div>
                        </div>
                        <span class="bar-value">{{ number_format($row['total'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Produk terlaris</h2>
                    <p>Berdasarkan pesanan berstatus selesai.</p>
                </div>
            </div>
            @if($topProducts->isEmpty())
                <p class="muted">Belum ada penjualan.</p>
            @else
                <ol class="rank-list">
                    @foreach($topProducts as $row)
                        <li><span>{{ $row->name }}</span><strong>{{ $row->sold }} pcs</strong></li>
                    @endforeach
                </ol>
            @endif

            <div class="panel-head mt-2">
                <div>
                    <h2>Distribusi rating</h2>
                    <p>Sebaran skor 1–5 dari konsumen.</p>
                </div>
            </div>
            <div class="dist-row">
                @for($i = 1; $i <= 5; $i++)
                    <div class="dist-item">
                        <strong>{{ $i }} ★</strong>
                        <span>{{ $ratingDistribution->get($i, 0) }}</span>
                    </div>
                @endfor
            </div>
        </div>
    </div>

    <div class="admin-section-head">
        <div>
            <span class="eyebrow">Pemantauan</span>
            <h2>Transaksi &amp; mesin rekomendasi</h2>
            <p>Aktivitas terakhir dan status model yang sedang dipakai.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Transaksi terbaru</h2>
                    <p>Pesanan terbaru yang masuk.</p>
                </div>
                <a class="link-arrow" href="{{ route('admin.transaksi.index') }}">Semua</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('admin.transaksi.show', $order) }}">{{ $order->invoice_number }}</a></td>
                            <td>{{ $order->user->name ?? '—' }}</td>
                            <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                            <td><span class="badge badge-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada transaksi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="panel-head">
                <div>
                    <h2>Recommendation Engine</h2>
                    <p>Model aktif yang melayani halaman rekomendasi.</p>
                </div>
                @if($activeModel)
                    <span class="status-line">Aktif</span>
                @else
                    <span class="status-line is-off">Belum ada model</span>
                @endif
            </div>

            @if($activeModel)
                <div class="summary-row"><span>Versi model</span><strong>{{ $activeModel->version }}</strong></div>
                <div class="summary-row"><span>Algoritma</span><strong>{{ $activeModel->algorithm }}</strong></div>
                <div class="summary-row"><span>Similarity</span><strong>{{ $activeModel->similarity_method }}</strong></div>
                <div class="summary-row"><span>MAE</span><strong>{{ $activeModel->mae !== null ? number_format((float) $activeModel->mae, 4) : '-' }}</strong></div>
                <div class="summary-row"><span>Training terakhir</span><strong>{{ $activeModel->training_finished_at?->format('d M Y H:i') ?? '-' }}</strong></div>
            @else
                <p class="muted">Belum ada model aktif. Jalankan retraining dari menu Recommendation Engine.</p>
            @endif

            <a class="btn btn-primary mt-2" href="{{ route('admin.rekomendasi.index') }}">Buka Recommendation Engine</a>
        </div>
    </div>
@endsection

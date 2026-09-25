@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">Ringkasan operasional toko dan model rekomendasi.</p>
        </div>
    </div>

    <div class="grid grid-4 stat-grid">
        <div class="card stat"><span class="muted small">Total Produk</span><strong>{{ $totalProducts }}</strong></div>
        <div class="card stat"><span class="muted small">Pelanggan</span><strong>{{ $totalCustomers }}</strong></div>
        <div class="card stat"><span class="muted small">Transaksi</span><strong>{{ $totalOrders }}</strong><span class="muted small">{{ $pendingOrders }} menunggu</span></div>
        <div class="card stat"><span class="muted small">Rating Masuk</span><strong>{{ $totalRatings }}</strong></div>
    </div>

    <div class="grid grid-2 mt-2">
        <div class="card">
            <h2>Penjualan Bulanan {{ $year }}</h2>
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
            <h2>Produk Terlaris (Selesai)</h2>
            @if($topProducts->isEmpty())
                <p class="muted">Belum ada penjualan.</p>
            @else
                <ol class="rank-list">
                    @foreach($topProducts as $index => $row)
                        <li><span>{{ $row->name }}</span><strong>{{ $row->sold }} pcs</strong></li>
                    @endforeach
                </ol>
            @endif

            <h2 class="mt-2">Distribusi Rating</h2>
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

    <div class="grid grid-2 mt-2">
        <div class="card">
            <h2>Transaksi Terbaru</h2>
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

        <div class="card">
            <h2>Status Recommendation Engine</h2>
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

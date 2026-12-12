@extends('layouts.admin')

@section('title', 'Kelola Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Pesanan</span>
            <h1>Kelola Transaksi</h1>
            <p class="muted">Status pesanan menentukan kapan konsumen dapat memberikan rating.</p>
        </div>
        <form method="get" class="inline-form filter-inline">
            <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Cari invoice...">
            <select class="input" name="status">
                <option value="">Semua status</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Item</th>
                <th>Total</th>
                <th>Status</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td><strong>{{ $order->invoice_number }}</strong></td>
                    <td class="nowrap">{{ $order->order_date->format('d M Y H:i') }}</td>
                    <td>{{ $order->user->name ?? '—' }}</td>
                    <td>{{ $order->items_count }}</td>
                    <td class="nowrap">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                    <td><span class="badge badge-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                    <td><a class="btn btn-sm" href="{{ route('admin.transaksi.show', $order) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Tidak ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="table-foot">{{ $orders->links() }}</div>
    </div>
@endsection

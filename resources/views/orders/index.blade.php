@extends('layouts.app')

@section('title', 'Riwayat Pesanan — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Riwayat Pesanan</h1>
        </div>

        @if($orders->isEmpty())
            <div class="empty-state">
                <p>Anda belum memiliki pesanan.</p>
                <a class="btn btn-primary" href="{{ route('products.index') }}">Belanja Sekarang</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Item</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><strong>{{ $order->invoice_number }}</strong></td>
                            <td>{{ $order->order_date->format('d M Y H:i') }}</td>
                            <td>{{ $order->items_count }} item</td>
                            <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                            <td><span class="badge badge-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm" href="{{ route('orders.show', $order) }}">Detail</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Detail Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Detail pesanan</span>
            <h1>{{ $order->invoice_number }}</h1>
            <p class="muted">
                {{ $order->order_date->format('d M Y H:i') }} ·
                <span class="badge badge-{{ $order->status }}">{{ $order->statusLabel() }}</span>
            </p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.transaksi.index') }}">← Kembali</a>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Item Pesanan</h2>
            <table class="table">
                <thead><tr><th>Produk</th><th>Ukuran</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
                <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->variant?->label() ?? '-' }}</td>
                        <td>Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td colspan="4"><strong>Total</strong></td>
                    <td><strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong></td>
                </tr>
                </tfoot>
            </table>
        </div>

        <div class="card form-card">
            <h2>Informasi</h2>
            <div class="summary-row"><span>Pelanggan</span><strong>{{ $order->user->name ?? '—' }}</strong></div>
            <div class="summary-row"><span>Email</span><strong>{{ $order->user->email ?? '—' }}</strong></div>
            <div class="summary-row"><span>Alamat kirim</span><strong class="text-right">{{ $order->shipping_address }}</strong></div>

            <h2 class="mt-2">Ubah Status</h2>
            <form method="post" action="{{ route('admin.transaksi.status', $order) }}">
                @csrf
                @method('PATCH')
                <select class="input" name="status">
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-block mt-1" type="submit">Simpan Status</button>
            </form>
            <p class="muted small">
                Membatalkan pesanan (dari status Menunggu/Diproses) akan mengembalikan stok.
                Status <strong>Selesai</strong> membuka fitur rating bagi konsumen dan dipakai perhitungan best seller.
            </p>
        </div>
    </div>
@endsection

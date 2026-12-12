@extends('layouts.app')

@section('title', 'Checkout — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Checkout</h1>
            <p class="muted">Periksa kembali pesanan Anda sebelum dikonfirmasi.</p>
        </div>

        <div class="cart-layout">
            <form method="post" action="{{ route('checkout.store') }}" class="card form-card">
                @csrf
                <h2>Alamat Pengiriman</h2>
                <label class="field-label" for="shipping_address">Alamat lengkap</label>
                <textarea class="input" id="shipping_address" name="shipping_address" rows="4" required
                          placeholder="Nama jalan, nomor rumah, kecamatan, kota">{{ old('shipping_address', $defaultAddress) }}</textarea>
                @error('shipping_address')<p class="field-error">{{ $message }}</p>@enderror

                <h2 class="mt-2">Metode Pembayaran</h2>
                <p class="muted">Pembayaran dilakukan langsung di toko / transfer manual (tanpa payment gateway).</p>

                <button class="btn btn-primary btn-block mt-2" type="submit">Buat Pesanan</button>
            </form>

            <aside class="cart-summary card">
                <h2>Rincian</h2>
                @foreach($items as $item)
                    <div class="summary-row">
                        <span>{{ $item['variant']->product->name }} ({{ $item['variant']->label() }}) × {{ $item['qty'] }}</span>
                        <strong>Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</strong>
                    </div>
                @endforeach
                <div class="summary-row summary-total"><span>Total</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
            </aside>
        </div>

        @if(!empty($recommendations))
            <section class="section">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Sebelum membuat pesanan</span>
                        <h2 class="section-title">Produk yang mungkin <em>Anda sukai.</em></h2>
                        <p class="section-sub">Pelengkap seragam yang sering dibeli bersama. Pilih ukuran pada halaman produk untuk menambahkannya ke keranjang.</p>
                    </div>
                    <div class="section-aside">
                        <a class="btn btn-ghost btn-sm" href="{{ route('products.index') }}">Lihat semua produk</a>
                    </div>
                </div>

                <div class="grid grid-4">
                    @foreach($recommendations as $item)
                        @include('partials.product-card', [
                            'product' => $item['product'],
                            'extra' => ['source' => null],
                        ])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

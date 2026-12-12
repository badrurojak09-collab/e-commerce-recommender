@extends('layouts.app')

@section('title', 'Keranjang — Toko Sinar Jaya')

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Keranjang Belanja</h1>
        </div>

        @if(empty($items))
            <div class="empty-state">
                <p>Keranjang masih kosong.</p>
                <a class="btn btn-primary" href="{{ route('products.index') }}">Mulai Belanja</a>
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-items">
                    @foreach($items as $variantId => $item)
                        <div class="cart-item card">
                            <x-uniform-art :product="$item['variant']->product" compact />
                            <div class="cart-item-info">
                                <strong>{{ $item['variant']->product->name }}</strong>
                                <span class="muted small">{{ $item['variant']->label() }} · Rp {{ number_format((float) ($item['variant']->price ?? $item['variant']->product->price), 0, ',', '.') }}</span>
                                <span class="muted small">Stok tersedia: {{ $item['variant']->stock }}</span>
                            </div>

                            <form method="post" action="{{ route('cart.update', $variantId) }}" class="qty-form">
                                @csrf
                                @method('PATCH')
                                <input class="input input-qty" type="number" name="qty" value="{{ $item['qty'] }}" min="0" max="99">
                                <button class="btn btn-sm" type="submit">Update</button>
                            </form>

                            <div class="cart-item-end">
                                <strong>Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</strong>
                                <form method="post" action="{{ route('cart.destroy', $variantId) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-link danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="cart-summary card">
                    <h2>Ringkasan</h2>
                    <div class="summary-row"><span>Total barang</span><strong>{{ array_sum(array_column($items, 'qty')) }}</strong></div>
                    <div class="summary-row summary-total"><span>Total</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                    <a class="btn btn-primary btn-block" href="{{ route('checkout.show') }}">Lanjut ke Checkout</a>
                    <a class="btn btn-ghost btn-block" href="{{ route('products.index') }}">Lanjut Belanja</a>
                </aside>
            </div>
        @endif

        @if(!empty($recommendations))
            @include('partials.recommendation-grid', [
                'label' => 'Rekomendasi untuk keranjang Anda',
                'items' => $recommendations,
                'subtitle' => 'Memakai mesin rekomendasi yang sama dengan beranda dan halaman produk, dengan menyisihkan barang yang sudah ada di keranjang.',
            ])
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->invoice_number)

@section('content')
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('orders.index') }}">Riwayat Pesanan</a> / <span>{{ $order->invoice_number }}</span>
        </nav>

        <div class="page-head">
            <div>
                <h1>{{ $order->invoice_number }}</h1>
                <p class="muted">{{ $order->order_date->format('d M Y H:i') }} · <span class="badge badge-{{ $order->status }}">{{ $order->statusLabel() }}</span></p>
            </div>
            <div class="muted">Alamat: {{ $order->shipping_address }}</div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Produk</th>
                    <th>Varian</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
                </thead>
                <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <a href="{{ route('products.show', $item->product->slug) }}">{{ $item->product->name }}</a>
                        </td>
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

        @if($order->isCompleted())
            <section class="section">
                <div class="section-head">
                    <div>
                        <h2>Beri atau Perbarui Rating & Ulasan</h2>
                        <p class="muted">Rating 1–5 hanya dapat diberikan untuk pesanan berstatus Selesai. Rating yang sudah dikirim masih bisa Anda ubah kapan saja. Rating ini menjadi input utama mesin rekomendasi.</p>
                    </div>
                </div>

                <div class="grid grid-2">
                    @foreach($order->items as $item)
                        @php($myRating = $ratings->get($item->product_id))
                        <div class="card form-card">
                            <strong>{{ $item->product->name }}</strong>

                            <form method="post" action="{{ $myRating ? route('ratings.update', $myRating) : route('ratings.store') }}">
                                @csrf
                                @if($myRating)
                                    @method('PATCH')
                                @else
                                    <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                                @endif

                                <label class="field-label">Rating</label>
                                <div class="star-input" data-star-input>
                                    @for($i = 1; $i <= 5; $i++)
                                        <label class="star">
                                            <input type="radio" name="rating" value="{{ $i }}" required
                                                {{ (int) old('rating', $myRating->rating ?? 0) === $i ? 'checked' : '' }}>
                                            <span>★</span>
                                        </label>
                                    @endfor
                                </div>

                                <label class="field-label" for="review_{{ $item->product_id }}">Ulasan (opsional)</label>
                                <textarea class="input" id="review_{{ $item->product_id }}" name="review" rows="2" maxlength="1000" placeholder="Ceritakan pengalaman Anda...">{{ old('review', $myRating->review ?? '') }}</textarea>

                                <button class="btn btn-primary mt-1" type="submit">{{ $myRating ? 'Perbarui Rating' : 'Simpan Rating' }}</button>

                                @if($myRating)
                                    <p class="muted small">Terakhir diperbarui {{ $myRating->updated_at->format('d M Y H:i') }}.</p>
                                @endif
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @else
            <div class="alert alert-info">
                Rating dapat diberikan setelah pesanan berstatus <strong>Selesai</strong>.
            </div>
        @endif
    </div>
@endsection

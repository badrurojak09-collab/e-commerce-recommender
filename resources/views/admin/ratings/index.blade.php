@extends('layouts.admin')

@section('title', 'Kelola Rating')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Penelitian · Data rating</span>
            <h1>Kelola Rating</h1>
            <p class="muted">Rating 1–5 adalah input utama mesin rekomendasi Item-Based Collaborative Filtering.</p>
        </div>
        <form method="get" class="inline-form">
            <select class="input" name="score">
                <option value="">Semua skor</option>
                @for($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected($score === (string) $i)>{{ $i }} ★</option>
                @endfor
            </select>
            <button class="btn btn-sm" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Pelanggan</th>
                <th>Produk</th>
                <th>Invoice</th>
                <th>Skor</th>
                <th>Ulasan</th>
                <th>Tanggal</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($ratings as $rating)
                <tr>
                    <td>{{ $rating->user->name ?? '—' }}</td>
                    <td>{{ $rating->product->name ?? '—' }}</td>
                    <td class="nowrap">{{ $rating->order->invoice_number ?? '—' }}</td>
                    <td><span class="stars">{{ $rating->rating }} ★</span></td>
                    <td class="review-cell">{{ $rating->review ?: '—' }}</td>
                    <td class="nowrap">{{ $rating->created_at->format('d M Y') }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.rating.destroy', $rating) }}" onsubmit="return confirm('Hapus rating ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-link danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Belum ada rating.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="table-foot">{{ $ratings->links() }}</div>
    </div>
@endsection

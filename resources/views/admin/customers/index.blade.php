@extends('layouts.admin')

@section('title', 'Kelola Pelanggan')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Konsumen</span>
            <h1>Kelola Pelanggan</h1>
            <p class="muted">{{ $customers->total() }} pelanggan terdaftar</p>
        </div>
        <form method="get" class="inline-form">
            <input class="input" type="text" name="q" value="{{ $q }}" placeholder="Cari nama / email...">
            <button class="btn btn-sm" type="submit">Cari</button>
        </form>
    </div>

    <div class="table-wrap card">
        <table class="table">
            <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>HP</th>
                <th>Tingkat Anak</th>
                <th>Pesanan</th>
                <th>Rating</th>
                <th>Status</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td><strong>{{ $customer->name }}</strong></td>
                    <td class="nowrap">{{ $customer->email }}</td>
                    <td>{{ $customer->phone ?? '—' }}</td>
                    <td>{{ $customer->child_school_level ?? '—' }}</td>
                    <td>{{ $customer->orders_count }}</td>
                    <td>{{ $customer->ratings_count }}</td>
                    <td>
                        <span class="badge {{ $customer->is_active ? 'badge-completed' : 'badge-cancelled' }}">
                            {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <form method="post" action="{{ route('admin.pelanggan.toggle', $customer) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-sm" type="submit">{{ $customer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">Tidak ada pelanggan.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="table-foot">{{ $customers->links() }}</div>
    </div>
@endsection

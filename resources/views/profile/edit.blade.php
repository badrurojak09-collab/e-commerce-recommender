@extends('layouts.app')

@section('title', 'Profil — Toko Sinar Jaya')

@section('content')
    <div class="container container-narrow">
        <div class="card form-card">
            <h1>Profil Saya</h1>
            <p class="muted">Email: {{ $user->email }} · Peran: {{ $user->role === 'admin' ? 'Administrator' : 'Konsumen' }}</p>

            <form method="post" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <label class="field-label" for="name">Nama</label>
                <input class="input" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="150">

                <label class="field-label" for="phone">Nomor HP</label>
                <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30">

                <label class="field-label" for="child_school_level">Tingkat Sekolah Anak</label>
                <select class="input" id="child_school_level" name="child_school_level">
                    <option value="">— Pilih —</option>
                    @foreach(['SD', 'SMP', 'SMA'] as $level)
                        <option value="{{ $level }}" @selected(old('child_school_level', $user->child_school_level) === $level)>{{ $level }}</option>
                    @endforeach
                </select>

                <h2 class="mt-2">Ganti Password</h2>
                <p class="muted small">Kosongkan jika tidak ingin mengubah password.</p>

                <label class="field-label" for="password">Password Baru</label>
                <input class="input" type="password" id="password" name="password">

                <label class="field-label" for="password_confirmation">Konfirmasi Password Baru</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation">

                <button class="btn btn-primary btn-block mt-2" type="submit">Simpan Perubahan</button>
            </form>
        </div>

        <div class="card form-card mt-2">
            <h2>Alamat Pengiriman</h2>
            <p class="muted small">Alamat ini bisa dipakai saat checkout. Lengkapi provinsi, kabupaten/kota, kecamatan, desa, dan kode pos.</p>

            @forelse($addresses as $address)
                <div class="address-card">
                    <div class="address-card-head">
                        <strong>{{ $address->label }}</strong>
                        @if($address->is_default)
                            <span class="badge badge-completed">Utama</span>
                        @endif
                    </div>
                    <p class="small">{{ $address->summary() }}</p>
                    <div class="address-card-actions">
                        @unless($address->is_default)
                            <form method="post" action="{{ route('addresses.default', $address) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn-link" type="submit">Jadikan utama</button>
                            </form>
                        @endunless
                        <form method="post" action="{{ route('addresses.destroy', $address) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn-link danger" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="muted small">Belum ada alamat. Tambahkan di bawah ini.</p>
            @endforelse

            <details class="address-new" @if($addresses->isEmpty()) open @endif>
                <summary>Tambah alamat baru</summary>
                <form method="post" action="{{ route('addresses.store') }}">
                    @csrf
                    <label class="field-label" for="label">Nama Alamat</label>
                    <input class="input" type="text" id="label" name="label" value="{{ old('label', 'Rumah') }}" maxlength="50">
                    @include('partials.address-fields', [
                        'values' => [
                            'recipient_name' => $user->name,
                            'phone' => $user->phone,
                        ],
                    ])
                    <label class="check-row">
                        <input type="checkbox" name="is_default" value="1"> Jadikan alamat utama
                    </label>
                    <button class="btn btn-primary mt-2" type="submit">Simpan Alamat</button>
                </form>
            </details>
        </div>
    </div>
@endsection

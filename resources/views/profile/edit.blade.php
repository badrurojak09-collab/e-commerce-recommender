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

                <label class="field-label" for="address">Alamat</label>
                <textarea class="input" id="address" name="address" rows="3">{{ old('address', $user->address) }}</textarea>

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
    </div>
@endsection

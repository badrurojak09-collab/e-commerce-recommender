@extends('layouts.app')

@section('title', 'Daftar — Toko Sinar Jaya')

@section('content')
    <div class="container container-narrow">
        <div class="card form-card auth-card">
            <h1>Daftar Akun</h1>
            <p class="muted">Buat akun konsumen untuk berbelanja dan memberikan rating.</p>

            <form method="post" action="{{ route('register.store') }}">
                @csrf

                <label class="field-label" for="name">Nama Lengkap</label>
                <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="150">

                <label class="field-label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150">

                <label class="field-label" for="phone">Nomor HP (opsional)</label>
                <input class="input" type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30">

                <h2 class="mt-2">Alamat Pengiriman (opsional)</h2>
                <p class="muted small">Bisa dilengkapi nanti di halaman profil.</p>
                @include('partials.address-fields', ['withRecipient' => false])

                <label class="field-label" for="child_school_level">Tingkat Sekolah Anak (opsional)</label>
                <select class="input" id="child_school_level" name="child_school_level">
                    <option value="">— Pilih —</option>
                    @foreach(['SD', 'SMP', 'SMA'] as $level)
                        <option value="{{ $level }}" @selected(old('child_school_level') === $level)>{{ $level }}</option>
                    @endforeach
                </select>

                <label class="field-label" for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required>

                <label class="field-label" for="password_confirmation">Konfirmasi Password</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" required>

                <button class="btn btn-primary btn-block mt-2" type="submit">Daftar</button>
            </form>

            <p class="muted small center">
                Sudah punya akun? <a href="{{ route('login') }}">Login</a>
            </p>
        </div>
    </div>
@endsection

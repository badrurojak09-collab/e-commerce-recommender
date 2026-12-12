@extends('layouts.app')

@section('title', 'Login — Toko Sinar Jaya')

@section('content')
    <div class="container container-narrow">
        <br/>
        <div class="card form-card auth-card">
            <h1>Login</h1>
            <p class="muted">Gunakan akun Konsumen atau Administrator Anda.</p>

            <form method="post" action="{{ route('login.attempt') }}">
                @csrf

                <label class="field-label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

                <label class="field-label" for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required>

                <label class="check-row">
                    <input type="checkbox" name="remember" value="1"> Ingat saya
                </label>

                <button class="btn btn-primary btn-block" type="submit">Login</button>
            </form>

            <p class="muted small center">
                Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a>
            </p>
        </div>
    </div>
@endsection

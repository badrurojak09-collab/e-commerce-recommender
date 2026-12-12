<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Sinar Jaya')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($cartCount = array_sum(session('cart', [])))

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">SJ</span>
            <span class="brand-text">
                <strong>Toko Sinar Jaya</strong>
                <small>Seragam Sekolah</small>
            </span>
        </a>

        <nav class="nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Katalog</a>
            @auth
                <a href="{{ route('recommendations.index') }}" class="{{ request()->routeIs('recommendations.*') ? 'active' : '' }}">Rekomendasi</a>
                <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}">Pesanan</a>
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">Profil</a>
                @if(auth()->user()->hasAdminAccess())
                    <a href="{{ route('admin.dashboard') }}" class="nav-admin">Admin</a>
                @endif
                <a href="{{ route('cart.index') }}" class="cart-link">
                    Keranjang <span class="cart-count">{{ $cartCount }}</span>
                </a>
                <form action="{{ route('logout') }}" method="post" class="inline-form">
                    @csrf
                    <button type="submit" class="btn-link">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
            @endauth
        </nav>
    </div>
</header>

<div class="container">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            <ul class="plain-list">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

<main class="main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong>Toko Sinar Jaya</strong>
            <p class="muted small">Seragam sekolah SD, SMP, SMA — Pramuka, olahraga, dan aksesoris lengkap.</p>
        </div>
        <div class="footer-links">
            <a href="{{ route('products.index') }}">Katalog</a>
            <a href="{{ route('recommendations.index') }}">Rekomendasi</a>
            <a href="{{ route('login') }}">Masuk</a>
        </div>
        <div class="muted small">
            Sistem e-commerce + Item-Based Collaborative Filtering — skripsi Toko Sinar Jaya.
        </div>
    </div>
</footer>

<script src="{{ asset('js/app.js') }}" defer></script>
@yield('scripts')
</body>
</html>

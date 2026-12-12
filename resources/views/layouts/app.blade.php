<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Sinar Jaya')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php($cartCount = array_sum(session('cart', [])))

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">SJ</span>
            <span class="brand-text">
                <strong>Sinar Jaya</strong>
                <small>Seragam sekolah pilihan</small>
            </span>
        </a>

        <nav class="nav nav-main">
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Koleksi</a>
            <a href="{{ route('recommendations.index') }}" class="{{ request()->routeIs('recommendations.*') ? 'active' : '' }}">Pilihan untukmu</a>
            <a href="{{ route('home') }}#tentang">Tentang toko</a>
        </nav>

        <div class="header-tools">
            <form class="search-field" method="get" action="{{ route('products.index') }}" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
                <input class="search-input" type="search" name="q" value="{{ request()->routeIs('products.*') ? request('q') : '' }}" placeholder="Cari seragam..." aria-label="Cari produk">
                <span class="search-key">/</span>
            </form>

            <a class="tool-link" href="{{ route('orders.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 7h12l-1.2 12.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8Z"/><path d="M9 7a3 3 0 1 1 6 0"/></svg>
                Pesanan
            </a>

            <a class="tool-link" href="{{ route('cart.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 7h16l-1.4 11.2a2 2 0 0 1-2 1.8H7.4a2 2 0 0 1-2-1.8Z"/><path d="M8.5 7V6a3.5 3.5 0 0 1 7 0v1"/></svg>
                Keranjang <span class="cart-count" data-cart-count>{{ $cartCount }}</span>
            </a>

            @auth
                <a class="tool-link" href="{{ route('profile.edit') }}">Profil</a>
                @if(auth()->user()->hasAdminAccess())
                    <a class="nav-admin" href="{{ route('admin.dashboard') }}">Admin</a>
                @endif
                <form action="{{ route('logout') }}" method="post" class="inline-form">
                    @csrf
                    <button type="submit" class="btn-link">Keluar</button>
                </form>
            @else
                <a class="tool-link" href="{{ route('login') }}">Login</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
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

<footer class="site-footer" id="tentang">
    <div class="container footer-inner">
        <div class="footer-brand">
            <span class="brand-mark">SJ</span>
            <span class="brand-text">
                <strong>Sinar Jaya</strong>
                <small>Seragam sekolah pilihan</small>
            </span>
        </div>

        <p class="footer-note">
            Toko perlengkapan sekolah untuk keluarga — kemeja, celana, rok, dasi, dan atribut
            SD, SMP, serta SMA dengan ukuran yang selalu terpantau.
        </p>

        <div class="footer-links">
            <a href="{{ route('products.index') }}">Koleksi</a>
            <a href="{{ route('recommendations.index') }}">Pilihan untukmu</a>
            <a href="{{ route('cart.index') }}">Keranjang</a>
        </div>

        <div class="footer-meta">
            &copy; {{ date('Y') }} Toko Sinar Jaya<br>
            Item-Based Collaborative Filtering
            <br>
            <a class="footer-admin" href="{{ route('admin.dashboard') }}">
                Masuk sebagai admin
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" width="13" height="13" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</footer>

@include('partials.cart-sheet')

<script src="/js/app.js" defer></script>
@yield('scripts')
</body>
</html>

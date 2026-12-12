<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Toko Sinar Jaya</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin-body">

<header class="admin-header">
    <div class="admin-header-inner">
        <a class="brand" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark">SJ</span>
            <span class="brand-text"><strong>Admin Sinar Jaya</strong><small>Panel Administrator</small></span>
        </a>

        <nav class="nav">
            <a href="{{ route('home') }}" target="_blank">Lihat Toko ↗</a>
            <span class="muted small">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}" class="inline-form">
                @csrf
                <button class="btn-link" type="submit">Keluar</button>
            </form>
        </nav>
    </div>
</header>

<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <span class="sidebar-label">Operasional</span>
        <a href="{{ route('admin.produk.index') }}" class="{{ request()->routeIs('admin.produk.*') ? 'active' : '' }}">Produk</a>
        <a href="{{ route('admin.kategori.index') }}" class="{{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">Kategori</a>
        <a href="{{ route('admin.stok.index') }}" class="{{ request()->routeIs('admin.stok.*') ? 'active' : '' }}">Stok</a>
        <a href="{{ route('admin.transaksi.index') }}" class="{{ request()->routeIs('admin.transaksi.*') ? 'active' : '' }}">Transaksi</a>
        <a href="{{ route('admin.pelanggan.index') }}" class="{{ request()->routeIs('admin.pelanggan.*') ? 'active' : '' }}">Pelanggan</a>
        <a href="{{ route('admin.rating.index') }}" class="{{ request()->routeIs('admin.rating.*') ? 'active' : '' }}">Rating</a>
        <span class="sidebar-label">Penelitian</span>
        <a href="{{ route('admin.rekomendasi.index') }}" class="{{ request()->routeIs('admin.rekomendasi.*') ? 'active' : '' }}">Recommendation Engine</a>
        @if(auth()->user()->isOwner())
            <span class="sidebar-label">Pemilik</span>
            <a href="{{ route('admin.pengguna.index') }}" class="{{ request()->routeIs('admin.pengguna.*') ? 'active' : '' }}">Pengguna</a>
            <a href="{{ route('admin.peran.index') }}" class="{{ request()->routeIs('admin.peran.*') ? 'active' : '' }}">Peran</a>
        @endif
    </aside>

    <main class="admin-main">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">
                <ul class="plain-list">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="{{ asset('js/app.js') }}" defer></script>
@yield('scripts')
</body>
</html>

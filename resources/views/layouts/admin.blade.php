<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Toko Sinar Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="admin-body">

<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <span class="brand-mark">SJ</span>
            <span class="brand-text"><strong>Sinar Jaya</strong><small>Panel admin</small></span>
        </a>

        <nav class="admin-nav">
            <span class="sidebar-label">Ringkasan</span>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>

            <span class="sidebar-label">Operasional</span>
            <a href="{{ route('admin.produk.index') }}" class="{{ request()->routeIs('admin.produk.*') ? 'active' : '' }}">Produk</a>
            <a href="{{ route('admin.kategori.index') }}" class="{{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">Kategori</a>
            <a href="{{ route('admin.merk.index') }}" class="{{ request()->routeIs('admin.merk.*') ? 'active' : '' }}">Merk</a>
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
        </nav>

        <div class="admin-sidebar-foot">
            <a href="{{ route('home') }}" target="_blank">Lihat toko ↗</a>
            <form method="post" action="{{ route('logout') }}" class="inline-form">
                @csrf
                <button class="btn-link" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="admin-content">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <span class="eyebrow">Panel admin</span>
                <strong>@yield('title', 'Dashboard')</strong>
            </div>
            <div class="admin-topbar-tools">
                <a class="tool-link" href="{{ route('home') }}" target="_blank">Lihat toko ↗</a>
                <span class="admin-user">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                </span>
                <form method="post" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button class="btn-link" type="submit">Keluar</button>
                </form>
            </div>
        </header>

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
</div>

<script src="/js/app.js" defer></script>
@yield('scripts')
</body>
</html>

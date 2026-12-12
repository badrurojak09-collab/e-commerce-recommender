@extends('layouts.admin')

@section('title', 'Kelola Kategori')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Katalog</span>
            <h1>Kelola Kategori</h1>
            <p class="muted">Kategori produk seragam dan aksesoris.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card form-card">
            <h2>Tambah Kategori</h2>
            <form method="post" action="{{ route('admin.kategori.store') }}">
                @csrf
                <label class="field-label" for="cat_name">Nama Kategori</label>
                <input class="input" type="text" id="cat_name" name="name" required maxlength="100" placeholder="Contoh: Seragam SD">

                <label class="field-label" for="cat_level">Tingkat Sekolah</label>
                <select class="input" id="cat_level" name="school_level">
                    <option value="">— Umum / semua —</option>
                    @foreach(['SD', 'SMP', 'SMA', 'Umum'] as $level)
                        <option value="{{ $level }}">{{ $level }}</option>
                    @endforeach
                </select>

                <label class="field-label" for="cat_desc">Deskripsi</label>
                <textarea class="input" id="cat_desc" name="description" rows="2"></textarea>

                <button class="btn btn-primary btn-block mt-2" type="submit">Tambah</button>
            </form>
        </div>

        <div>
            <h2 class="mb-1">Daftar Kategori</h2>
            @foreach($categories as $category)
                <div class="card category-row">
                    <form method="post" action="{{ route('admin.kategori.update', $category) }}" class="category-form">
                        @csrf
                        @method('PUT')

                        <input class="input input-inline" type="text" name="name" value="{{ $category->name }}" required maxlength="100">

                        <select class="input input-inline" name="school_level">
                            <option value="">Umum</option>
                            @foreach(['SD', 'SMP', 'SMA', 'Umum'] as $level)
                                <option value="{{ $level }}" @selected($category->school_level === $level)>{{ $level }}</option>
                            @endforeach
                        </select>

                        <label class="check-row">
                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif
                        </label>

                        <span class="muted small">{{ $category->products_count }} produk</span>

                        <button class="btn btn-sm" type="submit">Simpan</button>
                    </form>

                    <form method="post" action="{{ route('admin.kategori.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-link danger" type="submit">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Kelola Merk')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Katalog</span>
            <h1>Kelola Merk</h1>
            <p class="muted">Merk produk seragam. Merk baru bisa ditambahkan di sini atau langsung saat input produk.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card form-card">
            <h2>Tambah Merk</h2>
            <form method="post" action="{{ route('admin.merk.store') }}">
                @csrf
                <label class="field-label" for="brand_name">Nama Merk</label>
                <input class="input" type="text" id="brand_name" name="name" required maxlength="100" placeholder="Contoh: Merk Baru">

                <label class="field-label" for="brand_desc">Deskripsi</label>
                <textarea class="input" id="brand_desc" name="description" rows="2"></textarea>

                <button class="btn btn-primary btn-block mt-2" type="submit">Tambah</button>
            </form>
        </div>

        <div>
            <h2 class="mb-1">Daftar Merk</h2>
            @foreach($brands as $brand)
                <div class="card category-row">
                    <form method="post" action="{{ route('admin.merk.update', $brand) }}" class="category-form">
                        @csrf
                        @method('PUT')

                        <input class="input input-inline" type="text" name="name" value="{{ $brand->name }}" required maxlength="100">

                        <label class="check-row">
                            <input type="checkbox" name="is_active" value="1" @checked($brand->is_active)> Aktif
                        </label>

                        <span class="muted small">{{ $brand->products_count }} produk</span>

                        <button class="btn btn-sm" type="submit">Simpan</button>
                    </form>

                    <form method="post" action="{{ route('admin.merk.destroy', $brand) }}" onsubmit="return confirm('Hapus merk ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-link danger" type="submit">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
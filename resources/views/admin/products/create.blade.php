@extends('layouts.admin')

@section('title', 'Tambah Produk')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Katalog</span>
            <h1>Tambah Produk</h1>
            <p class="muted">Masukkan produk baru beserta varian ukuran dan stoknya.</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.produk.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.products.form', ['product' => null])
    </form>
@endsection

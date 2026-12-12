@extends('layouts.admin')

@section('title', 'Edit Produk')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Operasional · Katalog</span>
            <h1>Edit Produk</h1>
            <p class="muted">{{ $product->name }} · SKU {{ $product->sku }}</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.produk.update', $product) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.products.form')
    </form>
@endsection

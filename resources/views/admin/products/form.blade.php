@php
    $product = $product ?? null;
    $selectedColors = old(
        'colors',
        $product
            ? $product->variants->where('is_active', true)->pluck('color')->reject(fn ($color) => $color === 'Standar')->unique()->values()->all()
            : []
    );
    if (empty($selectedColors)) {
        $selectedColors = [\App\Models\ProductVariant::COLORS[0]];
    }
@endphp

<div class="form-grid">
    <div class="card form-card">
        <h2>Informasi Produk</h2>

        <label class="field-label" for="name">Nama Produk</label>
        <input class="input" type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required maxlength="200">

        <label class="field-label" for="sku">SKU</label>
        <input class="input" type="text" id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}" required maxlength="50">

        <label class="field-label" for="category_id">Kategori</label>
        <select class="input" id="category_id" name="category_id" required>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <label class="field-label" for="brand_id">Merk</label>
        <select class="input" id="brand_id" name="brand_id">
            <option value="">Pilih merk</option>
            @foreach($brands as $brand)
                <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product->brand_id ?? '') === (string) $brand->id)>
                    {{ $brand->name }}
                </option>
            @endforeach
        </select>
        <input class="input" type="text" name="new_brand_name" placeholder="Atau ketik nama merk baru di sini (opsional)" value="{{ old('new_brand_name') }}">
        <p class="muted small">Satu jenis seragam dapat tersedia dari beberapa merk — pelanggan bisa memfilternya di katalog.</p>

        <label class="field-label" for="price">Harga (Rp)</label>
        <input class="input" type="number" id="price" name="price" min="0" step="100" value="{{ old('price', $product->price ?? '') }}" required>

        <label class="field-label" for="school_level">Tingkat Sekolah</label>
        <select class="input" id="school_level" name="school_level" required>
            @foreach(['SD', 'SMP', 'SMA', 'Umum'] as $level)
                <option value="{{ $level }}" @selected(old('school_level', $product->school_level ?? 'Umum') === $level)>{{ $level }}</option>
            @endforeach
        </select>

        <label class="field-label" for="description">Deskripsi</label>
        <textarea class="input" id="description" name="description" rows="5" required>{{ old('description', $product->description ?? '') }}</textarea>

        <label class="field-label" for="image">Foto Produk (JPG/PNG, maks 2 MB)</label>
        <input class="input" type="file" id="image" name="image" accept="image/*">
        <p class="muted small">Kosongkan bila belum ada foto — produk otomatis memakai ilustrasi seragam.</p>
        @if($product && $product->image)
            <img class="preview-img" src="{{ $product->imageUrl() }}" alt="Foto saat ini">
        @endif

        <label class="check-row">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
            Produk aktif (tampil di katalog)
        </label>
    </div>

    <div class="card form-card">
        <h2>Varian Warna &amp; Ukuran</h2>
        <p class="muted small">Centang warna yang dijual, lalu isi stok setiap ukuran. Pelanggan memilih warna lebih dulu, kemudian ukuran yang tersedia.</p>
        <p class="muted small">Bila nama produk sudah menyebut warna (mis. <em>Kemeja Putih SMA</em>), centang hanya warna itu agar pilihan warna tidak bertentangan dengan judul. Produk multi-warna seperti <em>Sepatu Sekolah SMA</em> boleh mencentang beberapa warna.</p>

        <div class="table-wrap variant-table-wrap">
            <table class="table variant-table">
                <thead>
                <tr>
                    <th>Warna</th>
                    @foreach($sizes as $size)
                        <th>{{ $size }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody>
                @foreach($colors as $color)
                    @php($existing = $product?->variants ?? collect())
                    <tr>
                        <td class="nowrap">
                            <label class="check-row variant-color-check">
                                <input type="checkbox" name="colors[]" value="{{ $color }}" @checked(in_array($color, $selectedColors, true))>
                                <span class="color-swatch" style="background: {{ \App\Models\ProductVariant::colorHex($color) }}"></span>
                                {{ $color }}
                            </label>
                        </td>
                        @foreach($sizes as $size)
                            @php($current = $existing->first(fn ($variant) => $variant->color === $color && $variant->size === $size))
                            <td>
                                <input class="input input-qty" type="number"
                                       name="stock[{{ $color }}][{{ $size }}]"
                                       min="0" value="{{ old('stock.' . $color . '.' . $size, $current->stock ?? 0) }}"
                                       aria-label="Stok {{ $color }} ukuran {{ $size }}">
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @error('colors')<p class="field-error">{{ $message }}</p>@enderror

        <button class="btn btn-primary btn-block mt-2" type="submit">
            {{ $product ? 'Simpan Perubahan' : 'Tambah Produk' }}
        </button>
        <a class="btn btn-ghost btn-block" href="{{ route('admin.produk.index') }}">Batal</a>
    </div>
</div>

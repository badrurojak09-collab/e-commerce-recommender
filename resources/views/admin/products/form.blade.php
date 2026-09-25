@php($product = $product ?? null)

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
        @if($product && $product->image)
            <img class="preview-img" src="{{ $product->imageUrl() }}" alt="Foto saat ini">
        @endif

        <label class="check-row">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
            Produk aktif (tampil di katalog)
        </label>
    </div>

    <div class="card form-card">
        <h2>Stok per Ukuran</h2>
        <p class="muted small">Setiap produk selalu memiliki varian S, M, L, XL, XXL (skripsi memisahkan stok per ukuran).</p>

        <div class="variant-grid">
            @foreach($sizes as $size)
                @php($existing = $product?->variants->firstWhere('size', $size))
                <div class="variant-cell">
                    <label class="field-label" for="stock_{{ $size }}">Ukuran {{ $size }}</label>
                    <input class="input" type="number" id="stock_{{ $size }}" name="stock_{{ $size }}"
                           min="0" value="{{ old('stock_' . $size, $existing->stock ?? 0) }}">
                </div>
            @endforeach
        </div>

        <button class="btn btn-primary btn-block mt-2" type="submit">
            {{ $product ? 'Simpan Perubahan' : 'Tambah Produk' }}
        </button>
        <a class="btn btn-ghost btn-block" href="{{ route('admin.produk.index') }}">Batal</a>
    </div>
</div>

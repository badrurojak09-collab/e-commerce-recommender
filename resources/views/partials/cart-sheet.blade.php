<div class="sheet" id="cart-sheet" hidden>
    <div class="sheet-backdrop" data-sheet-close></div>
    <div class="sheet-panel" role="dialog" aria-modal="true" aria-labelledby="cart-sheet-title">
        <div class="sheet-head">
            <div>
                <span class="eyebrow">Tambah ke keranjang</span>
                <h3 id="cart-sheet-title" data-sheet-title>Pilih warna dan ukuran</h3>
            </div>
            <button class="sheet-close" type="button" data-sheet-close aria-label="Tutup">&times;</button>
        </div>

        <div class="sheet-body">
            <p class="field-label">Warna: <span class="picker-value" data-sheet-color-name>-</span></p>
            <div class="chip-row" data-sheet-colors></div>

            <p class="field-label">Ukuran</p>
            <div class="size-options" data-sheet-sizes></div>

            <div class="qty-row">
                <label class="field-label" for="sheet-qty">Jumlah</label>
                <input class="input input-qty" type="number" id="sheet-qty" value="1" min="1" max="1" data-sheet-qty>
            </div>

            <p class="field-error" data-sheet-note hidden></p>

            <button class="btn btn-block mt-2" type="button" data-sheet-add>
                Tambah ke Keranjang
            </button>
            <button class="btn btn-primary btn-block mt-2" type="button" data-sheet-buy>
                Beli Sekarang
            </button>
            <a class="btn btn-ghost btn-block" href="{{ route('cart.index') }}">Lihat keranjang</a>
        </div>
    </div>
</div>

<div class="toast-wrap" data-toast-wrap aria-live="polite"></div>

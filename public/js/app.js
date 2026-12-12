document.addEventListener('DOMContentLoaded', function () {
    // Star rating: toggle class untuk state hover/checked sederhana
    document.querySelectorAll('[data-star-input]').forEach(function (wrap) {
        var stars = wrap.querySelectorAll('.star');
        stars.forEach(function (star, index) {
            star.addEventListener('mouseenter', function () {
                stars.forEach(function (s, i) {
                    s.classList.toggle('hovered', i <= index);
                });
            });
            star.addEventListener('mouseleave', function () {
                stars.forEach(function (s) { s.classList.remove('hovered'); });
            });
        });
    });

    // Pemilih varian gaya marketplace: pilih warna, lalu ukuran yang tersedia.
    document.querySelectorAll('[data-variant-picker]').forEach(function (form) {
        var colorInputs = form.querySelectorAll('input[name="color_choice"]');
        var sizeOptions = form.querySelectorAll('[data-variant-color]');
        var colorName = form.querySelector('[data-color-name]');
        var qtyInput = form.querySelector('[data-qty-input]');
        var submitButton = form.querySelector('[data-add-submit]');
        var stockNote = form.querySelector('[data-stock-note]');

        // Batasi jumlah sesuai stok ukuran yang sedang dipilih.
        function syncQty() {
            if (!qtyInput) {
                return;
            }

            var checked = form.querySelector('input[name="variant_id"]:checked');
            var stock = checked ? parseInt(checked.getAttribute('data-stock'), 10) || 0 : 0;
            var max = Math.max(1, stock);

            qtyInput.max = max;
            if (parseInt(qtyInput.value, 10) > max) {
                qtyInput.value = max;
            }
        }

        // Tombol simpan hanya aktif bila warna terpilih punya ukuran siap kirim.
        function syncAvailability() {
            var checked = form.querySelector('input[name="variant_id"]:checked');
            var available = !!checked && !checked.disabled;

            if (submitButton) {
                submitButton.disabled = !available;
            }

            if (stockNote) {
                stockNote.classList.toggle('is-hidden', available);
            }

            syncQty();
        }

        function applyColor(color) {
            sizeOptions.forEach(function (option) {
                var matches = option.getAttribute('data-variant-color') === color;
                option.classList.toggle('is-hidden', !matches);

                var input = option.querySelector('input[name="variant_id"]');
                if (input && !matches) {
                    input.checked = false;
                }
            });

            var checked = form.querySelector('input[name="variant_id"]:checked');
            if (!checked || checked.getAttribute('data-color') !== color) {
                var firstAvailable = form.querySelector(
                    'input[name="variant_id"][data-color="' + color + '"]:not(:disabled)'
                );
                if (firstAvailable) {
                    firstAvailable.checked = true;
                }
            }

            if (colorName) {
                colorName.textContent = color;
            }

            syncAvailability();
        }

        colorInputs.forEach(function (input) {
            input.addEventListener('change', function () {
                applyColor(input.value);
            });
        });

        form.querySelectorAll('input[name="variant_id"]').forEach(function (input) {
            input.addEventListener('change', syncAvailability);
        });

        var initial = form.querySelector('input[name="color_choice"]:checked');
        if (initial) {
            applyColor(initial.value);
        } else {
            syncAvailability();
        }
    });
});

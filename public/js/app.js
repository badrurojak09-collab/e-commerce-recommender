document.addEventListener('DOMContentLoaded', function () {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var countEl = document.querySelector('[data-cart-count]');
    var toastWrap = document.querySelector('[data-toast-wrap]');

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

    function toast(message, isError) {
        if (!toastWrap) {
            return;
        }

        var el = document.createElement('div');
        el.className = 'toast' + (isError ? ' toast-error' : '');
        el.textContent = message;
        toastWrap.appendChild(el);

        window.setTimeout(function () {
            el.classList.add('is-leaving');
            window.setTimeout(function () { el.remove(); }, 300);
        }, 2600);
    }

    function setCartCount(count) {
        if (countEl && typeof count === 'number') {
            countEl.textContent = count;
        }
    }

    function postCart(variantId, qty) {
        var body = new FormData();
        body.append('_token', csrf);
        body.append('variant_id', variantId);
        body.append('qty', qty);

        return fetch('/keranjang', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal menambahkan ke keranjang.');
                }
                setCartCount(data.count);
                toast(data.message || 'Ditambahkan ke keranjang.');
                return data;
            });
        });
    }

    function buyNow(variantId, qty) {
        var body = new FormData();
        body.append('_token', csrf);
        body.append('variant_id', variantId);
        body.append('qty', qty);

        return fetch('/beli-sekarang', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal memproses pembelian.');
                }
                toast('Menuju checkout...');
                return data;
            });
        });
    }

    // Pemilih varian di halaman produk: tambah ke keranjang tanpa pindah halaman.
    document.querySelectorAll('form[data-variant-picker]').forEach(function (form) {
        var colorInputs = form.querySelectorAll('input[name="color_choice"]');
        var sizeOptions = form.querySelectorAll('[data-variant-color]');
        var colorName = form.querySelector('[data-color-name]');
        var qtyInput = form.querySelector('[data-qty-input]');
        var submitButton = form.querySelector('[data-add-submit]');
        var buyButton = form.querySelector('[data-buy-now]');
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

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var checked = form.querySelector('input[name="variant_id"]:checked');
            if (!checked) {
                toast('Pilih warna dan ukuran dulu.', true);
                return;
            }

            var qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;
            var isBuyNow = event.submitter && event.submitter.hasAttribute('data-buy-now');
            var activeButton = isBuyNow ? buyButton : submitButton;
            var originalLabel = activeButton ? activeButton.textContent : '';

            if (activeButton) {
                activeButton.disabled = true;
                activeButton.textContent = isBuyNow ? 'Memproses...' : 'Menambahkan...';
            }

            var request = isBuyNow ? buyNow(checked.value, qty) : postCart(checked.value, qty);
            request
                .then(function (data) {
                    if (isBuyNow) {
                        window.location.href = (data && data.redirect) ? data.redirect : '/checkout';
                    }
                })
                .catch(function (error) {
                    toast(error.message, true);
                })
                .finally(function () {
                    if (activeButton) {
                        activeButton.disabled = false;
                        activeButton.textContent = originalLabel;
                        syncAvailability();
                    }
                });
        });
    });

    // Pemilih cepat di kartu produk: pilih warna dan ukuran, lalu tambah tanpa pindah halaman.
    var sheet = document.querySelector('#cart-sheet');
    if (sheet) {
        var sheetTitle = sheet.querySelector('[data-sheet-title]');
        var sheetColorName = sheet.querySelector('[data-sheet-color-name]');
        var colorsWrap = sheet.querySelector('[data-sheet-colors]');
        var sizesWrap = sheet.querySelector('[data-sheet-sizes]');
        var qtyField = sheet.querySelector('[data-sheet-qty]');
        var addButton = sheet.querySelector('[data-sheet-add]');
        var buyNowButton = sheet.querySelector('[data-sheet-buy]');
        var note = sheet.querySelector('[data-sheet-note]');
        var data = null;
        var currentColor = null;

        function closeSheet() {
            sheet.hidden = true;
            document.body.classList.remove('sheet-open');
        }

        function openSheet() {
            sheet.hidden = false;
            document.body.classList.add('sheet-open');
        }

        function currentVariant() {
            var input = sizesWrap.querySelector('input[name="sheet_variant"]:checked');
            return input ? {
                id: input.value,
                stock: parseInt(input.getAttribute('data-stock'), 10) || 0
            } : null;
        }

        function syncQtyLimit() {
            var variant = currentVariant();
            var max = variant ? Math.max(1, variant.stock) : 1;
            qtyField.max = max;
            if (parseInt(qtyField.value, 10) > max) {
                qtyField.value = max;
            }
            addButton.disabled = !variant || variant.stock < 1;
            if (buyNowButton) {
                buyNowButton.disabled = !variant || variant.stock < 1;
            }
            note.hidden = !!(variant && variant.stock > 0);
            if (!variant || variant.stock < 1) {
                note.textContent = 'Ukuran ini sedang habis. Pilih ukuran lain.';
            }
        }

        function renderSizes(color) {
            sizesWrap.innerHTML = '';
            currentColor = color;
            var firstAvailable = null;

            if (sheetColorName) {
                sheetColorName.textContent = color;
            }

            (data.sizes || []).forEach(function (variant) {
                if (variant.color !== color) {
                    return;
                }

                var label = document.createElement('label');
                label.className = 'size-option' + (variant.stock > 0 ? '' : ' disabled');

                var input = document.createElement('input');
                input.type = 'radio';
                input.name = 'sheet_variant';
                input.value = variant.id;
                input.setAttribute('data-stock', variant.stock);
                if (variant.stock > 0 && !firstAvailable) {
                    input.checked = true;
                    firstAvailable = variant;
                }
                if (variant.stock < 1) {
                    input.disabled = true;
                }
                input.addEventListener('change', syncQtyLimit);

                var size = document.createElement('span');
                size.textContent = variant.size;

                var small = document.createElement('small');
                small.textContent = variant.stock > 0 ? variant.stock + ' pcs' : 'Habis';

                label.appendChild(input);
                label.appendChild(size);
                label.appendChild(small);
                sizesWrap.appendChild(label);
            });

            if (!firstAvailable) {
                qtyField.value = 1;
            }

            syncQtyLimit();
        }

        function renderColors() {
            colorsWrap.innerHTML = '';
            var firstAvailable = null;

            (data.colors || []).forEach(function (color) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'color-chip' + (color.stock > 0 ? '' : ' is-out');
                button.disabled = color.stock < 1;
                button.setAttribute('data-color', color.name);

                var swatch = document.createElement('span');
                swatch.className = 'color-swatch';
                swatch.style.background = color.hex;

                var text = document.createElement('span');
                text.textContent = color.name;

                button.appendChild(swatch);
                button.appendChild(text);

                button.addEventListener('click', function () {
                    colorsWrap.querySelectorAll('.color-chip').forEach(function (chip) {
                        chip.classList.toggle('is-active', chip === button);
                    });
                    renderSizes(color.name);
                });

                if (color.stock > 0 && !firstAvailable) {
                    firstAvailable = color;
                }

                colorsWrap.appendChild(button);
            });

            if (firstAvailable) {
                var active = colorsWrap.querySelector('[data-color="' + firstAvailable.name + '"]');
                if (active) {
                    active.classList.add('is-active');
                }
                renderSizes(firstAvailable.name);
            } else {
                sizesWrap.innerHTML = '';
                syncQtyLimit();
            }
        }

        document.querySelectorAll('[data-quick-add]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (button.disabled) {
                    return;
                }

                if (sheetTitle) {
                    sheetTitle.textContent = button.getAttribute('data-quick-add-name') || 'Pilih warna dan ukuran';
                }
                colorsWrap.innerHTML = '';
                sizesWrap.innerHTML = '';
                qtyField.value = 1;
                note.hidden = true;
                openSheet();

                fetch(button.getAttribute('data-quick-add'), {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(function (response) { return response.json(); })
                    .then(function (json) {
                        data = json;
                        renderColors();
                    })
                    .catch(function () {
                        toast('Gagal memuat varian produk.', true);
                        closeSheet();
                    });
            });
        });

        sheet.querySelectorAll('[data-sheet-close]').forEach(function (el) {
            el.addEventListener('click', closeSheet);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !sheet.hidden) {
                closeSheet();
            }
        });

        qtyField.addEventListener('change', syncQtyLimit);

        addButton.addEventListener('click', function () {
            var variant = currentVariant();
            if (!variant) {
                return;
            }

            var qty = parseInt(qtyField.value, 10) || 1;
            addButton.disabled = true;
            addButton.textContent = 'Menambahkan...';

            postCart(variant.id, qty)
                .then(function () {
                    closeSheet();
                })
                .catch(function (error) {
                    note.hidden = false;
                    note.textContent = error.message;
                })
                .finally(function () {
                    addButton.disabled = false;
                    addButton.textContent = 'Tambah ke Keranjang';
                });
        });

        if (buyNowButton) {
            buyNowButton.addEventListener('click', function () {
                var variant = currentVariant();
                if (!variant) {
                    return;
                }

                var qty = parseInt(qtyField.value, 10) || 1;
                buyNowButton.disabled = true;
                buyNowButton.textContent = 'Memproses...';

                buyNow(variant.id, qty)
                    .then(function (data) {
                        closeSheet();
                        window.location.href = (data && data.redirect) ? data.redirect : '/checkout';
                    })
                    .catch(function (error) {
                        note.hidden = false;
                        note.textContent = error.message;
                    })
                    .finally(function () {
                        buyNowButton.disabled = false;
                        buyNowButton.textContent = 'Beli Sekarang';
                    });
            });
        }
    }

    // Checkout: isi alamat baru otomatis memilih opsi "alamat baru".
    var addressSelect = document.querySelector('[data-address-select]');
    if (addressSelect) {
        var newFields = document.querySelector('.address-new');
        if (newFields) {
            newFields.addEventListener('input', function () {
                addressSelect.value = '';
            });
            addressSelect.addEventListener('change', function () {
                if (addressSelect.value === '') {
                    newFields.open = true;
                }
            });
        }
    }
});

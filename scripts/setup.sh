#!/bin/sh
# ---------------------------------------------------------------------------
# Toko Sinar Jaya — instalasi & inisialisasi. Idempoten: aman dijalankan ulang.
#
#   1. composer install            dependensi PHP (Laravel)
#   2. virtualenv + requirements   dependensi engine (FastAPI, pandas, numpy)
#   3. migrate + seed              skema database dan data contoh
#   4. storage:link                foto produk
#   5. train.py                    model awal (similarity matrix + MAE)
#
# Prasyarat: PHP 8.1+, Composer, MySQL/MariaDB, Python 3.10+.
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$ROOT"
ENGINE="$ROOT/recommendation-engine"

log() { printf '[setup] %s\n' "$*"; }

# --- 1. Dependensi PHP ------------------------------------------------------
if [ ! -d vendor ]; then
    log "Menjalankan composer install"
    composer install --no-interaction --prefer-dist
fi

# --- 2. Dependensi engine ---------------------------------------------------
if [ ! -d "$ENGINE/.venv" ]; then
    log "Membuat virtualenv untuk recommendation engine"
    python3 -m venv "$ENGINE/.venv"
fi

log "Memasang dependensi Python"
"$ENGINE/.venv/bin/python" -m pip install --quiet --upgrade pip
"$ENGINE/.venv/bin/python" -m pip install --quiet -r "$ENGINE/requirements.txt"

# --- 3. Bootstrap Laravel ---------------------------------------------------
sh "$ROOT/scripts/make-env.sh"

[ -e public/storage ] || php artisan storage:link

log "Menjalankan migrasi"
php artisan migrate --force

products=$(php artisan tinker --execute="echo \App\Models\Product::withTrashed()->count();" 2>/dev/null | tr -d '[:space:]')
if [ "${products:-0}" = "0" ]; then
    log "Mengisi data contoh (seeder)"
    php artisan db:seed --force
else
    log "Data sudah ada (${products} produk) — seeder dilewati."
fi

# --- 4. Model awal ----------------------------------------------------------
log "Melatih model rekomendasi awal"
"$ENGINE/.venv/bin/python" "$ENGINE/scripts/train.py" \
    || log "Latihan awal dilewati (data rating belum mencukupi)."

log "Selesai. Jalankan aplikasi dengan: sh ./scripts/start.sh"

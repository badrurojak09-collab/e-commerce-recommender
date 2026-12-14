#!/bin/sh
# ---------------------------------------------------------------------------
# Toko Sinar Jaya - memperbarui aplikasi lokal ke versi terbaru dari GitHub.
#
# Pakai di Linux, macOS, atau Git Bash (Windows). Jalankan dari mana saja:
#   sh scripts/update.sh
#
# Skrip ini melakukan hal yang sama seperti skrip Termux, tetapi untuk laptop:
#   1. ambil kode terbaru dari GitHub
#   2. pertahankan .env, database, foto produk, vendor, dan .venv
#   3. jalankan migrasi database, storage:link, dan pembersihan cache
#
# .env dan foto produk tidak ikut tertimpa karena keduanya tidak disimpan di
# repositori. Skrip tetap membuat salinan .env di folder induk sebelum update.
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$ROOT"

REPO_URL=${REPO_URL:-https://github.com/badrurojak09-collab/e-commerce-recommender.git}
BRANCH=${BRANCH:-main}

log() { printf '[update] %s\n' "$*"; }
fail() { printf '[update] GAGAL: %s\n' "$*" >&2; exit 1; }

# --- 1. Git -----------------------------------------------------------------
command -v git >/dev/null 2>&1 || fail "Git belum terpasang. Pasang Git dulu, lalu jalankan ulang skrip ini."

if [ ! -d .git ]; then
    log "Folder ini belum memakai Git. Menyiapkan..."
    git init -q
    git remote add origin "$REPO_URL"
else
    log "Folder Git sudah ada. Memakai remote yang terpasang."
fi

# --- 2. Cadangan .env -------------------------------------------------------
STAMP=$(date +%Y%m%d-%H%M%S)
BACKUP="$ROOT/../sinar-jaya-backup-$STAMP"
if [ -f .env ]; then
    mkdir -p "$BACKUP"
    cp .env "$BACKUP/.env"
    log "Salinan .env disimpan di $BACKUP"
fi

# --- 3. Ambil versi terbaru -------------------------------------------------
log "Mengambil versi terbaru dari GitHub ($BRANCH)..."
git fetch origin "$BRANCH" || fail "Tidak bisa menghubungi GitHub. Periksa koneksi internet."

log "Memasang kode terbaru. Perubahan manual pada kode akan ditimpa."
git reset --hard "origin/$BRANCH" || fail "Gagal memasang kode terbaru."

# --- 4. Kembalikan .env bila hilang ----------------------------------------
if [ ! -f .env ] && [ -f "$BACKUP/.env" ]; then
    cp "$BACKUP/.env" .env
    log ".env dikembalikan dari cadangan."
fi

# --- 5. Dependensi PHP ------------------------------------------------------
if [ ! -f vendor/autoload.php ]; then
    if command -v composer >/dev/null 2>&1; then
        log "Memasang dependensi PHP (butuh internet)..."
        composer install --no-interaction --prefer-dist --no-progress
    else
        log "PERINGATAN: vendor/ belum ada dan Composer tidak ditemukan. Jalankan composer install."
    fi
else
    log "Dependensi PHP (vendor/) sudah ada - dilewati."
fi

# --- 6. Siapkan folder dan database ----------------------------------------
mkdir -p storage/framework/sessions storage/framework/views \
         storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

if command -v php >/dev/null 2>&1; then
    [ -e public/storage ] || php artisan storage:link >/dev/null 2>&1 || true
    log "Memperbarui tabel database..."
    php artisan migrate --force >/dev/null 2>&1 || log "PERINGATAN: migrasi gagal. Periksa pengaturan DB pada .env."
    log "Membersihkan cache lama..."
    php artisan optimize:clear >/dev/null 2>&1 || true
else
    log "PERINGATAN: php tidak ditemukan. Jalankan perintah ini di terminal Laragon:"
    log "  php artisan migrate --force"
    log "  php artisan storage:link"
    log "  php artisan optimize:clear"
fi

log "Selesai. Aplikasi sudah versi terbaru."
log "Jalankan aplikasi: sh scripts/start.sh (Linux/macOS) atau buka Laragon (Windows)."

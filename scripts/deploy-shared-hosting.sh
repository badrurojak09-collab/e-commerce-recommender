#!/bin/sh
#
# Skrip onlinekan Toko Sinar Jaya di shared hosting cPanel (tanpa Python).
#
# Jalankan dari folder proyek, di Terminal cPanel:
#   sh scripts/deploy-shared-hosting.sh
#
# Atau isi semua jawaban lewat argumen (tanpa tanya-jawab):
#   sh scripts/deploy-shared-hosting.sh \
#     --url=https://e-commerce.pb4k.my.id \
#     --db-name=user_sinarjaya --db-user=user_sinar \
#     --db-pass='password' --seed --yes
#
# Argumen:
#   --url=ALAMAT       Alamat situs, mis. https://e-commerce.pb4k.my.id
#   --db-name=NAMA     Nama database MySQL
#   --db-user=USER     User database MySQL
#   --db-pass=PASS     Password user database
#   --db-host=HOST     Host database (bawaan: localhost)
#   --seed             Isi data contoh (produk, akun demo)
#   --no-seed          Tanpa data contoh
#   --skip-train       Jangan latih model rekomendasi
#   --yes              Jangan minta konfirmasi
#   --dry-run          Tampilkan langkah tanpa mengubah apa pun
#
# Skrip ini hanya mengubah: .env, isi database, public/storage, isi cache,
# dan izin folder storage. Foto produk dan data lama tidak dihapus.

set -eu

PROJECT_URL=""
DB_NAME=""
DB_USER=""
DB_PASS=""
DB_HOST="localhost"
SEED=""
SKIP_TRAIN=0
ASSUME_YES=0
DRY_RUN=0

for ARG in "$@"; do
    case "$ARG" in
        --url=*) PROJECT_URL=${ARG#*=} ;;
        --db-name=*) DB_NAME=${ARG#*=} ;;
        --db-user=*) DB_USER=${ARG#*=} ;;
        --db-pass=*) DB_PASS=${ARG#*=} ;;
        --db-host=*) DB_HOST=${ARG#*=} ;;
        --seed) SEED="y" ;;
        --no-seed) SEED="n" ;;
        --skip-train) SKIP_TRAIN=1 ;;
        --yes) ASSUME_YES=1 ;;
        --dry-run) DRY_RUN=1 ;;
        -h|--help)
            sed -n '2,32p' "$0" | sed 's/^# \{0,1\}//'
            exit 0
            ;;
        *)
            echo "Argumen tidak dikenal: $ARG" >&2
            echo "Jalankan 'sh $0 --help' untuk daftar argumen." >&2
            exit 1
            ;;
    esac
done

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
ROOT=$(dirname "$SCRIPT_DIR")
cd "$ROOT"

step() {
    printf '\n[%s] %s\n' "$1" "$2"
}

ok() {
    printf '     ok: %s\n' "$1"
}

fail() {
    printf '\nGAGAL: %s\n' "$1" >&2
    exit 1
}

ask() {
    # ask "Pertanyaan" "jawaban bawaan"
    if [ -n "${2:-}" ]; then
        printf '     %s [%s]: ' "$1" "$2" >&2
    else
        printf '     %s: ' "$1" >&2
    fi
    read -r ANSWER || ANSWER=""
    if [ -z "$ANSWER" ]; then
        ANSWER=${2:-}
    fi
    printf '%s' "$ANSWER"
}

ask_secret() {
    printf '     %s: ' "$1" >&2
    if [ -t 0 ]; then
        stty -echo 2>/dev/null || true
        read -r ANSWER || ANSWER=""
        stty echo 2>/dev/null || true
        printf '\n' >&2
    else
        read -r ANSWER || ANSWER=""
    fi
    printf '%s' "$ANSWER"
}

confirm() {
    if [ "$ASSUME_YES" -eq 1 ]; then
        return 0
    fi
    printf '     %s [y/N]: ' "$1" >&2
    read -r ANSWER || ANSWER=""
    case "$ANSWER" in
        y|Y|ya|YA) return 0 ;;
        *) return 1 ;;
    esac
}

run() {
    # run "perintah" "argumen" ...
    if [ "$DRY_RUN" -eq 1 ]; then
        printf '     (dry-run) %s\n' "$*"
        return 0
    fi
    "$@" || fail "perintah gagal: $*"
}

find_php() {
    for CANDIDATE in php /usr/local/bin/php \
        /opt/cpanel/ea-php83/root/usr/bin/php \
        /opt/cpanel/ea-php82/root/usr/bin/php \
        /opt/cpanel/ea-php81/root/usr/bin/php \
        ea-php83 ea-php82 ea-php81; do
        if command -v "$CANDIDATE" >/dev/null 2>&1; then
            printf '%s' "$CANDIDATE"
            return 0
        fi
    done
    return 1
}

escape_double() {
    printf '%s' "$1" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g'
}

# ---------------------------------------------------------------------------
# 1. Periksa folder dan PHP
# ---------------------------------------------------------------------------
step 1 "Periksa folder proyek dan PHP"

[ -f artisan ] || fail "File artisan tidak ditemukan. Jalankan skrip ini dari folder proyek (mis. sh scripts/deploy-shared-hosting.sh)."
[ -d app ] || fail "Folder app/ tidak ditemukan. Ini bukan folder proyek Laravel."
[ -d public ] || fail "Folder public/ tidak ditemukan."
ok "folder proyek: $ROOT"

PHP=$(find_php) || fail "PHP tidak ditemukan. Minta hosting mengaktifkan PHP 8.1+ atau jalankan 'which php' di Terminal."
ok "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

"$PHP" -r 'exit(version_compare(PHP_VERSION, "8.1.0", ">=") ? 0 : 1);' \
    || fail "Versi PHP terlalu lama. Di cPanel buka Select PHP Version dan pilih 8.1 atau lebih baru."

MISSING=""
for EXT in mbstring openssl pdo pdo_mysql fileinfo tokenizer xml ctype json curl; do
    "$PHP" -m 2>/dev/null | tr 'A-Z' 'a-z' | grep -qx "$EXT" || MISSING="$MISSING $EXT"
done

if [ -n "$MISSING" ]; then
    fail "Ekstensi PHP belum aktif:$MISSING. Aktifkan di Select PHP Version lalu ulangi."
fi
ok "ekstensi PHP lengkap"

if [ ! -f vendor/autoload.php ]; then
    step 1b "Folder vendor/ belum ada, mencoba composer install"
    # --no-scripts dipakai karena banyak shared hosting mematikan proc_open,
    # sehingga Composer tidak bisa menjalankan 'artisan package:discover'.
    if command -v composer >/dev/null 2>&1; then
        run composer install --no-scripts --no-dev --optimize-autoloader --no-interaction
    elif [ -f composer.phar ]; then
        run "$PHP" composer.phar install --no-scripts --no-dev --optimize-autoloader --no-interaction
    else
        fail "vendor/ tidak ada dan Composer tidak ditemukan. Unggah folder vendor/ dari komputer lokal."
    fi
fi
ok "vendor/ tersedia"

if [ ! -f bootstrap/cache/packages.php ] && [ "$DRY_RUN" -eq 0 ]; then
    if ! "$PHP" artisan package:discover >/dev/null 2>&1; then
        printf '     catatan: package:discover gagal, Laravel akan membuatnya sendiri saat halaman pertama dibuka.\n'
    fi
fi

# ---------------------------------------------------------------------------
# 2. Kumpulkan pengaturan
# ---------------------------------------------------------------------------
step 2 "Kumpulkan pengaturan situs dan database"

if [ -z "$PROJECT_URL" ]; then
    PROJECT_URL=$(ask "Alamat situs (mulai https://)" "")
fi

case "$PROJECT_URL" in
    http://*|https://*) ;;
    *) fail "Alamat situs harus dimulai http:// atau https:// (isi: '$PROJECT_URL')." ;;
esac

if [ -z "$DB_NAME" ]; then
    DB_NAME=$(ask "Nama database" "")
fi
[ -n "$DB_NAME" ] || fail "Nama database wajib diisi. Lihat cPanel > MySQL Databases."

if [ -z "$DB_USER" ]; then
    DB_USER=$(ask "User database" "")
fi
[ -n "$DB_USER" ] || fail "User database wajib diisi."

if [ -z "$DB_PASS" ]; then
    DB_PASS=$(ask_secret "Password database")
fi

case "$DB_PASS" in
    *'$'*) fail "Password mengandung karakter \$ yang bisa salah dibaca file .env. Ganti password database ke huruf/angka/simbol lain, lalu ulangi." ;;
esac

if [ -z "$DB_PASS" ]; then
    fail "Password database kosong. Bila user database memang tanpa password, minta hosting memasang password."
fi

if [ -z "$SEED" ]; then
    if confirm "Isi data contoh (produk, akun demo)? Pilih y untuk database baru, n bila data sudah diimpor."; then
        SEED="y"
    else
        SEED="n"
    fi
fi

printf '\n     Ringkasan:\n'
printf '       Alamat   : %s\n' "$PROJECT_URL"
printf '       Database : %s (user %s, host %s)\n' "$DB_NAME" "$DB_USER" "$DB_HOST"
printf '       Data contoh: %s\n' "$SEED"
printf '       Latih model: %s\n' "$([ "$SKIP_TRAIN" -eq 1 ] && echo tidak || echo ya)"

if ! confirm "Lanjutkan?"; then
    echo "     Dibatalkan. Tidak ada yang diubah."
    exit 0
fi

# ---------------------------------------------------------------------------
# 3. Tulis .env
# ---------------------------------------------------------------------------
step 3 "Siapkan file .env"

APP_KEY_LINE="APP_KEY="

if [ -f .env ]; then
    BACKUP=".env.backup.$(date +%Y%m%d-%H%M%S)"
    if [ "$DRY_RUN" -eq 0 ]; then
        cp .env "$BACKUP"
    fi
    ok "file .env lama disalin ke $BACKUP"

    OLD_KEY=$(grep '^APP_KEY=' .env | head -n 1 | cut -d '=' -f 2- || true)
    case "$OLD_KEY" in
        ""|"base64:") ;;
        *) APP_KEY_LINE="APP_KEY=$OLD_KEY" ;;
    esac
fi

ENV_CONTENT="APP_NAME=\"Toko Sinar Jaya\"
APP_ENV=production
APP_DEBUG=false
APP_URL=$PROJECT_URL
$APP_KEY_LINE
LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=$DB_HOST
DB_PORT=3306
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=\"$(escape_double "$DB_PASS")\"

CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public

RECOMMENDATION_ENGINE=php
RECOMMENDATION_TRAIN_BUDGET=12
"

if [ "$DRY_RUN" -eq 1 ]; then
    printf '     (dry-run) tulis .env:\n'
    printf '%s\n' "$ENV_CONTENT" | sed 's/^/       /'
else
    printf '%s' "$ENV_CONTENT" > .env
    chmod 600 .env
fi
ok "file .env siap"

run "$PHP" artisan config:clear

if [ -z "${OLD_KEY:-}" ] || [ "${OLD_KEY:-}" = "base64:" ]; then
    step 3b "Buat APP_KEY"
    run "$PHP" artisan key:generate --force
else
    ok "APP_KEY dari .env lama dipakai ulang"
fi

# ---------------------------------------------------------------------------
# 4. Uji koneksi database
# ---------------------------------------------------------------------------
step 4 "Uji koneksi database"

if [ "$DRY_RUN" -eq 0 ]; then
    # Uji koneksi langsung lewat PDO. 'migrate:status' tidak dipakai karena
    # perintah itu keluar dengan kode 1 saat tabel migrations belum ada,
    # sehingga database baru terlihat seolah gagal.
    DB_MESSAGE=""
    DB_OK=1
    DB_MESSAGE=$("$PHP" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $app->make("db")->connection()->getPdo(); echo "PDO siap";' 2>&1) || DB_OK=0

    if [ "$DB_OK" -eq 0 ]; then
        printf '     pesan dari PHP:\n'
        printf '%s\n' "$DB_MESSAGE" \
            | grep -i 'SQLSTATE\|Access denied\|Connection refused\|Unknown database\|could not find driver' \
            | awk '!seen[$0]++' | head -n 2 | sed 's/^/       /' || true
        printf '%s\n' "$DB_MESSAGE" | head -n 2 | sed 's/^/       /'
        fail "Tidak bisa terhubung ke database $DB_NAME dengan user $DB_USER. Periksa password, dan pastikan user sudah ditambahkan ke database dengan All Privileges."
    fi
    ok "database terjangkau"
else
    ok "database terjangkau (dry-run)"
fi

# ---------------------------------------------------------------------------
# 5. Buat tabel dan data
# ---------------------------------------------------------------------------
step 5 "Buat tabel database"

if [ "$SEED" = "y" ]; then
    run "$PHP" artisan migrate --seed --force
else
    run "$PHP" artisan migrate --force
fi
ok "tabel siap"

# ---------------------------------------------------------------------------
# 6. Tautan foto produk
# ---------------------------------------------------------------------------
step 6 "Buat tautan folder foto (public/storage)"

if [ -L public/storage ]; then
    ok "tautan public/storage sudah ada"
elif [ "$DRY_RUN" -eq 1 ]; then
    printf '     (dry-run) %s artisan storage:link\n' "$PHP"
else
    if "$PHP" artisan storage:link >/dev/null 2>&1; then
        ok "tautan public/storage dibuat"
    else
        echo "     Peringatan: tautan gagal dibuat. Buka https://ALAMAT/buat-tautan-storage.php?kunci=sinarjaya lalu hapus berkas itu."
    fi
fi

# ---------------------------------------------------------------------------
# 7. Latih model rekomendasi
# ---------------------------------------------------------------------------
if [ "$SKIP_TRAIN" -eq 1 ]; then
    step 7 "Latih model rekomendasi (dilewati)"
else
    step 7 "Latih model rekomendasi"
    if [ "$DRY_RUN" -eq 1 ]; then
        printf '     (dry-run) %s artisan recommendation:train\n' "$PHP"
    else
        if ! "$PHP" artisan recommendation:train; then
            echo "     Peringatan: training gagal (mungkin rating masih sedikit)."
            echo "     Aplikasi tetap jalan dengan rekomendasi produk terlaris."
        fi
    fi
fi

# ---------------------------------------------------------------------------
# 8. Izin folder dan cache
# ---------------------------------------------------------------------------
step 8 "Atur izin folder dan bersihkan cache"

if [ "$DRY_RUN" -eq 0 ]; then
    chmod -R u+rwX storage bootstrap/cache 2>/dev/null || true
    find storage bootstrap/cache -type d -exec chmod 755 {} + 2>/dev/null || true
    find storage bootstrap/cache -type f -exec chmod 644 {} + 2>/dev/null || true
fi
ok "izin folder storage dan bootstrap/cache diatur"

run "$PHP" artisan optimize:clear
ok "cache dibersihkan"

# ---------------------------------------------------------------------------
# Selesai
# ---------------------------------------------------------------------------
printf '\n=== Selesai ===\n\n'
printf 'Alamat situs : %s\n' "$PROJECT_URL"
printf 'Admin        : admin@sinarjaya.test / password\n'
printf 'Konsumen     : budi@sinarjaya.test / password\n\n'
printf 'Periksa satu per satu:\n'
printf '  1. Beranda terbuka dan foto produk muncul.\n'
printf '  2. Login admin, buka menu Recommendation Engine.\n'
printf '  3. Versi model dan MAE tampil (bukan "belum siap").\n'
printf '  4. Login konsumen, buka /rekomendasi.\n'
printf '  5. Tambah ke keranjang tanpa memuat ulang halaman.\n'
printf '  6. Checkout sampai pesanan dibuat.\n\n'
printf 'Bila halaman putih atau error 500:\n'
printf '  - Pastikan document root subdomain menunjuk ke folder public/ proyek.\n'
printf '  - Lihat storage/logs/laravel.log untuk pesan terakhir.\n'
printf '  - Jalankan lagi: %s artisan optimize:clear\n' "$PHP"

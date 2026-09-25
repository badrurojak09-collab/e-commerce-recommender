#!/bin/sh
# ---------------------------------------------------------------------------
# Membuat .env dengan nilai bawaan proyek bila belum ada, lalu membuat APP_KEY.
# Dipakai oleh scripts/setup.sh dan scripts/start.sh.
#
# Nilai environment yang sudah ada (mis. dari .env.local pada lingkungan
# terkelola) selalu menang atas isi .env, jadi file ini hanya jaring pengaman
# untuk menjalankan proyek dari nol. Ubah kredensial DB di sini bila perlu.
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$ROOT"

if [ -f .env ]; then
    exit 0
fi

printf '[env] Membuat .env dengan nilai bawaan proyek\n'

cat > .env <<'ENVFILE'
APP_NAME="Toko Sinar Jaya"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

# Database — dipakai bersama oleh web (Laravel) dan recommendation engine.
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sinar_jaya
DB_USERNAME=sinar
DB_PASSWORD=

# Recommendation engine (FastAPI, hanya diakses dari internal/loopback).
RECOMMENDATION_API_URL=http://127.0.0.1:8002

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@sinarjaya.test"
MAIL_FROM_NAME="${APP_NAME}"
ENVFILE

php artisan key:generate --ansi >/dev/null 2>&1 || true

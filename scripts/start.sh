#!/bin/sh
# ---------------------------------------------------------------------------
# Toko Sinar Jaya — menjalankan seluruh layanan dalam satu perintah.
#
#   1. MySQL                 — satu database untuk web dan engine
#   2. Web app               — Laravel + Blade           (publik :$PORT)
#   3. Recommendation engine — FastAPI + Item-Based CF   (loopback saja)
#
# Web dijalankan LEBIH DULU daripada engine: lingkungan sandbox mengekspos port
# dari listener pertama yang muncul, jadi port web ($PORT, default 8001) yang
# diteruskan ke luar. Engine tetap di loopback dan diakses Laravel lewat
# RECOMMENDATION_API_URL, sehingga tidak perlu diekspos.
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$ROOT"

WEB_PORT=${PORT:-8001}
ENGINE_PORT=${ENGINE_PORT:-8002}
ENGINE_HOST=${ENGINE_HOST:-127.0.0.1}

log() { printf '[start] %s\n' "$*"; }

# --- 1. MySQL --------------------------------------------------------------
if mysqladmin ping --silent >/dev/null 2>&1; then
    log "MySQL sudah berjalan."
else
    log "Menjalankan MySQL..."
    command -v service >/dev/null 2>&1 && service mysql start >/dev/null 2>&1 || true

    i=0
    while [ "$i" -lt 30 ]; do
        mysqladmin ping --silent >/dev/null 2>&1 && break
        sleep 1
        i=$((i + 1))
    done

    if mysqladmin ping --silent >/dev/null 2>&1; then
        log "MySQL siap."
    else
        log "PERINGATAN: MySQL belum merespons. Periksa DB_* pada .env."
    fi
fi

# --- 2. Bootstrap web ------------------------------------------------------
sh "$ROOT/scripts/make-env.sh"

[ -e public/storage ] || php artisan storage:link >/dev/null 2>&1 || true

# --- 3. Web -----------------------------------------------------------------
# Samakan URL engine dengan port yang benar-benar dipakai di bawah, agar tidak
# bergantung pada isi berkas .env.
export RECOMMENDATION_API_URL="http://$ENGINE_HOST:$ENGINE_PORT"

log "Menjalankan web app pada http://0.0.0.0:$WEB_PORT"
php artisan serve --host=0.0.0.0 --port="$WEB_PORT" &
WEB_PID=$!

# Tunggu sampai web benar-benar mendengarkan sebelum engine dijalankan: port
# listener pertama yang terdeteksi itulah yang diekspos oleh lingkungan sandbox.
i=0
while [ "$i" -lt 60 ]; do
    curl -sf "http://127.0.0.1:$WEB_PORT/" >/dev/null 2>&1 && break
    sleep 0.5
    i=$((i + 1))
done

# --- 4. Recommendation engine ----------------------------------------------
if [ -x "$ROOT/recommendation-engine/.venv/bin/uvicorn" ]; then
    UVICORN="$ROOT/recommendation-engine/.venv/bin/uvicorn"
else
    UVICORN=uvicorn
fi

log "Menjalankan recommendation engine pada http://$ENGINE_HOST:$ENGINE_PORT"
(
    cd "$ROOT/recommendation-engine"
    exec "$UVICORN" main:app --host "$ENGINE_HOST" --port "$ENGINE_PORT" --log-level warning
) &
ENGINE_PID=$!

cleanup() {
    log "Menghentikan layanan..."
    kill "$WEB_PID" "$ENGINE_PID" 2>/dev/null || true
    wait "$WEB_PID" "$ENGINE_PID" 2>/dev/null || true
}
trap cleanup INT TERM EXIT

wait "$WEB_PID"

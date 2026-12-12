#!/bin/sh
# ---------------------------------------------------------------------------
# Menjalankan recommendation engine (FastAPI) di host, dengan konfigurasi DB
# yang diambil otomatis dari berkas .env proyek.
#
# Dipakai bersama Lerd: web Laravel berjalan di dalam container (nginx +
# PHP-FPM), sedangkan engine Python berjalan di host. Karena itu:
#   - DB_HOST dipaksa 127.0.0.1 (hostname "lerd-mysql" hanya dikenal di dalam
#     container; MySQL Lerd diekspos ke host pada 127.0.0.1:3306).
#   - Engine mendengarkan 0.0.0.0 agar dapat dijangkau container lewat
#     host.containers.internal.
#
# Pemakaian:
#   sh ./scripts/lerd-engine.sh              # port 8002
#   ENGINE_PORT=8010 sh ./scripts/lerd-engine.sh
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
ENGINE="$ROOT/recommendation-engine"
PORT=${ENGINE_PORT:-8002}

[ -f "$ROOT/.env" ] || { echo "[engine] .env tidak ditemukan di $ROOT"; exit 1; }

set -a
. "$ROOT/.env"
set +a

# Nilai dari .env hanya dipakai untuk kredensial & nama database; alamat host
# selalu loopback karena engine berjalan di mesin yang sama dengan port MySQL.
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_USERNAME=${DB_USERNAME:-root}

if [ -x "$ENGINE/.venv/bin/uvicorn" ]; then
    UVICORN="$ENGINE/.venv/bin/uvicorn"
elif command -v uvicorn >/dev/null 2>&1; then
    UVICORN=uvicorn
else
    echo "[engine] uvicorn tidak ditemukan. Siapkan venv di recommendation-engine/.venv" >&2
    exit 1
fi

echo "[engine] DB ${DB_DATABASE:-?} @ $DB_HOST:$DB_PORT, mendengarkan 0.0.0.0:$PORT"

cd "$ENGINE"
exec "$UVICORN" main:app --host 0.0.0.0 --port "$PORT" --log-level warning

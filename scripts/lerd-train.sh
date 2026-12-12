#!/bin/sh
# ---------------------------------------------------------------------------
# Melatih (ulang) model Item-Based Collaborative Filtering memakai konfigurasi
# DB dari .env proyek, dengan DB_HOST dipaksa 127.0.0.1 agar cocok dengan MySQL
# milik Lerd yang diekspos ke host.
#
# Pemakaian:
#   sh ./scripts/lerd-train.sh
#   sh ./scripts/lerd-train.sh --limit 5      # argumen diteruskan ke train.py
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

[ -f "$ROOT/.env" ] || { echo "[train] .env tidak ditemukan di $ROOT"; exit 1; }

set -a
. "$ROOT/.env"
set +a

export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_USERNAME=${DB_USERNAME:-root}

if [ -x "$ROOT/recommendation-engine/.venv/bin/python" ]; then
    PY="$ROOT/recommendation-engine/.venv/bin/python"
else
    PY=python3
fi

echo "[train] DB ${DB_DATABASE:-?} @ $DB_HOST:$DB_PORT"

cd "$ROOT/recommendation-engine"
exec "$PY" scripts/train.py "$@"

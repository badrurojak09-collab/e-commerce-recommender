#!/bin/sh
# ---------------------------------------------------------------------------
# Melatih (ulang) model Item-Based Collaborative Filtering dari data rating
# yang tersimpan di database, lalu menyimpan versi model baru + MAE.
#
# Sama dengan tombol "Latih Ulang Model" pada panel admin.
# ---------------------------------------------------------------------------
set -eu

ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

PY="$ROOT/recommendation-engine/.venv/bin/python"
[ -x "$PY" ] || PY=python3

cd "$ROOT/recommendation-engine"
exec "$PY" scripts/train.py "$@"

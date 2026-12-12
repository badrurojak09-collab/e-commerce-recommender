#!/data/data/com.termux/files/usr/bin/bash
#
# Nyalakan MariaDB, mesin rekomendasi, dan aplikasi di Termux.
# Jalankan: bash scripts/start-termux.sh
#
set -uo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

if termux-wake-lock 2>/dev/null; then
    echo "== Wake lock aktif. Android tidak akan menghentikan server."
else
    echo "== Wake lock gagal. Pasang paket termux-tools dan izinkan notifikasi Termux."
fi

echo "== MariaDB"
if ! pgrep -x mariadbd >/dev/null 2>&1; then
    nohup mysqld_safe > "$HOME/mariadb.log" 2>&1 &
    sleep 8
fi

echo "== Mesin rekomendasi (port 8002)"
if [ -x "$APP_DIR/recommendation-engine/.venv/bin/uvicorn" ]; then
    if ! pgrep -f "uvicorn main:app" >/dev/null 2>&1; then
        cd "$APP_DIR/recommendation-engine"
        nohup .venv/bin/uvicorn main:app --host 127.0.0.1 --port 8002 > "$HOME/engine.log" 2>&1 &
        sleep 4
    fi
else
    echo "   Dilewati: venv belum ada. Jalankan scripts/setup-termux.sh dulu."
fi

echo "== Aplikasi (port 8000)"
cd "$APP_DIR"
echo "   Buka http://localhost:8000 di browser HP."
echo "   Tekan Ctrl+C untuk berhenti."
# Satu worker lebih hemat RAM. Pakai WORKERS=2 bila RAM HP lega.
export PHP_CLI_SERVER_WORKERS="${WORKERS:-1}"
exec php artisan serve --host=0.0.0.0 --port=8000

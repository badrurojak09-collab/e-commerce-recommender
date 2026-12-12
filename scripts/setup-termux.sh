#!/data/data/com.termux/files/usr/bin/bash
#
# Siapkan Toko Sinar Jaya di Termux (Android).
# Jalankan sekali dari root proyek: bash scripts/setup-termux.sh
#
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB_NAME="${DB_NAME:-sinar_jaya}"
DB_USER="${DB_USER:-sinarjaya}"
DB_PASS="${DB_PASS:-sinarjaya}"
DB_PORT="${DB_PORT:-3306}"

echo "== Folder proyek: $APP_DIR"

echo "== Hapus proxy yang bisa memblokir unduhan"
unset http_proxy https_proxy HTTP_PROXY HTTPS_PROXY all_proxy ALL_PROXY || true

echo "== Perbarui paket Termux"
pkg update -y
pkg upgrade -y

echo "== Pasang paket yang dibutuhkan"
pkg install -y php composer git mariadb python build-essential python-numpy termux-api

termux-wake-lock || true

echo "== Siapkan MariaDB"
if [ ! -d "$PREFIX/var/lib/mysql/mysql" ]; then
    mysql_install_db
fi

if ! pgrep -x mariadbd >/dev/null 2>&1; then
    nohup mysqld_safe > "$HOME/mariadb.log" 2>&1 &
    sleep 8
fi

MYSQL="mysql -u root"
if ! $MYSQL -e "SELECT 1" >/dev/null 2>&1; then
    MYSQL="mysql -u $(whoami)"
fi

$MYSQL <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'%';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

echo "== Tulis file .env"
cd "$APP_DIR"
if [ ! -f .env ]; then
    cat > .env <<ENV
APP_NAME="Toko Sinar Jaya"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=$DB_PORT
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_USER
DB_PASSWORD=$DB_PASS

CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

RECOMMENDATION_API_URL=http://127.0.0.1:8002
ENV
fi

echo "== Pasang dependensi PHP"
composer install --no-dev --no-interaction --no-progress

# Sembunyikan peringatan PHP di browser. Galat tetap masuk ke storage/logs.
PHP_INI="$(php -r 'echo php_ini_loaded_file();')"
if [ -n "$PHP_INI" ] && ! grep -qE '^[[:space:]]*display_errors[[:space:]]*=[[:space:]]*Off' "$PHP_INI"; then
    echo "display_errors = Off" >> "$PHP_INI"
fi

php artisan key:generate --force
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache 2>/dev/null || true
php artisan migrate --seed --force
php artisan storage:link || true
php artisan optimize:clear || true

echo "== Pasang dependensi mesin rekomendasi"
cd "$APP_DIR/recommendation-engine"
if [ ! -d .venv ]; then
    python -m venv .venv
fi

# pandas butuh flag ini agar bisa dikompilasi di Termux.
export CFLAGS="-Wno-deprecated-declarations -Wno-unreachable-code"
.venv/bin/pip install --upgrade pip wheel
.venv/bin/pip install -r requirements.txt

echo
echo "== Selesai."
echo "Jalankan aplikasi dengan: bash scripts/start-termux.sh"
echo "Lalu buka http://localhost:8000 di browser HP."

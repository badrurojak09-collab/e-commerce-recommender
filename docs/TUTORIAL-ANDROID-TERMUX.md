# Menjalankan proyek di HP Android dengan Termux

Panduan ini menjalankan aplikasi Toko Sinar Jaya (Laravel 10) di HP Android
lewat **Termux**, tanpa Google service, memakai database **SQLite**.
Tidak perlu root dan tidak perlu komputer lain.

Perkiraan kebutuhan:

| Hal | Perkiraan |
| --- | --- |
| Ruang penyimpanan | ± 1,5 GB (paket + `vendor`) |
| RAM saat dipakai | ± 400 MB untuk PHP |
| Waktu instalasi | 20–40 menit (tergantung internet) |

Hasil akhir: aplikasi terbuka di browser HP pada `http://127.0.0.1:8000`.

> Mesin rekomendasi Python **tidak wajib**. Tanpa mesin itu, halaman
> rekomendasi tetap tampil memakai **produk terlaris** (cold start).
> Bagian [Lampiran: mesin rekomendasi](#lampiran-mesin-rekomendasi-opsional)
> menjelaskan cara menjalankannya bila diperlukan.

---

## Jalur cepat: satu perintah

Bagian ini memasang aplikasi **dan** mesin rekomendasi dengan MySQL. Cocok
bila Anda ingin semuanya langsung jalan. Langkah rincinya ada di bagian 1–11
dan lampiran bila Anda mau memasang manual.

1. Pasang **Termux** dari F-Droid: `https://f-droid.org/packages/com.termux/`.
   Bila tautan itu tidak bisa dibuka, pakai GitHub releases:
   `https://github.com/termux/termux-app/releases`.
   Jangan pakai Termux dari Play Store.
2. Buka Termux, lalu jalankan:

```bash
pkg update -y && pkg install -y git
mkdir -p ~/proyek && cd ~/proyek
git clone https://github.com/badrurojak09-collab/e-commerce-recommender.git
cd e-commerce-recommender
bash scripts/setup-termux.sh
```

3. Setelah selesai, nyalakan aplikasi:

```bash
bash scripts/start-termux.sh
```

4. Buka `http://localhost:8000` di browser HP.

Skrip `setup-termux.sh` memasang PHP, Composer, MariaDB, dan Python,
menyiapkan database `sinar_jaya`, mengisi data contoh, lalu memasang
dependensi mesin rekomendasi. Skrip ini aman dijalankan ulang.

Akun contoh: `owner@sinarjaya.test` (pemilik), `admin@sinarjaya.test`
(administrator), dan `budi@sinarjaya.test` (konsumen). Semua memakai
kata sandi `password`.

---

## 1. Siapkan Termux

1. Pasang **Termux** dari **F-Droid** atau **GitHub releases**
   (`https://github.com/termux/termux-app/releases`).
   Jangan pakai Termux dari Play Store — versinya sudah usang.
2. Buka Termux, lalu izinkan akses penyimpanan bila diminta.
3. Matikan optimasi baterai untuk Termux:
   **Setelan → Aplikasi → Termux → Baterai → Tanpa batas / Tidak dioptimalkan**.
   Ini mencegah Termux dimatikan Android saat aplikasi berjalan.

## 2. Perbarui paket Termux

```bash
pkg update -y && pkg upgrade -y
```

Bila muncul pertanyaan soal konfigurasi paket, tekan `Enter` untuk memakai
nilai bawaan.

## 3. Pasang PHP, Composer, Git

```bash
pkg install -y git php composer unzip
```

Paket `php` di Termux sudah berisi ekstensi yang dibutuhkan Laravel:
`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip`.

Periksa hasilnya:

```bash
php -v
php -m | grep -E 'pdo_sqlite|sqlite3|mbstring|openssl'
```

`php -v` harus menampilkan PHP 8.1 atau lebih baru, dan `php -m` harus
memuat keempat ekstensi di atas. Bila ada yang tidak muncul:

```bash
pkg install -y php
```

## 4. Ambil kode proyek

```bash
cd ~
pkg install -y git
git clone https://github.com/badrurojak09-collab/e-commerce-recommender.git
cd e-commerce-recommender
```

Cabang `main` berisi versi terbaru, termasuk role **owner**.

## 5. Pasang dependensi PHP

```bash
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --prefer-dist --no-interaction
```

Penjelasan:

- `COMPOSER_MEMORY_LIMIT=-1` memberi Composer memori tanpa batas. Tanpa ini
  Composer bisa berhenti dengan pesan *out of memory* di HP 3 GB.
- `--no-dev` melewati paket khusus pengembangan (PHPUnit, Pint). Aplikasi
  tetap jalan normal dan lebih hemat ruang.

Proses ini mengunduh ± 40 MB dan butuh beberapa menit. Bila HP terasa berat,
tutup aplikasi lain dan biarkan layar Termux tetap aktif.

## 6. Buat file `.env`

Buat file konfigurasi dengan satu perintah berikut (salin semua, termasuk
baris terakhir):

```bash
cat > .env <<'ENVFILE'
APP_NAME="Toko Sinar Jaya"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=sqlite
DB_DATABASE=/data/data/com.termux/files/home/e-commerce-recommender/database/database.sqlite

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
```

Catatan:

- `DB_DATABASE` memakai **path lengkap**. Path ini benar untuk Termux dari
  F-Droid dengan folder home bawaan. Bila proyek tidak ada di `~/e-commerce-recommender`,
  jalankan `pwd` lalu sesuaikan nilainya.
- SQLite dipilih karena tidak butuh server database terpisah — cocok untuk
  HP RAM 3 GB.

## 7. Buat database dan isi data contoh

```bash
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

Arti tiap perintah:

| Perintah | Fungsi |
| --- | --- |
| `key:generate` | membuat `APP_KEY` (wajib untuk login dan session) |
| `touch` | membuat file database SQLite kosong |
| `migrate` | membuat semua tabel, termasuk tabel `roles` |
| `db:seed` | mengisi peran, kategori, produk, pesanan, dan rating contoh |
| `storage:link` | membuat tautan folder foto produk |

### Bila database SQLite sudah ada (update dari versi lama)

Jangan hapus database. Jalankan migrasi dan seeder peran saja:

```bash
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
```

Migrasi `2026_12_12_000002_change_users_role_to_string` membangun ulang tabel
`users` di SQLite tanpa batasan `CHECK` pada kolom `role`, sehingga peran baru
seperti `owner` bisa dipakai. Semua baris pengguna ikut tersalin.

Periksa hasilnya:

```bash
php artisan tinker --execute="echo App\Models\Role::query()->pluck('name')->implode(', ');"
```

Hasil yang benar: `owner, admin, customer`.

Bila migrasi role **sudah pernah tercatat** di tabel `migrations` tetapi peran
`owner` masih ditolak, hapus catatannya lalu jalankan ulang (data tidak hilang):

```bash
php artisan tinker --execute="DB::table('migrations')->where('migration', '2026_12_12_000002_change_users_role_to_string')->delete();"
php artisan migrate --force
```

## 8. Jalankan aplikasi

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Biarkan terminal ini terbuka. Buka browser HP (Chrome, Firefox, atau Bromite),
lalu buka:

```
http://127.0.0.1:8000
```

Hentikan server dengan `Ctrl + C`.

### Akun contoh

| Peran | Email | Password |
| --- | --- | --- |
| Pemilik (Owner) | `owner@sinarjaya.test` | `password` |
| Administrator | `admin@sinarjaya.test` | `password` |
| Konsumen | `budi@sinarjaya.test` | `password` |

Tombol pada halaman login bertuliskan **Login**.

Setelah login sebagai owner, menu **Pemilik** muncul di sidebar admin:

- `/admin/pengguna` — tambah pengguna baru dengan peran admin atau pelanggan.
- `/admin/peran` — tambah peran baru.

### Membuka aplikasi dari HP atau laptop lain di Wi-Fi yang sama

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Lalu buka `http://IP-HP-ANDA:8000` dari perangkat lain. Cari IP dengan
`ifconfig wlan0` (paket `net-tools`). Ini hanya untuk jaringan lokal.

## 9. Menjaga Termux tetap hidup (agar browser tidak macet)

Android sering membekukan aplikasi yang berada di latar belakang untuk
menghemat baterai. Akibatnya server PHP berhenti merespon sampai Anda
membuka Termux lagi. Ikuti langkah berikut supaya browser tetap merespon
tanpa harus bolak-balik ke Termux.

1. Jalankan wake lock sebelum server:

```bash
termux-wake-lock
```

Perintah ini menampilkan notifikasi "Wake lock held". **Jangan usap
notifikasi itu** — selama notifikasi tampil, Termux dianggap aplikasi
aktif dan Android tidak membekukannya.

2. Matikan optimasi baterai untuk Termux:
   **Setelan → Aplikasi → Termux → Baterai → Tanpa batas / Tidak dioptimalkan**.

3. Matikan pembatasan aktivitas latar belakang (Android 12 ke atas):
   **Setelan → Aplikasi → Termux → Aktivitas latar belakang → Izinkan**.

4. Sesuai merek HP, izinkan Termux berjalan di latar belakang:
   - **Xiaomi (MIUI/HyperOS)**: Setelan → Aplikasi → Kelola aplikasi → Termux →
     Penghemat baterai → Tidak ada batasan; lalu Setelan → Aplikasi →
     Izin autostart → Termux → aktifkan.
   - **Samsung (One UI)**: Setelan → Perawatan perangkat → Baterai →
     Batasan penggunaan latar belakang → Aplikasi yang tidak pernah tidur →
     tambahkan Termux; matikan "Put app to sleep".
   - **Oppo/Realme (ColorOS)**: Setelan → Baterai → Penggunaan baterai
     aplikasi → Termux → Izinkan aktivitas latar belakang; Setelan →
     Manajer aplikasi → Termux → Izinkan autostart.
   - **Vivo (Funtouch)**: Setelan → Baterai → Penggunaan baterai latar
     belakang → Termux → Izinkan; Setelan → Aplikasi lain → Termux →
     Autostart → aktifkan.
   - **Huawei (EMUI)**: Setelan → Baterai → Peluncuran aplikasi → Termux →
     kelola manual → aktifkan semua.

5. Kunci Termux di daftar aplikasi terbaru (recents): buka Termux, lalu
   di daftar aplikasi terbaru tekan ikon gembok/lock agar tidak ditutup
   Android saat memori penuh.

6. Biarkan layar tetap menyala saat uji coba pertama (atau setel waktu
   layar mati lebih lama) agar server tidak terpengaruh sleep layar.

Lepaskan wake lock dengan `termux-wake-unlock` bila sudah selesai.
Bila layar HP mati dan server berhenti, buka Termux lagi dan jalankan ulang
perintah pada langkah 8.

## 10. Memperbarui kode di kemudian hari

```bash
cd ~/e-commerce-recommender
git pull
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --prefer-dist --no-interaction
php artisan migrate --force
php artisan storage:link
```

`git pull` hanya berhasil bila tidak ada perubahan lokal. Bila Anda mengubah
file `.env` atau file lain, simpan dulu dengan `git stash` atau salin
perubahannya.

## 11. Bila ada masalah

| Gejala | Penyebab dan solusi |
| --- | --- |
| `composer` berhenti: *out of memory* / *Killed* | Tutup aplikasi lain, jalankan ulang dengan `COMPOSER_MEMORY_LIMIT=-1`, atau `php -d memory_limit=-1 $(command -v composer) install --no-dev` |
| Halaman putih / *500 Server Error* | Baca `storage/logs/laravel.log`; biasanya `APP_KEY` belum dibuat (`php artisan key:generate`) |
| *could not find driver* | Paket `php` belum lengkap: `pkg install -y php`, lalu `php -m` |
| *No application encryption key* | `php artisan key:generate` |
| *database is locked* | Hentikan proses lain yang memakai aplikasi (`Ctrl + C`), lalu jalankan ulang |
| Login selalu gagal | Data contoh belum masuk: `php artisan db:seed --force` |
| Foto produk tidak tampil | `php artisan storage:link` |
| Server berhenti saat layar mati | `termux-wake-lock` dan matikan optimasi baterai Termux |
| Halaman baru terbuka setelah Termux dibuka | Android membekukan Termux. Jalankan `termux-wake-lock`, lalu setel **Setelan → Aplikasi → Termux → Baterai → Tanpa batas**. Biarkan notifikasi Termux tetap tampil |
| *419 Page Expired* saat login | Token halaman sudah lama atau sesi tidak tersimpan. Jalankan ulang `bash scripts/start-termux.sh` (skrip ini membersihkan cache dan memperbaiki izin folder). Lalu hapus cookie `localhost:8000` di browser dan muat ulang. Bila tetap gagal: `chmod -R 775 storage bootstrap/cache`, `php artisan optimize:clear`, muat ulang |
| `pkg` gagal mengunduh | Ganti mirror: `termux-change-repo`, pilih mirror terdekat |

Untuk melihat pesan error yang jelas, pastikan `.env` berisi
`APP_DEBUG=true` (hanya untuk pemakaian sendiri, jangan untuk server publik).

---

## Lampiran: mesin rekomendasi (opsional)

Bagian ini hanya perlu bila Anda ingin melihat **Collaborative Filtering**
bekerja, misalnya saat demo skripsi. Mesin ini **hanya membaca MySQL/MariaDB**,
jadi database harus dipindah dari SQLite ke MariaDB. Di HP 3 GB proses ini
berat (PHP + MariaDB + Python berjalan bersamaan).

Bila memungkinkan, jalankan mesin rekomendasi di laptop dan arahkan
`RECOMMENDATION_API_URL` ke alamat laptop. Cara di bawah ini menjalankan
semuanya di HP.

### A. Pasang MariaDB dan Python

```bash
pkg install -y mariadb python python-numpy
pkg install -y tur-repo
pkg install -y python-pandas
```

`python-pandas` berasal dari repo TUR (Termux User Repository). Bila gagal,
lihat [wiki Termux](https://wiki.termux.com/wiki/Python) untuk versi paket
yang sesuai.

### B. Siapkan database MySQL

```bash
mariadb-install-db --user=$(whoami)
mysqld_safe &
```

Tunggu 5 detik, lalu buat database dan pengguna:

```bash
mysql -u $(whoami) <<'SQL'
CREATE DATABASE IF NOT EXISTS sinar_jaya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sinar'@'127.0.0.1' IDENTIFIED BY 'sinar';
GRANT ALL PRIVILEGES ON sinar_jaya.* TO 'sinar'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```

### C. Ubah `.env` ke MySQL

```bash
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
sed -i 's|^DB_DATABASE=.*|DB_DATABASE=sinar_jaya|' .env
printf 'DB_HOST=127.0.0.1\nDB_PORT=3306\nDB_USERNAME=sinar\nDB_PASSWORD=sinar\n' >> .env
php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
```

### D. Pasang dependensi mesin dan latih model

```bash
cd recommendation-engine
python -m venv .venv --system-site-packages
. .venv/bin/activate
pip install -r requirements.txt
cd ..
python recommendation-engine/scripts/train.py
```

`--system-site-packages` membuat virtualenv memakai `numpy` dan `pandas` dari
Termux, sehingga tidak perlu kompilasi.

### E. Jalankan mesin bersama aplikasi

Terminal 1:

```bash
cd ~/e-commerce-recommender/recommendation-engine
. .venv/bin/activate
uvicorn main:app --host 127.0.0.1 --port 8002
```

Terminal 2 (geser dari kiri, pilih **NEW SESSION**):

```bash
cd ~/e-commerce-recommender
php artisan serve --host=127.0.0.1 --port=8000
```

Periksa mesin:

```bash
curl http://127.0.0.1:8002/api/v1/health
```

Bila jawabannya `success: true`, buka `/admin/rekomendasi` untuk melihat status
model dan nilai MAE.

### F. Kembali ke SQLite

Bila ingin ringan lagi:

```bash
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
php artisan config:clear
```

Hentikan MariaDB dengan `mysqladmin -u $(whoami) shutdown`.

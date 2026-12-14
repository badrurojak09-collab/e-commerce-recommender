# Panduan Pemasangan di Windows (Laragon)

Panduan ini dipakai untuk memasang **Toko Sinar Jaya** dari softcopy (folder/zip
proyek) pada komputer Windows yang menjalankan **Laragon** sebagai server lokal,
lalu memakainya dari browser di komputer itu sendiri maupun dari komputer
nasabah dalam jaringan lokal (LAN).

Aplikasi terdiri dari dua bagian yang **keduanya harus berjalan**:

| Bagian | Peran | Dijalankan oleh |
| --- | --- | --- |
| Laravel (PHP) | Web, admin, checkout, laporan | Laragon (nginx/Apache + PHP-FPM + MySQL) |
| Engine rekomendasi (Python/FastAPI) | Melatih model & menghitung rekomendasi | Skrip `.bat` di folder proyek, port `8002` |

Laravel memanggil engine lewat `RECOMMENDATION_API_URL`. Bila engine mati,
aplikasi tetap bisa dibuka, tetapi rekomendasi jatuh ke **best seller** dan
tombol "Latih Ulang Model" di admin tidak berfungsi.

---

## 0. Ringkasan yang harus ada di komputer server

1. Windows 10/11 64-bit.
2. **Laragon Full** (bukan Laragon Lite) — sudah berisi PHP, MySQL/MariaDB,
   Composer, dan HeidiSQL.
3. **Python 3.10–3.12** (disarankan **3.12**), dicentang *Add python.exe to PATH*.
4. Folder proyek aplikasi.
5. Koneksi internet **hanya saat pemasangan** (memasang paket Python). Setelah
   itu aplikasi berjalan offline.

PHP yang dipakai: **8.1–8.3** (disarankan **8.2**). Jangan memakai PHP 8.4
untuk Laravel 10 karena banyak peringatan *deprecated*.

---

## 1. Siapkan paket softcopy yang akan dikirim

Lakukan di komputer asal (Linux/Lerd) sebelum di-zip:

```bash
cd /path/ke/e-commerce
rm -rf recommendation-engine/.venv recommendation-engine/__pycache__
rm -rf public/storage            # symlink Linux tidak berlaku di Windows
rm -rf node_modules
zip -r toko-sinar-jaya.zip . -x "*.git/*" -x "*storage/logs/*"
```

Yang **wajib ikut** di dalam zip:

- seluruh kode (`app`, `resources`, `routes`, `config`, `database`, `public`,
  `recommendation-engine`, `scripts`, `bootstrap`, `artisan`, `composer.json`,
  `composer.lock`);
- folder **`vendor/`** (supaya tidak perlu `composer install` di komputer
  nasabah);
- **`storage/app/public/products/`** (foto produk);
- `.env.example` (jangan kirim `.env` milik server asal — setiap pemasangan
  membuat `APP_KEY` sendiri).

Yang **tidak boleh ikut**: `.venv` (berisi Python Linux), `public/storage`
(symlink), `storage/logs/*`, `.env`.

> Jika `vendor/` sengaja tidak dikirim, lihat langkah 6 (butuh internet dan
> Composer).

---

## 2. Pasang Laragon

1. Unduh **Laragon Full** dari <https://laragon.org/download>, jalankan
   installer, pilih folder mis. `C:\laragon`.
2. Buka Laragon → **Start All**. Pastikan indikator Apache/Nginx dan MySQL
   berwarna hijau.
3. Pilih versi PHP: klik kanan tray Laragon → **PHP** → **Version** → pilih
   **php-8.2.x** (atau 8.3). Laragon akan restart service sendiri.
4. Cek ekstensi PHP yang dibutuhkan (semua sudah aktif di Laragon Full). Buka
   **Menu → Terminal** lalu jalankan:

   ```bat
   php -v
   php -m
   ```

   Pada daftar `php -m` harus ada: `pdo_mysql`, `mbstring`, `openssl`,
   `fileinfo`, `curl`, `xml`, `zip`, `gd`.

---

## 3. Letakkan proyek dan buat database

1. Ekstrak zip ke **`C:\laragon\www\sinar-jaya`** (langsung di dalam `www`,
   tanpa subfolder tambahan). Hindari spasi pada nama folder.
2. Pastikan *auto virtual host* aktif: klik kanan tray Laragon →
   **Preferences** → **General** → centang **Auto virtual hosts** → **Save**.
   Laragon otomatis membuat alamat `http://sinar-jaya.test`.
3. Buat database:
   - Buka **Menu → MySQL → HeidiSQL** (atau **Database → HeidiSQL**).
   - Klik **New**, isi: Host `127.0.0.1`, User `root`, Password **kosong**
     (bawaan Laragon), Port `3306`.
   - Klik **Open** → klik kanan nama server → **Create new → Database** →
     nama `sinar_jaya`, *Charset* `utf8mb4`, *Collation*
     `utf8mb4_unicode_ci` → **OK**.

   Alternatif lewat terminal Laragon:

   ```bat
   mysql -u root -e "CREATE DATABASE sinar_jaya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

---

## 4. Buat berkas `.env`

Di folder `C:\laragon\www\sinar-jaya`, salin `.env.example` menjadi `.env`
(klik kanan → **New → Text Document**, beri nama `.env`, atau lewat terminal):

```bat
cd /d C:\laragon\www\sinar-jaya
copy .env.example .env
notepad .env
```

Isi/sesuaikan baris berikut (sisanya boleh dibiarkan):

```dotenv
APP_NAME="Toko Sinar Jaya"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://sinar-jaya.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sinar_jaya
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=public
SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=sync

RECOMMENDATION_API_URL=http://127.0.0.1:8002
```

Poin penting:

- `DB_PASSWORD` **kosong** mengikuti bawaan Laragon. Bila MySQL Laragon Anda
  diberi password, isi di sini.
- `APP_URL` harus `http://sinar-jaya.test` agar tautan foto
  (`/storage/...`) benar, termasuk saat diakses dari komputer nasabah.
- `RECOMMENDATION_API_URL` harus `http://127.0.0.1:8002` di Windows. Jangan
  memakai `host.containers.internal` (itu khusus Lerd/Podman di Linux).
- `APP_DEBUG=false` supaya pesan error tidak menampilkan detail internal ke
  nasabah. Saat menelusuri masalah, ubah sementara ke `true`.
- Jika `.env` dikirim dari server Linux, **hapus/ubah** baris
  `RECOMMENDATION_API_URL` dan pastikan `FILESYSTEM_DISK=public`.

---

## 5. Pasang dependensi PHP, kunci aplikasi, dan isi database

Buka **Menu → Terminal** Laragon (terminal ini sudah mengenal `php` dan
`composer`), lalu:

```bat
cd /d C:\laragon\www\sinar-jaya
composer install --no-interaction --prefer-dist
php artisan key:generate
php artisan storage:link
php artisan migrate --seed --force
php artisan config:clear
```

Keterangan:

- `composer install` boleh dilewati bila folder `vendor/` ikut terkirim.
- `key:generate` wajib dijalankan **sekali** setelah `.env` ada; nilainya
  otomatis ditulis ke `APP_KEY`.
- `migrate --seed --force` membuat seluruh tabel **dan** data contoh: kategori,
  28 produk, pesanan, rating, serta 100 pelanggan
  (`pelanggan001@sinarjaya.test` … `pelanggan100@sinarjaya.test`). Proses ini
  memakan waktu ±1–3 menit.
- Bila `storage:link` gagal dengan pesan *symlink() has already been created*
  atau *permission denied* di Windows, hapus dulu `public\storage`, lalu buat
  *junction* (tidak perlu hak administrator):

  ```bat
  rmdir public\storage
  mklink /J public\storage storage\app\public
  ```

  Junction ini pengganti symlink dan tetap membuat foto produk tampil di
  `/storage/products/...`.

---

## 6. Pasang Python dan dependensi engine

1. Unduh **Python 3.12** dari <https://www.python.org/downloads/windows/>
   (pilih *Windows installer (64-bit)*).
2. Saat instalasi, **centang “Add python.exe to PATH”**, lalu **Install Now**.
3. Tutup dan buka kembali Terminal Laragon, cek:

   ```bat
   py -3.12 --version
   ```

4. Buat virtual environment dan pasang paket (butuh internet, ±3–5 menit):

   ```bat
   cd /d C:\laragon\www\sinar-jaya\recommendation-engine
   py -3.12 -m venv .venv
   .venv\Scripts\python.exe -m pip install --upgrade pip
   .venv\Scripts\python.exe -m pip install -r requirements.txt
   ```

   Bila `py -3.12` tidak dikenal, gunakan `python` (pastikan versinya 3.10–3.12).

> Folder `.venv` **tidak boleh** disalin dari komputer lain; selalu dibuat
> ulang di komputer tujuan seperti langkah ini.

---

## 7. Buat dua skrip bantu (sekali saja)

Engine Python membaca kredensial database dari **variabel environment**, bukan
dari `.env`. Karena itu buat dua berkas `.bat` di folder proyek
`C:\laragon\www\sinar-jaya` memakai Notepad (pilih *Save as type: All Files*,
nama diakhiri `.bat`, encoding **ANSI**).

### 7a. `jalankan-engine.bat`

```bat
@echo off
title Recommendation Engine - Toko Sinar Jaya
cd /d "%~dp0recommendation-engine"

set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_DATABASE=sinar_jaya
set DB_USERNAME=root
set DB_PASSWORD=

if not exist ".venv\Scripts\uvicorn.exe" (
    echo Venv belum ada. Jalankan langkah 6 pada PANDUAN-WINDOWS-LARAGON.md.
    pause
    exit /b 1
)

echo Engine berjalan di http://127.0.0.1:8002 (biarkan jendela ini terbuka).
".venv\Scripts\uvicorn.exe" main:app --host 127.0.0.1 --port 8002
pause
```

### 7b. `latih-model.bat`

```bat
@echo off
title Latih Model - Toko Sinar Jaya
cd /d "%~dp0recommendation-engine"

set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_DATABASE=sinar_jaya
set DB_USERNAME=root
set DB_PASSWORD=

".venv\Scripts\python.exe" scripts\train.py
pause
```

Samakan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan isi `.env`.
Jendela `jalankan-engine.bat` **harus tetap terbuka** selama aplikasi dipakai;
menutupnya mematikan engine.

---

## 8. Latih model pertama kali

Klik dua kali **`latih-model.bat`**, atau dari terminal:

```bat
cd /d C:\laragon\www\sinar-jaya\recommendation-engine
set DB_HOST=127.0.0.1&& set DB_PORT=3306&& set DB_DATABASE=sinar_jaya&& set DB_USERNAME=root&& set DB_PASSWORD=&& .venv\Scripts\python.exe scripts\train.py
```

Keluaran yang benar berakhir dengan JSON berisi `"success": true` dan
`result` berisi `version` serta `mae`, misalnya:

```json
{
  "success": true,
  "result": { "version": "v1.0.0", "mae": 0.74, "total_ratings": 670 }
}
```

Bila muncul `Data rating tidak mencukupi`, berarti `migrate --seed` pada
langkah 5 belum berhasil — ulangi langkah tersebut.

---

## 9. Jalankan engine dan uji

1. Klik dua kali **`jalankan-engine.bat`**. Jendela hitam akan menampilkan
   `Engine berjalan di http://127.0.0.1:8002`.
2. Buka browser di komputer server:
   - <http://127.0.0.1:8002/api/v1/health> → `{"status":"ok"}`
   - <http://127.0.0.1:8002/api/v1/model/status> → versi model, MAE, jumlah data.
3. Buka aplikasi: <http://sinar-jaya.test>.
4. Login admin `admin@sinarjaya.test` / `password` → buka
   **`/admin/rekomendasi`**. Di sana status engine harus **online** dan model
   aktif tampil dengan MAE-nya.

Bila halaman admin menyebut engine *offline*, lihat bagian Pemecahan masalah.

---

## 10. Akses dari komputer nasabah (satu jaringan/LAN)

Semua komputer nasabah hanya butuh browser; engine tetap di komputer server.

1. Di komputer server, cari alamat IP lokal:

   ```bat
   ipconfig
   ```

   Catat **IPv4 Address** dari adapter Wi-Fi/LAN, misalnya `192.168.1.10`.
2. Izinkan port 80 masuk: **Windows Defender Firewall → Advanced settings →
   Inbound Rules → New Rule → Port → TCP → 80 → Allow**. (Saat Laragon pertama
   kali dijalankan, Windows biasanya sudah menanyakan ini — pilih **Allow**.)
   Port `8002` **tidak** perlu dibuka karena hanya dipakai di dalam komputer
   server.
3. Di **setiap** komputer nasabah, daftarkan nama domain ke IP server. Buka
   Notepad **as Administrator** → buka
   `C:\Windows\System32\drivers\etc\hosts` → tambahkan baris:

   ```text
   192.168.1.10    sinar-jaya.test
   ```

   Simpan, lalu buka `http://sinar-jaya.test` di browser nasabah.

   Langkah ini perlu karena aplikasi memakai alamat aset berawalan `/`
   (mis. `/css/app.css`, `/storage/...`), sehingga harus diakses lewat domain
   yang sama seperti `APP_URL`, bukan lewat `http://192.168.1.10/sinar-jaya/public`.

4. Uji dari komputer nasabah: halaman beranda tampil, foto produk muncul, login
   pelanggan berhasil.

> Jangan gunakan alamat `http://localhost` di komputer nasabah — itu menunjuk
> ke komputer mereka sendiri.

---

## 11. Rutinitas menjalankan aplikasi setiap hari

1. Buka Laragon → **Start All** (menyalakan nginx/Apache + MySQL).
2. Klik dua kali **`jalankan-engine.bat`**, biarkan jendelanya terbuka.
3. Buka `http://sinar-jaya.test`.

Agar engine menyala otomatis saat Windows login (opsional):

1. Tekan `Win + R` → ketik `shell:startup` → **Enter**.
2. Klik kanan di folder yang terbuka → **New → Shortcut** → arahkan ke
   `C:\laragon\www\sinar-jaya\jalankan-engine.bat`.
3. Klik **Next → Finish**.

Laragon sendiri bisa disetel autostart lewat klik kanan tray →
**Preferences → General → Run Laragon when Windows starts**.

---

## 12. Cadangan (backup) data

Database dan foto produk adalah dua hal yang perlu dicadangkan.

```bat
cd /d C:\laragon\www\sinar-jaya
mysqldump -u root --databases sinar_jaya > backup-sinar-jaya.sql
```

Salin juga folder `storage\app\public\products`. Simpan keduanya di lokasi
lain (flashdisk/Drive). Untuk memulihkan:

```bat
mysql -u root < backup-sinar-jaya.sql
```

Catatan: bila memakai database hasil impor, langkah `migrate --seed` tidak
perlu dijalankan lagi; cukup `php artisan config:clear`, `storage:link`, lalu
latih ulang model (langkah 8) agar model cocok dengan data terbaru.

---

## 12a. Memperbarui aplikasi ke versi terbaru

Bila aplikasi sudah terpasang dari zip lama dan ingin disamakan dengan kode
terbaru di GitHub, cukup **klik dua kali `update-windows.bat`** di folder
proyek (`C:\laragon\www\sinar-jaya`). Tidak perlu mengunduh zip baru atau
memasang ulang.

Yang dilakukan skrip:

1. mengunduh kode terbaru dari GitHub (cabang `main`);
2. menyimpan salinan `.env` ke `..\.env.backup`;
3. menjaga database, foto produk, `vendor\`, dan `.venv` tetap utuh;
4. menjalankan migrasi tabel baru, `storage:link`, dan `optimize:clear`.

Syarat: koneksi internet aktif, **Git for Windows** terpasang (Laragon Full
sudah menyertakannya), dan MySQL Laragon menyala (**Start All**).

Setelah selesai: klik dua kali `jalankan-engine.bat`, buka
<http://sinar-jaya.test>, lalu tekan **Ctrl + F5** agar tampilan baru muncul.

Alternatif lewat terminal (Git Bash / Linux / macOS):

```bash
sh ./scripts/update.sh
```

Bila skrip melaporkan PHP tidak ditemukan, buka **Menu → Terminal** Laragon lalu
jalankan:

```bat
php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
```

> Perubahan manual pada **kode** akan tertimpa oleh versi GitHub. Data
> (database, foto produk, `.env`) tidak tersentuh.

---

## 13. Akun bawaan setelah `migrate --seed`

| Peran | Email | Password |
| --- | --- | --- |
| Administrator | `admin@sinarjaya.test` | `password` |
| Pelanggan contoh | `budi@sinarjaya.test` | `password` |
| 100 pelanggan | `pelanggan001@sinarjaya.test` … `pelanggan100@sinarjaya.test` | `password` |

Segera ganti password administrator sebelum aplikasi dipakai nasabah
(menu **Profil** setelah login admin, atau lewat panel pelanggan).

Untuk mengosongkan dan mengisi ulang data contoh:

```bat
php artisan migrate:fresh --seed --force
```

---

## 14. Pemecahan masalah

| Gejala | Penyebab umum | Tindakan |
| --- | --- | --- |
| Halaman putih / *500 Server Error* | `APP_KEY` kosong, `.env` salah | `php artisan key:generate`, cek `.env`, lalu `php artisan optimize:clear`; lihat `storage\logs\laravel.log` |
| *SQLSTATE[HY000] [1045] Access denied* | kredensial DB tidak cocok | Sesuaikan `DB_USERNAME`/`DB_PASSWORD` dengan MySQL Laragon; uji di HeidiSQL |
| *SQLSTATE[HY000] [2002] No connection* | MySQL belum jalan / port beda | Laragon → **Start All**; pastikan `DB_PORT=3306` |
| *could not find driver* | ekstensi `pdo_mysql` mati | Laragon → PHP → Extensions → aktifkan `pdo_mysql`, restart Laragon |
| `http://sinar-jaya.test` tidak terbuka | auto virtual host mati / folder bukan di `www` | Aktifkan **Auto virtual hosts**, pastikan folder `C:\laragon\www\sinar-jaya`, restart Laragon |
| Foto produk tidak muncul (403/404) | `public\storage` belum ada | Jalankan `php artisan storage:link`; bila gagal, buat junction (langkah 5) |
| Admin menampilkan engine **offline** | `jalankan-engine.bat` belum jalan | Jalankan skrip itu, cek <http://127.0.0.1:8002/api/v1/health> |
| Rekomendasi selalu “produk terlaris” | engine mati atau `RECOMMENDATION_API_URL` salah | Perbaiki `.env` ke `http://127.0.0.1:8002` lalu `php artisan config:clear` |
| Engine error *Access denied* padahal HeidiSQL bisa | password DB belum diisi di `.bat` | Samakan `DB_PASSWORD` di `jalankan-engine.bat` / `latih-model.bat` dengan `.env` |
| Engine error *cryptography package is required for sha256_password or caching_sha2_password* | MySQL 8 memakai autentikasi `caching_sha2_password` | `.venv\Scripts\python.exe -m pip install cryptography`, lalu jalankan ulang engine |
| `ModuleNotFoundError: No module named 'fastapi'` | venv belum terpasang / salah interpreter | Ulangi langkah 6 dan pastikan memakai `.venv\Scripts\python.exe` |
| *Port 8002 already in use* | engine lama masih jalan | Tutup jendela engine lama, atau `netstat -ano | findstr :8002` lalu hentikan PID-nya lewat Task Manager |
| Latihan model gagal / lambat | data rating sedikit, atau MySQL sibuk | Pastikan `--seed` selesai; latih ulang dari `/admin/rekomendasi` |
| Upload foto produk gagal | batas `php.ini` terlalu kecil | Laragon → PHP → `php.ini`, naikkan `upload_max_filesize=10M` dan `post_max_size=12M`, restart Laragon |
| Tampilan berantakan setelah update | CSS lama tersimpan di cache browser | Tekan `Ctrl + F5` |

---

## 15. Daftar periksa akhir

- [ ] `http://sinar-jaya.test` terbuka dan beranda menampilkan produk + foto.
- [ ] `php -v` menunjukkan PHP 8.1–8.3, `pdo_mysql` aktif.
- [ ] `php artisan migrate --seed` selesai tanpa error (lihat data di HeidiSQL).
- [ ] `http://127.0.0.1:8002/api/v1/health` menjawab `{"status":"ok"}`.
- [ ] `/admin/rekomendasi` menampilkan model aktif (versi + MAE) dan engine online.
- [ ] Login nasabah, tambah ke keranjang, checkout, dan beri rating berhasil.
- [ ] Komputer nasabah bisa membuka `http://sinar-jaya.test` lewat LAN.
- [ ] Password `admin@sinarjaya.test` sudah diganti.
- [ ] Backup database + `storage\app\public\products` sudah dibuat.

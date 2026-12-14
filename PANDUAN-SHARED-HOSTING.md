# Panduan Onlinekan di Shared Hosting (cPanel)

Panduan ini memasang aplikasi Toko Sinar Jaya di **shared hosting cPanel** tanpa
Python dan tanpa engine FastAPI. Semua perhitungan rekomendasi dilakukan oleh
Laravel (`RECOMMENDATION_ENGINE=php`).

Engine Python tetap ada di folder `recommendation-engine/` sebagai rujukan
skripsi. Folder itu **tidak perlu diunggah** ke hosting.

> Hasil uji: similarity matrix versi PHP sama dengan versi Python untuk 1.838
> pasangan produk (selisih maksimum 5×10⁻⁹). Nilai MAE bisa berbeda sedikit
> karena pemilihan rating holdout memakai generator acak PHP, bukan numpy.

---

## Cara cepat: satu skrip

Bila Terminal cPanel tersedia, semua langkah di bawah bisa dijalankan oleh
satu skrip. Setelah file diunggah dan database dibuat:

```bash
cd ~/e-commerce.pb4k.my.id      # sesuaikan folder proyek Anda
sh scripts/deploy-shared-hosting.sh
```

Skrip akan menanyakan alamat situs, nama database, user, dan password. Lalu ia:

1. Memeriksa PHP 8.1+ dan ekstensi yang dibutuhkan.
2. Menulis `.env` (file lama disalin menjadi `.env.backup-...`).
3. Membuat `APP_KEY` bila belum ada.
4. Menguji koneksi database.
5. Membuat tabel, dan mengisi data contoh bila dipilih.
6. Membuat tautan `public/storage`.
7. Melatih model rekomendasi.
8. Mengatur izin folder dan membersihkan cache.

Tanpa tanya-jawab:

```bash
sh scripts/deploy-shared-hosting.sh \
  --url=https://e-commerce.pb4k.my.id \
  --db-name=user_sinarjaya --db-user=user_sinar \
  --db-pass='password' --seed --yes
```

Opsi lain: `--no-seed`, `--skip-train`, `--dry-run` (lihat langkah tanpa
mengubah apa pun), dan `--help`. Hindari karakter `$` pada password database
karena bisa salah dibaca file `.env`. Skrip tetap membutuhkan document root
subdomain yang menunjuk ke folder `public/` (langkah 2).

---

## 0. Yang perlu disiapkan

| Kebutuhan | Keterangan |
| --- | --- |
| Hosting cPanel | PHP **8.1 atau lebih baru**, MySQL, modul `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`, `curl` |
| Domain/subdomain | Misal `presentasi.domainklien.com` |
| File aplikasi | Folder proyek **termasuk `vendor/`** (jangan kirim `.venv`, `node_modules`, dan folder `recommendation-engine`) |
| Database | 1 database MySQL + 1 user database |

Cek versi PHP di cPanel: menu **Select PHP Version** (atau **MultiPHP Manager**).
Pilih 8.1 / 8.2 / 8.3.

---

## 1. Buat database

1. cPanel → **MySQL Databases**.
2. Buat database, misal `sinarjaya` (nama lengkapnya jadi `user_sinarjaya`).
3. Buat user database + password kuat.
4. **Add User to Database** → centang **All Privileges**.

Catat: nama database, nama user, dan password. Isinya dipakai di `.env`.

---

## 2. Tentukan document root

Aplikasi Laravel harus dibuka dari folder `public/`, bukan folder proyek.
Ada dua cara.

### Cara A — subdomain dengan document root sendiri (disarankan)

1. cPanel → **Domains** → **Create A New Domain** (atau **Subdomains**).
2. Isi subdomain, lalu **Document Root** arahkan ke
   `/home/USER/sinar-jaya/public`.
3. Lepas centang *Share document root* bila ada.

### Cara B — document root tidak bisa diubah

1. Unggah folder proyek ke `/home/USER/sinar-jaya` (di luar `public_html`).
2. Salin **isi** folder `public/` ke `public_html/`.
3. Edit `public_html/index.php`, ubah dua baris ini:

   ```php
   require __DIR__.'/../sinar-jaya/vendor/autoload.php';

   $app = require_once __DIR__.'/../sinar-jaya/bootstrap/app.php';
   ```

4. Pastikan `public_html/.htaccess` ikut tersalin.

---

## 3. Unggah file

1. **File Manager** → masuk ke folder tujuan → **Upload** berkas `.zip`.
2. Klik kanan zip → **Extract**.
3. Pastikan struktur terlihat seperti ini:

   ```
   sinar-jaya/
     app/  bootstrap/  config/  database/  public/  resources/  routes/
     storage/  vendor/  artisan  composer.json  .env.example
   ```

4. Bila `vendor/` belum ada (zip tanpa vendor), buka **Terminal** cPanel lalu
   jalankan `php /path/ke/composer.phar install --no-dev`. Bila tidak ada
   Terminal maupun Composer, minta bantuan penyedia hosting: `vendor/` wajib
   ada supaya aplikasi bisa jalan.

---

## 4. Buat file `.env`

1. Salin `.env.example` menjadi `.env` (File Manager → **Copy** lalu rename).
2. Isi seperti ini:

   ```dotenv
   APP_NAME="Toko Sinar Jaya"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:ISI_DARI_INSTALASI_LOKAL
   APP_URL=https://presentasi.domainklien.com

   LOG_CHANNEL=stack
   LOG_LEVEL=error

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=user_sinarjaya
   DB_USERNAME=user_sinarjaya
   DB_PASSWORD=password_database

   CACHE_DRIVER=file
   SESSION_DRIVER=file
   QUEUE_CONNECTION=sync
   FILESYSTEM_DISK=public

   RECOMMENDATION_ENGINE=php
   ```

   - `APP_KEY`: ambil dari `.env` di komputer yang aplikasinya sudah jalan,
     atau jalankan `php artisan key:generate` di Terminal cPanel.
   - `APP_DEBUG=false` supaya pesan error tidak tampil ke pengunjung.

---

## 5. Siapkan database dan folder

Buka **Terminal** cPanel (menu *Advanced → Terminal*). Masuk ke folder proyek:

```bash
cd ~/sinar-jaya
php artisan key:generate        # lewati bila APP_KEY sudah diisi
php artisan migrate --seed      # buat tabel + data contoh
php artisan storage:link        # agar foto produk bisa dibuka
php artisan recommendation:train
php artisan optimize:clear
```

`recommendation:train` melatih model dan menyimpan similarity matrix ke
`item_similarities`. Contoh keluaran:

```
| Versi  | MAE      | User | Produk | Rating | Pasangan similarity |
| v1.0.0 | 0.476446 | 107  | 111    | 715    | 1838                |
```

> **Training bertahap.** Shared hosting sering memotong proses PHP pada 30–60
> detik. Karena itu training dibagi menjadi potongan kecil: setiap permintaan
> mengerjakan sekitar 12 detik, menyimpan kemajuannya, lalu dilanjutkan pada
> permintaan berikutnya. Dari Terminal atau Cron (CLI) semua potongan
> dikerjakan sekaligus, jadi lebih cepat. Ubah durasi per permintaan lewat
> `RECOMMENDATION_TRAIN_BUDGET` di `.env` bila hosting Anda sangat ketat.

### Bila tidak ada Terminal

1. **Impor data.** Di komputer lokal, buka phpMyAdmin → pilih database → tab
   **Export** → format SQL → simpan. Di hosting, phpMyAdmin → **Import** → unggah
   berkas SQL itu.
   Untuk data contoh saja: minta hosting menjalankan `php artisan migrate --seed`.
2. **Tautan foto.** Buka `https://domainklien.com/buat-tautan-storage.php`,
   lalu **hapus berkas itu** setelah muncul pesan berhasil.
3. **Latih model.** Login sebagai admin → menu **Recommendation Engine** →
   klik **Retrain Model**. Bila berhasil muncul pesan
   *"Model dilatih ulang: versi v1.0.0, MAE ..."*.
   Pada data besar, training berjalan bertahap: halaman menampilkan persentase
   dan memperbarui dirinya sendiri setiap 3 detik. Biarkan tab terbuka sampai
   muncul pesan selesai. Bila koneksi terputus, buka halaman admin lagi —
   training melanjutkan dari titik terakhir, tidak mulai dari awal.

---

## 6. Atur izin folder

Lewat File Manager, klik kanan → **Change Permissions**:

| Folder | Izin |
| --- | --- |
| `storage` dan semua isinya | `755` (folder), `644` (file) |
| `bootstrap/cache` | `755` |
| `public/storage` | biarkan hasil `storage:link` |

Bila muncul error *"The stream or file ... could not be opened"*, naikkan
`storage` dan `bootstrap/cache` ke `775`.

---

## 7. Uji hasil pemasangan

Buka beranda, lalu periksa satu per satu:

- [ ] Beranda tampil, foto produk muncul (bukan ikon rusak).
- [ ] Login admin: `admin@sinarjaya.test` / `password`.
- [ ] Menu **Recommendation Engine** menampilkan versi model, MAE, dan jumlah
      pasangan similarity (bukan "belum siap").
- [ ] Login konsumen: `budi@sinarjaya.test` / `password` → halaman
      `/rekomendasi` menampilkan produk dengan label sumber **hybrid**.
- [ ] Tambah ke keranjang tanpa memuat ulang halaman (AJAX).
- [ ] Checkout: pilih alamat, lalu muncul blok rekomendasi.
- [ ] Beri rating pada produk dari pesanan selesai.
- [ ] Klik **Retrain Model** → muncul pesan sukses dan versi model bertambah.

Bila semua tercentang, aplikasi siap dipresentasikan.

---

## 8. Sesudah data berubah

Model tidak dilatih otomatis. Setelah menambah rating atau pesanan selesai:

- klik **Retrain Model** di halaman admin, atau
- jalankan `php artisan recommendation:train` di Terminal, atau
- buat **Cron Job** harian (cPanel → Cron Jobs):

  ```bash
  /usr/local/bin/php /home/USER/sinar-jaya/artisan recommendation:train >/dev/null 2>&1
  ```

Sesuaikan path `php` dengan hasil `which php` di Terminal (`php -v` juga bisa
dipakai untuk memastikan versinya 8.1+).

---

## 9. Bila ada masalah

| Gejala | Penyebab | Perbaikan |
| --- | --- | --- |
| Halaman putih / error 500 | `APP_KEY` kosong atau `vendor/` tidak ada | Isi `APP_KEY`, unggah `vendor/` |
| *500 Server Error* di semua halaman | izin `storage` salah | Ubah ke `755`/`775` |
| Foto produk tidak muncul | `public/storage` belum ada | `php artisan storage:link` atau buka `buat-tautan-storage.php` |
| Halaman admin bilang "belum siap" | model belum dilatih | Klik **Retrain Model** |
| Rekomendasi selalu "produk terlaris" | belum ada rating, atau model belum aktif | Beri rating lalu latih ulang |
| "Data rating tidak mencukupi (minimum 5)" | rating kurang dari 5 | Tambah rating lewat akun konsumen |
| Perubahan `.env` tidak berpengaruh | konfigurasi ter-cache | `php artisan optimize:clear` |
| Error 419 saat login | sesi gagal disimpan | Pastikan `SESSION_DRIVER=file` dan `storage/framework/sessions` bisa ditulis |
| Training berhenti di tengah | batas waktu PHP tercapai | Buka lagi halaman admin; training lanjut otomatis. Lebih cepat lewat `php artisan recommendation:train` |
| Persentase training tidak bergerak | cache tidak bisa ditulis | Pastikan `CACHE_DRIVER=file` dan `storage/framework/cache` bisa ditulis |

---

## 10. Catatan untuk skripsi

- Engine Python di `recommendation-engine/` **tidak dihapus**. Isinya tetap
  menjadi acuan bab metode (FastAPI, pandas, numpy).
- Untuk memakai engine Python lagi di komputer sendiri, isi
  `RECOMMENDATION_ENGINE=python` dan `RECOMMENDATION_API_URL=http://127.0.0.1:8002`
  di `.env`, lalu jalankan `jalankan-engine.bat`.
- Perbedaan angka: similarity matrix identik; MAE bisa bergeser di desimal
  terakhir karena sampel holdout diambil dengan generator acak berbeda.

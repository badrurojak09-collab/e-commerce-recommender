# Toko Sinar Jaya — Sistem Rekomendasi Seragam Sekolah

Aplikasi e-commerce seragam sekolah (SD/SMP/SMA) untuk **Toko Sinar Jaya** yang
dilengkapi mesin rekomendasi **Item-Based Collaborative Filtering** sebagai
topik skripsi.

Sistem memiliki dua aktor:

- **Konsumen** — belanja, checkout, memberi rating, menerima rekomendasi.
- **Administrator** — kelola produk/kategori/stok, transaksi, pelanggan, rating,
  dan memantau sertа melatih ulang model rekomendasi.

Rekomendasi bersifat *item-based*: kemiripan antar produk dihitung dengan
**Adjusted Cosine Similarity**, prediksi rating dengan **Weighted Sum**, dan
kualitas model diukur dengan **MAE** (*Mean Absolute Error*). Nilai MAE selalu
dihitung dari data (hasil *holdout split*), bukan angka tetap.

---

## Tumpukan teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web (SSR) | Laravel 10 + Blade, session auth, middleware peran |
| Database | MySQL 8 (satu database untuk data transaksional & tabel rekomendasi) |
| Engine rekomendasi | Python 3.10 + FastAPI + pandas + numpy (PyMySQL) |
| Tampilan | CSS kustom (`public/css/app.css`), responsif, tanpa build step |
| Penyimpanan foto | Disk `public` Laravel (`storage/app/public`) + `storage:link` |

Arsitektur:

```
Browser ──► Laravel (Blade)  ──► MySQL (sinar_jaya)
                 │                 ▲
                 │ HTTP (loopback) │ PyMySQL
                 ▼                 │
        FastAPI "recommendation engine"
        (training offline + predic K top-N)
```

Laravel menyimpan hasil training di tabel `recommendation_models` dan
`item_similarities`. Sumber perhitungannya dipilih lewat `RECOMMENDATION_ENGINE`:

- `php` (bawaan) — Laravel menghitung Adjusted Cosine Similarity, Weighted Sum,
dan MAE sendiri lewat `App\Services\LocalRecommendationEngine`. Tidak perlu
Python sama sekali, cocok untuk shared hosting.
- `python` — Laravel memanggil engine FastAPI lewat `RECOMMENDATION_API_URL`
(bawaan `http://127.0.0.1:8002`).

Bila tidak ada model aktif atau engine tidak terjangkau, aplikasi otomatis
*fallback* ke **best seller bulan berjalan** (cold start, dihitung di sisi web).

---

## Menjalankan aplikasi

Prasyarat: PHP 8.1+, Composer, MySQL/MariaDB, Python 3.10+.

```bash
sh ./scripts/setup.sh     # install dependensi, migrasi, seeder, latih model awal
sh ./scripts/start.sh     # jalankan MySQL + engine + web
```

Atau lewat npm script: `npm run setup`, lalu `npm run dev`.

Untuk memperbarui pemasangan yang sudah ada (termasuk folder hasil ekstrak
zip lama) ke versi terbaru dari GitHub, jalankan:

```bash
sh ./scripts/update.sh      # Linux, macOS, atau Git Bash
```

Di Windows (Laragon), klik dua kali `update-windows.bat`. Kedua skrip menjaga
`.env`, database, foto produk, dan `vendor/` tetap utuh.

### Mesin rekomendasi tanpa Python

Laravel bisa melatih dan memakai model rekomendasi sendiri. Perintahnya:

```bash
php artisan recommendation:train      # latih ulang model dari tabel ratings
```

Hasil training tampil sebagai tabel (versi, MAE, jumlah user/produk/rating, dan
jumlah pasangan similarity). Tombol **Retrain Model** di halaman admin
menjalankan proses yang sama. Engine Python tetap tersedia sebagai rujukan
skripsi; isi `RECOMMENDATION_ENGINE=python` untuk memakainya.

Untuk memasang aplikasi di shared hosting cPanel (tanpa Python), ikuti
[`PANDUAN-SHARED-HOSTING.md`](PANDUAN-SHARED-HOSTING.md).

`start.sh` menjalankan web pada `0.0.0.0:$PORT` (default `8001`, yaitu port yang
diekspos lingkungan) dan engine pada loopback `127.0.0.1:8002`. Skrip juga
mengekspor `RECOMMENDATION_API_URL` agar Laravel memanggil engine pada port yang
benar tanpa bergantung pada isi `.env`. Perintah lain yang berguna:

```bash
npm run train                                    # latih ulang model via CLI
php artisan migrate:fresh --seed                 # reset skema + data contoh
```

### Menjalankan dengan Lerd

[Lerd](https://lerd.sh) sudah menangani nginx, PHP-FPM, Node, dan MySQL di
dalam container, jadi `scripts/start.sh` / `npm run dev` **tidak dipakai** —
skrip itu menyalakan `php artisan serve` dan MySQL sendiri sehingga bentrok
port serta menjalankan engine dua kali.

```bash
lerd link                 # daftarkan folder ini, mis. http://e-commerce.test
lerd env -y               # samakan .env dengan layanan Lerd (DB, APP_URL)
lerd php artisan key:generate   # hanya bila APP_KEY masih kosong
lerd php artisan migrate --seed
lerd php artisan storage:link
```

Engine Python berjalan di **host**, bukan di container, dan membaca konfigurasi
DB dari `.env` — dua skrip berikut melakukannya tanpa ekspor env manual:

```bash
sh ./scripts/lerd-train.sh    # latih model (DB_HOST dipaksa 127.0.0.1)
sh ./scripts/lerd-engine.sh   # jalankan engine pada 0.0.0.0:8002
```

Catatan penting untuk Lerd:

- MySQL Lerd hanya mendengarkan `127.0.0.1:3306` di sisi host, sementara di
dalam container hostname-nya `lerd-mysql`. Itulah alasan kedua skrip memaksa
`DB_HOST=127.0.0.1` (nama database & password tetap diambil dari `.env`).
- Engine harus mendengarkan `0.0.0.0` agar bisa dijangkau container. Arahkan
Laravel ke host dari sudut pandang container:

  ```dotenv
  RECOMMENDATION_API_URL=http://host.containers.internal:8002
  ```

  (`127.0.0.1:8002` dari dalam container akan menunjuk ke container itu
  sendiri, bukan ke engine di host.)
- Setelah mengubah `.env`, jalankan `lerd php artisan config:clear`.
- Bila `python3 -m venv` gagal karena `ensurepip` tidak tersedia, buat venv
dengan `--without-pip` lalu pasang pip lewat `get-pip.py`:

  ```bash
  cd recommendation-engine
  python3 -m venv --without-pip .venv
  curl -sS https://bootstrap.pypa.io/get-pip.py | .venv/bin/python
  .venv/bin/pip install -r requirements.txt
  ```

### Pemasangan di Windows (Laragon)

Bila aplikasi akan dikirim sebagai softcopy dan dijalankan pada komputer
Windows dengan **Laragon** sebagai server lokal (termasuk akses dari komputer
nasabah dalam satu jaringan), ikuti panduan langkah demi langkah di
[`PANDUAN-WINDOWS-LARAGON.md`](PANDUAN-WINDOWS-LARAGON.md).

### Akun contoh

| Peran | Email | Password |
| --- | --- | --- |
| Administrator | `admin@sinarjaya.test` | `password` |
| Konsumen | `budi@sinarjaya.test` | `password` |

Selebihnya (`siti@`, `andi@`, `dewi@`, dst. `@sinarjaya.test`) juga `password`.

### Peta halaman

| Halaman | URL |
| --- | --- |
| Beranda + rekomendasi | `/` |
| Katalog (filter kategori/tingkat/ukuran) | `/produk` |
| Detail produk + rating | `/produk/{slug}` |
| Keranjang / Checkout | `/keranjang`, `/checkout` |
| Riwayat & detail pesanan | `/pesanan` |
| Rekomendasi personal | `/rekomendasi` |
| Profil | `/profil` |
| Dashboard & panel admin | `/admin`, `/admin/rekomendasi` |

---

## Mesin rekomendasi

### Pipeline pelatihan

1. **Load** rating dari MySQL (`ratings` join `products` aktif).
2. **Data cleaning** — buang data tidak lengkap, rating di luar skala 1–5,
   agregasi duplikat per `(user_id, product_id)`.
3. **User-item matrix** — pivot rating; sel kosong = belum dinilai.
4. **Adjusted Cosine Similarity** — dinormalisasi rata-rata per user:

   ```
   sim(i, j) = Σ_u (r_ui − r̄_u)(r_uj − r̄_u)
               ────────────────────────────────
               √Σ_u (r_ui − r̄_u)² · √Σ_u (r_uj − r̄_u)²
   ```

5. **Offline similarity matrix** — disimpan ke tabel `item_similarities`
   (per `model_id`) dan ke berkas `recommendation-engine/models/similarity/`.
6. **Weighted Sum** — prediksi rating produk belum dinilai untuk seorang user.
7. **Evaluasi MAE** — holdout split pada data rating; disimpan di kolom `mae`.
8. **Simpan versi model** (`recommendation_models`) berstatus `active`.

Versi lama tetap tersimpan sebagai riwayat; model aktif adalah baris `active`
dengan `id` terbesar.

### Endpoint HTTP

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| `GET` | `/api/v1/health` | status, nama service, versi model |
| `GET` | `/api/v1/model/status` | versi, algoritma, MAE, jumlah data, status training |
| `GET` | `/api/v1/model/evaluation` | metrik MAE + jumlah sampel |
| `POST` | `/api/v1/model/retrain` | memicu pelatihan ulang (background task) |
| `POST` | `/api/v1/recommendations` | Top-5 rekomendasi untuk `user_id` |

Contoh:

```bash
curl -X POST http://127.0.0.1:8002/api/v1/recommendations \
  -H 'Content-Type: application/json' \
  -d '{"user_id":2,"limit":5}'
```

```json
{
  "success": true,
  "model_version": "v2.0.0",
  "algorithm": "item_based_collaborative_filtering",
  "recommendations": [
    { "product_id": 26, "predicted_rating": 4.0, "rank": 1 }
  ]
}
```

Error selalu berbentuk `{"success": false, "error": {"code", "message"}}`.
Bila belum ada model aktif, `/api/v1/recommendations` mengembalikan
`503 MODEL_NOT_READY`.

### Cold start

Konsumen baru (belum punya riwayat pembelian) mendapatkan **5 produk terlaris
bulan berjalan** yang dihitung dari `order_items` pada pesanan berstatus
`completed`. Logika ini berada di web (`App\Services\ColdStartService`), bukan
di engine.

---

## Skema database

`users` · `categories` · `products` · `product_variants` · `orders` ·
`order_items` · `ratings` · `recommendation_models` · `item_similarities` ·
`recommendation_results`

Poin penting:

- `ratings` hanya boleh dibuat untuk produk yang ada pada pesanan berstatus
  `completed`, dan unik per `(user_id, product_id, order_id)`. Konsumen dapat
  **memperbarui** rating miliknya (nilai & ulasan), yang mengubah baris yang
  sama tanpa membuat rating baru.
- `order_items.price` menyimpan harga saat pembelian (*snapshot*).
- `item_similarities` unik per `(model_id, product_id, similar_product_id)`.
- `recommendation_results` menyimpan log rekomendasi yang ditampilkan.

## Struktur proyek

```
app/
  Http/Controllers/          # Home, Catalog, Product, Cart, Checkout, Order, Rating, Profile
  Http/Controllers/Auth/     # Login, Register
  Http/Controllers/Admin/    # Dashboard, Product, Category, Stock, Order, Customer, Rating, Recommendation
  Http/Middleware/EnsureUserIsAdmin.php
  Models/                    # Eloquent + relasi
  Services/                  # CartService, OrderService, ColdStartService, RecommendationService
database/migrations|seeders/
resources/views/             # Blade: layouts, partials, konsumen, admin
public/css/app.css           # seluruh gaya tampilan
recommendation-engine/
  main.py                    # entrypoint FastAPI
  app/api/                   # routes + schemas
  app/core/config.py         # konfigurasi DB & model
  app/data/                  # loader, cleaner, transformer
  app/ml/                    # adjusted_cosine, weighted_sum, trainer, collaborative_filtering
  app/services/              # similarity, prediction, recommendation, evaluation
  scripts/                   # train.py, evaluate.py, export_matrix.py
scripts/                     # setup.sh, start.sh, train.sh, lerd-engine.sh, lerd-train.sh
```

## Di luar cakupan

Tanpa payment gateway, integrasi ekspedisi, aplikasi mobile, email
transaksional, maupun analitik pihak ketiga — sesuai batasan penelitian.

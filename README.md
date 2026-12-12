# Toko Sinar Jaya — Sistem Rekomendasi Seragam Sekolah

Aplikasi e-commerce seragam sekolah (SD/SMP/SMA) untuk **Toko Sinar Jaya** yang
dilengkapi mesin rekomendasi **Item-Based Collaborative Filtering** sebagai
topik skripsi.

Sistem memiliki tiga aktor:

- **Konsumen** — belanja, checkout, memberi rating, menerima rekomendasi.
- **Administrator** — kelola produk/kategori/stok, transaksi, pelanggan, rating,
  dan memantau serta melatih ulang model rekomendasi.
- **Pemilik (Owner)** — semua akses administrator, ditambah menambah pengguna
  baru (peran admin atau pelanggan) dan menambah peran baru di halaman
  `/admin/pengguna` dan `/admin/peran`.

Rekomendasi bersifat *item-based*: kemiripan antar produk dihitung dengan
**Adjusted Cosine Similarity**, prediksi rating dengan **Weighted Sum**, dan
kualitas model diukur dengan **MAE** (*Mean Absolute Error*). Nilai MAE selalu
dihitung dari data (hasil *holdout split*), bukan angka tetap.

---

## Tumpukan teknologi

| Lapisan | Teknologi |
| --- | --- |
| Web (SSR) | Laravel 10 + Blade, session auth, middleware peran |
| Database | MySQL 8 (satu database untuk data transaksional & tabel rekomendasi); SQLite didukung untuk uji lokal di HP |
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

Laravel **tidak** menyimpan model ML. Ia memanggil engine lewat
`RECOMMENDATION_API_URL` (bawaan `http://127.0.0.1:8002`) dan otomatis
*fallback* ke **best seller bulan
berjalan** (cold start, dihitung di sisi web) bila engine tidak tersedia atau
konsumen belum punya riwayat.

---

## Menjalankan aplikasi

Prasyarat: PHP 8.1+, Composer, MySQL/MariaDB, Python 3.10+.

```bash
sh ./scripts/setup.sh     # install dependensi, migrasi, seeder, latih model awal
sh ./scripts/start.sh     # jalankan MySQL + engine + web
```

Atau lewat npm script: `npm run setup`, lalu `npm run dev`.

**Menjalankan di HP Android (Termux, SQLite, tanpa komputer):** lihat
[docs/TUTORIAL-ANDROID-TERMUX.md](docs/TUTORIAL-ANDROID-TERMUX.md).

`start.sh` menjalankan web pada `0.0.0.0:$PORT` (default `8001`, yaitu port yang
diekspos lingkungan) dan engine pada loopback `127.0.0.1:8002`. Skrip juga
mengekspor `RECOMMENDATION_API_URL` agar Laravel memanggil engine pada port yang
benar tanpa bergantung pada isi `.env`. Perintah lain yang berguna:

```bash
npm run train                                    # latih ulang model via CLI
php artisan migrate:fresh --seed                 # reset skema + data contoh
```

### Akun contoh

| Peran | Email | Password |
| --- | --- | --- |
| Pemilik (Owner) | `owner@sinarjaya.test` | `password` |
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
| Kelola pengguna & peran (owner) | `/admin/pengguna`, `/admin/peran` |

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
  `completed`, dan unik per `(user_id, product_id, order_id)`.
- `order_items.price` menyimpan harga saat pembelian (*snapshot*).
- `item_similarities` unik per `(model_id, product_id, similar_product_id)`.
- `recommendation_results` menyimpan log rekomendasi yang ditampilkan.

## Struktur proyek

```
app/
  Http/Controllers/          # Home, Catalog, Product, Cart, Checkout, Order, Rating, Profile
  Http/Controllers/Auth/     # Login, Register
  Http/Controllers/Admin/    # Dashboard, Product, Category, Stock, Order, Customer, Rating, Recommendation
  Http/Middleware/EnsureUserIsAdmin.php, EnsureUserIsOwner.php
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
scripts/                     # setup.sh, start.sh, train.sh
```

## Di luar cakupan

Tanpa payment gateway, integrasi ekspedisi, aplikasi mobile, email
transaksional, maupun analitik pihak ketiga — sesuai batasan penelitian.

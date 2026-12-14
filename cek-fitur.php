<?php

/**
 * Pemeriksa pasang fitur "foto produk + ilustrasi cadangan" dan
 * "rekomendasi produk di checkout".
 *
 * Cara pakai (dari folder proyek):
 *   php cek-fitur.php
 *
 * Skrip ini hanya membaca; tidak mengubah apa pun.
 */

$root = __DIR__;

require $root . '/vendor/autoload.php';

$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ok = 0;
$bad = 0;

function cek(bool $kondisi, string $judul, string $saran = ''): void
{
    global $ok, $bad;

    if ($kondisi) {
        $ok++;
        echo "  [OK]      {$judul}\n";

        return;
    }

    $bad++;
    echo "  [MASALAH] {$judul}\n";
    if ($saran !== '') {
        echo "            -> {$saran}\n";
    }
}

function isiFile(string $path): string
{
    return is_file($path) ? (string) file_get_contents($path) : '';
}

$base = base_path();

echo "PHP " . PHP_VERSION . " | Laravel " . app()->version() . "\n";
echo "Folder: {$base}\n\n";

/* -------------------------------------------------------------------------
 | 1. Berkas kode
 | ---------------------------------------------------------------------- */
echo "1. Berkas kode\n";

$komponen = $base . '/resources/views/components/uniform-art.blade.php';
$komponenIsi = isiFile($komponen);
cek(is_file($komponen), 'resources/views/components/uniform-art.blade.php ada');
cek(str_contains($komponenIsi, 'uniform-photo'), 'Komponen uniform-art memakai <img> untuk foto unggahan',
    'salin ulang resources/views/components/uniform-art.blade.php');
cek(str_contains($komponenIsi, 'imageUrl'), 'Komponen memeriksa $product->imageUrl()',
    'salin ulang resources/views/components/uniform-art.blade.php');

cek(is_file($base . '/app/Support/UniformArt.php'), 'app/Support/UniformArt.php ada (BERKAS BARU)',
    'folder app/Support/ harus ikut disalin; tanpa ini halaman produk error 500');

$css = isiFile($base . '/public/css/app.css');
cek(str_contains($css, '.uniform-art-photo'), 'public/css/app.css punya aturan .uniform-art-photo',
    'salin ulang public/css/app.css (blok "Ilustrasi seragam (SVG)", baris ~1385-1470)');
cek(str_contains($css, '.uniform-photo'), 'public/css/app.css punya aturan .uniform-photo',
    'salin ulang public/css/app.css');

$model = isiFile($base . '/app/Models/Product.php');
cek(str_contains($model, 'function imageUrl'), 'Product::imageUrl() ada',
    'salin ulang app/Models/Product.php');

$kartu = isiFile($base . '/resources/views/partials/product-card.blade.php');
cek(str_contains($kartu, 'x-uniform-art'), 'partials/product-card.blade.php memakai <x-uniform-art>',
    'salin ulang resources/views/partials/product-card.blade.php');

cek(str_contains(isiFile($base . '/app/Http/Controllers/Admin/ProductController.php'), 'storeImage'),
    'Admin\\ProductController menyimpan file foto', 'salin ulang app/Http/Controllers/Admin/ProductController.php');

$seeder = isiFile($base . '/database/seeders/ProductSeeder.php');
cek(!str_contains($seeder, 'generateImage'), 'ProductSeeder tidak lagi membuat SVG placeholder',
    'salin ulang database/seeders/ProductSeeder.php');
cek(str_contains($seeder, 'seragam-%'), 'ProductSeeder membersihkan data placeholder lama',
    'salin ulang database/seeders/ProductSeeder.php');

$checkoutCtl = isiFile($base . '/app/Http/Controllers/CheckoutController.php');
cek(str_contains($checkoutCtl, 'forCheckout'), 'CheckoutController mengirim $recommendations',
    'salin ulang app/Http/Controllers/CheckoutController.php');

$rekom = isiFile($base . '/app/Services/RecommendationService.php');
cek(str_contains($rekom, 'function forCheckout'), 'RecommendationService punya forCheckout()',
    'salin ulang app/Services/RecommendationService.php');
cek(str_contains(isiFile($base . '/app/Services/ColdStartService.php'), 'function bestSellers'),
    'ColdStartService::bestSellers() ada (jalur cadangan rekomendasi)',
    'salin app/Services/ColdStartService.php');

$checkoutView = isiFile($base . '/resources/views/checkout/show.blade.php');
cek(str_contains($checkoutView, '$recommendations'), 'checkout/show.blade.php punya blok rekomendasi',
    'salin ulang resources/views/checkout/show.blade.php');

echo "\n";

/* -------------------------------------------------------------------------
 | 2. Cache & symlink
 | ---------------------------------------------------------------------- */
echo "2. Cache, symlink, konfigurasi\n";

$tautan = realpath($base . '/public/storage');
cek($tautan !== false && is_dir($tautan),
    'public/storage tersedia (foto /storage/... bisa dibuka)',
    'jalankan: php artisan storage:link');

cek(!is_file($base . '/bootstrap/cache/config.php'), 'config tidak sedang di-cache',
    'jalankan: php artisan config:clear');
cek(glob($base . '/bootstrap/cache/routes-*.php') === [], 'route tidak sedang di-cache',
    'jalankan: php artisan route:clear');

$compiled = glob(storage_path('framework/views/*.php')) ?: [];
echo "  [INFO]    " . count($compiled) . " view hasil kompilasi di storage/framework/views\n";
echo "            -> bila markup lama masih muncul, jalankan: php artisan view:clear\n";
echo "  [INFO]    APP_DEBUG=" . (config('app.debug') ? 'true' : 'false') . "\n";

echo "\n";

/* -------------------------------------------------------------------------
 | 3. Data produk
 | ---------------------------------------------------------------------- */
echo "3. Data produk & foto\n";

$total = App\Models\Product::count();
$berfoto = App\Models\Product::whereNotNull('image')->where('image', '!=', '')->count();
$placeholderLama = App\Models\Product::where('image', 'like', 'products/seragam-%')->count();
$svgLama = glob(storage_path('app/public/products/seragam-*.svg')) ?: [];
$fotoHilang = 0;
foreach (App\Models\Product::whereNotNull('image')->where('image', '!=', '')->get() as $p) {
    if (!Illuminate\Support\Str::startsWith($p->image, ['http://', 'https://'])
        && !is_file(storage_path('app/public/' . ltrim($p->image, '/')))) {
        $fotoHilang++;
    }
}

echo "  Produk: {$total} | berfoto: {$berfoto} | masih placeholder SVG lama: {$placeholderLama}\n";
cek($total > 0, 'Ada data produk', 'jalankan: php artisan migrate --seed');
cek($placeholderLama === 0, 'Tidak ada produk yang kolom image-nya masih menunjuk SVG lama',
    'jalankan: php artisan db:seed --class=ProductSeeder');
cek(count($svgLama) === 0, 'File seragam-*.svg lama sudah dibersihkan (' . count($svgLama) . ' tersisa)',
    'jalankan: php artisan db:seed --class=ProductSeeder');
cek($fotoHilang === 0, 'Semua file foto yang tercatat ada di storage (' . $fotoHilang . ' hilang)',
    'foto tidak ikut tersalin: salin folder storage/app/public/products');

echo "\n";

/* -------------------------------------------------------------------------
 | 4. Mesin rekomendasi
 | ---------------------------------------------------------------------- */
echo "4. Mesin rekomendasi\n";

$driver = config('services.recommendation.driver', 'php') === 'python' ? 'python' : 'php';
echo "  Driver: {$driver}\n";

if ($driver === 'php') {
    $model = App\Models\RecommendationModel::activeModel();
    cek($model !== null, 'Ada model rekomendasi aktif',
        'jalankan: php artisan recommendation:train');

    if ($model !== null) {
        $pasangan = App\Models\ItemSimilarity::where('model_id', $model->id)->count();
        echo "  Versi: {$model->version} | MAE: " . ($model->mae ?? '-') . " | pasangan similarity: {$pasangan}\n";
        cek($pasangan > 0, 'Similarity matrix tersimpan di item_similarities',
            'klik Retrain Model di halaman admin, atau jalankan: php artisan recommendation:train');
    }

    echo "  Catatan: tanpa model aktif, halaman tetap jalan dengan rekomendasi produk terlaris.\n\n";
} else {
    $url = rtrim((string) config('services.recommendation.url'), '/');
    echo "  URL: " . ($url !== '' ? $url : '(kosong)') . "\n";

    $status = 'tidak terjangkau';
    if ($url !== '') {
        try {
            $res = Illuminate\Support\Facades\Http::timeout(3)->get($url . '/api/v1/model/status');
            $status = $res->successful() ? 'hidup' : 'HTTP ' . $res->status();
        } catch (\Throwable $e) {
            $status = 'tidak terjangkau (' . class_basename($e) . ')';
        }
    }
    echo "  Status: {$status}\n";
    echo "  Catatan: bila mati, checkout tetap menampilkan rekomendasi lewat jalur best seller PHP.\n\n";
}

/* -------------------------------------------------------------------------
 | Ringkasan
 | ---------------------------------------------------------------------- */
echo str_repeat('-', 60) . "\n";
echo "Selesai: {$ok} OK, {$bad} masalah.\n";

if ($bad > 0) {
    echo "\nLangkah cepat setelah semua berkas disalin:\n";
    echo "  php artisan optimize:clear\n";
    echo "  php artisan storage:link\n";
    echo "  php artisan db:seed --class=ProductSeeder\n";
    echo "lalu muat ulang halaman dengan Ctrl+F5.\n";
} else {
    echo "\nSemua bagian sudah terpasang. Bila tampilan masih lama, buka dengan Ctrl+F5\n";
    echo "atau periksa apakah folder proyek yang dibuka web server sama dengan folder ini.\n";
}

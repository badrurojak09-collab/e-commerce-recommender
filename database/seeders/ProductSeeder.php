<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    /**
     * Merek yang dipakai untuk setiap jenis produk. Satu jenis produk dibuat
     * menjadi tiga baris produk (satu per merek) dengan harga berbeda, sehingga
     * konsumen bisa memilih merek untuk barang yang sama. Faktor harga menjaga
     * selisih tetap wajar: Sinar Apparel premium, Tekstil Nusantara menengah,
     * Seragam Prima ekonomis.
     */
    protected const BRANDS = [
        ['name' => 'Sinar Apparel', 'factor' => 1.08],
        ['name' => 'Tekstil Nusantara', 'factor' => 1.00],
        ['name' => 'Seragam Prima', 'factor' => 0.92],
    ];

    /**
     * Katalog dasar: [nama, kategori, jenjang, harga acuan, deskripsi, warna[]].
     *
     * Nama produk sengaja TIDAK menyebut warna — warna adalah atribut varian
     * (kolom color pada product_variants) yang dipilih pembeli. Dengan begitu
     * satu produk bisa menawarkan beberapa warna tanpa bertentangan dengan
     * judulnya, dan merek ditampilkan terpisah lewat kolom brand_id.
     */
    protected const PRODUCTS = [
        ['Kemeja Seragam SD', 'Seragam SD', 'SD', 55000, 'Kemeja seragam sekolah dasar, bahan katun adem, jahitan rapi.', ['Putih']],
        ['Celana Seragam SD', 'Seragam SD', 'SD', 65000, 'Celana seragam sekolah dasar untuk siswa, tersedia ukuran S sampai XXL.', ['Merah', 'Abu-abu']],
        ['Rok Seragam SD', 'Seragam SD', 'SD', 65000, 'Rok seragam sekolah dasar untuk siswi, potongan nyaman untuk beraktivitas.', ['Merah', 'Abu-abu']],
        ['Kemeja Seragam SD Lengan Panjang', 'Seragam SD', 'SD', 68000, 'Kemeja lengan panjang seragam sekolah dasar, cocok untuk kegiatan luar kelas.', ['Putih']],
        ['Kemeja Seragam SMP', 'Seragam SMP', 'SMP', 62000, 'Kemeja seragam sekolah menengah pertama, bahan katun premium.', ['Putih', 'Biru']],
        ['Celana Seragam SMP', 'Seragam SMP', 'SMP', 78000, 'Celana seragam SMP, jahitan kuat dan nyaman dipakai seharian.', ['Abu-abu', 'Navy']],
        ['Rok Seragam SMP', 'Seragam SMP', 'SMP', 78000, 'Rok seragam SMP untuk siswi dengan bahan yang tidak menerawang.', ['Abu-abu', 'Navy']],
        ['Kemeja Seragam SMP Khas Daerah', 'Seragam SMP', 'SMP', 66000, 'Kemeja seragam SMP model daerah, potongan rapi untuk kegiatan resmi.', ['Biru']],
        ['Kemeja Seragam SMA', 'Seragam SMA', 'SMA', 68000, 'Kemeja seragam sekolah menengah atas, ukuran dewasa lengkap.', ['Putih']],
        ['Celana Seragam SMA', 'Seragam SMA', 'SMA', 85000, 'Celana seragam SMA bahan twill tebal namun adem.', ['Abu-abu', 'Navy']],
        ['Rok Seragam SMA', 'Seragam SMA', 'SMA', 85000, 'Rok seragam SMA untuk siswi, bahan adem dan tidak kaku.', ['Abu-abu', 'Navy']],
        ['Kemeja Seragam SMA Lengan Panjang', 'Seragam SMA', 'SMA', 75000, 'Kemeja lengan panjang seragam sekolah menengah atas, jahitan rapi.', ['Putih']],
        ['Kemeja Pramuka', 'Pramuka', 'Umum', 72000, 'Kemeja pramuka lengkap dengan kancing dan saku.', ['Coklat']],
        ['Celana Pramuka', 'Pramuka', 'Umum', 78000, 'Celana pramuka untuk siswa putra, bahan kokoh.', ['Coklat']],
        ['Rok Pramuka', 'Pramuka', 'Umum', 78000, 'Rok pramuka untuk siswi, potongan nyaman untuk kegiatan lapangan.', ['Coklat']],
        ['Hasduk Pramuka', 'Pramuka', 'Umum', 18000, 'Hasduk atau ikat leher pramuka untuk upacara dan kegiatan lapangan.', ['Merah']],
        ['Kaus Olahraga SD', 'Olahraga', 'SD', 45000, 'Kaus olahraga sekolah dasar, bahan dry-fit.', ['Putih', 'Biru']],
        ['Kaus Olahraga SMP', 'Olahraga', 'SMP', 52000, 'Kaus olahraga sekolah menengah pertama, bahan cepat kering.', ['Putih', 'Navy']],
        ['Kaus Olahraga SMA', 'Olahraga', 'SMA', 55000, 'Kaus olahraga sekolah menengah atas, bahan dry-fit.', ['Putih', 'Hitam']],
        ['Celana Training SMA', 'Olahraga', 'SMA', 70000, 'Celana training panjang untuk kegiatan olahraga sekolah.', ['Hitam', 'Navy']],
        ['Dasi Sekolah SD', 'Dasi', 'SD', 15000, 'Dasi seragam sekolah dasar, bahan katun rapi.', ['Merah']],
        ['Dasi Sekolah SMP', 'Dasi', 'SMP', 17000, 'Dasi seragam sekolah menengah pertama, bahan tidak kaku.', ['Biru', 'Hitam']],
        ['Dasi Sekolah SMA', 'Dasi', 'SMA', 17000, 'Dasi seragam sekolah menengah atas, jahitan rapi.', ['Abu-abu', 'Hitam']],
        ['Topi Sekolah SD', 'Topi', 'SD', 25000, 'Topi seragam sekolah dasar dengan bordir logo sekolah.', ['Merah', 'Putih']],
        ['Topi Sekolah SMA', 'Topi', 'SMA', 30000, 'Topi seragam sekolah menengah atas, bahan katun.', ['Abu-abu', 'Hitam']],
        ['Ikat Pinggang Sekolah Putra', 'Ikat Pinggang', 'Umum', 35000, 'Ikat pinggang kulit sintetis untuk seragam putra.', ['Hitam', 'Coklat']],
        ['Kaus Kaki Pendek', 'Kaus Kaki', 'Umum', 12000, 'Kaus kaki pendek bahan katun lembut untuk seragam harian.', ['Putih', 'Hitam']],
        ['Kaus Kaki Panjang', 'Kaus Kaki', 'Umum', 18000, 'Kaus kaki panjang untuk seragam sekolah, elastis dan tidak melar.', ['Putih', 'Hitam']],
        ['Sepatu Sekolah SD', 'Sepatu', 'SD', 145000, 'Sepatu seragam sekolah dasar, sol karet anti-slip dan ringan dipakai harian.', ['Hitam']],
        ['Sepatu Sekolah SMP', 'Sepatu', 'SMP', 165000, 'Sepatu seragam sekolah menengah pertama, bahan kanvas tebal dengan tali karet.', ['Hitam', 'Putih']],
        ['Sepatu Sekolah SMA', 'Sepatu', 'SMA', 185000, 'Sepatu seragam sekolah menengah atas, potongan dewasa untuk pemakaian harian.', ['Hitam', 'Putih']],
        ['Topi Sekolah SMP', 'Topi', 'SMP', 27000, 'Topi seragam sekolah menengah pertama dengan bordir logo sekolah.', ['Biru']],
        ['Ikat Pinggang Sekolah Putri', 'Ikat Pinggang', 'Umum', 32000, 'Ikat pinggang tipis untuk seragam putri, gesper sederhana dan ringan.', ['Hitam', 'Coklat']],
        ['Ikat Pinggang Kulit Sekolah', 'Ikat Pinggang', 'Umum', 45000, 'Ikat pinggang kulit sintetis tebal untuk seragam putra maupun putri.', ['Hitam', 'Coklat']],
        ['Kaus Kaki Sedang', 'Kaus Kaki', 'Umum', 15000, 'Kaus kaki ukuran sedang, bahan katun dengan elastis yang nyaman.', ['Putih', 'Hitam']],
        ['Kemeja Seragam SMP Lengan Panjang', 'Seragam SMP', 'SMP', 85000, 'Kemeja lengan panjang seragam SMP untuk siswa, bahan adem.', ['Putih']],
        ['Kemeja Seragam SMP Lengan Panjang Putri', 'Seragam SMP', 'SMP', 90000, 'Kemeja lengan panjang seragam SMP dengan potongan untuk siswi.', ['Putih']],
    ];

    /**
     * Nama produk versi lama (masih menyebut warna) → nama baru tanpa warna.
     * Dipakai agar baris produk yang sudah ada diadopsi ulang, bukan dibuat
     * duplikat, sehingga rating dan riwayat pesanan lama tetap menempel.
     */
    protected const LEGACY_NAMES = [
        'Kemeja Putih SD' => 'Kemeja Seragam SD',
        'Celana Merah SD' => 'Celana Seragam SD',
        'Rok Merah SD' => 'Rok Seragam SD',
        'Kemeja Putih SD Lengan Panjang' => 'Kemeja Seragam SD Lengan Panjang',
        'Kemeja Putih SMP' => 'Kemeja Seragam SMP',
        'Celana Abu SMP' => 'Celana Seragam SMP',
        'Rok Abu SMP' => 'Rok Seragam SMP',
        'Kemeja Biru Muda SMP' => 'Kemeja Seragam SMP Khas Daerah',
        'Kemeja Putih SMA' => 'Kemeja Seragam SMA',
        'Celana Abu SMA' => 'Celana Seragam SMA',
        'Rok Abu SMA' => 'Rok Seragam SMA',
        'Kemeja Putih SMA Lengan Panjang' => 'Kemeja Seragam SMA Lengan Panjang',
        'Kaus Kaki Putih Pendek' => 'Kaus Kaki Pendek',
        'Kaus Kaki Putih Panjang' => 'Kaus Kaki Panjang',
        'Kaus Kaki Putih Sedang' => 'Kaus Kaki Sedang',
        'Baju Putih Lengan Panjang SMP' => 'Kemeja Seragam SMP Lengan Panjang',
        'Baju Putih Lengan Panjang SMP Untuk Perempuan' => 'Kemeja Seragam SMP Lengan Panjang Putri',
    ];

    /**
     * Baris lama yang isinya sudah tercakup keluarga merek di atas dan sengaja
     * dinonaktifkan (riwayat pesanan/rating tetap tersimpan).
     */
    protected const DUPLICATES = ['Sepatu SMP'];

    public function run(): void
    {
        mt_srand(4242);

        foreach (self::PRODUCTS as $index => $data) {
            [$name, $categoryName, $level, $price, $description, $colors] = $data;

            $category = Category::where('name', $categoryName)->first();

            if (!$category) {
                continue;
            }

            // Baris lama (nama masih menyebut warna) diadopsi sebagai varian
            // merek pertama supaya rating & riwayat pesanannya tidak hilang.
            $legacyNames = array_keys(self::LEGACY_NAMES, $name, true);
            $adopted = Product::whereIn('name', array_merge([$name], $legacyNames))
                ->orderBy('id')
                ->first();

            foreach (self::BRANDS as $brandIndex => $brandData) {
                $brand = Brand::where('name', $brandData['name'])->first();

                if (!$brand) {
                    continue;
                }

                $sku = 'SKU-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)
                    . ($brandIndex === 0 ? '' : '-B' . ($brandIndex + 1));

                $brandPrice = (int) (round($price * $brandData['factor'] / 500) * 500);

                $product = Product::where('sku', $sku)->first()
                    ?? ($brandIndex === 0 ? $adopted : null)
                    ?? new Product();

                $renamed = $product->exists && $product->name !== $name;

                $product->fill([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $name,
                    'description' => $description,
                    'price' => $brandPrice,
                    'school_level' => $level,
                    'is_active' => true,
                ]);

                $product->sku = $sku;

                // Nama berubah → slug ikut diperbarui agar URL tetap sesuai judul.
                if (!$product->exists || $renamed) {
                    $product->slug = Product::uniqueSlug($name);
                }

                $product->save();

                // Warna dijual diambil dari daftar produk; warna lain (sisa
                // penamaan lama) dinonaktifkan, bukan dihapus, agar riwayat
                // pesanan tetap lengkap.
                $product->variants()
                    ->whereNotIn('color', $colors)
                    ->where('is_active', true)
                    ->update(['is_active' => false, 'stock' => 0]);

                foreach ($colors as $color) {
                    foreach (ProductVariant::SIZES as $size) {
                        $variant = ProductVariant::firstOrCreate(
                            ['product_id' => $product->id, 'color' => $color, 'size' => $size],
                            ['stock' => mt_rand(5, 45), 'is_active' => true]
                        );

                        if (!$variant->is_active || $variant->stock < 1) {
                            $variant->update([
                                'is_active' => true,
                                'stock' => mt_rand(5, 45),
                            ]);
                        }
                    }
                }
            }
        }

        // Produk lama yang sudah terwakili keluarga merek di atas dinonaktifkan.
        Product::whereIn('name', self::DUPLICATES)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        // Data contoh sengaja tanpa foto agar tampil memakai ilustrasi seragam.
        // Bersihkan placeholder SVG dari versi seeder sebelumnya.
        Product::where('image', 'like', 'products/seragam-%')->update(['image' => null]);

        foreach (File::glob(storage_path('app/public/products/seragam-*.svg')) as $legacy) {
            File::delete($legacy);
        }
    }
}

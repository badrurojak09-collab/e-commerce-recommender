<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    protected const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    /**
     * [name, category, school_level, price, description]
     */
    protected const PRODUCTS = [
        ['Kemeja Putih SD', 'Seragam SD', 'SD', 55000, 'Kemeja putih seragam sekolah dasar, bahan katun adem, jahitan rapi.'],
        ['Celana Merah SD', 'Seragam SD', 'SD', 65000, 'Celana merah seragam SD untuk siswa, tersedia ukuran S sampai XXL.'],
        ['Rok Merah SD', 'Seragam SD', 'SD', 65000, 'Rok merah seragam SD untuk siswi, potongan nyaman untuk beraktifitas.'],
        ['Kemeja Putih SD Lengan Panjang', 'Seragam SD', 'SD', 68000, 'Kemeja putih lengan panjang seragam SD, cocok untuk cuaca dingin.'],
        ['Kemeja Putih SMP', 'Seragam SMP', 'SMP', 62000, 'Kemeja putih seragam SMP, bahan katun premium.'],
        ['Celana Abu SMP', 'Seragam SMP', 'SMP', 78000, 'Celana abu-abu seragam SMP, jahitan kuat dan nyaman dipakai seharian.'],
        ['Rok Abu SMP', 'Seragam SMP', 'SMP', 78000, 'Rok abu-abu seragam SMP untuk siswi.'],
        ['Kemeja Biru Muda SMP', 'Seragam SMP', 'SMP', 66000, 'Kemeja biru muda khas seragam SMP daerah.'],
        ['Kemeja Putih SMA', 'Seragam SMA', 'SMA', 68000, 'Kemeja putih seragam SMA, ukuran dewasa lengkap.'],
        ['Celana Abu SMA', 'Seragam SMA', 'SMA', 85000, 'Celana abu-abu seragam SMA bahan twill tebal namun adem.'],
        ['Rok Abu SMA', 'Seragam SMA', 'SMA', 85000, 'Rok abu-abu seragam SMA untuk siswi.'],
        ['Kemeja Putih SMA Lengan Panjang', 'Seragam SMA', 'SMA', 75000, 'Kemeja putih lengan panjang seragam SMA.'],
        ['Kemeja Pramuka', 'Pramuka', 'Umum', 72000, 'Kemeja coklat pramuka lengkap dengan kancing dan saku.'],
        ['Celana Pramuka', 'Pramuka', 'Umum', 78000, 'Celana coklat pramuka untuk siswa putra.'],
        ['Rok Pramuka', 'Pramuka', 'Umum', 78000, 'Rok coklat pramuka untuk siswi.'],
        ['Hasduk Pramuka', 'Pramuka', 'Umum', 18000, 'Hasduk/ikat leher pramuka warna merah putih.'],
        ['Kaus Olahraga SD', 'Olahraga', 'SD', 45000, 'Kaus olahraga sekolah dasar, bahan dry-fit.'],
        ['Kaus Olahraga SMP', 'Olahraga', 'SMP', 52000, 'Kaus olahraga sekolah menengah pertama.'],
        ['Kaus Olahraga SMA', 'Olahraga', 'SMA', 55000, 'Kaus olahraga sekolah menengah atas, bahan dry-fit.'],
        ['Celana Training SMA', 'Olahraga', 'SMA', 70000, 'Celana training panjang untuk kegiatan olahraga.'],
        ['Dasi Sekolah SD', 'Dasi', 'SD', 15000, 'Dasi merah sekolah dasar, bahan katun rapi.'],
        ['Dasi Sekolah SMP', 'Dasi', 'SMP', 17000, 'Dasi biru tua sekolah menengah pertama.'],
        ['Dasi Sekolah SMA', 'Dasi', 'SMA', 17000, 'Dasi abu-abu sekolah menengah atas.'],
        ['Topi Sekolah SD', 'Topi', 'SD', 25000, 'Topi sekolah dasar dengan bordir logo sekolah.'],
        ['Topi Sekolah SMA', 'Topi', 'SMA', 30000, 'Topi sekolah menengah atas, bahan katun.'],
        ['Ikat Pinggang Sekolah Putra', 'Ikat Pinggang', 'Umum', 35000, 'Ikat pinggang kulit sintetis untuk seragam putra.'],
        ['Kaus Kaki Putih Pendek', 'Kaus Kaki', 'Umum', 12000, 'Kaus kaki putih pendek bahan katun lembut.'],
        ['Kaus Kaki Putih Panjang', 'Kaus Kaki', 'Umum', 18000, 'Kaus kaki putih panjang untuk seragam sekolah.'],
    ];

    protected const COLORS = [
        'SD' => '#1f8a4c',
        'SMP' => '#2471a3',
        'SMA' => '#7d3c98',
        'Umum' => '#13293d',
    ];

    public function run(): void
    {
        mt_srand(4242);

        File::ensureDirectoryExists(storage_path('app/public/products'));

        foreach (self::PRODUCTS as $index => $data) {
            [$name, $categoryName, $level, $price, $description] = $data;

            $category = Category::where('name', $categoryName)->first();

            if (!$category) {
                continue;
            }

            $product = Product::firstOrCreate(
                ['sku' => 'SKU-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => '',
                    'description' => $description,
                    'price' => $price,
                    'school_level' => $level,
                    'is_active' => true,
                    'image' => $this->generateImage($name, $level, $index),
                ]
            );

            foreach (self::SIZES as $size) {
                ProductVariant::firstOrCreate(
                    ['product_id' => $product->id, 'size' => $size],
                    ['stock' => mt_rand(5, 45), 'is_active' => true]
                );
            }
        }
    }

    protected function generateImage(string $name, string $level, int $index): string
    {
        $filename = 'products/seragam-' . ($index + 1) . '.svg';
        $color = self::COLORS[$level] ?? self::COLORS['Umum'];
        $shortName = mb_strlen($name) > 24 ? mb_substr($name, 0, 24) . '…' : $name;

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">
  <rect width="400" height="300" fill="#f2f5f8"/>
  <rect x="0" y="230" width="400" height="70" fill="{$color}" opacity="0.12"/>
  <path d="M160 70l-45 28 22 38 23-13v72h100v-72l23 13 22-38-45-28-28 16h-44z" fill="none" stroke="{$color}" stroke-width="7" stroke-linejoin="round"/>
  <text x="200" y="262" font-family="Segoe UI, Arial, sans-serif" font-size="17" font-weight="600" fill="{$color}" text-anchor="middle">{$shortName}</text>
</svg>
SVG;

        File::put(storage_path('app/public/' . $filename), $svg);

        return $filename;
    }
}

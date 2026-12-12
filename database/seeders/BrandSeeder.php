<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Merk contoh: satu jenis seragam bisa tersedia dari beberapa merk.
     */
    protected const BRANDS = [
        ['name' => 'Sinar Apparel', 'description' => 'Merk seragam produksi toko sendiri, bahan katun premium.'],
        ['name' => 'Tekstil Nusantara', 'description' => 'Seragam produksi tekstil Nusantara dengan jahitan rapi.'],
        ['name' => 'Seragam Prima', 'description' => 'Seragam ekonomis untuk kebutuhan sekolah harian.'],
    ];

    public function run(): void
    {
        foreach (self::BRANDS as $brand) {
            Brand::firstOrCreate(
                ['name' => $brand['name']],
                $brand + ['is_active' => true]
            );
        }
    }
}

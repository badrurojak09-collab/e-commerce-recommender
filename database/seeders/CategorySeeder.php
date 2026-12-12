<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Seragam SD', 'school_level' => 'SD', 'description' => 'Kemeja dan celana/rok seragam sekolah dasar.'],
            ['name' => 'Seragam SMP', 'school_level' => 'SMP', 'description' => 'Kemeja dan celana/rok seragam sekolah menengah pertama.'],
            ['name' => 'Seragam SMA', 'school_level' => 'SMA', 'description' => 'Kemeja dan celana/rok seragam sekolah menengah atas.'],
            ['name' => 'Pramuka', 'school_level' => 'Umum', 'description' => 'Seragam pramuka lengkap beserta hasduk.'],
            ['name' => 'Olahraga', 'school_level' => 'Umum', 'description' => 'Kaus dan celana olahraga untuk kegiatan PJOK.'],
            ['name' => 'Dasi', 'school_level' => 'Umum', 'description' => 'Dasi sekolah untuk SD, SMP, dan SMA.'],
            ['name' => 'Topi', 'school_level' => 'Umum', 'description' => 'Topi sekolah dan topi pramuka.'],
            ['name' => 'Ikat Pinggang', 'school_level' => 'Umum', 'description' => 'Ikat pinggang sekolah pria dan wanita.'],
            ['name' => 'Kaus Kaki', 'school_level' => 'Umum', 'description' => 'Kaus kaki putih pendek, sedang, dan panjang.'],
            ['name' => 'Sepatu', 'school_level' => 'Umum', 'description' => 'Sepatu sekolah SD, SMP, dan SMA.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name']],
                $category + ['is_active' => true]
            );
        }
    }
}

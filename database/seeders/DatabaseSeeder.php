<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            OrderSeeder::class,
            RatingSeeder::class,
            CustomerHistorySeeder::class,
            ProductInteractionSeeder::class,
        ]);
    }
}

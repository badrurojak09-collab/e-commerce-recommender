<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::OWNER,
                'label' => 'Pemilik (Owner)',
                'description' => 'Akses penuh administrator, ditambah kelola pengguna dan peran.',
            ],
            [
                'name' => Role::ADMIN,
                'label' => 'Administrator',
                'description' => 'Kelola produk, stok, transaksi, pelanggan, dan rating.',
            ],
            [
                'name' => Role::CUSTOMER,
                'label' => 'Konsumen',
                'description' => 'Belanja, checkout, memberi rating, dan menerima rekomendasi.',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(
                ['name' => $role['name']],
                $role + ['is_system' => true]
            );
        }
    }
}

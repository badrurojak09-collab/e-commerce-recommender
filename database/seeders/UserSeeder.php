<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'owner@sinarjaya.test'],
            [
                'name' => 'Pemilik Sinar Jaya',
                'password' => Hash::make('password'),
                'role' => 'owner',
                'phone' => '081200000010',
                'address' => 'Jl. Merdeka No. 1, Bandung',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@sinarjaya.test'],
            [
                'name' => 'Administrator Sinar Jaya',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '081200000001',
                'address' => 'Jl. Merdeka No. 1, Bandung',
                'is_active' => true,
            ]
        );

        $customers = [
            ['name' => 'Budi Santoso', 'email' => 'budi@sinarjaya.test', 'phone' => '081200000002', 'level' => 'SD', 'address' => 'Jl. Anggrek No. 12, Bandung'],
            ['name' => 'Siti Rahayu', 'email' => 'siti@sinarjaya.test', 'phone' => '081200000003', 'level' => 'SMP', 'address' => 'Jl. Melati No. 4, Bandung'],
            ['name' => 'Andi Wijaya', 'email' => 'andi@sinarjaya.test', 'phone' => '081200000004', 'level' => 'SMA', 'address' => 'Jl. Kenanga No. 8, Cimahi'],
            ['name' => 'Dewi Lestari', 'email' => 'dewi@sinarjaya.test', 'phone' => '081200000005', 'level' => 'SD', 'address' => 'Jl. Mawar No. 21, Bandung'],
            ['name' => 'Rina Marlina', 'email' => 'rina@sinarjaya.test', 'phone' => '081200000006', 'level' => 'SMP', 'address' => 'Jl. Dahlia No. 3, Bandung'],
            ['name' => 'Joko Prasetyo', 'email' => 'joko@sinarjaya.test', 'phone' => '081200000007', 'level' => 'SMA', 'address' => 'Jl. Cendana No. 17, Cimahi'],
            ['name' => 'Maya Putri', 'email' => 'maya@sinarjaya.test', 'phone' => '081200000008', 'level' => 'SD', 'address' => 'Jl. Flamboyan No. 9, Bandung'],
            ['name' => 'Eko Susanto', 'email' => 'eko@sinarjaya.test', 'phone' => '081200000009', 'level' => 'SMP', 'address' => 'Jl. Sudirman No. 55, Bandung'],
        ];

        foreach ($customers as $customer) {
            User::firstOrCreate(
                ['email' => $customer['email']],
                [
                    'name' => $customer['name'],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'phone' => $customer['phone'],
                    'address' => $customer['address'],
                    'child_school_level' => $customer['level'],
                    'is_active' => true,
                ]
            );
        }
    }
}

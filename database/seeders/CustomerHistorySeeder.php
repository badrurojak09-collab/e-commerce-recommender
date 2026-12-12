<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\SeedsOrderHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Menambahkan 100 pelanggan baru beserta riwayat belanjanya (beberapa pesanan
 * acak dan rating-nya). Pelanggan contoh di UserSeeder tidak diubah.
 *
 * Seeder ini idempoten: akun dibuat dengan firstOrCreate (email tetap), pesanan
 * hanya dibuat bila pelanggan belum punya riwayat, dan rating yang sudah ada
 * tidak pernah ditimpa. Logika pesanan/rating berasal dari trait
 * SeedsOrderHistory agar sama dengan OrderSeeder dan RatingSeeder.
 */
class CustomerHistorySeeder extends Seeder
{
    use SeedsOrderHistory;

    protected const TOTAL_CUSTOMERS = 100;

    protected const MIN_ORDERS = 3;
    protected const MAX_ORDERS = 8;

    protected const SCHOOL_LEVELS = ['SD', 'SMP', 'SMA'];

    protected const FIRST_NAMES = [
        'Agus', 'Ayu', 'Bagus', 'Bayu', 'Citra', 'Dian', 'Dwi', 'Eka', 'Fajar', 'Fitri',
        'Gilang', 'Hana', 'Indah', 'Intan', 'Joko', 'Kartika', 'Lukman', 'Mega', 'Nanda', 'Nia',
        'Oki', 'Putra', 'Rani', 'Ratna', 'Rizky', 'Sari', 'Slamet', 'Taufik', 'Wulan', 'Yusuf',
        'Zahra', 'Ahmad', 'Bella', 'Cahyo', 'Dewi', 'Endang', 'Farhan', 'Gita', 'Hendra', 'Ika',
    ];

    protected const LAST_NAMES = [
        'Santoso', 'Rahayu', 'Wijaya', 'Lestari', 'Marlina', 'Prasetyo', 'Putri', 'Susanto',
        'Hidayat', 'Kusuma', 'Nugroho', 'Purnama', 'Saputra', 'Setiawan', 'Wibowo', 'Handayani',
        'Ramadhan', 'Siregar', 'Halim', 'Firmansyah', 'Anggraini', 'Maulana', 'Utami', 'Yuliana',
        'Pratama',
    ];

    protected const STREETS = [
        'Jl. Anggrek', 'Jl. Melati', 'Jl. Kenanga', 'Jl. Mawar', 'Jl. Dahlia',
        'Jl. Cendana', 'Jl. Flamboyan', 'Jl. Sudirman', 'Jl. Ahmad Yani', 'Jl. Diponegoro',
        'Jl. Gatot Subroto', 'Jl. Pahlawan', 'Jl. Cihampelas', 'Jl. Buah Batu', 'Jl. Riau',
    ];

    protected const CITIES = ['Bandung', 'Cimahi', 'Bandung Barat', 'Jakarta', 'Bekasi', 'Depok', 'Bogor'];

    public function run(): void
    {
        mt_srand(20261119);

        $variants = $this->activeVariants();

        if ($variants->isEmpty()) {
            return;
        }

        for ($i = 1; $i <= self::TOTAL_CUSTOMERS; $i++) {
            $customer = User::firstOrCreate(
                ['email' => sprintf('pelanggan%03d@sinarjaya.test', $i)],
                [
                    'name' => self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)]
                        . ' ' . self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'phone' => '0813' . str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                    'address' => self::STREETS[mt_rand(0, count(self::STREETS) - 1)]
                        . ' No. ' . mt_rand(1, 120) . ', '
                        . self::CITIES[mt_rand(0, count(self::CITIES) - 1)],
                    'child_school_level' => self::SCHOOL_LEVELS[mt_rand(0, count(self::SCHOOL_LEVELS) - 1)],
                    'is_active' => true,
                ]
            );

            if (!$customer->orders()->exists()) {
                $this->createHistory($customer, $variants, mt_rand(self::MIN_ORDERS, self::MAX_ORDERS));
            }

            // Rating yang masih kosong diisi, yang sudah ada dibiarkan.
            $this->rateCompletedOrders($customer);
        }
    }

    protected function createHistory(User $customer, $variants, int $ordersCount): void
    {
        for ($i = 0; $i < $ordersCount; $i++) {
            $date = now()->subDays(mt_rand(1, 330))->setTime(mt_rand(8, 20), mt_rand(0, 59));

            $this->placeOrder($customer, $date, $this->randomOrderStatus(), $variants);
        }
    }
}

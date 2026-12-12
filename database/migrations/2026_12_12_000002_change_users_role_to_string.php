<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom role sebelumnya ENUM('customer','admin'); owner dan peran baru
     * butuh kolom string agar peran dapat ditambah tanpa mengubah skema.
     *
     * MySQL: kolom diubah langsung dengan ALTER TABLE.
     * SQLite: ENUM disimpan sebagai CHECK constraint yang tidak bisa dihapus,
     *         jadi tabel users dibangun ulang tanpa CHECK (data tetap utuh).
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(50) NOT NULL DEFAULT 'customer'");
        }

        if ($driver === 'sqlite') {
            $this->rebuildSqliteUsers();
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('customer','admin') NOT NULL DEFAULT 'customer'");
    }

    /**
     * Bangun ulang tabel users di SQLite bila kolom role masih punya CHECK.
     * Peran lama (termasuk peran baru yang sudah dipakai) ikut disalin.
     */
    protected function rebuildSqliteUsers(): void
    {
        $table = DB::selectOne("select sql from sqlite_master where type = 'table' and name = 'users'");

        if (!$table || !preg_match('/"role"\s+varchar[^,]*check/i', (string) $table->sql)) {
            return; // Sudah varchar biasa, tidak perlu apa-apa.
        }

        $columns = [
            'id', 'name', 'email', 'email_verified_at', 'password', 'role',
            'phone', 'address', 'child_school_level', 'is_active',
            'remember_token', 'created_at', 'updated_at', 'deleted_at',
        ];

        $list = implode(', ', array_map(static fn (string $c): string => '"' . $c . '"', $columns));

        // PRAGMA hanya berlaku di luar transaksi. Migrasi SQLite di Laravel
        // berjalan tanpa transaksi, jadi perintah ini aman.
        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement('DROP TABLE IF EXISTS "users_new"');

            DB::statement(<<<'SQL'
                CREATE TABLE "users_new" (
                    "id" integer not null primary key autoincrement,
                    "name" varchar not null,
                    "email" varchar not null,
                    "email_verified_at" datetime,
                    "password" varchar not null,
                    "role" varchar not null default 'customer',
                    "phone" varchar,
                    "address" text,
                    "child_school_level" varchar check ("child_school_level" in ('SD', 'SMP', 'SMA')),
                    "is_active" tinyint(1) not null default '1',
                    "remember_token" varchar,
                    "created_at" datetime,
                    "updated_at" datetime,
                    "deleted_at" datetime
                )
                SQL);

            DB::statement("INSERT INTO \"users_new\" ({$list}) SELECT {$list} FROM \"users\"");

            DB::statement('DROP TABLE "users"');
            DB::statement('ALTER TABLE "users_new" RENAME TO "users"');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS "users_email_unique" ON "users" ("email")');
            DB::statement('CREATE INDEX IF NOT EXISTS "users_role_index" ON "users" ("role")');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};

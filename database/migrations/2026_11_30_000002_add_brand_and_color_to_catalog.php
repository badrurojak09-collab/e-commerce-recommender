<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'brand_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('brand_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('brands')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('product_variants', 'color')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->string('color', 30)->default('Standar')->after('size');
            });
        }

        $indexes = collect($this->indexNames())->unique();

        // Indeks baru harus ada lebih dulu: foreign key product_id memakai indeks
        // gabungan, jadi indeks lama tidak bisa dihapus sebelum penggantinya dibuat.
        if (!$indexes->contains('product_variants_product_id_color_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->unique(['product_id', 'color', 'size']);
            });
        }

        if ($indexes->contains('product_variants_product_id_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropUnique('product_variants_product_id_size_unique');
            });
        }
    }

    /**
     * Nama indeks pada product_variants. SHOW INDEX hanya ada di MySQL,
     * jadi SQLite dan PostgreSQL memakai kueri sendiri.
     *
     * @return array<int, string>
     */
    private function indexNames(): array
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => collect(DB::select('PRAGMA index_list(product_variants)'))->pluck('name')->all(),
            'pgsql' => collect(DB::select("select indexname from pg_indexes where tablename = 'product_variants'"))->pluck('indexname')->all(),
            default => collect(DB::select('SHOW INDEX FROM product_variants'))->pluck('Key_name')->all(),
        };
    }

    public function down(): void
    {
        $indexes = collect($this->indexNames())->unique();

        if (!$indexes->contains('product_variants_product_id_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->unique(['product_id', 'size']);
            });
        }

        if ($indexes->contains('product_variants_product_id_color_size_unique')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropUnique('product_variants_product_id_color_size_unique');
            });
        }

        if (Schema::hasColumn('product_variants', 'color')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('color');
            });
        }

        if (Schema::hasColumn('products', 'brand_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('brand_id');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'product_id', 'order_id']);
        });

        // Validasi skala rating 1-5 sesuai skripsi. SQLite tidak mendukung
        // ALTER TABLE ... ADD CONSTRAINT, jadi lewati di sana.
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'pgsql'], true)) {
            DB::statement('ALTER TABLE ratings ADD CONSTRAINT rating_range CHECK (rating >= 1 AND rating <= 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->dateTime('order_date')->index();
            $table->enum('status', ['pending', 'processed', 'completed', 'cancelled'])->default('pending')->index();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('total', 15, 2);
            $table->text('shipping_address');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

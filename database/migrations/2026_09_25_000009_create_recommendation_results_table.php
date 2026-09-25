<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('model_id')->constrained('recommendation_models')->cascadeOnDelete();
            $table->foreignId('source_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('recommended_product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('predicted_rating', 10, 6);
            $table->integer('rank');
            $table->dateTime('generated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_results');
    }
};

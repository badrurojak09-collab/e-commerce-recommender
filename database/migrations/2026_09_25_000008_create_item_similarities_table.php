<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_similarities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('recommendation_models')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('similar_product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('similarity_score', 12, 8);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['model_id', 'product_id', 'similar_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_similarities');
    }
};

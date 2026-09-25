<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_models', function (Blueprint $table) {
            $table->id();
            $table->string('version', 50)->unique();
            $table->string('algorithm', 100);
            $table->string('similarity_method', 100);
            $table->dateTime('training_started_at')->nullable();
            $table->dateTime('training_finished_at')->nullable();
            $table->decimal('mae', 10, 6)->nullable();
            $table->integer('total_users')->default(0);
            $table->integer('total_products')->default(0);
            $table->integer('total_ratings')->default(0);
            $table->enum('status', ['training', 'active', 'failed'])->default('training');
            $table->string('matrix_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_models');
    }
};

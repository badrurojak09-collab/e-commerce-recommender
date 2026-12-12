<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ranking hybrid ditentukan skor gabungan 0–1, sedangkan predicted_rating
     * tetap prediksi CF skala 1–5. Kolom terpisah menjaga tiap nilai tetap
     * pada skalanya sendiri; baris lama dibiarkan NULL karena tidak punya skor
     * hybrid.
     */
    public function up(): void
    {
        Schema::table('recommendation_results', function (Blueprint $table) {
            $table->decimal('hybrid_score', 10, 6)->nullable()->after('predicted_rating');
        });
    }

    public function down(): void
    {
        Schema::table('recommendation_results', function (Blueprint $table) {
            $table->dropColumn('hybrid_score');
        });
    }
};

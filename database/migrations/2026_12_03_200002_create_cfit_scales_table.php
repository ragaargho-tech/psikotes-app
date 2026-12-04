<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Struktur tiap skala CFIT: jumlah soal per subtes = skor mentah tertinggi. Diisi CfitNormSeeder dari
        // database/seeders/data/cfit_norma.json. Skala yang belum punya data tersimpan dengan aktif = false.
        Schema::create('cfit_scales', function (Blueprint $table) {
            $table->id();
            $table->string('skala', 20)->unique(); // 'skala 2' atau 'skala 3'
            $table->string('label', 50);
            $table->boolean('aktif')->default(false);
            $table->json('batas_subtes')->nullable(); // {"1": 13, "2": 14, "3": 13, "4": 10}
            $table->timestamps();
        });

        // Skala yang dipakai saat hasil ini diskor. Data lama dianggap Skala 3.
        Schema::table('cfit_results', function (Blueprint $table) {
            $table->string('skala', 20)->default('skala 3')->after('test_participant_id');
        });
    }

    public function down(): void
    {
        Schema::table('cfit_results', function (Blueprint $table) {
            $table->dropColumn('skala');
        });

        Schema::dropIfExists('cfit_scales');
    }
};

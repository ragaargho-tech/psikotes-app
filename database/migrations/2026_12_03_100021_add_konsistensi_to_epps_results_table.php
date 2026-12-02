<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('epps_results', function (Blueprint $table) {
            // jumlah 16 pasangan pernyataan yang cocok (0–16); kategori dihitung dari skor ini dan kode_norma
            $table->unsignedTinyInteger('skor_match')->nullable()->after('kode_norma');
            $table->string('konsistensi_kategori', 30)->nullable()->after('skor_match');
        });
    }

    public function down(): void
    {
        Schema::table('epps_results', function (Blueprint $table) {
            $table->dropColumn(['skor_match', 'konsistensi_kategori']);
        });
    }
};

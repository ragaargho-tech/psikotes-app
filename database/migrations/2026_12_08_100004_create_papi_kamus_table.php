<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kamus norma PAPI: tiap baris = satu simbol (rentang angka mentah) dan nilai standar untuk satu kode PAPI.
        Schema::create('papi_kamus', function (Blueprint $table) {
            $table->id();
            $table->char('kode', 1)->index();
            $table->string('simbol', 20);
            $table->unsignedTinyInteger('nilai');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('papi_kamus');
    }
};

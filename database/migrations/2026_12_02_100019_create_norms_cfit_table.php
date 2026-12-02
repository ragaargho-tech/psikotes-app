<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sengaja dibiarkan kosong: tabel norma IQ CFIT dari manual resmi belum tersedia.
        Schema::create('norms_cfit', function (Blueprint $table) {
            $table->id();
            $table->string('skala', 20); // skala 2 atau skala 3
            $table->unsignedTinyInteger('usia_min');
            $table->unsignedTinyInteger('usia_max');
            $table->unsignedSmallInteger('total_rs');
            $table->unsignedSmallInteger('iq');
            $table->timestamps();

            $table->unique(['skala', 'usia_min', 'usia_max', 'total_rs'], 'norms_cfit_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('norms_cfit');
    }
};

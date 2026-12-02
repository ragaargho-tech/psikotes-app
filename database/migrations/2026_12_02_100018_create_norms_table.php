<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Norma skor mentah ke persentil (EPPS). Diisi bertahap dari berkas acuan, belum diisi di seeder.
        Schema::create('norms', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 30);
            $table->string('kelompok', 50);
            $table->string('variabel_kode', 10)->nullable();
            $table->unsignedSmallInteger('skor_mentah');
            $table->unsignedTinyInteger('persentil');
            $table->string('sumber', 150)->nullable();
            $table->timestamps();

            $table->unique(['jenis', 'kelompok', 'variabel_kode', 'skor_mentah'], 'norms_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('norms');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pita kategori (IQ CFIT dan persentil EPPS) disimpan sebagai data, bukan di kode.
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 30); // kategori_iq, kategori_epps
            $table->string('kode', 10);
            $table->string('label', 100);
            $table->unsignedSmallInteger('batas_bawah')->nullable();
            $table->unsignedSmallInteger('batas_atas')->nullable(); // null = tanpa batas atas
            $table->unsignedTinyInteger('skala_normal')->nullable();
            $table->unsignedTinyInteger('skala_tengah')->nullable();
            $table->string('keterangan', 100)->nullable();
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['domain', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};

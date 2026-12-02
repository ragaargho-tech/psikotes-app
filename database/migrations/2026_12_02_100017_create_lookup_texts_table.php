<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Teks kamus: gaya belajar (kategori gaya_belajar) dan minat RIASEC (kategori minat_riasec).
        Schema::create('lookup_texts', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 30);
            $table->string('kode', 20);
            $table->string('judul', 100);
            $table->text('gambaran')->nullable();
            $table->text('karakteristik')->nullable();
            $table->text('saran')->nullable();
            $table->timestamps();

            $table->unique(['kategori', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_texts');
    }
};

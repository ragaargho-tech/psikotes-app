<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epps_jawaban', function (Blueprint $table) {
            $table->id();
            // Jawaban butir disimpan per peserta. Data ini ikut terhapus bila peserta dilepas dari sesi.
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->cascadeOnDelete();
            // 1 = mahasiswa laki-laki, 2 = mahasiswa perempuan, 3 = dewasa umum pria, 4 = dewasa umum wanita
            $table->unsignedTinyInteger('kode_norma');
            // 225 karakter: A, B, atau "." untuk butir yang belum diisi. Urutan mengikuti nomor butir 1–225.
            $table->string('jawaban', 225)->default(str_repeat('.', 225));
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epps_jawaban');
    }
};

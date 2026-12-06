<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfit_jawaban', function (Blueprint $table) {
            $table->id();
            // Jawaban butir CFIT disimpan per peserta. Data ini ikut terhapus bila peserta dilepas dari sesi.
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->cascadeOnDelete();
            // Kode skala (mis. "skala 3") saat jawaban disimpan.
            $table->string('skala', 20);
            // Huruf A sampai E, atau "." untuk butir yang belum diisi. Urutan: bagian 1 nomor 1 ke bawah, lalu bagian 2, dan seterusnya.
            $table->string('jawaban', 100)->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfit_jawaban');
    }
};

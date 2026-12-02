<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epps_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->restrictOnDelete();
            // 1 = mahasiswa laki-laki, 2 = mahasiswa perempuan, 3 = dewasa umum pria, 4 = dewasa umum wanita
            $table->unsignedTinyInteger('kode_norma');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epps_results');
    }
};

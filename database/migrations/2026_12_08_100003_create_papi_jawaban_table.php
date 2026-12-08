<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('papi_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->cascadeOnDelete();
            // Satu huruf per kode PAPI (urutan config/papi.php); '.' = belum diisi.
            $table->string('jawaban', 40);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('papi_jawaban');
    }
};

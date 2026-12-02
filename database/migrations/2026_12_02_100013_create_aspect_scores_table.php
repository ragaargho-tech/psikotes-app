<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nilai rumus, revisi asesor, dan nilai akhir disimpan terpisah agar nilai asli tidak pernah ditimpa.
        Schema::create('aspect_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->constrained('test_participants')->restrictOnDelete();
            // cfit, epps, gaya_belajar, minat, psikogram
            $table->string('kelompok', 30);
            $table->string('kode', 50);
            $table->decimal('nilai_rumus', 8, 2)->nullable();
            $table->string('label_rumus', 100)->nullable();
            $table->decimal('nilai_revisi', 8, 2)->nullable();
            $table->string('label_revisi', 100)->nullable();
            $table->decimal('nilai_akhir', 8, 2)->nullable();
            $table->string('label_akhir', 100)->nullable();
            $table->timestamps();

            $table->unique(['test_participant_id', 'kelompok', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspect_scores');
    }
};

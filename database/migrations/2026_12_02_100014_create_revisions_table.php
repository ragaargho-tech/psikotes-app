<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->constrained('test_participants')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); // asesor yang merevisi
            $table->string('kelompok', 30);
            $table->string('kode', 50);
            $table->string('nilai_lama', 255)->nullable();
            $table->string('nilai_baru', 255)->nullable();
            $table->text('alasan');
            $table->timestamp('created_at')->useCurrent();

            $table->index('test_participant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisions');
    }
};

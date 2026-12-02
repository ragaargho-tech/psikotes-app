<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_style_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->restrictOnDelete();
            // total ketiga kolom harus 30 (dicek di layanan perhitungan)
            $table->unsignedTinyInteger('visual')->nullable();
            $table->unsignedTinyInteger('auditori')->nullable();
            $table->unsignedTinyInteger('kinestetik')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_style_results');
    }
};

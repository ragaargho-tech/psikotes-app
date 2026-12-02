<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('epps_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epps_result_id')->constrained('epps_results')->cascadeOnDelete();
            $table->foreignId('epps_variable_id')->constrained('epps_variables')->restrictOnDelete();
            // kategori hasil input operator (SR, R, C, T, ST)
            $table->string('kategori_kode', 5);
            // skala 1–5 hasil rumus, disimpan sebagai angka
            $table->unsignedTinyInteger('skala')->nullable();
            $table->timestamps();

            $table->unique(['epps_result_id', 'epps_variable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('epps_scores');
    }
};

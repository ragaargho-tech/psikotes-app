<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfit_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->restrictOnDelete();
            $table->unsignedSmallInteger('subtes_1')->nullable();
            $table->unsignedSmallInteger('subtes_2')->nullable();
            $table->unsignedSmallInteger('subtes_3')->nullable();
            $table->unsignedSmallInteger('subtes_4')->nullable();
            // IQ diketik manual; tabel norma CFIT belum tersedia
            $table->unsignedSmallInteger('iq_manual')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfit_results');
    }
};

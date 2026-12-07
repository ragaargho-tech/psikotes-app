<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Projek milik sebuah institusi, dengan alat tes yang dipakai (CFIT, IST, EPPS, PAPI Kostick, Kraepelin). */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->json('alat_tes');
            $table->timestamps();

            $table->unique(['school_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

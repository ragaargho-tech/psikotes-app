<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('ruang', 50)->nullable();
            $table->string('sesi', 50)->nullable();
            $table->foreignId('psychologist_id')->nullable()->constrained('psychologists')->nullOnDelete(); // asesor
            $table->string('tester', 150)->nullable();
            $table->string('skorer', 150)->nullable();
            $table->timestamps();

            $table->index('tanggal');
            $table->index(['school_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_sessions');
    }
};

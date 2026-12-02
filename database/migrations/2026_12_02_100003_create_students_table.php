<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('nis', 30)->nullable();
            $table->string('nisn', 30)->nullable();
            $table->string('nama', 150);
            $table->char('jenis_kelamin', 1); // L atau P
            $table->date('tanggal_lahir')->nullable();
            $table->timestamps();

            $table->index('nis');
            $table->index('nisn');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};

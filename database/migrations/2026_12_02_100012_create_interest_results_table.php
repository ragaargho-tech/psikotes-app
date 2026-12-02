<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interest_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_participant_id')->unique()->constrained('test_participants')->restrictOnDelete();
            // tiga minat teratas: kode R, I, A, S, E, C
            $table->char('minat_1', 1)->nullable();
            $table->char('minat_2', 1)->nullable();
            $table->char('minat_3', 1)->nullable();
            $table->string('konsistensi', 20)->nullable();
            $table->text('gambaran_profil')->nullable();
            $table->text('contoh_profesi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_results');
    }
};

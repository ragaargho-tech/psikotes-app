<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_session_id')->constrained('test_sessions')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->unsignedSmallInteger('no_urut')->nullable();
            // draf, siap_ditelaah, ditelaah, final
            $table->string('status', 20)->default('draf');
            $table->text('kraepelin_catatan')->nullable();
            $table->timestamps();

            $table->unique(['test_session_id', 'student_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_participants');
    }
};

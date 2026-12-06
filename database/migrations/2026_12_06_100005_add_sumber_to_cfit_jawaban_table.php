<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cfit_jawaban', function (Blueprint $table) {
            // "manual" = diisi di laman, "impor" = dari impor template (input dikunci di laman).
            $table->string('sumber', 10)->default('manual')->after('jawaban');
        });
    }

    public function down(): void
    {
        Schema::table('cfit_jawaban', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};

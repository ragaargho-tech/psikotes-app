<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cfit_jawaban', function (Blueprint $table) {
            // Jenis soal (kode dari config/cfit_kunci.php). Menentukan kunci dan skala yang dipakai.
            $table->string('jenis_soal', 20)->default('3A')->after('skala');
        });
    }

    public function down(): void
    {
        Schema::table('cfit_jawaban', function (Blueprint $table) {
            $table->dropColumn('jenis_soal');
        });
    }
};

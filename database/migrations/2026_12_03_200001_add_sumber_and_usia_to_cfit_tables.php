<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penanda asal norma: 'placeholder' (rumus sementara) atau 'resmi' (tabel manual CFIT).
        Schema::table('norms_cfit', function (Blueprint $table) {
            $table->string('sumber', 20)->default('placeholder')->after('iq');
        });

        // Usia saat tes dan asal IQ disimpan bersama hasil supaya jejaknya jelas.
        // iq_sumber: 'manual', 'norma_placeholder', atau 'norma_resmi'. Kosong pada data lama (dianggap manual).
        Schema::table('cfit_results', function (Blueprint $table) {
            $table->unsignedTinyInteger('usia_tes')->nullable()->after('subtes_4');
            $table->string('iq_sumber', 30)->nullable()->after('iq_manual');
        });
    }

    public function down(): void
    {
        Schema::table('cfit_results', function (Blueprint $table) {
            $table->dropColumn(['usia_tes', 'iq_sumber']);
        });

        Schema::table('norms_cfit', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};

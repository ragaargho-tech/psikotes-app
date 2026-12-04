<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan lab (satu baris) untuk data penutup laporan, tujuan tes pada sesi,
     * dan salinan data penutup pada laporan saat disetujui.
     */
    public function up(): void
    {
        Schema::create('lab_settings', function (Blueprint $table) {
            $table->id();
            $table->string('kepala_lab_nama', 150)->nullable();
            $table->string('kepala_lab_nip', 50)->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('tujuan_tes_bawaan', 100)->nullable();
            $table->timestamps();
        });

        Schema::table('test_sessions', function (Blueprint $table) {
            $table->string('tujuan', 100)->nullable()->after('sesi');
        });

        // Data penutup disalin ke laporan saat disetujui agar laporan final tidak ikut berubah
        // bila pengaturan lab diganti kemudian.
        Schema::table('reports', function (Blueprint $table) {
            $table->string('kepala_lab_nip', 50)->nullable()->after('kepala_lab_nama');
            $table->string('kota', 100)->nullable()->after('kepala_lab_nip');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['kepala_lab_nip', 'kota']);
        });

        Schema::table('test_sessions', function (Blueprint $table) {
            $table->dropColumn('tujuan');
        });

        Schema::dropIfExists('lab_settings');
    }
};

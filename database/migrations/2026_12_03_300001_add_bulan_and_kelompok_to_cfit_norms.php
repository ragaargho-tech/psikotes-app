<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kelompok usia CFIT Skala 2 berbentuk setengah tahun (8;0–8;5, 8;6–8;11), jadi usia kini diukur dalam bulan
        // (tahun x 12 + bulan). Kolom usia_min/usia_max (tahun) dibiarkan agar data lama tetap terbaca.
        Schema::table('norms_cfit', function (Blueprint $table) {
            $table->unsignedSmallInteger('usia_bulan_min')->default(0)->after('usia_max');
            $table->unsignedSmallInteger('usia_bulan_max')->default(0)->after('usia_bulan_min');
            $table->string('kelompok', 10)->default('')->after('usia_bulan_max');
        });

        // Isi baris yang sudah ada: tahun utuh menjadi 12 bulan (usia_max 99 = kelompok dewasa tanpa batas).
        foreach (DB::table('norms_cfit')->get(['id', 'usia_min', 'usia_max']) as $baris) {
            DB::table('norms_cfit')->where('id', $baris->id)->update([
                'usia_bulan_min' => $baris->usia_min * 12,
                'usia_bulan_max' => $baris->usia_max >= 99 ? 1199 : $baris->usia_max * 12 + 11,
                'kelompok' => $baris->usia_max >= 99 ? $baris->usia_min.'+' : (string) $baris->usia_min,
            ]);
        }

        // Kunci unik berpindah ke bulan karena dua kelompok setengah tahun bisa berada di tahun yang sama.
        Schema::table('norms_cfit', function (Blueprint $table) {
            $table->dropUnique('norms_cfit_unik');
            $table->unique(['skala', 'usia_bulan_min', 'usia_bulan_max', 'total_rs'], 'norms_cfit_unik_bulan');
        });

        // Nama subtes untuk label formulir, mis. {"1": "Series", "2": "Classification"}. Boleh kosong.
        Schema::table('cfit_scales', function (Blueprint $table) {
            $table->json('nama_subtes')->nullable()->after('batas_subtes');
        });

        Schema::table('cfit_results', function (Blueprint $table) {
            // Bulan penuh (tahun x 12 + bulan). SmallInteger: usia dewasa melebihi 255 bulan.
            $table->unsignedSmallInteger('usia_bulan_tes')->nullable()->after('usia_tes');
        });
    }

    public function down(): void
    {
        Schema::table('cfit_results', function (Blueprint $table) {
            $table->dropColumn('usia_bulan_tes');
        });

        Schema::table('cfit_scales', function (Blueprint $table) {
            $table->dropColumn('nama_subtes');
        });

        Schema::table('norms_cfit', function (Blueprint $table) {
            $table->dropUnique('norms_cfit_unik_bulan');
            $table->unique(['skala', 'usia_min', 'usia_max', 'total_rs'], 'norms_cfit_unik');
            $table->dropColumn(['usia_bulan_min', 'usia_bulan_max', 'kelompok']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci CFIT kini punya dua slot per butir (kunci pertama dan kedua), jadi panjang string kunci dua kali lipat.
 * Data lama (satu huruf per butir) diubah dengan menambahkan slot kedua kosong ('.').
 */
return new class extends Migration
{
    public function up(): void
    {
        // Kolom diperlebar dulu: 50 butir x 2 slot = 100 karakter.
        Schema::table('cfit_kunci', function (Blueprint $table) {
            $table->string('kunci', 100)->change();
        });

        DB::table('cfit_kunci')->orderBy('id')->each(function ($baris) {
            $lama = (string) $baris->kunci;
            // Baris yang sudah dua slot per butir (panjang sudah dua kali lipat) dibiarkan.
            if (strlen($lama) !== 50) {
                return;
            }
            $baru = '';
            foreach (str_split($lama) as $huruf) {
                $baru .= $huruf.'.';
            }
            DB::table('cfit_kunci')->where('id', $baris->id)->update(['kunci' => $baru]);
        });
    }

    public function down(): void
    {
        DB::table('cfit_kunci')->orderBy('id')->each(function ($baris) {
            $baru = '';
            foreach (str_split((string) $baris->kunci, 2) as $pasangan) {
                $baru .= $pasangan[0] ?? '.';
            }
            DB::table('cfit_kunci')->where('id', $baris->id)->update(['kunci' => $baru]);
        });

        Schema::table('cfit_kunci', function (Blueprint $table) {
            $table->string('kunci', 50)->change();
        });
    }
};

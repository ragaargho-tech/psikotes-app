<?php

namespace App\Support;

use App\Models\PapiJawaban;
use App\Models\PapiKamus;

/**
 * Konversi jawaban mentah PAPI Kostick (angka 0-9 per kode) menjadi skor standar 1-5.
 *
 * Sumbernya tabel papi_kamus (halaman Pengaturan Norma > PAPI Kostick), jadi perubahan norma di sana
 * langsung dipakai di skoring. Kode tanpa baris kamus, atau angka yang belum tercakup, menghasilkan null.
 */
final class PapiStandar
{
    /**
     * Tabel konversi per kode: indeks = angka mentah 0-9, nilai = skor standar atau null bila belum tercakup.
     * Kode tanpa baris kamus bernilai null seluruhnya.
     *
     * @return array<string, list<?int>|null>
     */
    public static function tabel(): array
    {
        $tabel = [];
        foreach (PapiJawaban::KODE as $kode) {
            $tabel[$kode] = null;
        }

        foreach (PapiKamus::query()->orderBy('urutan')->get() as $baris) {
            $tabel[$baris->kode] ??= array_fill(0, 10, null);
            foreach (PapiKamus::angkaSimbol($baris->simbol) ?? [] as $angka) {
                if ($angka <= 9) {
                    $tabel[$baris->kode][$angka] = $baris->nilai;
                }
            }
        }

        return $tabel;
    }

    /**
     * Hasil per kode, urut sesuai PapiJawaban::KODE.
     *
     * @return list<array{kode: string, mentah: ?int, standar: ?int, rumusAda: bool}>
     */
    public static function untuk(string $jawaban): array
    {
        $tabel = self::tabel();
        $hasil = [];

        foreach (PapiJawaban::KODE as $i => $kode) {
            $karakter = $jawaban[$i] ?? '.';
            $mentah = ctype_digit($karakter) ? (int) $karakter : null;
            $deret = $tabel[$kode];

            $hasil[] = [
                'kode' => $kode,
                'mentah' => $mentah,
                'standar' => ($mentah !== null && $deret !== null) ? $deret[$mentah] : null,
                'rumusAda' => $deret !== null,
            ];
        }

        return $hasil;
    }
}

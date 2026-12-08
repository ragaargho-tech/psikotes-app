<?php

namespace App\Support;

use App\Models\PapiJawaban;
use App\Models\PapiKamus as Baris;
use Illuminate\Support\Collection;

/** Aturan simbol kamus PAPI: membaca simbol menjadi daftar angka mentah 0-10, dan cakupannya per kode. */
final class PapiKamus
{
    /** Angka mentah yang boleh muncul di simbol (jawaban 0-9, dan 10 seperti pada kamus asli). */
    public const ANGKA_MIN = 0;
    public const ANGKA_MAX = 10;

    /** Nilai standar yang diizinkan. */
    public const NILAI_MIN = 1;
    public const NILAI_MAX = 5;

    /**
     * Angka yang dicakup simbol, urut dan tanpa duplikat. Null bila format simbol tidak dikenali
     * atau ada angka di luar 0-10. Contoh: "4" → [4], "0-2" → [0,1,2], "2/3/8" → [2,3,8].
     *
     * @return list<int>|null
     */
    public static function angka(string $simbol): ?array
    {
        $teks = trim($simbol);

        if (preg_match('/^(\d+)$/', $teks, $m)) {
            $angka = [(int) $m[1]];
        } elseif (preg_match('/^(\d+)-(\d+)$/', $teks, $m)) {
            $dari = (int) $m[1];
            $sampai = (int) $m[2];
            if ($dari > $sampai) {
                return null;
            }
            $angka = range($dari, $sampai);
        } elseif (preg_match('/^\d+(\/\d+)+$/', $teks)) {
            $angka = array_map('intval', explode('/', $teks));
        } else {
            return null;
        }

        foreach ($angka as $a) {
            if ($a < self::ANGKA_MIN || $a > self::ANGKA_MAX) {
                return null;
            }
        }

        $angka = array_values(array_unique($angka));
        sort($angka);

        return $angka;
    }

    /**
     * Rincian satu kode untuk tampilan: angka 0-9 yang belum tercakup kamus, dan apakah ada barisnya.
     *
     * @param  Collection<int, Baris>  $baris
     * @return array{ada: bool, belumTercakup: list<int>}
     */
    public static function rincian(Collection $baris): array
    {
        $tercakup = [];
        foreach ($baris as $b) {
            foreach (self::angka($b->simbol) ?? [] as $a) {
                $tercakup[$a] = true;
            }
        }

        return [
            'ada' => $baris->isNotEmpty(),
            'belumTercakup' => array_values(array_diff(range(0, 9), array_keys($tercakup))),
        ];
    }

    /** Daftar kode PAPI yang tampil di kamus, urut sesuai laman input. */
    public static function kode(): array
    {
        return PapiJawaban::KODE;
    }
}

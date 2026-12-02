<?php

namespace App\Services\Psikotes;

use InvalidArgumentException;

class GayaBelajarCalculator
{
    public const TOTAL = 30;

    /** Urutan tipe; dipakai juga untuk menyelesaikan seri. */
    public const URUTAN = ['Visual', 'Auditori', 'Kinestetik'];

    /**
     * @param  array<string, int>  $skor  ['Visual' => n, 'Auditori' => n, 'Kinestetik' => n]
     */
    public function tipe(array $skor): string
    {
        $nilai = [];

        foreach (self::URUTAN as $tipe) {
            $nilai[] = $skor[$tipe] ?? throw new InvalidArgumentException("Skor {$tipe} belum diisi.");
        }

        if (array_sum($nilai) !== self::TOTAL) {
            throw new InvalidArgumentException('Total gaya belajar harus '.self::TOTAL.'.');
        }

        return self::URUTAN[array_search(max($nilai), $nilai, true)];
    }
}

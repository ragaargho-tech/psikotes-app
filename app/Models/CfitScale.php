<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Struktur satu skala CFIT (jumlah soal per subtes). Norma IQ-nya ada di norms_cfit. */
class CfitScale extends Model
{
    public const SKALA_2 = 'skala 2';

    public const SKALA_3 = 'skala 3';

    protected $fillable = ['skala', 'label', 'aktif', 'batas_subtes', 'nama_subtes'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'batas_subtes' => 'array',
            'nama_subtes' => 'array',
        ];
    }

    /**
     * Jumlah soal tiap subtes, kunci 1–4. Kosong bila skala belum punya data.
     *
     * @return array<int, int>
     */
    public function batasPerSubtes(): array
    {
        $batas = [];

        foreach ((array) $this->batas_subtes as $nomor => $maks) {
            if ($maks !== null) {
                $batas[(int) $nomor] = (int) $maks;
            }
        }

        ksort($batas);

        return $batas;
    }

    /**
     * Nama subtes untuk label formulir (mis. "Series"), kunci 1–4. Subtes tanpa nama tidak disertakan.
     *
     * @return array<int, string>
     */
    public function namaPerSubtes(): array
    {
        $nama = [];

        foreach ((array) $this->nama_subtes as $nomor => $teks) {
            if (is_string($teks) && $teks !== '') {
                $nama[(int) $nomor] = $teks;
            }
        }

        return $nama;
    }

    /** Total RS tertinggi (jumlah seluruh soal). */
    public function totalMaks(): int
    {
        return array_sum($this->batasPerSubtes());
    }
}

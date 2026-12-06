<?php

namespace App\Services\Psikotes;

use InvalidArgumentException;

/**
 * Penilaian EPPS dari jawaban butir (225 pasangan A/B), mengikuti rumus pada berkas EPPS.xlsx:
 * - tiap variabel punya 28 pernyataan (14 "a" dan 14 "b"); pernyataan yang dipilih klien dihitung sebagai RS;
 * - RS dicari di tabel norma kelompok (VLOOKUP approximate) menjadi persentil, lalu menjadi kategori;
 * - konsistensi = jumlah 15 pasangan butir yang jawabannya sama, dicari di kolom konsistensi tabel norma.
 *
 * Kunci dan norma dibaca dari database/seeders/data/epps_penilaian.json, hasil ekstraksi formula Excel.
 */
class EppsPenilaianService
{
    /** @var array{sumber: string, variabel: array<int, array<string, mixed>>, konsistensi: array<int, array{0: int, 1: int}>, norma: array<string, array{skor: array<int, int>, nilai: array<int, array<int, int|null>>}>} */
    private array $data;

    public function __construct(?string $berkas = null)
    {
        $berkas ??= database_path('seeders/data/epps_penilaian.json');
        $this->data = json_decode((string) file_get_contents($berkas), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Jumlah pasangan konsistensi (butir yang harus dijawab sama). */
    public function jumlahPasanganKonsistensi(): int
    {
        return count($this->data['konsistensi']);
    }

    /**
     * @param  string  $jawaban  225 karakter, A, B, atau "." untuk butir kosong
     * @return array{
     *     variabel: array<int, array{kode: string, nama: string, r: int, c: int, rs: int, persentil: int, kategori: string, deskripsi: string}>,
     *     total_rs: int,
     *     total_valid: bool,
     *     konsistensi: array{skor_match: int, persentil: int, kategori: string},
     *     kode_norma: int
     * }
     */
    public function hitung(string $jawaban, int $kodeNorma): array
    {
        $jumlahButir = 225;

        if (strlen($jawaban) !== $jumlahButir || preg_match('/[^AB.]/i', $jawaban)) {
            throw new InvalidArgumentException('Jawaban EPPS harus 225 karakter berisi A, B, atau titik.');
        }
        if (! isset($this->data['norma'][(string) $kodeNorma])) {
            throw new InvalidArgumentException("Kode norma EPPS tidak dikenal: {$kodeNorma}.");
        }

        $huruf = fn (int $nomor): ?string => ($jawaban[$nomor - 1] === '.') ? null : strtolower($jawaban[$nomor - 1]);
        $norma = $this->data['norma'][(string) $kodeNorma];

        $variabel = [];
        $totalRs = 0;

        foreach ($this->data['variabel'] as $indeks => $v) {
            $r = 0;
            $c = 0;
            foreach ($v['kunci'] as [$nomor, $pilihan]) {
                if ($huruf($nomor) === $pilihan) {
                    $pilihan === 'a' ? $r++ : $c++;
                }
            }

            $rs = $r + $c;
            $persentil = $this->cariNorma($norma, $rs, $indeks);
            $kategori = $this->kategoriPersentil($persentil);
            $totalRs += $rs;

            $variabel[] = [
                'kode' => $v['kode'],
                'nama' => $v['nama'],
                'r' => $r,
                'c' => $c,
                'rs' => $rs,
                'persentil' => $persentil,
                'kategori' => $kategori,
                'deskripsi' => in_array($kategori, ['Sangat Rendah', 'Rendah'], true) ? $v['deskripsi']['rendah'] : $v['deskripsi']['tinggi'],
            ];
        }

        $skorMatch = 0;
        foreach ($this->data['konsistensi'] as [$a, $b]) {
            if ($huruf($a) !== null && $huruf($a) === $huruf($b)) {
                $skorMatch++;
            }
        }
        $persentilKonsistensi = $this->cariNorma($norma, $skorMatch, 15);

        return [
            'variabel' => $variabel,
            'total_rs' => $totalRs,
            'total_valid' => $totalRs === 210,
            'konsistensi' => [
                'skor_match' => $skorMatch,
                'persentil' => $persentilKonsistensi,
                'kategori' => $this->kategoriKonsistensi($persentilKonsistensi),
            ],
            'kode_norma' => $kodeNorma,
        ];
    }

    /**
     * Pencarian VLOOKUP approximate: baris dengan skor terbesar yang <= $skor, lalu kolom $indeks (0 = variabel
     * pertama). Sel kosong pada tabel norma dihitung 0, sama seperti Excel.
     *
     * @param  array{skor: array<int, int>, nilai: array<int, array<int, int|null>>}  $norma
     */
    private function cariNorma(array $norma, int $skor, int $indeks): int
    {
        $hasil = null;

        foreach ($norma['skor'] as $baris => $nilaiSkor) {
            if ($nilaiSkor > $skor) {
                break;
            }
            $hasil = $norma['nilai'][$baris][$indeks];
        }

        return (int) ($hasil ?? 0);
    }

    private function kategoriPersentil(int $persentil): string
    {
        return match (true) {
            $persentil <= 3 => 'Sangat Rendah',
            $persentil <= 16 => 'Rendah',
            $persentil <= 84 => 'Sedang',
            $persentil <= 96 => 'Tinggi',
            default => 'Sangat Tinggi',
        };
    }

    private function kategoriKonsistensi(int $persentil): string
    {
        return match (true) {
            $persentil <= 3 => 'Sangat Pembohong',
            $persentil <= 16 => 'Pembohong',
            $persentil <= 84 => 'Cukup Jujur',
            $persentil <= 96 => 'Jujur',
            default => 'Sangat Jujur',
        };
    }
}

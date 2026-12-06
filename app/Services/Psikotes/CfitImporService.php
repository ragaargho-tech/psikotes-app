<?php

namespace App\Services\Psikotes;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Membaca template impor CFIT yang sudah diisi (lembar aktif).
 *
 * Identitas peserta ditulis sebagai pasangan label dan nilai di baris yang sama (label | : | nilai):
 * NISN, Nama, Jenis kelamin, Tanggal lahir, Nama institusi, dan Jenis soal. Jawaban dibaca dari pasangan
 * sel "nomor, huruf" (A–E) yang berurutan di tiap baris: pasangan pertama = bagian 1, kedua = bagian 2, dan seterusnya.
 */
class CfitImporService
{
    /** Indeks kolom (mulai 0) tempat nomor tiap bagian: A = bagian 1, D = 2, G = 3, J = 4. Sesuai template impor. */
    private const KOLOM_BAGIAN = [0 => 1, 3 => 2, 6 => 3, 9 => 4];

    /** Label identitas yang dibaca (huruf kecil) => kunci hasil. */
    private const LABEL = [
        'nisn' => 'nisn',
        'nama' => 'nama',
        'jenis kelamin' => 'jenis_kelamin',
        'tanggal lahir' => 'tanggal_lahir',
        'nama institusi' => 'institusi',
        'institusi' => 'institusi',
        'sekolah' => 'institusi',
        'jenis soal' => 'jenis_soal',
    ];

    /**
     * @return array{nisn: ?string, nama: ?string, jenis_kelamin: ?string, tanggal_lahir: ?string, institusi: ?string, jenis_soal: ?string, jawaban: array<int, array<int, string>>}
     *
     * @throws InvalidArgumentException bila nama dan NISN tidak ada, atau jawaban tidak ditemukan
     */
    public function baca(string $path): array
    {
        $baris = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);

        $identitas = $this->cariIdentitas($baris);
        if (($identitas['nisn'] ?? null) === null && ($identitas['nama'] ?? null) === null) {
            throw new InvalidArgumentException('NISN atau Nama peserta wajib diisi di berkas.');
        }

        $jawaban = $this->cariJawaban($baris);
        if ($jawaban === []) {
            throw new InvalidArgumentException('Jawaban CFIT tidak ditemukan di berkas (pasangan nomor dan huruf A–E).');
        }

        return $identitas + ['jawaban' => $jawaban];
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     * @return array{nisn: ?string, nama: ?string, jenis_kelamin: ?string, tanggal_lahir: ?string, institusi: ?string, jenis_soal: ?string}
     */
    private function cariIdentitas(array $baris): array
    {
        $hasil = array_fill_keys(array_values(array_unique(self::LABEL)), null);

        foreach ($baris as $isi) {
            foreach ($isi as $kolom => $nilai) {
                if (! is_string($nilai)) {
                    continue;
                }

                $kunci = self::LABEL[mb_strtolower(trim($nilai))] ?? null;
                if ($kunci === null || $hasil[$kunci] !== null) {
                    continue;
                }

                $hasil[$kunci] = $this->nilaiKanan($isi, $kolom, $kunci === 'tanggal_lahir');
            }
        }

        return $hasil;
    }

    /** Nilai pertama di kanan label (dilewati pemisah ":"). Tanggal dari Excel (angka seri) diubah ke Y-m-d. */
    private function nilaiKanan(array $isi, int $kolom, bool $tanggal): ?string
    {
        for ($d = $kolom + 1; $d < count($isi); $d++) {
            $nilai = $isi[$d] ?? null;
            if ($nilai === null || trim((string) $nilai) === '' || trim((string) $nilai) === ':') {
                continue;
            }

            if ($tanggal && is_numeric($nilai)) {
                return ExcelDate::excelToDateTimeObject((float) $nilai)->format('Y-m-d');
            }

            return trim((string) $nilai);
        }

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     * @return array<int, array<int, string>>
     */
    private function cariJawaban(array $baris): array
    {
        $jawaban = [];

        foreach ($baris as $isi) {
            // Sel yang berisi, dengan kolomnya.
            $terisi = [];
            foreach ($isi as $kolom => $nilai) {
                if ($nilai !== null && trim((string) $nilai) !== '') {
                    $terisi[$kolom] = $nilai;
                }
            }

            foreach ($terisi as $kolom => $nilai) {
                // Bagian ditentukan dari kolom nomor (bukan urutan pasangan di baris), karena baris bisa hanya berisi sebagian bagian.
                if (! isset(self::KOLOM_BAGIAN[$kolom])) {
                    continue;
                }

                if (! is_numeric($nilai) || floor((float) $nilai) != (float) $nilai) {
                    continue;
                }

                $nomor = (int) $nilai;
                $huruf = strtoupper(trim((string) ($terisi[$kolom + 1] ?? '')));
                if ($nomor < 1 || $nomor > 99 || ! in_array($huruf, ['A', 'B', 'C', 'D', 'E'], true)) {
                    continue;
                }

                $jawaban[self::KOLOM_BAGIAN[$kolom]][$nomor] = $huruf;
            }
        }

        return $jawaban;
    }
}

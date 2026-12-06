<?php

namespace App\Services\Psikotes;

use InvalidArgumentException;

class EppsCalculator
{
    public const KATEGORI = ['Sangat Rendah', 'Rendah', 'Sedang', 'Tinggi', 'Sangat Tinggi'];

    public const SR = 'SR';

    public const R = 'R';

    public const C = 'C';

    public const T = 'T';

    public const ST = 'ST';

    /**
     * Usia (tahun saat tes) di bawah batas ini memakai norma mahasiswa (kode 1–2); dari batas ini ke atas memakai
     * norma dewasa umum (kode 3–4). Nilai ini dugaan awal dan dapat diubah skorer di formulir.
     */
    public const BATAS_USIA_MAHASISWA = 25;

    /** Label kode norma sesuai EPPS.xlsx (sheet Jawaban). */
    public const LABEL_KODE_NORMA = [
        1 => 'Mahasiswa (Laki-Laki)',
        2 => 'Mahasiswa (Perempuan)',
        3 => 'Dewasa Umum (Pria)',
        4 => 'Dewasa Umum (Wanita)',
    ];

    /** Variabel dengan konversi normal (SR=1 … ST=5). */
    public const VARIABEL_NORMAL = [
        'Achievement', 'Order', 'Autonomy', 'Affiliation',
        'Intraception', 'Abasement', 'Nurturance', 'Endurance',
    ];

    /** Variabel dengan konversi nilai tengah terbaik (SR=2, R=3, C=4, T=3, ST=2). */
    public const VARIABEL_NILAI_TENGAH = [
        'Deference', 'Exhibition', 'Succorance', 'Dominance',
        'Change', 'Heterosexual', 'Aggression',
    ];

    /**
     * Tabel norma konsistensi dari Hasil.json (BR9:CH37, CI9:CY37, CZ9:DP37, DQ9:EG37).
     * Kunci = skor mentah (jumlah 16 pasangan cocok), nilai = persentil.
     * Hanya baris yang berisi nilai yang dicantumkan; skor di bawahnya bernilai 0.
     * Pencarian memakai VLOOKUP approximate, jadi dipilih kunci terbesar yang <= skor.
     *
     * @var array<int, array<int, int>>
     */
    public const NORMA_KONSISTENSI = [
        1 => [6 => 1, 7 => 3, 8 => 6, 9 => 15, 10 => 27, 11 => 46, 12 => 68, 13 => 86, 14 => 96, 15 => 99],
        2 => [6 => 1, 7 => 2, 8 => 4, 9 => 11, 10 => 24, 11 => 43, 12 => 63, 13 => 83, 14 => 96, 15 => 99],
        3 => [6 => 1, 7 => 3, 8 => 8, 9 => 17, 10 => 29, 11 => 48, 12 => 70, 13 => 87, 14 => 97, 15 => 99],
        4 => [6 => 0, 7 => 2, 8 => 5, 9 => 12, 10 => 25, 11 => 45, 12 => 66, 13 => 85, 14 => 97, 15 => 99],
    ];

    /** Aspek psikogram dan variabel penyusunnya. */
    public const ASPEK = [
        'Komitmen terhadap tugas' => ['Achievement', 'Order', 'Endurance'],
        'Motivasi' => ['Achievement'],
        'Teamwork' => ['Affiliation', 'Aggression'],
        'Perhatian terhadap detail' => ['Order'],
        'Kestabilan emosi' => ['Aggression'],
        'Penyesuaian diri' => ['Change', 'Aggression', 'Succorance', 'Deference'],
        'Kepercayaan diri' => ['Exhibition', 'Dominance', 'Heterosexual'],
    ];

    /**
     * @param  array<string, string>  $kategoriPerVariabel  nama variabel => kategori (lihat KATEGORI)
     * @return array<string, int> nama variabel => skala 1–5
     */
    public function skalaPerVariabel(array $kategoriPerVariabel): array
    {
        $skala = [];

        foreach (self::VARIABEL_NORMAL as $variabel) {
            $skala[$variabel] = $this->skalaNormal($this->ambilKategori($kategoriPerVariabel, $variabel));
        }

        foreach (self::VARIABEL_NILAI_TENGAH as $variabel) {
            $skala[$variabel] = $this->skalaNilaiTengahTerbaik($this->ambilKategori($kategoriPerVariabel, $variabel));
        }

        return $skala;
    }

    /**
     * Skor aspek psikogram (rata-rata, dibulatkan ke atas pada 0,5) dalam skala 1–5.
     *
     * @param  array<string, int>  $skalaPerVariabel  hasil skalaPerVariabel()
     * @return array<string, int>
     */
    public function aspek(array $skalaPerVariabel): array
    {
        return array_map(fn (float $rataRata) => $this->bulatkan($rataRata), $this->aspekRataRata($skalaPerVariabel));
    }

    /**
     * Rata-rata aspek psikogram sebelum dibulatkan (kolom "Psikogram (Rumus)" di sheet MASTER, mis. 3,33).
     * Nilai ini disimpan apa adanya sebagai nilai rumus; pembulatan hanya untuk menentukan tingkat SR–ST.
     *
     * @param  array<string, int>  $skalaPerVariabel  hasil skalaPerVariabel()
     * @return array<string, float>
     */
    public function aspekRataRata(array $skalaPerVariabel): array
    {
        $hasil = [];

        foreach (self::ASPEK as $nama => $variabel) {
            $hasil[$nama] = array_sum(array_map(fn (string $v) => $skalaPerVariabel[$v], $variabel)) / count($variabel);
        }

        return $hasil;
    }

    /** Pembulatan ke atas pada 0,5 (2,5 menjadi 3), sama dengan ROUND(x,0) di Excel. */
    public function bulatkan(float $nilai): int
    {
        return (int) floor($nilai + 0.5);
    }

    /** Skala 1–5 ke tingkat SR, R, C, T, ST. */
    public function tingkat(int $skala): string
    {
        return [1 => self::SR, 2 => self::R, 3 => self::C, 4 => self::T, 5 => self::ST][$skala]
            ?? throw new InvalidArgumentException("Skala tidak valid: {$skala}.");
    }

    public function skalaNormal(string $kategori): int
    {
        return match ($kategori) {
            'Sangat Rendah' => 1,
            'Rendah' => 2,
            'Sedang' => 3,
            'Tinggi' => 4,
            'Sangat Tinggi' => 5,
            default => throw new InvalidArgumentException("Kategori EPPS tidak dikenal: {$kategori}."),
        };
    }

    public function skalaNilaiTengahTerbaik(string $kategori): int
    {
        return match ($kategori) {
            'Sangat Rendah' => 2,
            'Rendah' => 3,
            'Sedang' => 4,
            'Tinggi' => 3,
            'Sangat Tinggi' => 2,
            default => throw new InvalidArgumentException("Kategori EPPS tidak dikenal: {$kategori}."),
        };
    }

    /**
     * Kode norma awal dari usia saat tes dan jenis kelamin. Null bila salah satunya belum diketahui, sehingga
     * skorer wajib memilih sendiri.
     */
    public function kodeNormaDefault(?int $usiaTahun, ?string $jenisKelamin): ?int
    {
        if ($usiaTahun === null || ! in_array($jenisKelamin, ['L', 'P'], true)) {
            return null;
        }

        $mahasiswa = $usiaTahun < self::BATAS_USIA_MAHASISWA;

        return match (true) {
            $mahasiswa && $jenisKelamin === 'L' => 1,
            $mahasiswa => 2,
            $jenisKelamin === 'L' => 3,
            default => 4,
        };
    }

    /**
     * Konsistensi jawaban (BM28–BO28 pada Excel).
     *
     * @param  int  $skorMatch  jumlah 16 pasangan pernyataan yang cocok (0–16)
     * @param  int  $kelompokNorma  kode I4: 1 Mahasiswa (L), 2 Mahasiswa (P), 3 Dewasa Pria, 4 Dewasa Wanita
     * @return array{persentil: int, kategori: string}
     */
    public function konsistensi(int $skorMatch, int $kelompokNorma): array
    {
        if (! isset(self::NORMA_KONSISTENSI[$kelompokNorma])) {
            throw new InvalidArgumentException("Kode kelompok norma tidak valid: {$kelompokNorma}.");
        }

        if ($skorMatch < 0 || $skorMatch > 16) {
            throw new InvalidArgumentException("Skor konsistensi harus 0–16, diterima {$skorMatch}.");
        }

        $persentil = 0;
        foreach (self::NORMA_KONSISTENSI[$kelompokNorma] as $skorNorma => $nilai) {
            if ($skorNorma <= $skorMatch) {
                $persentil = $nilai;
            }
        }

        return [
            'persentil' => $persentil,
            'kategori' => match (true) {
                $persentil <= 3 => 'Sangat Pembohong',
                $persentil <= 16 => 'Pembohong',
                $persentil <= 84 => 'Cukup Jujur',
                $persentil <= 96 => 'Jujur',
                default => 'Sangat Jujur',
            },
        ];
    }

    private function ambilKategori(array $kategoriPerVariabel, string $variabel): string
    {
        return $kategoriPerVariabel[$variabel]
            ?? throw new InvalidArgumentException("Kategori untuk {$variabel} belum diisi.");
    }
}

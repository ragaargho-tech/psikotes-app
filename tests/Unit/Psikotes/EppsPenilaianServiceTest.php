<?php

namespace Tests\Unit\Psikotes;

use App\Services\Psikotes\EppsPenilaianService;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Penilaian EPPS dibandingkan dengan nilai yang dihitung Excel (EPPS - tanpa proteksi.xlsx) untuk jawaban klien
 * "William's Bayu Samudra", kode norma 1. Angka di bawah adalah nilai cache Excel, bukan hasil tebakan.
 */
class EppsPenilaianServiceTest extends TestCase
{
    /** 225 jawaban butir, urutan nomor 1 sampai 225. */
    private const JAWABAN_WILLIAM = 'ABAAABAABAABAAAAAABBAABABABBABABBAABAAABABABAABAAAABBABAAAAABBAAAAABAAAAABABBBBBBABBBABAABBBBAAAABBBABAAAABBAAAAABAAABAAAABBBBBBBBBABBAABBAABAAAABBAAAABABAAABBBABBAAABBBAAABBBABBBAABBBAAAAAAAAABBABBBBAAABBBBBBBBBAAAAABAAAAABA';

    /** @var array<string, array{r: int, c: int, rs: int, persentil: int, kategori: string}> */
    private const HASIL_EXCEL = [
        'Achievement' => ['r' => 11, 'c' => 8, 'rs' => 19, 'persentil' => 83, 'kategori' => 'Sedang'],
        'Deference' => ['r' => 6, 'c' => 9, 'rs' => 15, 'persentil' => 88, 'kategori' => 'Tinggi'],
        'Order' => ['r' => 9, 'c' => 5, 'rs' => 14, 'persentil' => 84, 'kategori' => 'Sedang'],
        'Exhibition' => ['r' => 11, 'c' => 7, 'rs' => 18, 'persentil' => 89, 'kategori' => 'Tinggi'],
        'Autonomy' => ['r' => 10, 'c' => 7, 'rs' => 17, 'persentil' => 76, 'kategori' => 'Sedang'],
        'Affiliation' => ['r' => 7, 'c' => 7, 'rs' => 14, 'persentil' => 45, 'kategori' => 'Sedang'],
        'Intraception' => ['r' => 7, 'c' => 6, 'rs' => 13, 'persentil' => 32, 'kategori' => 'Sedang'],
        'Succorance' => ['r' => 4, 'c' => 3, 'rs' => 7, 'persentil' => 27, 'kategori' => 'Sedang'],
        'Dominance' => ['r' => 7, 'c' => 5, 'rs' => 12, 'persentil' => 17, 'kategori' => 'Sedang'],
        'Abasement' => ['r' => 9, 'c' => 7, 'rs' => 16, 'persentil' => 79, 'kategori' => 'Sedang'],
        'Nurturance' => ['r' => 12, 'c' => 10, 'rs' => 22, 'persentil' => 96, 'kategori' => 'Tinggi'],
        'Change' => ['r' => 7, 'c' => 7, 'rs' => 14, 'persentil' => 41, 'kategori' => 'Sedang'],
        'Endurance' => ['r' => 5, 'c' => 6, 'rs' => 11, 'persentil' => 44, 'kategori' => 'Sedang'],
        'Heterosexual' => ['r' => 3, 'c' => 3, 'rs' => 6, 'persentil' => 3, 'kategori' => 'Sangat Rendah'],
        'Aggression' => ['r' => 8, 'c' => 4, 'rs' => 12, 'persentil' => 47, 'kategori' => 'Sedang'],
    ];

    public function test_hasil_sama_dengan_excel_untuk_jawaban_william(): void
    {
        $hasil = app(EppsPenilaianService::class)->hitung(self::JAWABAN_WILLIAM, 1);

        $this->assertCount(15, $hasil['variabel']);
        foreach ($hasil['variabel'] as $v) {
            $this->assertArrayHasKey($v['nama'], self::HASIL_EXCEL, $v['nama']);
            $this->assertSame(self::HASIL_EXCEL[$v['nama']], [
                'r' => $v['r'],
                'c' => $v['c'],
                'rs' => $v['rs'],
                'persentil' => $v['persentil'],
                'kategori' => $v['kategori'],
            ], $v['nama']);
        }

        $this->assertSame(210, $hasil['total_rs']);
        $this->assertTrue($hasil['total_valid']);
        $this->assertSame(11, $hasil['konsistensi']['skor_match']);
        $this->assertSame(46, $hasil['konsistensi']['persentil']);
        $this->assertSame('Cukup Jujur', $hasil['konsistensi']['kategori']);
    }

    public function test_deskripsi_mengikuti_kategori(): void
    {
        $hasil = app(EppsPenilaianService::class)->hitung(self::JAWABAN_WILLIAM, 1);
        $variabel = collect($hasil['variabel'])->keyBy('nama');

        // Heterosexual Sangat Rendah memakai deskripsi rendah; Achievement Sedang memakai deskripsi tinggi.
        $this->assertSame('Tidak mudah tertarik dengan lawan jenis, sulit dipengaruhi oleh orang.', $variabel['Heterosexual']['deskripsi']);
        $this->assertSame('Dorongan untuk bertindak lebih baik, tertarik dengan tugas menantang dan rumit', $variabel['Achievement']['deskripsi']);
    }

    public function test_jawaban_tidak_lengkap_atau_kode_tidak_dikenal_ditolak(): void
    {
        $layanan = app(EppsPenilaianService::class);

        $this->expectException(InvalidArgumentException::class);
        $layanan->hitung(str_repeat('.', 10), 1);
    }

    public function test_kode_norma_tidak_dikenal_ditolak(): void
    {
        $layanan = app(EppsPenilaianService::class);

        $this->expectException(InvalidArgumentException::class);
        $layanan->hitung(self::JAWABAN_WILLIAM, 9);
    }
}

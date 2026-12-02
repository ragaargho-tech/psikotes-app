<?php

namespace Tests\Unit\Psikotes;

use App\Services\Psikotes\EppsCalculator;
use App\Services\Psikotes\GayaBelajarCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PsikotesCalculatorTest extends TestCase
{
    /** @return array<string, string> semua 15 variabel EPPS berkategori Sedang */
    private function semuaSedang(): array
    {
        $kategori = [];

        foreach (array_merge(EppsCalculator::VARIABEL_NORMAL, EppsCalculator::VARIABEL_NILAI_TENGAH) as $variabel) {
            $kategori[$variabel] = 'Sedang';
        }

        return $kategori;
    }

    #[Test]
    public function konversi_normal_dan_nilai_tengah_terbaik_sesuai_aturan(): void
    {
        $calc = new EppsCalculator;

        $this->assertSame(1, $calc->skalaNormal('Sangat Rendah'));
        $this->assertSame(5, $calc->skalaNormal('Sangat Tinggi'));
        $this->assertSame(2, $calc->skalaNilaiTengahTerbaik('Sangat Rendah'));
        $this->assertSame(4, $calc->skalaNilaiTengahTerbaik('Sedang'));
        $this->assertSame(2, $calc->skalaNilaiTengahTerbaik('Sangat Tinggi'));
    }

    #[Test]
    public function teamwork_2_koma_5_dibulatkan_menjadi_3_yaitu_tingkat_c(): void
    {
        $calc = new EppsCalculator;

        // Affiliation (normal) Sedang = 3; Aggression (nilai tengah) Sangat Rendah = 2; rata-rata 2,5.
        $kategori = $this->semuaSedang();
        $kategori['Affiliation'] = 'Sedang';
        $kategori['Aggression'] = 'Sangat Rendah';

        $aspek = $calc->aspek($calc->skalaPerVariabel($kategori));

        $this->assertSame(3, $aspek['Teamwork']);
        $this->assertSame('C', $calc->tingkat($aspek['Teamwork']));
    }

    #[Test]
    public function kategori_yang_belum_diisi_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new EppsCalculator)->skalaPerVariabel(['Achievement' => 'Sedang']);
    }

    #[Test]
    public function gaya_belajar_seri_12_12_6_menghasilkan_visual(): void
    {
        $tipe = (new GayaBelajarCalculator)->tipe(['Visual' => 12, 'Auditori' => 12, 'Kinestetik' => 6]);

        $this->assertSame('Visual', $tipe);
    }

    #[Test]
    public function gaya_belajar_seri_10_10_10_menghasilkan_visual(): void
    {
        $tipe = (new GayaBelajarCalculator)->tipe(['Visual' => 10, 'Auditori' => 10, 'Kinestetik' => 10]);

        $this->assertSame('Visual', $tipe);
    }

    #[Test]
    public function gaya_belajar_memilih_skor_tertinggi_bila_tidak_seri(): void
    {
        $tipe = (new GayaBelajarCalculator)->tipe(['Visual' => 6, 'Auditori' => 6, 'Kinestetik' => 18]);

        $this->assertSame('Kinestetik', $tipe);
    }

    #[Test]
    public function gaya_belajar_dengan_total_bukan_30_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new GayaBelajarCalculator)->tipe(['Visual' => 10, 'Auditori' => 10, 'Kinestetik' => 9]);
    }

    #[Test]
    public function konsistensi_sesuai_contoh_excel_skor_11_kelompok_1_persentil_46(): void
    {
        $this->assertSame(
            ['persentil' => 46, 'kategori' => 'Cukup Jujur'],
            (new EppsCalculator)->konsistensi(11, 1),
        );
    }

    #[Test]
    public function konsistensi_memakai_batas_kategori_yang_benar(): void
    {
        $calc = new EppsCalculator;

        $this->assertSame('Sangat Pembohong', $calc->konsistensi(6, 1)['kategori']);  // persentil 1
        $this->assertSame('Pembohong', $calc->konsistensi(8, 1)['kategori']);         // persentil 6
        $this->assertSame('Jujur', $calc->konsistensi(14, 1)['kategori']);            // persentil 96
        $this->assertSame('Sangat Jujur', $calc->konsistensi(15, 1)['kategori']);     // persentil 99
    }

    #[Test]
    public function konsistensi_kelompok_berbeda_memakai_tabel_berbeda(): void
    {
        $calc = new EppsCalculator;

        $this->assertSame(11, $calc->konsistensi(9, 2)['persentil']);
        $this->assertSame(17, $calc->konsistensi(9, 3)['persentil']);
        $this->assertSame(12, $calc->konsistensi(9, 4)['persentil']);
    }

    #[Test]
    public function konsistensi_skor_di_luar_rentang_atau_kode_kelompok_salah_ditolak(): void
    {
        $calc = new EppsCalculator;

        $this->expectException(InvalidArgumentException::class);
        $calc->konsistensi(17, 1);
    }

    #[Test]
    public function konsistensi_kode_kelompok_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new EppsCalculator)->konsistensi(10, 5);
    }
}

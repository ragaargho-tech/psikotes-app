<?php

namespace Tests\Feature;

use App\Models\NormCfit;
use App\Services\Psikotes\CfitScoringService;
use Database\Seeders\CfitNormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nilai IQ Skala 3 di database harus sama dengan Tabel B yang ditampilkan di Pengaturan Norma.
 * Data dummy: hanya angka dari tabel manual, tidak ada data siswa.
 */
class CfitTabelBSinkronTest extends TestCase
{
    use RefreshDatabase;

    /** Kolom Tabel B => [kelompok, usia min (bulan), usia max (bulan)]. */
    private const KOLOM = [
        0 => ['13.0', 156, 160],
        1 => ['13.5', 161, 167],
        2 => ['14', 168, 179],
        3 => ['15', 180, 191],
        4 => ['16', 192, 203],
        5 => ['17+', 204, 1199],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CfitNormSeeder::class);
    }

    /** @return array<string, mixed> */
    private function tabelB(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/cfit_tabel_b_skala3.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_usia_15_7_skor_32_mendapat_iq_133_dari_tabel_b(): void
    {
        $iq = app(CfitScoringService::class)->getIQFromNormTable(32, 15 * 12 + 7, \App\Models\CfitScale::SKALA_3);

        $this->assertSame(133, $iq);
        $this->assertSame(NormCfit::SUMBER_RESMI, NormCfit::where('skala', 'skala 3')->where('total_rs', 32)->where('usia_bulan_min', 180)->value('sumber'));
    }

    public function test_setiap_sel_tabel_b_yang_berisi_nilai_sama_dengan_norma_di_database(): void
    {
        $diperiksa = 0;

        foreach ($this->tabelB()['baris'] as $baris) {
            foreach ($baris['iq'] as $idx => $iqTabel) {
                if ($iqTabel === '-') {
                    continue;
                }

                [, $min] = self::KOLOM[$idx];
                $iqDb = NormCfit::where('skala', 'skala 3')
                    ->where('usia_bulan_min', $min)
                    ->where('total_rs', $baris['skor_total'])
                    ->value('iq');

                $this->assertSame((int) $iqTabel, (int) $iqDb, "Skor {$baris['skor_total']}, kolom {$idx}");
                $diperiksa++;
            }
        }

        $this->assertSame(16 + 17 + 18 + 18 + 19 + 19, $diperiksa);
    }

    public function test_sel_tanpa_nilai_di_tabel_b_tetap_memakai_placeholder(): void
    {
        // Skor 49 untuk usia 13;0 bertanda "-" di Tabel B, jadi tetap placeholder.
        $baris = NormCfit::where('skala', 'skala 3')->where('usia_bulan_min', 156)->where('total_rs', 49)->firstOrFail();

        $this->assertSame(NormCfit::SUMBER_PLACEHOLDER, $baris->sumber);
    }

    public function test_skala_aktif_tanpa_norma_tidak_membuat_formulir_error_dan_tidak_bisa_dipilih(): void
    {
        // Kondisi setelah norma sementara dihapus: skala 2 masih aktif, tetapi tidak punya baris norma.
        NormCfit::where('skala', \App\Models\CfitScale::SKALA_2)->delete();

        $service = app(CfitScoringService::class);
        $formulir = $service->dataUntukFormulir();

        $this->assertFalse($formulir[\App\Models\CfitScale::SKALA_2]['aktif']);
        $this->assertNull($formulir[\App\Models\CfitScale::SKALA_2]['usiaMinimal']);
        $this->assertNotContains(\App\Models\CfitScale::SKALA_2, $service->kodeSkalaAktif());
        $this->assertContains(\App\Models\CfitScale::SKALA_3, $service->kodeSkalaAktif());
    }

    public function test_skala_3_berstatus_campuran_bila_sebagian_resmi(): void
    {
        $sumber = app(CfitScoringService::class)->tabelNorma(\App\Models\CfitScale::SKALA_3)['sumber'] ?? null;

        $this->assertSame('campuran', $sumber);
    }
}

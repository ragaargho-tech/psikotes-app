<?php

namespace Tests\Feature;

use App\Models\CfitResult;
use App\Models\CfitScale;
use App\Models\ClassRoom;
use App\Models\EppsVariable;
use App\Models\NormCfit;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Psikotes\CfitScoringService;
use App\Services\Psikotes\PenandaJanggalService;
use Carbon\CarbonImmutable;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Modul skoring CFIT Skala 2 dan 3: validasi, total RS, tabel norma per usia (bulan), klasifikasi, dan penyimpanan. */
class CfitScoringTest extends TestCase
{
    use RefreshDatabase;

    private CfitScoringService $cfit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class, CfitNormSeeder::class]);
        $this->cfit = app(CfitScoringService::class);
    }

    /** Usia dalam bulan penuh, mis. b(8, 6) = 102. */
    private static function b(int $tahun, int $bulan = 0): int
    {
        return $tahun * 12 + $bulan;
    }

    /** IQ di berkas sumber norma, untuk membandingkan hasil pencarian dengan data aslinya. */
    private static function iqDiBerkas(string $skala, string $kelompok, int $totalRs): int
    {
        $data = json_decode(file_get_contents(database_path(CfitNormSeeder::BERKAS)), true);

        return $data['skala'][$skala]['kelompok'][$kelompok]['iq_per_total_rs'][(string) $totalRs];
    }

    // ---------------------------------------------------------------- tabel norma

    public function test_tabel_norma_skala_3_memuat_enam_kelompok_dengan_51_angka_masing_masing(): void
    {
        $this->assertSame(6 * 51, NormCfit::where('skala', 'skala 3')->count());

        $tabel = $this->cfit->tabelNorma('skala 3');
        // PHP mengubah kunci angka ("13") menjadi int; yang penting urutan dan kode dewasa "17+".
        $this->assertSame(['13.0', '13.5', '14', '15', '16', '17+'], array_map('strval', array_keys($tabel['kelompok'])));
        $this->assertSame('campuran', $tabel['sumber']);
        $this->assertSame('13;0 – 13;4', $tabel['kelompok']['13.0']['rentang']);
        $this->assertSame('17;0 ke atas', $tabel['kelompok']['17+']['rentang']);

        foreach ($tabel['kelompok'] as $baris) {
            $this->assertCount(51, $baris['iq']);
        }
    }

    public function test_tabel_norma_skala_2_memuat_dua_belas_kelompok_setengah_tahunan_dengan_47_angka(): void
    {
        $this->assertSame(12 * 47, NormCfit::where('skala', 'skala 2')->count());

        $tabel = $this->cfit->tabelNorma('skala 2');
        $this->assertSame(
            ['8.0', '8.5', '9.0', '9.5', '10.0', '10.5', '11.0', '11.5', '12.0', '12.5', '13.0', '14+'],
            array_map('strval', array_keys($tabel['kelompok'])),
        );
        $this->assertSame('8;6 – 8;11', $tabel['kelompok']['8.5']['rentang']);
        $this->assertSame('13;0 – 13;11', $tabel['kelompok']['13.0']['rentang']);
        $this->assertSame('14;0 ke atas', $tabel['kelompok']['14+']['rentang']);

        foreach ($tabel['kelompok'] as $baris) {
            $this->assertCount(47, $baris['iq']);
        }
    }

    // ---------------------------------------------------------------- pilihan skala (Skala 2 dan Skala 3)

    public function test_kedua_skala_aktif_dengan_jumlah_dan_nama_subtes_masing_masing(): void
    {
        $daftar = $this->cfit->daftarSkala();

        $this->assertSame(['skala 2', 'skala 3'], $daftar->keys()->all());
        $this->assertSame(['skala 2', 'skala 3'], $this->cfit->kodeSkalaAktif());

        $this->assertSame([1 => 12, 2 => 14, 3 => 12, 4 => 8], $this->cfit->batasSubtes('skala 2'));
        $this->assertSame(46, $this->cfit->totalMaks('skala 2'));
        $this->assertSame([1 => 'Series', 2 => 'Classification', 3 => 'Matrices', 4 => 'Conditions (Topology)'], $daftar['skala 2']->namaPerSubtes());

        $this->assertSame([1 => 13, 2 => 14, 3 => 13, 4 => 10], $this->cfit->batasSubtes('skala 3'));
        $this->assertSame(50, $this->cfit->totalMaks('skala 3'));
        $this->assertSame([], $daftar['skala 3']->namaPerSubtes());
    }

    public function test_skala_yang_tidak_aktif_ditolak_dan_iq_otomatisnya_hanya_memberi_alasan(): void
    {
        CfitScale::where('skala', 'skala 2')->update(['aktif' => false]);

        $otomatis = $this->cfit->iqOtomatis(20, self::b(10), 'skala 2');
        $this->assertNull($otomatis['iq']);
        $this->assertStringContainsString('belum punya data norma', $otomatis['alasan']);

        $peserta = $this->peserta('2016-06-01');
        $this->simpan($peserta, ['cfit' => ['skala' => 'skala 2']])->assertSessionHasErrors('cfit.skala');
        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $peserta->id]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CFIT Skala 2 belum punya data');
        $this->cfit->batasSubtes('skala 2');
    }

    public function test_skala_2_memakai_kelompok_setengah_tahun_menurut_bulan(): void
    {
        $this->assertSame(self::b(8), $this->cfit->usiaMinimal('skala 2'));

        $this->assertSame('8.0', $this->cfit->kelompokUsia(self::b(8, 0), 'skala 2'));
        $this->assertSame('8.0', $this->cfit->kelompokUsia(self::b(8, 5), 'skala 2'));
        $this->assertSame('8.5', $this->cfit->kelompokUsia(self::b(8, 6), 'skala 2'), '8;6 masuk kelompok berikutnya');
        $this->assertSame('8.5', $this->cfit->kelompokUsia(self::b(8, 11), 'skala 2'));
        $this->assertSame('12.5', $this->cfit->kelompokUsia(self::b(12, 11), 'skala 2'));
        $this->assertSame('13.0', $this->cfit->kelompokUsia(self::b(13, 11), 'skala 2'), 'usia 13 satu kelompok setahun penuh');
        $this->assertSame('14+', $this->cfit->kelompokUsia(self::b(14), 'skala 2'));
        $this->assertSame('14+', $this->cfit->kelompokUsia(self::b(45, 3), 'skala 2'));

        // Usia 8;5 dan 8;6 dengan total RS sama memakai kolom norma berbeda, sesuai berkas sumber.
        $this->assertSame(self::iqDiBerkas('skala 2', '8.0', 20), $this->cfit->getIQFromNormTable(20, self::b(8, 5), 'skala 2'));
        $this->assertSame(self::iqDiBerkas('skala 2', '8.5', 20), $this->cfit->getIQFromNormTable(20, self::b(8, 6), 'skala 2'));
        $this->assertNotSame(
            $this->cfit->getIQFromNormTable(20, self::b(8, 5), 'skala 2'),
            $this->cfit->getIQFromNormTable(20, self::b(8, 6), 'skala 2'),
        );
    }

    /** Rumus sementara Skala 2: mean 18 pada 8;0 dan 28 pada 14+, sd 6. RS sama dengan mean berarti IQ 100. */
    public function test_iq_norma_sementara_skala_2_mengikuti_rumus_z_score(): void
    {
        $this->assertSame(100, $this->cfit->getIQFromNormTable(18, self::b(8), 'skala 2'));
        $this->assertSame(100, $this->cfit->getIQFromNormTable(28, self::b(20), 'skala 2'));
        // 14+ RS 46: 100 + 15 * (18 / 6) = 145.
        $this->assertSame(145, $this->cfit->getIQFromNormTable(46, self::b(14), 'skala 2'));
    }

    public function test_skala_dipilih_menentukan_batas_subtes_dan_usia_minimal(): void
    {
        // Usia 10 sah pada Skala 2 tetapi tidak pada Skala 3 (mulai 13 tahun).
        $hasil = $this->cfit->hitung(self::b(10, 2), 5, 4, 3, 3, 'skala 2');
        $this->assertSame('10.0', $hasil['kelompokUsia']);
        $this->assertSame(self::iqDiBerkas('skala 2', '10.0', 15), $hasil['skorIQ']);
        $this->assertNull($this->cfit->iqOtomatis(15, self::b(10, 2), 'skala 3')['iq']);

        // Subtes 4 pada Skala 2 maksimal 8 (pada Skala 3 maksimal 10).
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Skor subtes 4 maksimal 8');
        $this->cfit->hitung(self::b(10), 0, 0, 0, 9, 'skala 2');
    }

    public function test_usia_di_bawah_8_tahun_ditolak_pada_skala_2_dengan_pesan_tahun_dan_bulan(): void
    {
        $alasan = $this->cfit->iqOtomatis(20, self::b(7, 11), 'skala 2')['alasan'];
        $this->assertSame('Usia 7 tahun 11 bulan di bawah batas norma CFIT Skala 2 (mulai 8 tahun 0 bulan).', $alasan);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Usia minimal 8 tahun 0 bulan untuk CFIT Skala 2');
        $this->cfit->hitung(self::b(7, 11), 5, 5, 5, 5, 'skala 2');
    }

    public function test_formulir_menyimpan_skala_terpilih_dan_memakai_batas_serta_norma_skala_itu(): void
    {
        $peserta = $this->peserta('2018-06-01'); // 8 tahun 6 bulan pada 3 Des 2026

        // Subtes 4 = 9 melebihi batas Skala 2 (8), padahal sah pada Skala 3.
        $this->simpan($peserta, ['cfit' => ['skala' => 'skala 2', 'subtes_1' => 5, 'subtes_2' => 6, 'subtes_3' => 5, 'subtes_4' => 9]])
            ->assertSessionHasErrors('cfit.subtes_4');

        $this->travel(2)->seconds();
        $this->simpan($peserta, ['cfit' => ['skala' => 'skala 2', 'subtes_1' => 5, 'subtes_2' => 6, 'subtes_3' => 5, 'subtes_4' => 4]])
            ->assertSessionHasNoErrors();

        $cfit = CfitResult::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame('skala 2', $cfit->skala);
        $this->assertSame(8, $cfit->usia_tes);
        $this->assertSame(self::b(8, 6), $cfit->usia_bulan_tes);
        $this->assertSame(self::iqDiBerkas('skala 2', '8.5', 20), $cfit->iq_manual);
        $this->assertSame(CfitResult::IQ_NORMA_PLACEHOLDER, $cfit->iq_sumber);
    }

    public function test_seeder_norma_aman_dijalankan_berulang(): void
    {
        $this->seed(CfitNormSeeder::class);
        $this->seed(CfitNormSeeder::class);

        $this->assertSame(12 * 47 + 6 * 51, NormCfit::count());
    }

    public function test_seeder_membuang_kelompok_yang_tidak_ada_lagi_di_berkas(): void
    {
        NormCfit::create(['skala' => 'skala 3', 'usia_min' => 12, 'usia_max' => 12, 'usia_bulan_min' => 144, 'usia_bulan_max' => 155, 'kelompok' => 'lama', 'total_rs' => 0, 'iq' => 50, 'sumber' => 'placeholder']);

        $this->seed(CfitNormSeeder::class);

        $this->assertSame(0, NormCfit::where('kelompok', 'lama')->count());
        $this->assertSame(6 * 51, NormCfit::where('skala', 'skala 3')->count());
    }

    /** Rumus pengguna: IQ = round(100 + 15 * ((RS - mean) / 6.5)), mean 21/22/23/24/25. */
    public function test_iq_norma_sementara_mengikuti_rumus_z_score_dengan_mean_naik_per_usia(): void
    {
        foreach ([13 => 21, 14 => 22, 15 => 23, 16 => 24, 17 => 25] as $usia => $mean) {
            $this->assertSame(100, $this->cfit->getIQFromNormTable($mean, self::b($usia)), "RS sama dengan rata-rata (usia {$usia}) harus IQ 100");
        }

        // Nilai ujung dihitung manual dari rumus: usia 13 RS 0 -> 51,54 -> 52; usia 17+ RS 50 -> 157,69 -> 158.
        $this->assertSame(52, $this->cfit->getIQFromNormTable(0, self::b(13)));
        $this->assertSame(158, $this->cfit->getIQFromNormTable(50, self::b(17)));
        // Satu simpangan baku di atas rata-rata usia 15 (23 + 6,5 = 29,5): RS 30 -> 100 + 15 * (7/6,5) = 116,15 -> 116.
        $this->assertSame(116, $this->cfit->getIQFromNormTable(30, self::b(15)));
    }

    public function test_semua_usia_17_ke_atas_memakai_kolom_dewasa(): void
    {
        foreach ([17, 18, 25, 40, 70] as $usia) {
            $this->assertSame($this->cfit->getIQFromNormTable(33, self::b(17)), $this->cfit->getIQFromNormTable(33, self::b($usia, 7)));
        }

        $this->assertSame('17+', $this->cfit->kelompokUsia(self::b(17)));
        $this->assertSame('17+', $this->cfit->kelompokUsia(self::b(45)));
        $this->assertSame('13.0', $this->cfit->kelompokUsia(self::b(13)));
        $this->assertSame('16', $this->cfit->kelompokUsia(self::b(16, 11)));
    }

    public function test_angka_norma_bisa_diganti_lewat_tabel_dan_mudah_dibaca_ulang(): void
    {
        NormCfit::where(['skala' => 'skala 3', 'kelompok' => '15', 'total_rs' => 30])->update(['iq' => 121, 'sumber' => 'resmi']);

        $this->assertSame(121, $this->cfit->getIQFromNormTable(30, self::b(15, 4)));
        $this->assertSame('campuran', $this->cfit->tabelNorma()['sumber']);
    }

    // ---------------------------------------------------------------- validasi

    public function test_hitung_mengembalikan_objek_hasil_terstruktur(): void
    {
        $hasil = $this->cfit->hitung(usiaBulan: self::b(15), rsSubtes1: 7, rsSubtes2: 8, rsSubtes3: 5, rsSubtes4: 3);

        $this->assertSame(['rsSubtes1' => 7, 'rsSubtes2' => 8, 'rsSubtes3' => 5, 'rsSubtes4' => 3], $hasil['rincianSubtes']);
        $this->assertSame(23, $hasil['totalRS']);
        $this->assertSame('15', $hasil['kelompokUsia']);
        $this->assertSame(100, $hasil['skorIQ']);
        $this->assertSame('Average (Rata-Rata)', $hasil['kategoriIQ']);
        $this->assertSame('placeholder', $hasil['sumberNorma']);
        $this->assertNull($hasil['peringatan']);
    }

    public function test_skor_total_maksimal_adalah_50(): void
    {
        $hasil = $this->cfit->hitung(self::b(14), 13, 14, 13, 10);

        $this->assertSame(50, $hasil['totalRS']);
        $this->assertSame(165, $hasil['skorIQ']);
        $this->assertSame('Very Superior (Sangat Cerdas)', $hasil['kategoriIQ']);
    }

    #[DataProvider('skorTidakValid')]
    public function test_skor_negatif_atau_melebihi_jumlah_soal_ditolak(int $s1, int $s2, int $s3, int $s4, string $pesan): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($pesan);

        $this->cfit->hitung(self::b(15), $s1, $s2, $s3, $s4);
    }

    /** @return array<string, array<int, int|string>> */
    public static function skorTidakValid(): array
    {
        return [
            'subtes 1 melebihi 13' => [14, 0, 0, 0, 'Skor subtes 1 maksimal 13'],
            'subtes 2 melebihi 14' => [0, 15, 0, 0, 'Skor subtes 2 maksimal 14'],
            'subtes 3 melebihi 13' => [0, 0, 14, 0, 'Skor subtes 3 maksimal 13'],
            'subtes 4 melebihi 10' => [0, 0, 0, 11, 'Skor subtes 4 maksimal 10'],
            'subtes 1 negatif' => [-1, 0, 0, 0, 'Skor subtes 1 tidak boleh negatif'],
            'subtes 4 negatif' => [0, 0, 0, -3, 'Skor subtes 4 tidak boleh negatif'],
        ];
    }

    public function test_usia_di_bawah_13_ditolak_oleh_hitung_skala_3_tetapi_iq_otomatis_hanya_memberi_alasan(): void
    {
        $this->assertNull($this->cfit->iqOtomatis(20, self::b(12, 11))['iq']);
        $this->assertStringContainsString('di bawah batas', $this->cfit->iqOtomatis(20, self::b(12, 11))['alasan']);
        $this->assertStringContainsString('Tanggal lahir', $this->cfit->iqOtomatis(20, null)['alasan']);

        $this->expectException(InvalidArgumentException::class);
        $this->cfit->hitung(self::b(12, 11), 5, 5, 5, 5);
    }

    // ---------------------------------------------------------------- klasifikasi

    #[DataProvider('batasKlasifikasi')]
    public function test_klasifikasi_iq_mengikuti_batas_yang_ditetapkan(int $iq, string $kategori): void
    {
        $this->assertSame($kategori, $this->cfit->klasifikasi($iq));
    }

    /** @return array<string, array<int, int|string>> */
    public static function batasKlasifikasi(): array
    {
        return [
            '170' => [170, 'Genius (Jenius)'],
            '200' => [200, 'Genius (Jenius)'],
            '169' => [169, 'Very Superior (Sangat Cerdas)'],
            '140' => [140, 'Very Superior (Sangat Cerdas)'],
            '139' => [139, 'Superior (Cerdas)'],
            '120' => [120, 'Superior (Cerdas)'],
            '119' => [119, 'High Average (Di Atas Rata-Rata)'],
            '110' => [110, 'High Average (Di Atas Rata-Rata)'],
            '109' => [109, 'Average (Rata-Rata)'],
            '90' => [90, 'Average (Rata-Rata)'],
            '89' => [89, 'Low Average (Di Bawah Rata-Rata)'],
            '80' => [80, 'Low Average (Di Bawah Rata-Rata)'],
            '79' => [79, 'Borderline'],
            '70' => [70, 'Borderline'],
            '69' => [69, 'Intellectual Disability / Mentally Defective'],
            '0' => [0, 'Intellectual Disability / Mentally Defective'],
        ];
    }

    // ---------------------------------------------------------------- usia dari tanggal lahir

    public function test_usia_dihitung_penuh_pada_tanggal_tes(): void
    {
        $tes = CarbonImmutable::parse('2026-12-03');

        $this->assertSame(15, $this->cfit->usiaPadaTanggalTes(CarbonImmutable::parse('2011-12-03'), $tes));
        $this->assertSame(14, $this->cfit->usiaPadaTanggalTes(CarbonImmutable::parse('2011-12-04'), $tes), 'sehari sebelum ulang tahun masih 14');
        $this->assertSame(15, $this->cfit->usiaPadaTanggalTes(CarbonImmutable::parse('2011-01-31'), $tes));
        $this->assertNull($this->cfit->usiaPadaTanggalTes(null, $tes));
        $this->assertNull($this->cfit->usiaPadaTanggalTes(CarbonImmutable::parse('2027-01-01'), $tes));
    }

    public function test_usia_dalam_bulan_penuh_pada_tanggal_tes(): void
    {
        $tes = CarbonImmutable::parse('2026-12-03');

        $this->assertSame(self::b(15), $this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2011-12-03'), $tes));
        $this->assertSame(self::b(14, 11), $this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2011-12-04'), $tes), 'sehari sebelum genap sebulan');
        $this->assertSame(self::b(8, 6), $this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2018-06-03'), $tes));
        $this->assertSame(self::b(8, 5), $this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2018-06-04'), $tes));
        // Lahir tanggal 31, tes di akhir Februari: hari terakhir bulan dihitung genap sebulan.
        $this->assertSame(self::b(16, 1), $this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2010-01-31'), CarbonImmutable::parse('2026-02-28')));
        $this->assertSame(0, $this->cfit->usiaBulanPadaTanggalTes($tes, $tes));
        $this->assertNull($this->cfit->usiaBulanPadaTanggalTes(null, $tes));
        $this->assertNull($this->cfit->usiaBulanPadaTanggalTes(CarbonImmutable::parse('2027-01-01'), $tes));

        $this->assertSame('8 tahun 6 bulan', $this->cfit->formatUsia(self::b(8, 6)));
    }

    // ---------------------------------------------------------------- penyimpanan lewat formulir

    private function peserta(?string $tanggalLahir): TestParticipant
    {
        $sekolah = School::create(['nama' => 'SMA Uji']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas->id,
            'nama' => 'Siswa Uji',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => $tanggalLahir,
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
        ]);
    }

    /** @return array<string, mixed> */
    private function dataHasil(TestParticipant $peserta, array $ubahan = []): array
    {
        $kategori = EppsVariable::query()->pluck('kode')->mapWithKeys(fn ($kode) => [$kode => 'Sedang'])->all();

        return array_replace_recursive([
            'versi' => $peserta->fresh()->updated_at->format('Y-m-d H:i:s'),
            'cfit' => ['subtes_1' => 7, 'subtes_2' => 8, 'subtes_3' => 5, 'subtes_4' => 3, 'iq_manual' => null],
            'epps' => ['skor_match' => 11, 'kode_norma' => 1, 'kategori' => $kategori],
            'gaya' => ['visual' => 10, 'auditori' => 10, 'kinestetik' => 10],
            'minat' => ['minat_1' => 'R', 'minat_2' => 'I', 'minat_3' => 'A', 'konsistensi' => 'Tinggi'],
        ], $ubahan);
    }

    private function simpan(TestParticipant $peserta, array $ubahan = [])
    {
        $skorer = User::factory()->create();
        $skorer->assignRole('skorer');

        return $this->actingAs($skorer)->put(route('skoring.update', $peserta), $this->dataHasil($peserta, $ubahan));
    }

    public function test_iq_kosong_dihitung_dari_norma_menurut_usia_saat_tes_dan_ditandai_sementara(): void
    {
        $peserta = $this->peserta('2011-06-01'); // usia 15 pada 3 Des 2026

        $this->simpan($peserta)->assertSessionHasNoErrors();

        $cfit = CfitResult::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame(15, $cfit->usia_tes);
        $this->assertSame(self::b(15, 6), $cfit->usia_bulan_tes);
        $this->assertSame(100, $cfit->iq_manual); // total 23 pada kelompok 15
        $this->assertSame(CfitResult::IQ_NORMA_PLACEHOLDER, $cfit->iq_sumber);

        $this->assertArrayHasKey('iq_norma_sementara', app(PenandaJanggalService::class)->untuk($peserta->fresh(['cfitResult', 'eppsResult', 'learningStyleResult', 'interestResult'])));
    }

    public function test_iq_manual_yang_diisi_selalu_menang_dan_tidak_diberi_penanda_sementara(): void
    {
        $peserta = $this->peserta('2011-06-01');

        $this->simpan($peserta, ['cfit' => ['iq_manual' => 112]])->assertSessionHasNoErrors();

        $cfit = CfitResult::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame(112, $cfit->iq_manual);
        $this->assertSame(CfitResult::IQ_MANUAL, $cfit->iq_sumber);
        $this->assertArrayNotHasKey('iq_norma_sementara', app(PenandaJanggalService::class)->untuk($peserta->fresh(['cfitResult', 'eppsResult', 'learningStyleResult', 'interestResult'])));
    }

    public function test_menyimpan_ulang_dengan_iq_kosong_menghitung_ulang_dari_skor_baru(): void
    {
        $peserta = $this->peserta('2011-06-01');
        $this->simpan($peserta)->assertSessionHasNoErrors();

        $this->travel(2)->seconds();
        $this->simpan($peserta, ['cfit' => ['subtes_1' => 13, 'subtes_2' => 14, 'subtes_3' => 13, 'subtes_4' => 10]])->assertSessionHasNoErrors();

        $this->assertSame(162, CfitResult::where('test_participant_id', $peserta->id)->value('iq_manual')); // RS 50 pada kelompok 15
    }

    public function test_tanpa_tanggal_lahir_dan_tanpa_iq_manual_diminta_mengisi_manual(): void
    {
        $peserta = $this->peserta(null);

        $this->simpan($peserta)->assertSessionHasErrors('cfit.iq_manual');

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $peserta->id]);
    }

    public function test_usia_di_bawah_13_tanpa_iq_manual_ditolak_tetapi_dengan_iq_manual_diterima(): void
    {
        $peserta = $this->peserta('2015-01-01'); // usia 11

        $this->simpan($peserta)->assertSessionHasErrors('cfit.iq_manual');

        $this->simpan($peserta, ['cfit' => ['iq_manual' => 95]])->assertSessionHasNoErrors();
        $this->assertSame(CfitResult::IQ_MANUAL, CfitResult::where('test_participant_id', $peserta->id)->value('iq_sumber'));
    }

    #[DataProvider('skorFormulirTidakValid')]
    public function test_formulir_menolak_skor_melebihi_soal_atau_negatif(string $kolom, int $nilai): void
    {
        $peserta = $this->peserta('2011-06-01');

        $this->simpan($peserta, ['cfit' => [$kolom => $nilai]])->assertSessionHasErrors("cfit.$kolom");

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $peserta->id]);
    }

    /** @return array<string, array<int, int|string>> */
    public static function skorFormulirTidakValid(): array
    {
        return [
            'subtes 1 = 14' => ['subtes_1', 14],
            'subtes 2 = 15' => ['subtes_2', 15],
            'subtes 3 = 14' => ['subtes_3', 14],
            'subtes 4 = 11' => ['subtes_4', 11],
            'subtes 2 negatif' => ['subtes_2', -1],
        ];
    }

    public function test_formulir_entri_menampilkan_pilihan_skala_batas_subtes_dan_data_usia(): void
    {
        $peserta = $this->peserta('2011-06-01');
        $skorer = User::factory()->create();
        $skorer->assignRole('skorer');

        $this->actingAs($skorer)->get(route('skoring.edit', $peserta))
            ->assertOk()
            ->assertSee('Skala CFIT')
            ->assertSee('CFIT Skala 3')
            ->assertSee('CFIT Skala 2')
            ->assertDontSee('(data belum tersedia)', false)
            ->assertSee('(0–10)', false)                       // batas subtes 4 pada Skala 3
            ->assertSee('usiaBulan: 186,', false)              // 15 tahun 6 bulan, dipakai pratinjau di browser
            ->assertSee('usiaTeks: "15 tahun 6 bulan"', false)
            ->assertSee('Hasil skoring CFIT');
    }
}

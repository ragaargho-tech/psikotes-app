<?php

namespace Tests\Feature;

use App\Models\AspectScore;
use App\Models\AuditLog;
use App\Models\CfitResult;
use App\Models\ClassRoom;
use App\Models\InterestResult;
use App\Models\LabSetting;
use App\Models\LearningStyleResult;
use App\Models\Psychologist;
use App\Models\Report;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Laporan\DataLaporanService;
use App\Services\Laporan\KonversiPdfGagal;
use App\Services\Laporan\KonverterPdf;
use App\Services\Laporan\LibreOfficeKonverter;
use App\Services\Psikotes\AspekPsikogramService;
use App\Services\Psikotes\EppsCalculator;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;
use ZipArchive;

/** Cetak laporan psikogram (Prompt I): hanya final, isi template, berkas sementara, log kegagalan, data penutup. */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private const NAMA = 'Siswa Laporan Uji';

    /** Isi word/document.xml dari .docx terakhir yang dikirim ke konverter palsu. */
    private ?string $docxTerakhir = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class]);
        config(['akses.admin_akses_penuh' => false]);
        Storage::fake('local');

        // LibreOffice tidak dipanggil dalam uji ini: konverter palsu mencatat .docx dan menulis PDF tiruan.
        $this->app->instance(KonverterPdf::class, new class($this) implements KonverterPdf
        {
            public function __construct(private LaporanTest $uji) {}

            public function ubahKePdf(string $berkasDocx, string $folderKeluar): string
            {
                $this->uji->catatKonversi($berkasDocx, $folderKeluar);
                $pdf = $folderKeluar.DIRECTORY_SEPARATOR.pathinfo($berkasDocx, PATHINFO_FILENAME).'.pdf';
                file_put_contents($pdf, "%PDF-1.4\n% tiruan\n");

                return $pdf;
            }
        });
    }

    public function catatKonversi(string $docx, string $folderKeluar): void
    {
        $zip = new ZipArchive;
        $zip->open($docx);
        $this->docxTerakhir = $zip->getFromName('word/document.xml');
        $zip->close();
    }

    private function pengguna(string $peran): User
    {
        $user = User::factory()->create();
        $user->assignRole($peran);

        return $user;
    }

    /**
     * Peserta lengkap: IQ 101 (Rata-rata, kolom ke-4), gaya belajar Visual, minat S-I-E, dan tujuh aspek
     * dengan tingkat akhir yang berbeda-beda.
     *
     * @param  array<string, string>  $tingkat  nama aspek => SR/R/C/T/ST
     */
    private function peserta(string $status = TestParticipant::STATUS_FINAL, array $tingkat = []): TestParticipant
    {
        $sekolah = School::firstOrCreate(['nama' => 'SMA Uji']);
        $kelas = ClassRoom::firstOrCreate(['school_id' => $sekolah->id, 'nama' => 'X-A']);
        $psikolog = Psychologist::firstOrCreate(['sipp' => 'SIPP-UJI-1'], ['nama' => 'Psikolog Uji, M.Psi., Psikolog']);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2024-07-23', 'tujuan' => 'Psikotes SMK', 'psychologist_id' => $psikolog->id]);
        $siswa = Student::create([
            'school_id' => $sekolah->id, 'class_id' => $kelas->id, 'nama' => self::NAMA,
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '2009-05-22',
        ]);

        $peserta = TestParticipant::create(['test_session_id' => $sesi->id, 'student_id' => $siswa->id, 'no_urut' => 7, 'status' => $status]);

        CfitResult::create(['test_participant_id' => $peserta->id, 'skala' => 'skala 3', 'subtes_1' => 9, 'subtes_2' => 8, 'subtes_3' => 7, 'subtes_4' => 6, 'iq_manual' => 101, 'iq_sumber' => CfitResult::IQ_MANUAL]);
        LearningStyleResult::create(['test_participant_id' => $peserta->id, 'visual' => 14, 'auditori' => 9, 'kinestetik' => 7]);
        InterestResult::create([
            'test_participant_id' => $peserta->id, 'minat_1' => 'S', 'minat_2' => 'I', 'minat_3' => 'E', 'konsistensi' => 'Tinggi',
            'gambaran_profil' => 'Profil minat sosial & investigatif.', 'contoh_profesi' => 'Guru, Konselor',
        ]);

        $tingkat += [
            'Komitmen terhadap tugas' => 'C', 'Motivasi' => 'T', 'Teamwork' => 'R', 'Perhatian terhadap detail' => 'C',
            'Kestabilan emosi' => 'SR', 'Penyesuaian diri' => 'ST', 'Kepercayaan diri' => 'C',
        ];
        $nilai = ['SR' => 1, 'R' => 2, 'C' => 3, 'T' => 4, 'ST' => 5];
        foreach ($tingkat as $kode => $label) {
            AspectScore::create([
                'test_participant_id' => $peserta->id, 'kelompok' => AspekPsikogramService::KELOMPOK, 'kode' => $kode,
                'nilai_rumus' => $nilai[$label], 'label_rumus' => $label, 'nilai_akhir' => $nilai[$label], 'label_akhir' => $label,
            ]);
        }

        Report::create([
            'test_participant_id' => $peserta->id,
            'psychologist_id' => $psikolog->id,
            'kepala_lab_nama' => 'Kepala Lab Uji, M.Si',
            'kepala_lab_nip' => '1234',
            'kota' => 'Malang',
            'kesimpulan' => 'Kesimpulan uji untuk '.self::NAMA.'.',
            'approved_by' => $status === TestParticipant::STATUS_FINAL ? $this->pengguna('asesor')->id : null,
            'approved_at' => $status === TestParticipant::STATUS_FINAL ? '2024-07-30 10:00:00' : null,
        ]);

        return $peserta->fresh();
    }

    // ---------------------------------------------------------------- hanya final

    public function test_hanya_laporan_final_yang_bisa_dicetak(): void
    {
        foreach ([TestParticipant::STATUS_DRAF, TestParticipant::STATUS_SIAP_DITELAAH, TestParticipant::STATUS_DITELAAH] as $status) {
            $peserta = $this->peserta($status);

            $this->actingAs($this->pengguna('asesor'))->get(route('laporan.cetak', $peserta))->assertForbidden();
            $this->actingAs($this->pengguna('kepala_lab'))->get(route('laporan.cetak', $peserta))->assertForbidden();
        }

        $this->assertNull($this->docxTerakhir);
        $this->assertSame([], Storage::disk('local')->allFiles('laporan/pdf'));
    }

    public function test_admin_dengan_akses_penuh_pengembangan_tetap_tidak_bisa_mencetak_data_belum_final(): void
    {
        config(['akses.admin_akses_penuh' => true]);
        $peserta = $this->peserta(TestParticipant::STATUS_DITELAAH);

        $this->actingAs($this->pengguna('admin'))
            ->from(route('laporan.index'))
            ->get(route('laporan.cetak', $peserta))
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHasErrors(['cetak' => 'Hanya laporan berstatus Final yang bisa dicetak.']);

        $this->assertNull($this->docxTerakhir);
    }

    public function test_peran_yang_boleh_mencetak_dan_yang_tidak(): void
    {
        $peserta = $this->peserta();

        foreach (['kepala_lab', 'asesor', 'admin'] as $peran) {
            $respons = $this->actingAs($this->pengguna($peran))->get(route('laporan.cetak', $peserta));
            $respons->assertOk();
            $this->assertSame('application/pdf', $respons->headers->get('Content-Type'));
            $this->assertStringContainsString('Laporan-Psikotes-siswa-laporan-uji.pdf', $respons->headers->get('Content-Disposition'));
        }

        foreach (['operator', 'skorer'] as $peran) {
            $this->actingAs($this->pengguna($peran))->get(route('laporan.cetak', $peserta))->assertForbidden();
            $this->actingAs($this->pengguna($peran))->get(route('laporan.index'))->assertForbidden();
        }
    }

    // ---------------------------------------------------------------- isi template

    public function test_template_terisi_tanpa_penanda_tersisa_dan_berkas_sementara_dihapus(): void
    {
        $peserta = $this->peserta();

        $this->actingAs($this->pengguna('asesor'))->get(route('laporan.cetak', $peserta))->assertOk();

        $xml = $this->docxTerakhir;
        $this->assertNotNull($xml);
        $this->assertStringNotContainsString('${', $xml);

        foreach ([self::NAMA, 'Perempuan', '22 Mei 2009', '15 Tahun 2 Bulan', 'Psikotes SMK', '23 Juli 2024', 'IQ =101',
            'Visual', 'Social', 'Investigative', 'Enterprising', 'Profil minat sosial &amp; investigatif.', 'Guru, Konselor',
            'Kesimpulan uji untuk', 'Psikolog Uji, M.Psi., Psikolog', 'SIPP SIPP-UJI-1', 'Malang, 30 Juli 2024',
            'Kepala Lab Uji, M.Si', 'NIP. 1234'] as $teks) {
            $this->assertStringContainsString($teks, $xml, "Teks \"{$teks}\" tidak ada di laporan.");
        }

        // Lima butir karakteristik gaya belajar Visual dari Kamus.
        $this->assertSame(5, substr_count($xml, 'Ananda cenderung') + substr_count($xml, 'Ananda akan lebih') + substr_count($xml, 'Ananda lebih mudah memahami'));

        // Satu tanda X kecerdasan + tujuh tanda X aspek.
        $this->assertSame(8, preg_match_all('#<w:t[^>]*>X</w:t>#', $xml));

        // Berkas sementara dihapus; PDF tersimpan di disk privat.
        $this->assertSame([], Storage::disk('local')->allFiles('laporan/sementara'));
        $this->assertTrue(Storage::disk('local')->exists("laporan/pdf/laporan-{$peserta->id}.pdf"));
        $this->assertSame(1, AuditLog::where('aksi', 'cetak_laporan')->count());
    }

    public function test_tanda_x_mengikuti_kategori_iq_kamus_dan_nilai_akhir_aspek(): void
    {
        $peserta = $this->peserta();
        $nilai = app(DataLaporanService::class)->untuk($peserta)['nilai'];

        // IQ 101 = "Rata - rata" (kolom ke-4 dari 7).
        $this->assertSame(['', '', '', 'X', '', '', ''], array_map(fn ($i) => $nilai["iq_x{$i}"], range(1, 7)));

        $harapan = ['C', 'T', 'R', 'C', 'SR', 'ST', 'C'];
        foreach (array_keys(EppsCalculator::ASPEK) as $baris => $kode) {
            $kolom = array_search('X', array_map(fn ($k) => $nilai['aspek'.($baris + 1).'_'.$k], range(1, 5)), true);
            $this->assertSame($harapan[$baris], ['SR', 'R', 'C', 'T', 'ST'][$kolom], "Aspek {$kode}");
        }
    }

    public function test_revisi_asesor_yang_dipakai_laporan(): void
    {
        $peserta = $this->peserta();
        AspectScore::where('test_participant_id', $peserta->id)->where('kode', 'Teamwork')
            ->update(['nilai_revisi' => 5, 'label_revisi' => 'ST', 'nilai_akhir' => 5, 'label_akhir' => 'ST']);

        $nilai = app(DataLaporanService::class)->untuk($peserta->fresh())['nilai'];

        $this->assertSame(['', '', '', '', 'X'], array_map(fn ($k) => $nilai["aspek3_{$k}"], range(1, 5)));
    }

    // ---------------------------------------------------------------- kegagalan konversi

    public function test_konversi_gagal_dicatat_tanpa_data_pribadi_dan_pesan_jelas(): void
    {
        $this->app->instance(KonverterPdf::class, new class implements KonverterPdf
        {
            public function ubahKePdf(string $berkasDocx, string $folderKeluar): string
            {
                throw new KonversiPdfGagal('LibreOffice tidak menghasilkan PDF.', ['kode_keluar' => 1]);
            }
        });

        Log::spy();
        $peserta = $this->peserta();

        $this->actingAs($this->pengguna('asesor'))
            ->from(route('laporan.index'))
            ->get(route('laporan.cetak', $peserta))
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHasErrors('cetak');

        $this->assertStringContainsString('PDF laporan gagal dibuat', session('errors')->first('cetak'));

        Log::shouldHaveReceived('error')->once()->withArgs(function (string $pesan, array $konteks) use ($peserta) {
            $teks = $pesan.json_encode($konteks);

            return $konteks['peserta_id'] === $peserta->id && ! str_contains($teks, self::NAMA) && ! str_contains($teks, 'Malang');
        });

        $this->assertSame([], Storage::disk('local')->allFiles('laporan/sementara'));
        $this->assertSame(0, AuditLog::where('aksi', 'cetak_laporan')->count());
    }

    // ---------------------------------------------------------------- data penutup dan halaman

    public function test_laporan_memakai_pengaturan_lab_bila_salinan_belum_ada(): void
    {
        $peserta = $this->peserta();
        Report::where('test_participant_id', $peserta->id)->update(['kepala_lab_nama' => null, 'kepala_lab_nip' => null, 'kota' => null]);
        LabSetting::create(['kepala_lab_nama' => 'Kepala Dari Pengaturan', 'kepala_lab_nip' => '999', 'kota' => 'Batu']);

        $nilai = app(DataLaporanService::class)->untuk($peserta->fresh())['nilai'];

        $this->assertSame('Kepala Dari Pengaturan', $nilai['kepala_lab_nama']);
        $this->assertSame('NIP. 999', $nilai['kepala_lab_nip']);
        $this->assertSame('Batu, 30 Juli 2024', $nilai['kota_tanggal']);
    }

    public function test_halaman_laporan_menampilkan_peserta_final_saja_beserta_catatan(): void
    {
        $final = $this->peserta();
        Student::whereKey($this->peserta(TestParticipant::STATUS_DITELAAH)->student_id)->update(['nama' => 'Siswa Belum Final']);

        $this->actingAs($this->pengguna('kepala_lab'))
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertSee(self::NAMA)
            ->assertDontSee('Siswa Belum Final')
            ->assertSee(route('laporan.cetak', $final))
            ->assertSee('Nama kepala lab dan kota belum diisi');
    }

    public function test_template_bertanda_tidak_menyisakan_isi_contoh_dari_template_asli(): void
    {
        $zip = new ZipArchive;
        $zip->open(config('reports.template'));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        // Teks per paragraf (run yang terpecah digabung) agar sisa seperti "IQ =10" + "1" ikut tertangkap.
        $teks = strip_tags(str_replace('</w:p>', "\n", $xml));

        foreach (['Siti Rahayu', 'IQ =101', '22 Mei 2009', 'Psikotes SMK', '23 Juli 2024', 'Ananda XXX', '20XX', 'Malang',
            'Nama Psikolog Dummy', 'Nama Kepala Lab Dummy', '0000000-0000-0000', 'Guru, Terapis', 'flashcard', 'Lebih menyukai peran'] as $contoh) {
            $this->assertStringNotContainsString($contoh, $teks, "Isi contoh \"{$contoh}\" masih ada di template bertanda.");
        }

        $this->assertStringNotContainsString('w:highlight', $xml);
        $this->assertSame(1, substr_count($teks, 'IQ =${iq}'));
    }

    public function test_template_bertanda_tetap_a4_dengan_margin_setengah_inci_seperti_template_asli(): void
    {
        $pengaturanHalaman = function (string $docx): array {
            $zip = new ZipArchive;
            $zip->open($docx);
            preg_match_all('#<w:pgSz [^>]*/>|<w:pgMar [^>]*/>|<w:type w:val="[^"]+"/>#', $zip->getFromName('word/document.xml'), $m);
            $zip->close();

            return $m[0];
        };

        $asli = $pengaturanHalaman(base_path('docs/reference/Template_Laporan_Psikotes_DUMMY.docx'));
        $bertanda = $pengaturanHalaman(config('reports.template'));

        $this->assertSame($asli, $bertanda);
        $this->assertCount(2, array_filter($bertanda, fn ($tag) => str_contains($tag, 'w:w="11910" w:h="16840"')), 'A4 di kedua seksi');
        $this->assertCount(2, array_filter($bertanda, fn ($tag) => str_contains($tag, 'w:top="720" w:right="720" w:bottom="720" w:left="720"')), 'margin 0,5 inci');
    }

    /**
     * Uji dengan LibreOffice sungguhan (lambat, sekitar 20 detik). Tidak ikut `php artisan test` biasa;
     * jalankan dengan: php artisan test --group=libreoffice
     */
    #[Group('libreoffice')]
    public function test_pdf_siswa_dummy_sama_dengan_template_asli_a4_dan_jumlah_halaman(): void
    {
        $program = (string) config('reports.libreoffice_path');
        if ((str_contains($program, '/') || str_contains($program, '\\')) && ! is_file($program)) {
            $this->markTestSkipped('LibreOffice tidak ditemukan di LIBREOFFICE_PATH.');
        }

        $folder = storage_path('framework/testing/libreoffice-'.uniqid());
        @mkdir($folder, 0777, true);
        $konverter = new LibreOfficeKonverter($program, (int) config('reports.timeout'), $folder.'/profil');
        $this->app->instance(KonverterPdf::class, $konverter);

        try {
            copy(base_path('docs/reference/Template_Laporan_Psikotes_DUMMY.docx'), $folder.'/asli.docx');
            $pdfAsli = file_get_contents($konverter->ubahKePdf($folder.'/asli.docx', $folder));

            // Isi sepanjang contoh di template.
            $peserta = $this->peserta();
            InterestResult::where('test_participant_id', $peserta->id)->update([
                'gambaran_profil' => 'Ananda dengan profil minat ini menyukai aktivitas yang melibatkan berelasi, berkomunikasi dan mengajar orang. Mereka dilambangkan dengan keterampilan sosial dan kebutuhan untuk interaksi sosial. Pekerjaannya sering melibatkan membantu atau memberikan layanan kepada orang lain.',
                'contoh_profesi' => 'Guru, Terapis, Tour Guide, Perawat, Hakim, Konselor, Psikolog, Sejarawan, Pekerja Sosial, dan pekerjaan lain yang sejenis.',
            ]);
            Report::where('test_participant_id', $peserta->id)->update(['kesimpulan' => str_repeat('Kalimat kesimpulan asesor untuk uji panjang laporan. ', 15)]);

            $this->actingAs($this->pengguna('asesor'))->get(route('laporan.cetak', $peserta))->assertOk();
            $pdf = Storage::disk('local')->get("laporan/pdf/laporan-{$peserta->id}.pdf");

            $halaman = fn (string $isi) => preg_match_all('#/Type\s*/Page(?![s\w])#', $isi);
            $ukuran = function (string $isi) {
                preg_match_all('#/MediaBox\s*\[([^\]]+)\]#', $isi, $m);

                return array_values(array_unique(array_map(fn ($kotak) => implode(' ', array_map(fn ($n) => round((float) $n), preg_split('/\s+/', trim($kotak)))), $m[1])));
            };

            $this->assertSame($halaman($pdfAsli), $halaman($pdf), 'Jumlah halaman sama dengan template asli');
            $this->assertSame(['0 0 595 842'], $ukuran($pdf), 'A4 (595 x 842 pt)');
            $this->assertSame($ukuran($pdfAsli), $ukuran($pdf));
        } finally {
            File::deleteDirectory($folder);
        }
    }

    // ---------------------------------------------------------------- kesimpulan dan persetujuan

    private function versi(TestParticipant $peserta): string
    {
        return $peserta->fresh()->updated_at->format('Y-m-d H:i:s');
    }

    public function test_kesimpulan_hanya_diisi_asesor_sebelum_final_dan_log_tanpa_isi(): void
    {
        $peserta = $this->peserta(TestParticipant::STATUS_DITELAAH);
        Report::where('test_participant_id', $peserta->id)->update(['kesimpulan' => null]);
        $isi = 'Ananda '.self::NAMA.' memiliki kemampuan belajar yang baik dan perlu dukungan.';

        foreach (['operator', 'skorer', 'kepala_lab'] as $peran) {
            $this->actingAs($this->pengguna($peran))
                ->post(route('telaah.kesimpulan', $peserta), ['versi' => $this->versi($peserta), 'kesimpulan' => $isi])
                ->assertForbidden();
        }

        $asesor = $this->pengguna('asesor');
        $this->actingAs($asesor)
            ->post(route('telaah.kesimpulan', $peserta), ['versi' => $this->versi($peserta), 'kesimpulan' => str_repeat('a', config('reports.kesimpulan_maks') + 1)])
            ->assertSessionHasErrors('kesimpulan');

        $this->actingAs($asesor)
            ->post(route('telaah.kesimpulan', $peserta), ['versi' => $this->versi($peserta), 'kesimpulan' => $isi])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'kesimpulan-tersimpan');

        $this->assertSame($isi, Report::where('test_participant_id', $peserta->id)->value('kesimpulan'));

        $log = AuditLog::where('aksi', 'simpan_kesimpulan')->firstOrFail();
        $this->assertStringNotContainsString(self::NAMA, json_encode([$log->data_lama, $log->data_baru]));

        // Setelah final, kesimpulan terkunci.
        $final = $this->peserta();
        $this->actingAs($asesor)
            ->post(route('telaah.kesimpulan', $final), ['versi' => $this->versi($final), 'kesimpulan' => $isi])
            ->assertForbidden();
    }

    public function test_setujui_menyalin_data_penutup_dari_pengaturan_lab(): void
    {
        $peserta = $this->peserta(TestParticipant::STATUS_DITELAAH);
        Report::where('test_participant_id', $peserta->id)->update(['kepala_lab_nama' => null, 'kepala_lab_nip' => null, 'kota' => null]);
        $lab = LabSetting::create(['kepala_lab_nama' => 'Kepala Saat Disetujui', 'kepala_lab_nip' => '555', 'kota' => 'Malang']);

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])
            ->assertSessionHasNoErrors();

        $lab->update(['kepala_lab_nama' => 'Kepala Pengganti', 'kota' => 'Batu']);

        $laporan = Report::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame(['Kepala Saat Disetujui', '555', 'Malang'], [$laporan->kepala_lab_nama, $laporan->kepala_lab_nip, $laporan->kota]);

        $nilai = app(DataLaporanService::class)->untuk($peserta->fresh())['nilai'];
        $this->assertSame('Kepala Saat Disetujui', $nilai['kepala_lab_nama']);
        $this->assertStringStartsWith('Malang, ', $nilai['kota_tanggal']);
    }

    public function test_layar_telaah_menampilkan_form_kesimpulan_dan_tombol_cetak_saat_final(): void
    {
        $asesor = $this->pengguna('asesor');

        $ditelaah = $this->peserta(TestParticipant::STATUS_DITELAAH);
        Report::where('test_participant_id', $ditelaah->id)->update(['kesimpulan' => null]);
        $this->actingAs($asesor)->get(route('telaah.show', $ditelaah))
            ->assertOk()
            ->assertSee('data-area="TLD-8"', false)
            ->assertSee(route('telaah.kesimpulan', $ditelaah))
            ->assertSee('Berdasarkan hasil pemeriksaan psikologi saat ini menunjukkan bahwa Ananda '.self::NAMA.' memiliki skor IQ sebesar 101')
            ->assertDontSee(route('laporan.cetak', $ditelaah));

        $final = $this->peserta();
        $this->actingAs($asesor)->get(route('telaah.show', $final))
            ->assertOk()
            ->assertSee(route('laporan.cetak', $final))
            ->assertDontSee(route('telaah.kesimpulan', $final));
    }

    // ---------------------------------------------------------------- pengaturan lab

    public function test_pengaturan_lab_hanya_untuk_admin_dan_kepala_lab(): void
    {
        $data = ['kepala_lab_nama' => 'Kepala Baru, M.Si', 'kepala_lab_nip' => '111', 'kota' => 'Malang', 'tujuan_tes_bawaan' => 'Psikotes SMA'];

        foreach (['operator', 'skorer', 'asesor'] as $peran) {
            $this->actingAs($this->pengguna($peran))->get(route('pengaturan.lab'))->assertForbidden();
            $this->actingAs($this->pengguna($peran))->patch(route('pengaturan.lab.update'), $data)->assertForbidden();
        }

        $this->actingAs($this->pengguna('kepala_lab'))
            ->patch(route('pengaturan.lab.update'), ['kepala_lab_nama' => '', 'kota' => ''])
            ->assertSessionHasErrors(['kepala_lab_nama', 'kota']);

        $this->actingAs($this->pengguna('kepala_lab'))->get(route('pengaturan.lab'))->assertOk();
        $this->actingAs($this->pengguna('admin'))
            ->patch(route('pengaturan.lab.update'), $data)
            ->assertRedirect(route('pengaturan.lab'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, LabSetting::count());
        $this->assertSame('Kepala Baru, M.Si', LabSetting::aktif()->kepala_lab_nama);
    }
}

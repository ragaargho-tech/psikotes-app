<?php

namespace Tests\Feature;

use App\Models\AspectScore;
use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\EppsVariable;
use App\Models\Report;
use App\Models\Revision;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Psikotes\AspekPsikogramService;
use App\Services\Psikotes\SebaranKelasService;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Telaah dan revisi asesor (Prompt H): alur status, revisi, penanda, serta skenario 6 sampai 9. */
class TelaahTest extends TestCase
{
    use RefreshDatabase;

    private School $sekolah;

    private ClassRoom $kelas;

    private TestSession $sesi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class, CfitNormSeeder::class]);

        // Aturan proyek yang diuji: hanya asesor yang boleh merevisi dan menyetujui. Saklar dev dimatikan.
        config(['akses.admin_akses_penuh' => false]);

        $this->sekolah = School::create(['nama' => 'SMA Uji']);
        $this->kelas = ClassRoom::create(['school_id' => $this->sekolah->id, 'nama' => 'X-A']);
        $this->sesi = TestSession::create(['school_id' => $this->sekolah->id, 'tanggal' => now()->toDateString()]);
    }

    private function pengguna(string $peran): User
    {
        $user = User::factory()->create();
        $user->assignRole($peran);

        return $user;
    }

    private function buatPeserta(string $nama = 'Siswa Uji', ?ClassRoom $kelas = null): TestParticipant
    {
        $siswa = Student::create([
            'school_id' => $this->sekolah->id,
            'class_id' => ($kelas ?? $this->kelas)->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
        ]);

        return TestParticipant::create([
            'test_session_id' => $this->sesi->id,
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
            'cfit' => ['subtes_1' => 10, 'subtes_2' => 12, 'subtes_3' => 8, 'subtes_4' => 9, 'iq_manual' => 100],
            'epps' => ['skor_match' => 11, 'kode_norma' => 1, 'kategori' => $kategori],
            'gaya' => ['visual' => 10, 'auditori' => 10, 'kinestetik' => 10],
            'minat' => ['minat_1' => 'R', 'minat_2' => 'I', 'minat_3' => 'A', 'konsistensi' => 'Tinggi'],
        ], $ubahan);
    }

    private function isiHasil(TestParticipant $peserta, array $ubahan = []): void
    {
        $this->actingAs($this->pengguna('skorer'))
            ->put(route('skoring.update', $peserta), $this->dataHasil($peserta, $ubahan))
            ->assertSessionHasNoErrors();
    }

    private function versi(TestParticipant $peserta): string
    {
        return $peserta->fresh()->updated_at->format('Y-m-d H:i:s');
    }

    /** Peserta yang sudah diisi lalu diserahkan sehingga berstatus siap ditelaah. */
    private function pesertaSiapDitelaah(string $nama = 'Siswa Uji', array $ubahanHasil = []): TestParticipant
    {
        $peserta = $this->buatPeserta($nama);
        $this->isiHasil($peserta, $ubahanHasil);

        $this->actingAs($this->pengguna('operator'))
            ->post(route('skoring.serahkan', $peserta), ['versi' => $this->versi($peserta)])
            ->assertSessionHasNoErrors();

        return $peserta->fresh();
    }

    private function pesertaDitelaah(): TestParticipant
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.ditelaah', $peserta), ['versi' => $this->versi($peserta)])
            ->assertSessionHasNoErrors();

        return $peserta->fresh();
    }

    private function isiKesimpulan(TestParticipant $peserta): void
    {
        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.kesimpulan', $peserta), ['versi' => $this->versi($peserta), 'kesimpulan' => 'Kesimpulan uji untuk laporan psikogram siswa.'])
            ->assertSessionHasNoErrors();
    }

    private function pesertaFinal(): TestParticipant
    {
        $peserta = $this->pesertaDitelaah();
        $this->isiKesimpulan($peserta);

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])
            ->assertSessionHasNoErrors();

        return $peserta->fresh();
    }

    // ---------------------------------------------------------------- penyerahan dan nilai rumus

    public function test_menyerahkan_peserta_menghitung_tujuh_aspek_dan_mengubah_status(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->assertSame(TestParticipant::STATUS_SIAP_DITELAAH, $peserta->status);
        $this->assertSame(7, AspectScore::where('test_participant_id', $peserta->id)->count());

        // Semua kategori "Sedang": variabel normal = 3, variabel nilai tengah = 4.
        $komitmen = AspectScore::where(['test_participant_id' => $peserta->id, 'kode' => 'Komitmen terhadap tugas'])->firstOrFail();
        $this->assertEquals(3.0, (float) $komitmen->nilai_rumus);
        $this->assertSame('C', $komitmen->label_akhir);

        // Teamwork = (Affiliation 3 + Aggression 4) / 2 = 3,5: nilai rumus tidak dibulatkan, tingkat dibulatkan ke atas (T).
        $teamwork = AspectScore::where(['test_participant_id' => $peserta->id, 'kode' => 'Teamwork'])->firstOrFail();
        $this->assertEquals(3.5, (float) $teamwork->nilai_rumus);
        $this->assertSame('T', $teamwork->label_rumus);
        $this->assertEquals(3.5, (float) $teamwork->nilai_akhir);
        $this->assertSame('T', $teamwork->label_akhir);
        $this->assertNull($teamwork->nilai_revisi);

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'serahkan_ditelaah', 'record_id' => $peserta->id]);
    }

    public function test_peserta_dengan_hasil_belum_lengkap_tidak_bisa_diserahkan(): void
    {
        $peserta = $this->buatPeserta();

        $this->actingAs($this->pengguna('operator'))
            ->post(route('skoring.serahkan', $peserta), ['versi' => $this->versi($peserta)])
            ->assertSessionHasErrors('hasil');

        $this->assertSame(TestParticipant::STATUS_DRAF, $peserta->fresh()->status);
        $this->assertSame(0, AspectScore::count());
    }

    public function test_setelah_diserahkan_hasil_tidak_bisa_diisi_lagi(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->actingAs($this->pengguna('operator'))
            ->put(route('skoring.update', $peserta), $this->dataHasil($peserta))
            ->assertForbidden();
    }

    public function test_asesor_tidak_bisa_menyerahkan_peserta(): void
    {
        $peserta = $this->buatPeserta();
        $this->isiHasil($peserta);

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('skoring.serahkan', $peserta), ['versi' => $this->versi($peserta)])
            ->assertForbidden();
    }

    // ---------------------------------------------------------------- skenario 6: pembatasan peran

    public function test_skenario_6_operator_tidak_bisa_membuka_atau_mengubah_apa_pun_di_telaah(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $operator = $this->pengguna('operator');

        $this->actingAs($operator)->get(route('telaah.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('telaah.show', $peserta))->assertForbidden();
        $this->actingAs($operator)
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 5, 'alasan' => 'Coba-coba saja'])
            ->assertForbidden();
        $this->actingAs($operator)->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])->assertForbidden();
    }

    public function test_peserta_draf_tidak_bisa_dibuka_di_layar_telaah(): void
    {
        $peserta = $this->buatPeserta();

        $this->actingAs($this->pengguna('asesor'))->get(route('telaah.show', $peserta))->assertForbidden();
    }

    // ---------------------------------------------------------------- skenario 7: revisi

    public function test_skenario_7_revisi_tanpa_alasan_ditolak(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 5, 'alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertSame(0, Revision::count());
        $this->assertNull(AspectScore::where(['test_participant_id' => $peserta->id, 'kode' => 'Teamwork'])->value('nilai_revisi'));
    }

    public function test_skenario_7_revisi_dengan_alasan_tercatat_dan_dipakai_sebagai_nilai_akhir(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $asesor = $this->pengguna('asesor');

        $this->actingAs($asesor)
            ->post(route('telaah.revisi', $peserta), [
                'versi' => $this->versi($peserta),
                'kode' => 'Teamwork',
                'nilai_baru' => 2,
                'alasan' => 'Hasil observasi menunjukkan kerja sama rendah.',
            ])
            ->assertRedirect(route('telaah.show', $peserta))
            ->assertSessionHas('status', 'revisi-tersimpan');

        $teamwork = AspectScore::where(['test_participant_id' => $peserta->id, 'kode' => 'Teamwork'])->firstOrFail();

        // Nilai asli (rumus) tidak ditimpa; revisi dan nilai akhir yang berubah. Laporan membaca nilai akhir.
        $this->assertEquals(3.5, (float) $teamwork->nilai_rumus);
        $this->assertSame('T', $teamwork->label_rumus);
        $this->assertEquals(2.0, (float) $teamwork->nilai_revisi);
        $this->assertEquals(2.0, (float) $teamwork->nilai_akhir);
        $this->assertSame('R', $teamwork->label_akhir);

        $revisi = Revision::firstOrFail();
        $this->assertSame($asesor->id, $revisi->user_id);
        $this->assertSame($peserta->id, $revisi->test_participant_id);
        $this->assertSame('Teamwork', $revisi->kode);
        $this->assertSame('3.50 (T)', $revisi->nilai_lama);
        $this->assertSame('2 (R)', $revisi->nilai_baru);
        $this->assertSame('Hasil observasi menunjukkan kerja sama rendah.', $revisi->alasan);
        $this->assertNotNull($revisi->created_at);
    }

    public function test_revisi_dengan_nilai_di_luar_skala_atau_aspek_tidak_dikenal_ditolak(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $asesor = $this->pengguna('asesor');

        $this->actingAs($asesor)
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 6, 'alasan' => 'Nilai di luar skala'])
            ->assertSessionHasErrors('nilai_baru');

        $this->actingAs($asesor)
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Aspek Karangan', 'nilai_baru' => 3, 'alasan' => 'Aspek tidak ada'])
            ->assertSessionHasErrors('kode');

        $this->assertSame(0, Revision::count());
    }

    public function test_revisi_ke_nilai_yang_sama_dengan_nilai_akhir_ditolak(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        // Komitmen terhadap tugas bernilai akhir 3,00.
        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Komitmen terhadap tugas', 'nilai_baru' => 3, 'alasan' => 'Tidak ada perubahan'])
            ->assertSessionHasErrors('nilai_baru');

        $this->assertSame(0, Revision::count());
    }

    // ---------------------------------------------------------------- skenario 8: final terkunci

    public function test_skenario_8_laporan_final_tidak_bisa_direvisi_atau_diisi_ulang(): void
    {
        $peserta = $this->pesertaFinal();

        $this->assertSame(TestParticipant::STATUS_FINAL, $peserta->status);
        $this->assertDatabaseHas('reports', ['test_participant_id' => $peserta->id]);

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 2, 'alasan' => 'Coba revisi data final'])
            ->assertForbidden();

        $this->actingAs($this->pengguna('operator'))
            ->put(route('skoring.update', $peserta), $this->dataHasil($peserta))
            ->assertForbidden();

        $this->assertSame(0, Revision::count());
    }

    public function test_skenario_8_membuka_kembali_data_final_wajib_bercatatan_dan_hanya_oleh_asesor(): void
    {
        $peserta = $this->pesertaFinal();
        $asesor = $this->pengguna('asesor');

        $this->actingAs($asesor)
            ->post(route('telaah.buka-kembali', $peserta), ['versi' => $this->versi($peserta), 'catatan' => ''])
            ->assertSessionHasErrors('catatan');
        $this->assertSame(TestParticipant::STATUS_FINAL, $peserta->fresh()->status);

        $this->actingAs($this->pengguna('operator'))
            ->post(route('telaah.buka-kembali', $peserta), ['versi' => $this->versi($peserta), 'catatan' => 'Operator mencoba membuka'])
            ->assertForbidden();
        $this->assertSame(TestParticipant::STATUS_FINAL, $peserta->fresh()->status);

        $this->actingAs($asesor)
            ->post(route('telaah.buka-kembali', $peserta), ['versi' => $this->versi($peserta), 'catatan' => 'Ada salah ketik yang perlu dikoreksi.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'dibuka-kembali');

        $this->assertSame(TestParticipant::STATUS_DITELAAH, $peserta->fresh()->status);

        $laporan = Report::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertNull($laporan->approved_by);
        $this->assertNull($laporan->approved_at);

        $log = AuditLog::where('aksi', 'buka_kembali_final')->firstOrFail();
        $this->assertSame($asesor->id, $log->user_id);
        $this->assertSame('Ada salah ketik yang perlu dikoreksi.', $log->data_baru['catatan']);
    }

    public function test_setujui_mengisi_data_persetujuan_dan_hanya_dari_status_ditelaah(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $asesor = $this->pengguna('asesor');

        // Dari "siap ditelaah" belum boleh disetujui.
        $this->actingAs($asesor)->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])->assertForbidden();

        $this->actingAs($asesor)->post(route('telaah.ditelaah', $peserta), ['versi' => $this->versi($peserta)])->assertSessionHasNoErrors();

        // Kesimpulan wajib diisi sebelum disetujui.
        $this->actingAs($asesor)->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])->assertSessionHasErrors('kesimpulan');
        $this->assertSame(TestParticipant::STATUS_DITELAAH, $peserta->fresh()->status);

        $this->isiKesimpulan($peserta);
        $this->actingAs($asesor)->post(route('telaah.setujui', $peserta), ['versi' => $this->versi($peserta)])->assertSessionHasNoErrors();

        $laporan = Report::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame($asesor->id, $laporan->approved_by);
        $this->assertNotNull($laporan->approved_at);
        $this->assertSame(TestParticipant::STATUS_FINAL, $peserta->fresh()->status);
    }

    // ---------------------------------------------------------------- skenario 9: konflik edit

    public function test_skenario_9_dua_asesor_merevisi_data_yang_sama_yang_kedua_diberi_peringatan(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $versiDilihatKeduanya = $this->versi($peserta);

        $asesorA = $this->pengguna('asesor');
        $asesorB = $this->pengguna('asesor');

        // Pastikan waktu ubah berbeda agar versi baru terdeteksi (resolusi versi adalah detik).
        $this->travel(2)->seconds();

        $this->actingAs($asesorA)
            ->post(route('telaah.revisi', $peserta), ['versi' => $versiDilihatKeduanya, 'kode' => 'Teamwork', 'nilai_baru' => 2, 'alasan' => 'Revisi oleh asesor pertama.'])
            ->assertSessionHasNoErrors();

        $this->actingAs($asesorB)
            ->post(route('telaah.revisi', $peserta), ['versi' => $versiDilihatKeduanya, 'kode' => 'Motivasi', 'nilai_baru' => 5, 'alasan' => 'Revisi oleh asesor kedua.'])
            ->assertSessionHasErrors('versi');

        $this->assertSame(1, Revision::count());
        $this->assertSame($asesorA->id, Revision::firstOrFail()->user_id);
    }

    // ---------------------------------------------------------------- penanda janggal

    public function test_penanda_muncul_dari_isian_skorer_apa_adanya(): void
    {
        // Skor match 8 pada kelompok norma 1 menghasilkan "Pembohong" (persentil 6).
        $peserta = $this->pesertaSiapDitelaah('Siswa Berpenanda', [
            'epps' => ['skor_match' => 8, 'kode_norma' => 1],
            'minat' => ['konsistensi' => 'Rendah'],
        ]);

        $respons = $this->actingAs($this->pengguna('asesor'))->get(route('telaah.show', $peserta))->assertOk();

        $respons->assertSee('Konsistensi EPPS rendah (Pembohong).');
        $respons->assertSee('Konsistensi minat rendah (Rendah).');
    }

    public function test_peserta_tanpa_isian_janggal_tidak_diberi_penanda(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->actingAs($this->pengguna('asesor'))
            ->get(route('telaah.show', $peserta))
            ->assertOk()
            ->assertSee('Tidak ada penanda dari isian skorer.');
    }

    public function test_filter_hanya_yang_berpenanda_membatasi_daftar(): void
    {
        $this->pesertaSiapDitelaah('Siswa Bersih');
        $this->pesertaSiapDitelaah('Siswa Berpenanda', ['epps' => ['skor_match' => 8, 'kode_norma' => 1]]);

        $asesor = $this->pengguna('asesor');

        $this->actingAs($asesor)->get(route('telaah.index'))
            ->assertOk()->assertSee('Siswa Bersih')->assertSee('Siswa Berpenanda');

        $this->actingAs($asesor)->get(route('telaah.index', ['perlu_perhatian' => 1]))
            ->assertOk()->assertDontSee('Siswa Bersih')->assertSee('Siswa Berpenanda');
    }

    // ---------------------------------------------------------------- sebaran dan daftar

    public function test_sebaran_per_kelas_menghitung_status_iq_dan_rata_rata_aspek(): void
    {
        $kelasB = ClassRoom::create(['school_id' => $this->sekolah->id, 'nama' => 'X-B']);

        $this->pesertaSiapDitelaah('Siswa A1');                       // IQ 100: Rata - rata
        $this->pesertaSiapDitelaah('Siswa A2', ['cfit' => ['iq_manual' => 125]]); // Superior
        $this->buatPeserta('Siswa B1 Draf', $kelasB);                 // hanya terhitung sebagai draf

        $ringkasan = app(SebaranKelasService::class)->ringkasan();
        $barisPerKelas = collect($ringkasan['baris'])->keyBy('kelas');

        $this->assertSame(2, $barisPerKelas['X-A']['status']['siap_ditelaah']);
        $this->assertSame(1, $barisPerKelas['X-A']['iq']['Rata - rata']);
        $this->assertSame(1, $barisPerKelas['X-A']['iq']['Superior']);
        $this->assertEquals(3.5, $barisPerKelas['X-A']['aspek']['Teamwork']);

        $this->assertSame(1, $barisPerKelas['X-B']['status']['draf']);
        $this->assertNull($barisPerKelas['X-B']['aspek']['Teamwork']);

        $this->assertSame(2, $ringkasan['total_status']['siap_ditelaah']);
        $this->assertSame(1, $ringkasan['total_status']['draf']);
    }

    public function test_layar_telaah_tampil_untuk_asesor_dengan_sebaran(): void
    {
        $peserta = $this->pesertaSiapDitelaah('Siswa Terlihat');
        $asesor = $this->pengguna('asesor');

        $this->actingAs($asesor)->get(route('telaah.index'))
            ->assertOk()
            ->assertSee('Siswa Terlihat')
            ->assertSee('Sebaran per kelas')
            ->assertSee('X-A');

        $this->actingAs($asesor)->get(route('telaah.show', $peserta))
            ->assertOk()
            ->assertSee('Siswa Terlihat')
            ->assertSee('Komitmen terhadap tugas')
            ->assertSee('Simpan revisi');
    }

    public function test_audit_log_telaah_tidak_memuat_nama_siswa(): void
    {
        $peserta = $this->pesertaSiapDitelaah('Nama Rahasia Siswa');

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 2, 'alasan' => 'Alasan revisi tanpa data pribadi.']);

        $isi = AuditLog::query()->get()->map(fn (AuditLog $log) => json_encode([$log->data_lama, $log->data_baru]))->implode(' ');

        $this->assertStringNotContainsString('Nama Rahasia Siswa', $isi);
    }

    // ---------------------------------------------------------------- saklar admin (pengembangan)

    public function test_admin_hanya_bisa_merevisi_bila_saklar_akses_penuh_dinyalakan(): void
    {
        $peserta = $this->pesertaSiapDitelaah();
        $admin = $this->pengguna('admin');
        $payload = ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 2, 'alasan' => 'Revisi oleh admin saat pengembangan.'];

        // Saklar mati (aturan proyek): admin tidak boleh merevisi.
        $this->actingAs($admin)->post(route('telaah.revisi', $peserta), $payload)->assertForbidden();

        config(['akses.admin_akses_penuh' => true]);
        $this->actingAs($admin)->post(route('telaah.revisi', $peserta), $payload)->assertSessionHasNoErrors();

        $this->assertSame($admin->id, Revision::firstOrFail()->user_id);
    }

    public function test_nilai_rumus_tidak_berubah_walau_dihitung_ulang_setelah_revisi(): void
    {
        $peserta = $this->pesertaSiapDitelaah();

        $this->actingAs($this->pengguna('asesor'))
            ->post(route('telaah.revisi', $peserta), ['versi' => $this->versi($peserta), 'kode' => 'Teamwork', 'nilai_baru' => 2, 'alasan' => 'Revisi sebelum hitung ulang.'])
            ->assertSessionHasNoErrors();

        app(AspekPsikogramService::class)->hitungDanSimpan($peserta->fresh());

        $teamwork = AspectScore::where(['test_participant_id' => $peserta->id, 'kode' => 'Teamwork'])->firstOrFail();
        $this->assertEquals(3.5, (float) $teamwork->nilai_rumus);
        $this->assertEquals(2.0, (float) $teamwork->nilai_akhir, 'Nilai akhir harus tetap mengikuti revisi, bukan rumus.');
    }
}

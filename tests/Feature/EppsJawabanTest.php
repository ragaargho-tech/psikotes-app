<?php

namespace Tests\Feature;

use App\Models\ClassRoom;
use App\Models\EppsJawaban;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Psikotes\EppsCalculator;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laman input jawaban butir EPPS per peserta: kode norma awal dari usia, simpan, dan validasi A/B. */
class EppsJawabanTest extends TestCase
{
    use RefreshDatabase;

    private TestParticipant $participant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function peserta(?string $jenisKelamin = 'L', ?int $usiaTahun = 17, string $status = TestParticipant::STATUS_DRAF): TestParticipant
    {
        $sekolah = School::create(['nama' => 'SMK Uji']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'XI-A']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas->id,
            'nama' => 'Eka Putri',
            'jenis_kelamin' => $jenisKelamin,
            'tanggal_lahir' => $usiaTahun === null ? null : now()->subYears($usiaTahun)->subMonths(1)->toDateString(),
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => now()->toDateString()]);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'no_urut' => 1,
            'status' => $status,
        ]);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    /** @param  array<int, string>  $isi  nomor butir => jawaban */
    private function jawabanLengkap(array $isi = []): array
    {
        $jawaban = array_fill_keys(range(1, EppsJawaban::JUMLAH_BUTIR), '');

        return array_replace($jawaban, $isi);
    }

    public function test_kode_awal_mahasiswa_laki_laki_untuk_usia_di_bawah_batas(): void
    {
        $this->participant = $this->peserta('L', 17);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertDontSee('Kode awal', false)
            ->assertSee('<option value="1" selected>1 – Mahasiswa (Laki-Laki)</option>', false);
    }

    public function test_kode_awal_dewasa_wanita_untuk_usia_di_atas_batas(): void
    {
        $this->participant = $this->peserta('P', 30);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertSee('<option value="4" selected>4 – Dewasa Umum (Wanita)</option>', false);
    }

    public function test_kode_default_mengikuti_tabel_usia_dan_jenis_kelamin(): void
    {
        $kalkulator = app(EppsCalculator::class);

        $this->assertSame(1, $kalkulator->kodeNormaDefault(EppsCalculator::BATAS_USIA_MAHASISWA - 1, 'L'));
        $this->assertSame(2, $kalkulator->kodeNormaDefault(EppsCalculator::BATAS_USIA_MAHASISWA - 1, 'P'));
        $this->assertSame(3, $kalkulator->kodeNormaDefault(EppsCalculator::BATAS_USIA_MAHASISWA, 'L'));
        $this->assertSame(4, $kalkulator->kodeNormaDefault(EppsCalculator::BATAS_USIA_MAHASISWA, 'P'));
        $this->assertNull($kalkulator->kodeNormaDefault(null, 'L'));
        $this->assertNull($kalkulator->kodeNormaDefault(20, null));
    }

    public function test_tanpa_tanggal_lahir_kode_tidak_terisi_otomatis(): void
    {
        $this->participant = $this->peserta('L', null);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertSee('Tanggal lahir siswa belum diisi')
            ->assertDontSee(' selected>', false);
    }

    public function test_simpan_menyimpan_jawaban_dan_kode_yang_diubah_skorer(): void
    {
        $this->participant = $this->peserta('L', 17);

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'kode_norma' => 2,
            'jawaban' => $this->jawabanLengkap([1 => 'a', 2 => 'B', 225 => 'A']),
        ])->assertRedirect(route('skoring.epps', $this->participant))
            ->assertSessionHas('status', 'epps-tersimpan');

        $tersimpan = EppsJawaban::where('test_participant_id', $this->participant->id)->firstOrFail();
        $this->assertSame(2, $tersimpan->kode_norma);
        $this->assertSame(EppsJawaban::JUMLAH_BUTIR, strlen($tersimpan->jawaban));
        $this->assertSame('AB', substr($tersimpan->jawaban, 0, 2));
        $this->assertSame('A', substr($tersimpan->jawaban, -1));
        $this->assertSame('.', $tersimpan->jawaban[2]);
        $this->assertTrue($this->participant->fresh()->punyaHasil());
    }

    public function test_jawaban_selain_a_dan_b_ditolak(): void
    {
        $this->participant = $this->peserta('L', 17);

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'kode_norma' => 1,
            'jawaban' => $this->jawabanLengkap([5 => 'C']),
        ])->assertSessionHasErrors('jawaban.5');

        $this->assertDatabaseCount('epps_jawaban', 0);
    }

    public function test_kode_wajib_dipilih_saat_disimpan(): void
    {
        $this->participant = $this->peserta('L', null);

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'jawaban' => $this->jawabanLengkap(),
        ])->assertSessionHasErrors('kode_norma');
    }

    public function test_peserta_yang_sudah_final_tidak_bisa_diubah(): void
    {
        $this->participant = $this->peserta('L', 17, TestParticipant::STATUS_FINAL);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))->assertForbidden();
        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'kode_norma' => 1,
            'jawaban' => $this->jawabanLengkap(),
        ])->assertForbidden();
    }

    public function test_daftar_skor_menautkan_kolom_epps_untuk_peserta_draf(): void
    {
        $this->participant = $this->peserta('L', 17);
        $sekolah = School::first();
        $proyek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Proyek Daftar', 'alat_tes' => ['epps']]);
        $this->participant->student->update(['project_id' => $proyek->id]);

        $this->actingAs($this->operator())->get(route('skoring.index', ['sekolah' => $sekolah->id, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee('data-buka-epps="'.htmlspecialchars(route('skoring.epps.panel', [$this->participant, 'sekolah' => $sekolah->id, 'projek' => $proyek->id]), ENT_QUOTES).'"', false);
    }

    public function test_jawaban_lengkap_kembali_ke_daftar_skor_dengan_filter(): void
    {
        $this->participant = $this->peserta('L', 17);
        $sekolah = School::first();
        $isi = array_fill_keys(range(1, EppsJawaban::JUMLAH_BUTIR), 'A');

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', [$this->participant, 'sekolah' => $sekolah->id]), [
            'kode_norma' => 1,
            'jawaban' => $isi,
        ])->assertRedirect(route('skoring.index', ['sekolah' => $sekolah->id]))
            ->assertSessionHas('status', 'epps-lengkap');
    }

    public function test_jawaban_belum_lengkap_tetap_di_laman_epps_dengan_filter(): void
    {
        $this->participant = $this->peserta('L', 17);
        $sekolah = School::first();

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', [$this->participant, 'sekolah' => $sekolah->id]), [
            'kode_norma' => 1,
            'jawaban' => $this->jawabanLengkap([1 => 'A']),
        ])->assertRedirect(route('skoring.epps', [$this->participant, 'sekolah' => $sekolah->id]))
            ->assertSessionHas('status', 'epps-tersimpan');
    }

    public function test_simpan_belum_lengkap_tetap_tersimpan_dan_menandai_butir_kosong(): void
    {
        $this->participant = $this->peserta('L', 17);

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'kode_norma' => 1,
            'jawaban' => $this->jawabanLengkap([1 => 'A']),
        ])->assertSessionHas('butir_kosong', range(2, EppsJawaban::JUMLAH_BUTIR));

        $this->assertDatabaseHas('epps_jawaban', ['test_participant_id' => $this->participant->id]);

        $this->withSession(['butir_kosong' => [2, 3]])
            ->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertSee('epps-butir is-kosong', false)
            ->assertSee('epps-ikon-kosong', false);
    }

    public function test_badge_belum_diisi_di_kolom_epps_hilang_setelah_jawaban_lengkap(): void
    {
        $this->participant = $this->peserta('L', 17);
        // Titik status EPPS hanya tampil bila proyek siswa memakai alat EPPS.
        $proyek = Project::create([
            'school_id' => $this->participant->student->school_id,
            'nama' => 'Proyek EPPS',
            'alat_tes' => ['epps'],
        ]);
        $this->participant->student->update(['project_id' => $proyek->id]);
        $sekolah = School::first();
        $daftar = route('skoring.index', ['sekolah' => $sekolah->id, 'projek' => $proyek->id]);

        $this->actingAs($this->operator())->get($daftar)
            ->assertOk()
            ->assertSee('titik-superskrip titik-belum', false);

        EppsJawaban::create([
            'test_participant_id' => $this->participant->id,
            'kode_norma' => 1,
            'jawaban' => str_repeat('A', EppsJawaban::JUMLAH_BUTIR),
        ]);

        $this->actingAs($this->operator())->get($daftar)
            ->assertOk()
            ->assertDontSee('titik-superskrip titik-belum', false);
    }

    public function test_tab_hasil_menampilkan_skor_setelah_225_butir_terisi(): void
    {
        $this->participant = $this->peserta('L', 17);
        $jawaban = str_split('ABAAABAABAABAAAAAABBAABABABBABABBAABAAABABABAABAAAABBABAAAAABBAAAAABAAAAABABBBBBBABBBABAABBBBAAAABBBABAAAABBAAAAABAAABAAAABBBBBBBBBABBAABBAABAAAABBAAAABABAAABBBABBAAABBBAAABBBABBBAABBBAAAAAAAAABBABBBBAAABBBBBBBBBAAAAABAAAAABA');
        $kiriman = array_combine(range(1, EppsJawaban::JUMLAH_BUTIR), $jawaban);

        $this->actingAs($this->operator())->put(route('skoring.epps.simpan', $this->participant), [
            'kode_norma' => 1,
            'jawaban' => $kiriman,
        ]);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertSee('Variable')
            ->assertSee('Achievement')
            ->assertSee('Cukup Jujur')
            ->assertSee('(total harus 210)');
    }

    public function test_tab_hasil_belum_menampilkan_skor_jika_jawaban_belum_lengkap(): void
    {
        $this->participant = $this->peserta('L', 17);

        $this->actingAs($this->operator())->get(route('skoring.epps', $this->participant))
            ->assertOk()
            ->assertDontSee('Hasil Skoring EPPS')
            ->assertSee('Hasil tampil setelah 225 butir terisi');
    }

    public function test_laman_epps_punya_tab_dan_tombol_kembali_dengan_filter(): void
    {
        $this->participant = $this->peserta('L', 17);
        $sekolah = School::first();

        $this->actingAs($this->operator())->get(route('skoring.epps', [$this->participant, 'sekolah' => $sekolah->id]))
            ->assertOk()
            ->assertSee('1. Input Jawaban Klien')
            ->assertSee('2. Hasil')
            ->assertSee(route('skoring.index', ['sekolah' => $sekolah->id]), false)
            ->assertDontSee('Kembali ke isi hasil');
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CfitJawaban;
use App\Models\CfitResult;
use App\Models\EppsJawaban;
use App\Models\EppsResult;
use App\Models\EppsScore;
use App\Models\EppsVariable;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reset jawaban peserta dari daftar skor: hanya setelah konfirmasi mengetik HAPUS. */
class SkoringResetJawabanTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private TestParticipant $peserta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->operator = User::factory()->create();
        $this->operator->assignRole('operator');

        $sekolah = School::create(['nama' => 'SMA Reset Daftar']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nisn' => '8880001111',
            'nama' => 'Siswa Reset Daftar',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2010-05-12',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);
        $this->peserta = TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => 1,
        ]);

        CfitJawaban::create(['test_participant_id' => $this->peserta->id, 'skala' => 'skala 3', 'jenis_soal' => '3A', 'jawaban' => 'A', 'sumber' => 'manual']);
        CfitResult::create(['test_participant_id' => $this->peserta->id, 'skala' => 'skala 3', 'subtes_1' => 5]);
        EppsJawaban::create(['test_participant_id' => $this->peserta->id, 'kode_norma' => 1, 'jawaban' => 'A']);
        $hasilEpps = EppsResult::create([
            'test_participant_id' => $this->peserta->id,
            'kode_norma' => 1,
            'skor_match' => 10,
            'konsistensi_kategori' => 'baik',
        ]);
        $variabel = EppsVariable::create(['kode' => 'ACH', 'nama' => 'Achievement', 'jenis_skala' => 'normal', 'urutan' => 1]);
        EppsScore::create(['epps_result_id' => $hasilEpps->id, 'epps_variable_id' => $variabel->id, 'kategori_kode' => 'S', 'skala' => 5]);
    }

    private function jumlahJawabanTersisa(): int
    {
        return CfitJawaban::count() + CfitResult::count() + EppsJawaban::count() + EppsResult::count() + EppsScore::count();
    }

    public function test_tanpa_mengetik_hapus_tidak_ada_yang_dihapus(): void
    {
        $sebelum = $this->jumlahJawabanTersisa();

        $this->actingAs($this->operator)
            ->delete(route('skoring.reset', $this->peserta), ['konfirmasi' => 'hapus'])
            ->assertSessionHasErrors('konfirmasi');

        $this->assertSame($sebelum, $this->jumlahJawabanTersisa());
    }

    public function test_dengan_hapus_semua_jawaban_cfit_dan_epps_terhapus(): void
    {
        $this->actingAs($this->operator)
            ->delete(route('skoring.reset', $this->peserta), ['konfirmasi' => 'HAPUS'])
            ->assertRedirect(route('skoring.index'))
            ->assertSessionHas('status', 'jawaban-direset');

        $this->assertSame(0, $this->jumlahJawabanTersisa());
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_jawaban_peserta', 'record_id' => $this->peserta->id]);
    }

    public function test_peserta_final_tidak_bisa_direset(): void
    {
        $this->peserta->update(['status' => TestParticipant::STATUS_FINAL]);

        $this->actingAs($this->operator)
            ->delete(route('skoring.reset', $this->peserta), ['konfirmasi' => 'HAPUS'])
            ->assertForbidden();

        $this->assertSame(5, $this->jumlahJawabanTersisa());
    }

    public function test_daftar_skor_memuat_tombol_reset_dan_dialog_ketik_hapus(): void
    {
        $this->actingAs($this->operator)
            ->get(route('skoring.index', ['sekolah' => $this->peserta->student->school_id]))
            ->assertOk()
            ->assertSee('data-reset-url', false)
            ->assertSee('id="dialog-reset-konfirmasi"', false)
            ->assertSee('id="dialog-reset-ya"', false);
    }
}

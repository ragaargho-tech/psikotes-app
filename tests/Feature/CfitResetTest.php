<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CfitJawaban;
use App\Models\CfitResult;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reset CFIT: menghapus semua jawaban dan hasil peserta, sehingga kedua mode kembali kosong. */
class CfitResetTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private TestParticipant $peserta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);
        $this->operator = User::factory()->create();
        $this->operator->assignRole('operator');

        $sekolah = School::create(['nama' => 'SMA Reset']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nisn' => '5550001111',
            'nama' => 'Siswa Reset',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2010-05-12',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);
        $this->peserta = TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => 1,
        ]);
    }

    public function test_reset_menghapus_jawaban_dan_hasil_lalu_kembali_ke_laman_cfit(): void
    {
        CfitJawaban::create([
            'test_participant_id' => $this->peserta->id,
            'skala' => 'skala 3',
            'jenis_soal' => '3A',
            'jawaban' => 'A',
            'sumber' => 'manual',
        ]);
        CfitResult::create(['test_participant_id' => $this->peserta->id, 'skala' => 'skala 3', 'subtes_1' => 5]);

        $this->actingAs($this->operator)
            ->delete(route('skoring.cfit.reset', $this->peserta))
            ->assertRedirect(route('skoring.cfit', $this->peserta))
            ->assertSessionHas('status', 'cfit-direset');

        $this->assertDatabaseMissing('cfit_jawaban', ['test_participant_id' => $this->peserta->id]);
        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $this->peserta->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_cfit']);
    }

    public function test_reset_dari_pop_up_kembali_ke_daftar_skor_dengan_filter(): void
    {
        $sekolah = $this->peserta->student->school_id;

        $this->actingAs($this->operator)
            ->delete(route('skoring.cfit.reset', $this->peserta), ['dari' => 'daftar', 'sekolah' => $sekolah])
            ->assertRedirect(route('skoring.index', ['sekolah' => $sekolah]))
            ->assertSessionHas('status', 'cfit-direset');
    }

    public function test_panel_memuat_tombol_reset_dan_form_reset_di_luar_form_jawaban(): void
    {
        $html = $this->actingAs($this->operator)
            ->get(route('skoring.cfit.panel', $this->peserta))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-reset-cfit', $html);
        $this->assertStringContainsString('id="form-reset"', $html);
        $this->assertStringNotContainsString('data-reset-jawaban', $html);
        $this->assertStringNotContainsString('data-reset-hasil', $html);
        $this->assertStringNotContainsString('Ketik <strong>A</strong>', $html);
    }

    public function test_pengguna_tanpa_hak_tidak_bisa_mereset(): void
    {
        $this->actingAs(User::factory()->create())
            ->delete(route('skoring.cfit.reset', $this->peserta))
            ->assertForbidden();
    }
}

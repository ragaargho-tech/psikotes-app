<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dropdown mode CFIT mengingat mode terakhir yang disimpan untuk tiap peserta. */
class CfitModeTerakhirTest extends TestCase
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

        $sekolah = School::create(['nama' => 'SMA Mode']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nisn' => '7770001111',
            'nama' => 'Siswa Mode',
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

    public function test_belum_pernah_disimpan_dropdown_kosong(): void
    {
        $html = $this->actingAs($this->operator)->get(route('skoring.cfit.panel', $this->peserta))->getContent();

        $this->assertDoesNotMatchRegularExpression('/<option value="(pilihan|hasil)" selected/', $html);
    }

    public function test_setelah_simpan_hasil_mode_hasil_terpilih_saat_dibuka_lagi(): void
    {
        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.hasil', $this->peserta), ['subtes_1' => 10, 'subtes_2' => 11, 'subtes_3' => 9, 'subtes_4' => 8, 'iq_manual' => 100]);

        $html = $this->actingAs($this->operator)->get(route('skoring.cfit.panel', $this->peserta))->getContent();

        $this->assertMatchesRegularExpression('/<option value="hasil" selected/', $html);
    }

    public function test_setelah_simpan_jawaban_mode_jawaban_terpilih_saat_dibuka_lagi(): void
    {
        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.simpan', $this->peserta), ['jenis_soal' => '3A', 'jawaban' => [1 => [1 => 'A']]]);

        $html = $this->actingAs($this->operator)->get(route('skoring.cfit.panel', $this->peserta))->getContent();

        $this->assertMatchesRegularExpression('/<option value="pilihan" selected/', $html);
    }

    public function test_reset_menghapus_mode_terakhir(): void
    {
        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.hasil', $this->peserta), ['subtes_1' => 1, 'subtes_2' => 1, 'subtes_3' => 1, 'subtes_4' => 1]);
        $this->actingAs($this->operator)->delete(route('skoring.cfit.reset', $this->peserta));

        $html = $this->actingAs($this->operator)->get(route('skoring.cfit.panel', $this->peserta))->getContent();

        $this->assertDoesNotMatchRegularExpression('/<option value="(pilihan|hasil)" selected/', $html);
    }
}

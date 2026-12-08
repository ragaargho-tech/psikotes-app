<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kolom PAPI Kostick di daftar skor tampil otomatis bila ada peserta dari projek yang memilih alat tes itu. */
class SkoringPapiKolomTest extends TestCase
{
    use RefreshDatabase;

    private School $sekolah;

    private TestSession $sesi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->sekolah = School::create(['nama' => 'SMA Papi']);
        $this->sesi = TestSession::create(['school_id' => $this->sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);
    }

    private function peserta(?array $alatTes, int $urut): TestParticipant
    {
        $projek = $alatTes === null ? null : Project::create([
            'school_id' => $this->sekolah->id,
            'nama' => 'Projek '.$urut,
            'alat_tes' => $alatTes,
        ]);

        $siswa = Student::create([
            'school_id' => $this->sekolah->id,
            'nama' => 'Siswa Papi '.$urut,
            'jenis_kelamin' => 'L',
            'project_id' => $projek?->id,
        ]);

        return TestParticipant::create([
            'test_session_id' => $this->sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => $urut,
        ]);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    public function test_kolom_papi_tampil_bila_projek_memilih_papi_kostick(): void
    {
        $peserta = $this->peserta(['cfit', 'papi_kostick'], 1);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $this->sekolah->id, 'projek' => $peserta->student->project_id]))
            ->assertOk()
            ->assertSee('<th>PAPI Kostick</th>', false)
            ->assertSee('data-buka-papi="', false);
    }

    public function test_kolom_papi_tidak_tampil_bila_tidak_ada_projek_papi(): void
    {
        $peserta = $this->peserta(['cfit', 'epps'], 1);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $this->sekolah->id, 'projek' => $peserta->student->project_id]))
            ->assertOk()
            ->assertDontSee('PAPI Kostick', false);
    }
}

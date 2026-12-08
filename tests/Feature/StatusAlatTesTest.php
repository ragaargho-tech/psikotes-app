<?php

namespace Tests\Feature;

use App\Models\CfitResult;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Badge status alat tes di SKL-1: merah (belum diisi), kuning (sudah diisi, belum lengkap), hijau (sudah diisi). */
class StatusAlatTesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function peserta(array $alat = ['cfit']): TestParticipant
    {
        $sekolah = School::create(['nama' => 'SMA Status']);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Status', 'alat_tes' => $alat]);
        $siswa = Student::create(['school_id' => $sekolah->id, 'project_id' => $projek->id, 'nama' => 'Siswa Status', 'jenis_kelamin' => 'L']);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => 1,
        ]);
    }

    public function test_tanpa_data_semua_alat_belum_diisi(): void
    {
        $peserta = $this->peserta(['cfit', 'epps', 'kraepelin', 'ist', 'papi_kostick']);

        foreach (['cfit', 'epps', 'kraepelin', 'ist', 'papi_kostick'] as $kode) {
            $this->assertSame(TestParticipant::ALAT_BELUM, $peserta->statusAlatTes($kode, 15), $kode);
        }
    }

    public function test_cfit_sebagian_bila_subtes_belum_lengkap_dan_lengkap_bila_semua_terisi(): void
    {
        $peserta = $this->peserta();
        CfitResult::create(['test_participant_id' => $peserta->id, 'skala' => 2, 'subtes_1' => 3, 'subtes_2' => null, 'subtes_3' => null, 'subtes_4' => null]);
        $peserta->refresh()->load('cfitResult');
        $this->assertSame(TestParticipant::ALAT_SEBAGIAN, $peserta->statusAlatTes('cfit', 15));

        $peserta->cfitResult->update(['subtes_2' => 4, 'subtes_3' => 5, 'subtes_4' => 6]);
        $peserta->refresh()->load('cfitResult');
        $this->assertSame(TestParticipant::ALAT_LENGKAP, $peserta->statusAlatTes('cfit', 15));
    }

    public function test_kraepelin_lengkap_bila_catatan_terisi(): void
    {
        $peserta = $this->peserta(['kraepelin']);
        $this->assertSame(TestParticipant::ALAT_BELUM, $peserta->statusAlatTes('kraepelin', 15));

        $peserta->update(['kraepelin_catatan' => 'Catatan uji']);
        $this->assertSame(TestParticipant::ALAT_LENGKAP, $peserta->refresh()->statusAlatTes('kraepelin', 15));
    }

    public function test_skor_menampilkan_titik_status_superskrip_di_ikon_cfit_dan_epps(): void
    {
        $peserta = $this->peserta(['cfit', 'ist']);
        $operator = User::factory()->create();
        $operator->assignRole('operator');

        $this->actingAs($operator)
            ->get(route('skoring.index', ['sekolah' => $peserta->student->school_id, 'projek' => $peserta->student->project_id]))
            ->assertOk()
            ->assertSee('titik-superskrip titik-belum', false);
    }
}

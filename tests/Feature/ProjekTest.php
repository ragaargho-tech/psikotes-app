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

/** Projek per institusi: CRUD di panel PRJ, filter di Sesi tes dan Skor, dan kolom alat tes di SKL-1. */
class ProjekTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    private function sekolah(string $nama = 'SMA Dummy'): School
    {
        return School::create(['nama' => $nama, 'jenis' => School::JENIS_SEKOLAH]);
    }

    private function siswa(School $sekolah, string $nama, ?Project $projek = null): Student
    {
        return Student::create([
            'school_id' => $sekolah->id,
            'project_id' => $projek?->id,
            'nama' => $nama,
            'jenis_kelamin' => 'L',
        ]);
    }

    public function test_tambah_projek_dengan_alat_tes(): void
    {
        $sekolah = $this->sekolah();

        $this->actingAs($this->operator())
            ->post(route('institusi.projek.store', $sekolah), ['nama' => 'Seleksi 2027', 'alat_tes' => ['cfit', 'epps']])
            ->assertRedirect(route('institusi.index', ['sekolah' => $sekolah->id]));

        $projek = Project::where('school_id', $sekolah->id)->firstOrFail();
        $this->assertSame('Seleksi 2027', $projek->nama);
        $this->assertSame(['CFIT', 'EPPS'], $projek->labelAlatTes());
    }

    public function test_alat_tes_di_luar_daftar_dan_nama_ganda_ditolak(): void
    {
        $sekolah = $this->sekolah();
        $this->actingAs($this->operator())
            ->post(route('institusi.projek.store', $sekolah), ['nama' => 'Projek A', 'alat_tes' => ['tidak-ada']])
            ->assertSessionHasErrors('alat_tes.0');

        Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek A', 'alat_tes' => ['cfit']]);
        $this->actingAs($this->operator())
            ->post(route('institusi.projek.store', $sekolah), ['nama' => 'Projek A', 'alat_tes' => ['ist']])
            ->assertSessionHasErrors('nama');
    }

    public function test_memilih_institusi_menampilkan_projeknya(): void
    {
        $sekolah = $this->sekolah();
        Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Lab', 'alat_tes' => ['kraepelin']]);

        $this->actingAs($this->operator())
            ->get(route('institusi.index', ['sekolah' => $sekolah->id]))
            ->assertOk()
            ->assertSee('Projek Lab')
            ->assertSee('Kraepelin');
    }

    public function test_projek_yang_dipakai_siswa_tidak_bisa_dihapus(): void
    {
        $sekolah = $this->sekolah();
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Terpakai', 'alat_tes' => ['cfit']]);
        $this->siswa($sekolah, 'Siswa Dummy', $projek);

        $this->actingAs($this->operator())
            ->delete(route('projek.destroy', $projek))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('projects', ['id' => $projek->id]);
    }

    public function test_sesi_tes_bisa_difilter_per_projek(): void
    {
        $sekolah = $this->sekolah();
        $lain = $this->sekolah('SMP Dummy');
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Sesi', 'alat_tes' => ['ist']]);
        $siswaDiProjek = $this->siswa($sekolah, 'Siswa Projek', $projek);
        $this->siswa($sekolah, 'Siswa Biasa');

        $this->actingAs($this->operator())
            ->get(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'projek' => $projek->id]))
            ->assertOk()
            ->assertSee('Siswa Projek')
            ->assertDontSee('Siswa Biasa');
    }

    public function test_skor_menampilkan_alat_tes_sesuai_projek_dan_bisa_difilter(): void
    {
        $sekolah = $this->sekolah();
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Skor', 'alat_tes' => ['cfit', 'epps']]);
        $siswa = $this->siswa($sekolah, 'Siswa Skor', $projek);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);
        TestParticipant::create(['test_session_id' => $sesi->id, 'student_id' => $siswa->id, 'status' => TestParticipant::STATUS_DRAF, 'no_urut' => 1]);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $sekolah->id, 'projek' => $projek->id]))
            ->assertOk()
            ->assertSee('Projek Skor')
            ->assertSee('CFIT, EPPS');
    }
}

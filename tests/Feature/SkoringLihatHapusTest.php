<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman Lihat hasil dan melepas peserta draf dari sesi tes, serta warna status di daftar Skor. */
class SkoringLihatHapusTest extends TestCase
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

    private function peserta(string $status = TestParticipant::STATUS_DRAF): TestParticipant
    {
        $sekolah = School::create(['nama' => 'SMA Dummy']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nama' => 'Siswa Dummy',
            'jenis_kelamin' => 'L',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => $status,
            'no_urut' => 1,
        ]);
    }

    public function test_lihat_menampilkan_data_peserta(): void
    {
        $peserta = $this->peserta();

        $this->actingAs($this->operator())->get(route('skoring.lihat', $peserta))
            ->assertOk()
            ->assertSee('Siswa Dummy')
            ->assertSee('Belum diisi');
    }

    public function test_daftar_skor_menampilkan_tombol_lihat_ubah_dan_lepas_untuk_draf(): void
    {
        $peserta = $this->peserta();
        $proyek = \App\Models\Project::create(['school_id' => $peserta->student->school_id, 'nama' => 'Proyek Lihat', 'alat_tes' => ['cfit', 'epps']]);
        $peserta->student->update(['project_id' => $proyek->id]);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $peserta->student->school_id, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee(route('skoring.lihat', $peserta))
            ->assertSee(route('skoring.edit', $peserta))
            ->assertSee('data-hapus-url="'.route('skoring.hapus', $peserta).'"', false)
            ->assertSee('status-draf', false);
    }

    public function test_draf_tanpa_hasil_bisa_dilepas_dan_dicatat_tanpa_nama(): void
    {
        $peserta = $this->peserta();
        $id = $peserta->id;

        $this->actingAs($this->operator())
            ->delete(route('skoring.hapus', $peserta), ['sekolah' => $peserta->student->school_id])
            ->assertRedirect()
            ->assertSessionHas('status', 'peserta-dilepas');

        $this->assertDatabaseMissing('test_participants', ['id' => $id]);
        $this->assertDatabaseHas('students', ['nama' => 'Siswa Dummy']);

        $log = AuditLog::where('aksi', 'lepas_peserta_sesi')->firstOrFail();
        $this->assertStringNotContainsString('Siswa Dummy', json_encode($log->toArray()));
    }

    public function test_peserta_yang_sudah_punya_hasil_tidak_bisa_dilepas(): void
    {
        $peserta = $this->peserta();
        $peserta->revisions()->create([
            'user_id' => $this->operator()->id,
            'kelompok' => 'cfit',
            'kode' => 'uji',
            'nilai_lama' => '0',
            'nilai_baru' => '1',
            'alasan' => 'uji',
        ]);

        $this->actingAs($this->operator())
            ->delete(route('skoring.hapus', $peserta))
            ->assertForbidden();

        $this->assertDatabaseHas('test_participants', ['id' => $peserta->id]);
    }

    public function test_peserta_yang_tidak_draf_tidak_bisa_dilepas(): void
    {
        $peserta = $this->peserta(TestParticipant::STATUS_SIAP_DITELAAH);

        $this->actingAs($this->operator())
            ->delete(route('skoring.hapus', $peserta))
            ->assertForbidden();
    }
}

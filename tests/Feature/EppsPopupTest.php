<?php

namespace Tests\Feature;

use App\Models\ClassRoom;
use App\Models\EppsJawaban;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** EPPS sebagai pop-up dari daftar skor: fragmen tanpa kerangka laman, dan simpan dari pop-up kembali ke daftar. */
class EppsPopupTest extends TestCase
{
    use RefreshDatabase;

    private TestParticipant $peserta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $sekolah = School::create(['nama' => 'SMK Popup EPPS']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'XI-B']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas->id,
            'nama' => 'Dewi Popup',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(17)->subMonths(1)->toDateString(),
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => now()->toDateString()]);
        $this->peserta = TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'no_urut' => 1,
            'status' => TestParticipant::STATUS_DRAF,
        ]);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    public function test_fragmen_pop_up_epps_tanpa_kerangka_laman(): void
    {
        $html = $this->actingAs($this->operator())
            ->get(route('skoring.epps.panel', $this->peserta))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-epps', $html);
        $this->assertStringContainsString('id="form-epps"', $html);
        $this->assertStringContainsString('name="dari" value="daftar"', $html);
        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<script src="'.asset('js/epps.js').'"', $html);
    }

    public function test_daftar_skor_membuka_epps_sebagai_pop_up(): void
    {
        $sekolah = $this->peserta->student->school_id;
        $proyek = \App\Models\Project::create(['school_id' => $sekolah, 'nama' => 'Proyek EPPS', 'alat_tes' => ['epps']]);
        $this->peserta->student->update(['project_id' => $proyek->id]);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $sekolah, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee('data-buka-epps="'.htmlspecialchars(route('skoring.epps.panel', [$this->peserta, 'sekolah' => $sekolah, 'projek' => $proyek->id]), ENT_QUOTES).'"', false)
            ->assertSee('id="dialog-epps"', false);
    }

    public function test_simpan_belum_lengkap_dari_pop_up_kembali_ke_daftar_dengan_jumlah_butir_kosong(): void
    {
        $this->actingAs($this->operator())
            ->put(route('skoring.epps.simpan', $this->peserta), [
                'dari' => 'daftar',
                'sekolah' => $this->peserta->student->school_id,
                'kode_norma' => 1,
                'jawaban' => array_replace(array_fill(1, EppsJawaban::JUMLAH_BUTIR, ''), [1 => 'A', 2 => 'B']),
            ])
            ->assertRedirect(route('skoring.index', ['sekolah' => $this->peserta->student->school_id]))
            ->assertSessionHas('status', 'epps-tersimpan')
            ->assertSessionHas('belum_diisi', EppsJawaban::JUMLAH_BUTIR - 2);

        $this->assertDatabaseHas('epps_jawaban', ['test_participant_id' => $this->peserta->id, 'kode_norma' => 1]);
    }

    public function test_simpan_lengkap_dari_pop_up_kembali_ke_daftar(): void
    {
        $jawaban = array_fill(1, EppsJawaban::JUMLAH_BUTIR, 'A');

        $this->actingAs($this->operator())
            ->put(route('skoring.epps.simpan', $this->peserta), [
                'dari' => 'daftar',
                'sekolah' => $this->peserta->student->school_id,
                'kode_norma' => 1,
                'jawaban' => $jawaban,
            ])
            ->assertRedirect(route('skoring.index', ['sekolah' => $this->peserta->student->school_id]))
            ->assertSessionHas('status', 'epps-lengkap');
    }
}

<?php

namespace Tests\Feature;

use App\Models\CfitKunci;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Services\Psikotes\CfitScoringService;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setelah Simpan jawaban dengan semua butir terisi, pengguna kembali ke laman CFIT yang sama (bukan laman lain). */
class CfitSimpanRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_simpan_jawaban_lengkap_kembali_ke_laman_cfit_dengan_pesan(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('operator');

        $sekolah = School::create(['nama' => 'SMA Redirect', 'jenis' => School::JENIS_SEKOLAH]);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nama' => 'Siswa Redirect',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2010-05-12',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);
        $peserta = TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => 1,
        ]);
        CfitKunci::create(['jenis_tes' => '3A', 'kunci' => str_repeat('B.', 50)]);

        $batas = app(CfitScoringService::class)->batasSubtes(config('cfit_kunci.jenis.3A.skala'));
        $jawaban = [];
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $jawaban[$bagian][$nomor] = 'B';
            }
        }

        $respons = $this->actingAs($user)
            ->put(route('skoring.cfit.simpan', $peserta), ['jenis_soal' => '3A', 'jawaban' => $jawaban]);

        $respons->assertRedirect(route('skoring.cfit', $peserta));
        $respons->assertSessionHas('status', 'cfit-tersimpan');
        $respons->assertSessionHas('hasil_cfit', 'tersimpan');

        $this->actingAs($user)
            ->get(route('skoring.cfit', $peserta))
            ->assertOk()
            ->assertSee('Jawaban CFIT berhasil disimpan.')
            ->assertSee('Skor subtes dan IQ tersimpan.');
    }
}

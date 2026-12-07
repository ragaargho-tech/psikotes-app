<?php

namespace Tests\Feature;

use App\Models\CfitKunci;
use App\Models\CfitResult;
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

/** Simpan jawaban CFIT juga menyimpan skor subtes (RS) dari kunci, sehingga status CFIT di SKL-1 bisa lengkap. */
class CfitSimpanSkorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    private function peserta(): TestParticipant
    {
        $sekolah = School::create(['nama' => 'SMA CFIT', 'jenis' => School::JENIS_SEKOLAH]);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nama' => 'Siswa CFIT',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2010-05-12',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'ruang' => 'Lab']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => 1,
        ]);
    }

    /** @return array{jenis_soal: string, jawaban: array<int, array<int, string>>, batas: array<int, int>} */
    private function jawabanSemua(string $huruf): array
    {
        $batas = app(CfitScoringService::class)->batasSubtes(config('cfit_kunci.jenis.3A.skala'));
        $jawaban = [];
        foreach ($batas as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $jawaban[$bagian][$nomor] = $huruf;
            }
        }

        return ['jenis_soal' => '3A', 'jawaban' => $jawaban, 'batas' => $batas];
    }

    public function test_jawaban_cocok_dengan_kunci_kedua_menyimpan_skor_subtes(): void
    {
        $peserta = $this->peserta();
        CfitKunci::create(['jenis_tes' => '3A', 'kunci' => str_repeat('.B', 50)]);
        $data = $this->jawabanSemua('B');

        $this->actingAs($this->operator())
            ->put(route('skoring.cfit.simpan', $peserta), $data)
            ->assertSessionHas('hasil_cfit', fn ($h) => in_array($h, ['tersimpan', 'iq'], true));

        $hasil = CfitResult::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame($data['batas'][1], (int) $hasil->subtes_1);
        $this->assertSame($data['batas'][4], (int) $hasil->subtes_4);
        $this->assertSame(TestParticipant::ALAT_LENGKAP, $peserta->fresh()->statusAlatTes('cfit', 15));
    }

    public function test_tanpa_kunci_skor_tidak_disimpan(): void
    {
        $peserta = $this->peserta();

        $this->actingAs($this->operator())
            ->put(route('skoring.cfit.simpan', $peserta), $this->jawabanSemua('A'))
            ->assertSessionHas('hasil_cfit', 'kunci');

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $peserta->id]);
    }

    public function test_jawaban_belum_lengkap_tidak_menyimpan_skor(): void
    {
        $peserta = $this->peserta();
        CfitKunci::create(['jenis_tes' => '3A', 'kunci' => str_repeat('A.', 50)]);
        $data = $this->jawabanSemua('A');
        unset($data['jawaban'][1][1]);

        $this->actingAs($this->operator())
            ->put(route('skoring.cfit.simpan', $peserta), $data)
            ->assertSessionHas('hasil_cfit', 'jawaban');

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $peserta->id]);
        $this->assertDatabaseHas('cfit_jawaban', ['test_participant_id' => $peserta->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CfitJawaban;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CfitJawabanTest extends TestCase
{
    use RefreshDatabase;

    private function peserta(): TestParticipant
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);

        $sekolah = School::create(['nama' => 'SMK CFIT', 'jenis' => School::JENIS_SEKOLAH]);
        $siswa = Student::create(['school_id' => $sekolah->id, 'nama' => 'Siswa CFIT', 'jenis_kelamin' => 'L']);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
        ]);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    /** @return array<int, array<int, string>> jawaban per bagian dan nomor, bagian 1–4 (13, 14, 13, 10 soal) */
    private function jawabanPenuh(string $huruf = 'C'): array
    {
        $data = [];
        foreach ([1 => 13, 2 => 14, 3 => 13, 4 => 10] as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $data[$bagian][$nomor] = $huruf;
            }
        }

        return $data;
    }

    public function test_jawaban_tersimpan_dan_dimuat_ulang(): void
    {
        $peserta = $this->peserta();
        $user = $this->operator();

        $this->actingAs($user)->put(route('skoring.cfit.simpan', [$peserta]), [
            'jenis_soal' => '3A',
            'jawaban' => $this->jawabanPenuh('c'),
        ])->assertRedirect(route('skoring.cfit', [$peserta]))
            ->assertSessionHas('status', 'cfit-tersimpan');

        $simpan = CfitJawaban::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame(str_repeat('C', 50), $simpan->jawaban);
        $this->assertSame('skala 3', $simpan->skala);

        $html = $this->actingAs($user)->get(route('skoring.cfit', [$peserta]))->assertOk()->getContent();
        $this->assertStringContainsString('Terisi 50 dari 50 butir', $html);
        $this->assertStringContainsString('value="C"', $html);
    }

    public function test_butir_kosong_disimpan_sebagai_titik(): void
    {
        $peserta = $this->peserta();
        $jawaban = $this->jawabanPenuh('A');
        $jawaban[1][1] = '';
        $jawaban[4][10] = '';

        $this->actingAs($this->operator())->put(route('skoring.cfit.simpan', [$peserta]), [
            'jenis_soal' => '3A',
            'jawaban' => $jawaban,
        ])->assertSessionHas('belum_diisi', 2);

        $simpan = CfitJawaban::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame('.', $simpan->jawaban[0]);
        $this->assertSame('.', $simpan->jawaban[49]);
        $this->assertSame(48, substr_count($simpan->jawaban, 'A'));
    }

    public function test_huruf_selain_a_sampai_e_ditolak(): void
    {
        $peserta = $this->peserta();
        $jawaban = $this->jawabanPenuh('A');
        $jawaban[1][1] = 'F';

        $this->actingAs($this->operator())->put(route('skoring.cfit.simpan', [$peserta]), [
            'jenis_soal' => '3A',
            'jawaban' => $jawaban,
        ])->assertSessionHasErrors(['jawaban.1.1']);

        $this->assertDatabaseMissing('cfit_jawaban', ['test_participant_id' => $peserta->id]);
    }

    public function test_jenis_soal_tidak_dikenal_ditolak(): void
    {
        $peserta = $this->peserta();

        $this->actingAs($this->operator())->put(route('skoring.cfit.simpan', [$peserta]), [
            'jenis_soal' => '9Z',
            'jawaban' => $this->jawabanPenuh('A'),
        ])->assertSessionHasErrors(['jenis_soal']);
    }
}

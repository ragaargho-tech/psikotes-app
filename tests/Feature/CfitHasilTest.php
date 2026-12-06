<?php

namespace Tests\Feature;

use App\Models\CfitKunci;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CfitHasilTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_memuat_kunci_tabel_b_dan_kolom_usia(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('operator');

        $sekolah = School::create(['nama' => 'SMK Hasil', 'jenis' => School::JENIS_SEKOLAH]);
        // Usia saat tes 16 tahun 7 bulan (199 bulan): kolom kelompok 16;0 (indeks 4).
        $siswa = Student::create([
            'school_id' => $sekolah->id, 'nama' => 'Siswa Hasil', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2010-05-01',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03']);
        $peserta = TestParticipant::create([
            'test_session_id' => $sesi->id, 'student_id' => $siswa->id, 'status' => TestParticipant::STATUS_DRAF,
        ]);

        $kunci = str_repeat('A', 50);
        CfitKunci::create(['jenis_tes' => '3A', 'kunci' => $kunci]);

        $html = $this->actingAs($user)->get(route('skoring.cfit', [$peserta]))->assertOk()->getContent();

        $this->assertStringContainsString('"kunci":"'.$kunci.'"', $html);
        $this->assertStringContainsString('"kolom":4', $html);
        $this->assertStringContainsString('"skor_total":31', $html);
        $this->assertStringContainsString('data-hasil="iq"', $html);
        $this->assertStringContainsString('id="hasil-peringatan"', $html);
    }
}

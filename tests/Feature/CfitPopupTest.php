<?php

namespace Tests\Feature;

use App\Models\CfitKunci;
use App\Models\CfitResult;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CFIT sebagai pop-up dari daftar skor, mode +Hasil (hasil manual), dan NISN serta tanggal tes di CFIT 1. */
class CfitPopupTest extends TestCase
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

        $sekolah = School::create(['nama' => 'SMA Popup']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'nisn' => '1234567890',
            'nama' => 'Siswa Popup',
            'jenis_kelamin' => 'P',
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

    public function test_fragmen_pop_up_memuat_nisn_tanggal_tes_dan_dua_mode_tanpa_kerangka_laman(): void
    {
        $html = $this->actingAs($this->operator)
            ->get(route('skoring.cfit.panel', $this->peserta))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('1234567890', $html);
        $this->assertStringContainsString('Tanggal tes', $html);
        $this->assertStringContainsString('3 Desember 2026', $html);
        $this->assertStringContainsString('data-mode-pilih', $html);
        $this->assertStringContainsString('value="pilihan"', $html);
        $this->assertStringContainsString('value="hasil"', $html);
        $this->assertStringContainsString('id="form-hasil"', $html);
        $this->assertStringNotContainsString('<html', $html);
    }

    public function test_hasil_manual_menyimpan_rs_dan_iq_lalu_kembali_ke_daftar_skor(): void
    {
        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.hasil', $this->peserta), [
                'dari' => 'daftar',
                'subtes_1' => 10,
                'subtes_2' => 11,
                'subtes_3' => 9,
                'subtes_4' => 6,
                'iq_manual' => 104,
            ])
            ->assertRedirect(route('skoring.index'))
            ->assertSessionHas('status', 'cfit-hasil-tersimpan');

        $hasil = CfitResult::where('test_participant_id', $this->peserta->id)->firstOrFail();
        $this->assertSame(10, (int) $hasil->subtes_1);
        $this->assertSame(6, (int) $hasil->subtes_4);
        $this->assertSame(104, (int) $hasil->iq_manual);
        $this->assertSame(TestParticipant::ALAT_LENGKAP, $this->peserta->fresh()->statusAlatTes('cfit', 15));
    }

    public function test_hasil_manual_menolak_rs_melebihi_jumlah_soal_subtes(): void
    {
        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.hasil', $this->peserta), [
                'subtes_1' => 14, // subtes 1 maksimal 13
                'subtes_2' => 0,
                'subtes_3' => 0,
                'subtes_4' => 0,
            ])
            ->assertSessionHasErrors(['subtes_1']);

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $this->peserta->id]);
    }

    public function test_simpan_jawaban_dari_pop_up_kembali_ke_daftar_skor(): void
    {
        CfitKunci::create(['jenis_tes' => '3A', 'kunci' => str_repeat('B.', 50)]);
        $jawaban = [];
        foreach ([1 => 13, 2 => 14, 3 => 13, 4 => 10] as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $jawaban[$bagian][$nomor] = 'B';
            }
        }

        $this->actingAs($this->operator)
            ->put(route('skoring.cfit.simpan', $this->peserta), [
                'dari' => 'daftar',
                'jenis_soal' => '3A',
                'jawaban' => $jawaban,
            ])
            ->assertRedirect(route('skoring.index'))
            ->assertSessionHas('status', 'cfit-tersimpan');
    }

    public function test_daftar_skor_memuat_tombol_pop_up_cfit_dan_notifikasi(): void
    {
        // Daftar hanya menampilkan peserta bila ada filter; tombol membawa filter itu ke pop-up.
        $sekolah = $this->peserta->student->school_id;
        $proyek = \App\Models\Project::create(['school_id' => $sekolah, 'nama' => 'Proyek CFIT', 'alat_tes' => ['cfit']]);
        $this->peserta->student->update(['project_id' => $proyek->id]);
        $this->actingAs($this->operator)
            ->withSession(['status' => 'cfit-hasil-tersimpan'])
            ->get(route('skoring.index', ['sekolah' => $sekolah, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee('data-buka-cfit="'.htmlspecialchars(route('skoring.cfit.panel', [$this->peserta, 'sekolah' => $sekolah, 'projek' => $proyek->id]), ENT_QUOTES).'"', false)
            ->assertSee('id="dialog-cfit"', false)
            ->assertSee('Hasil CFIT berhasil disimpan.');
    }
}

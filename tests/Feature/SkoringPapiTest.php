<?php

namespace Tests\Feature;

use App\Models\ClassRoom;
use App\Models\PapiJawaban;
use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use App\Support\PapiStandar;
use Database\Seeders\PapiKamusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PAPI Kostick: pop-up dan laman penuh, input angka 0-9, PAPI Standar dari rumus Excel, simpan, dan status. */
class SkoringPapiTest extends TestCase
{
    use RefreshDatabase;

    private TestParticipant $peserta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PapiKamusSeeder::class);

        $sekolah = School::create(['nama' => 'SMK Popup PAPI']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'XII-A']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas->id,
            'nama' => 'Rani Papi',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(18)->subMonths(1)->toDateString(),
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

    /** Isi untuk semua 20 butir; $isi berisi nomor butir => angka. */
    private function jawaban(array $isi = []): array
    {
        return array_replace(array_fill(1, PapiJawaban::JUMLAH, ''), $isi);
    }

    public function test_fragmen_pop_up_papi_berisi_20_kode_berurutan_tanpa_kerangka_laman(): void
    {
        $html = $this->actingAs($this->operator())
            ->get(route('skoring.papi.panel', $this->peserta))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-papi', $html);
        $this->assertStringContainsString('id="form-papi"', $html);
        $this->assertStringContainsString('name="dari" value="daftar"', $html);
        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<script src="'.asset('js/papi.js').'"', $html);

        // Kode tampil berurutan dalam urutan yang diminta, di tab input dan di PAPI Standar.
        $kode = array_map(fn ($k) => 'PAPI_'.$k, PapiJawaban::KODE);
        $this->assertSeeInOrderHtml($html, $kode);
        $this->assertSame(40, substr_count($html, 'class="papi-nomor"'));
        $this->assertSame(8, substr_count($html, 'class="papi-kolom"'));
        $this->assertStringContainsString('inputmode="numeric"', $html);
        $this->assertStringContainsString('>PAPI Standar<', $html);
    }

    /** Memastikan setiap penanda muncul berurutan di HTML. */
    private function assertSeeInOrderHtml(string $html, array $penanda): void
    {
        $posisi = -1;
        foreach ($penanda as $p) {
            $baru = strpos($html, '>'.$p.'<', $posisi + 1);
            $this->assertNotFalse($baru, "Kode {$p} tidak ditemukan berurutan.");
            $posisi = $baru;
        }
    }

    public function test_laman_penuh_papi_bisa_dibuka(): void
    {
        $this->actingAs($this->operator())
            ->get(route('skoring.papi', $this->peserta))
            ->assertOk()
            ->assertSee('data-papi', false)
            ->assertSee('papi.js', false);
    }

    public function test_daftar_skor_membuka_papi_sebagai_pop_up_bila_proyek_punya_papi(): void
    {
        $sekolah = $this->peserta->student->school_id;
        $proyek = Project::create(['school_id' => $sekolah, 'nama' => 'Proyek PAPI', 'alat_tes' => ['papi_kostick']]);
        $this->peserta->student->update(['project_id' => $proyek->id]);

        $this->actingAs($this->operator())
            ->get(route('skoring.index', ['sekolah' => $sekolah, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee('data-buka-papi="'.htmlspecialchars(route('skoring.papi.panel', [$this->peserta, 'sekolah' => $sekolah, 'projek' => $proyek->id]), ENT_QUOTES).'"', false)
            ->assertSee('id="dialog-papi"', false);
    }

    public function test_simpan_belum_lengkap_dari_pop_up_kembali_ke_daftar_dengan_jumlah_kosong(): void
    {
        $sekolah = $this->peserta->student->school_id;

        $this->actingAs($this->operator())
            ->put(route('skoring.papi.simpan', $this->peserta), [
                'dari' => 'daftar',
                'sekolah' => $sekolah,
                'jawaban' => $this->jawaban([1 => '5', 2 => '0']),
            ])
            ->assertRedirect(route('skoring.index', ['sekolah' => $sekolah]))
            ->assertSessionHas('status', 'papi-tersimpan')
            ->assertSessionHas('belum_diisi', PapiJawaban::JUMLAH - 2);

        $this->assertDatabaseHas('papi_jawaban', [
            'test_participant_id' => $this->peserta->id,
            'jawaban' => '50'.str_repeat('.', PapiJawaban::JUMLAH - 2),
        ]);
    }

    public function test_simpan_lengkap_dari_laman_penuh_kembali_ke_laman_papi(): void
    {
        $sekolah = $this->peserta->student->school_id;
        $jawaban = array_fill(1, PapiJawaban::JUMLAH, '7');

        $this->actingAs($this->operator())
            ->put(route('skoring.papi.simpan', $this->peserta), [
                'sekolah' => $sekolah,
                'jawaban' => $jawaban,
            ])
            ->assertRedirect(route('skoring.papi', [$this->peserta, 'sekolah' => $sekolah]))
            ->assertSessionHas('status', 'papi-lengkap');

        $this->assertDatabaseHas('papi_jawaban', [
            'test_participant_id' => $this->peserta->id,
            'jawaban' => str_repeat('7', PapiJawaban::JUMLAH),
        ]);
    }

    public function test_input_selain_satu_angka_0_sampai_9_ditolak(): void
    {
        $sekolah = $this->peserta->student->school_id;

        foreach (['A', '10', 'ab', '-1'] as $salah) {
            $this->actingAs($this->operator())
                ->from(route('skoring.papi', [$this->peserta, 'sekolah' => $sekolah]))
                ->put(route('skoring.papi.simpan', $this->peserta), [
                    'sekolah' => $sekolah,
                    'jawaban' => $this->jawaban([1 => $salah]),
                ])
                ->assertSessionHasErrors('jawaban.1');
        }

        $this->assertDatabaseCount('papi_jawaban', 0);
    }

    public function test_papi_standar_sama_dengan_rumus_excel_untuk_baris_contoh(): void
    {
        // Mentah baris 4 file Excel, urut G L I T V | S R D C E | N A P X B | O Z K F W, dan skor standar hasil rumus AI-BB.
        $standar = PapiStandar::untuk('52338'.'42882'.'73566'.'33426');

        $hasilExcel = ['G' => 5, 'S' => 3, 'R' => 4, 'D' => 3, 'C' => 3, 'E' => 4, 'N' => 5, 'A' => 2, 'X' => 4, 'B' => 5, 'O' => 3, 'Z' => 3, 'K' => 5];
        foreach ($hasilExcel as $kode => $nilai) {
            $baris = collect($standar)->firstWhere('kode', $kode);
            $this->assertSame($nilai, $baris['standar'], "PAPI_{$kode}");
            $this->assertTrue($baris['rumusAda']);
        }

        // Kode yang belum ada di kamus (L, I, T, V, P, W) tetap kosong, tidak dihitung. F sudah ada di kamus.
        foreach (['L', 'I', 'T', 'V', 'P', 'W'] as $kode) {
            $baris = collect($standar)->firstWhere('kode', $kode);
            $this->assertFalse($baris['rumusAda'], "PAPI_{$kode}");
            $this->assertNull($baris['standar']);
        }
    }

    public function test_status_papi_belum_sebagian_dan_lengkap(): void
    {
        $this->assertSame(TestParticipant::ALAT_BELUM, $this->peserta->fresh()->statusAlatTes('papi_kostick', 0));

        PapiJawaban::create([
            'test_participant_id' => $this->peserta->id,
            'jawaban' => str_repeat('.', PapiJawaban::JUMLAH),
        ]);
        $this->assertSame(TestParticipant::ALAT_BELUM, $this->peserta->fresh()->statusAlatTes('papi_kostick', 0));

        PapiJawaban::where('test_participant_id', $this->peserta->id)->update(['jawaban' => '5'.str_repeat('.', 19)]);
        $this->assertSame(TestParticipant::ALAT_SEBAGIAN, $this->peserta->fresh()->statusAlatTes('papi_kostick', 0));

        PapiJawaban::where('test_participant_id', $this->peserta->id)->update(['jawaban' => str_repeat('3', PapiJawaban::JUMLAH)]);
        $this->assertSame(TestParticipant::ALAT_LENGKAP, $this->peserta->fresh()->statusAlatTes('papi_kostick', 0));
    }

    public function test_reset_jawaban_peserta_menghapus_jawaban_papi(): void
    {
        PapiJawaban::create([
            'test_participant_id' => $this->peserta->id,
            'jawaban' => str_repeat('4', PapiJawaban::JUMLAH),
        ]);

        $this->actingAs($this->operator())
            ->delete(route('skoring.reset', $this->peserta), ['konfirmasi' => 'HAPUS'])
            ->assertSessionHas('status', 'jawaban-direset');

        $this->assertDatabaseMissing('papi_jawaban', ['test_participant_id' => $this->peserta->id]);
    }
}

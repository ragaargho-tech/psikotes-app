<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\EppsScore;
use App\Models\EppsVariable;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasilInputTest extends TestCase
{
    use RefreshDatabase;

    private TestParticipant $participant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class, CfitNormSeeder::class]);

        $sekolah = School::create(['nama' => 'SMA Uji']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A']);
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas->id,
            'nis' => '42',
            'nisn' => '9988776655',
            'nama' => 'Nama Rahasia Siswa',
            'jenis_kelamin' => 'P',
        ]);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => now()->toDateString()]);

        $this->participant = TestParticipant::create([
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

    /** @return array<string, mixed> */
    private function dataLengkap(array $ubahan = []): array
    {
        $kategori = EppsVariable::query()->pluck('kode')->mapWithKeys(fn ($kode) => [$kode => 'Sedang'])->all();

        $data = [
            'versi' => $this->participant->fresh()->updated_at->format('Y-m-d H:i:s'),
            'cfit' => ['subtes_1' => 10, 'subtes_2' => 12, 'subtes_3' => 8, 'subtes_4' => 9, 'iq_manual' => 100],
            'epps' => ['skor_match' => 11, 'kode_norma' => 1, 'kategori' => $kategori],
            'gaya' => ['visual' => 10, 'auditori' => 10, 'kinestetik' => 10],
            'minat' => ['minat_1' => 'R', 'minat_2' => 'I', 'minat_3' => 'A', 'konsistensi' => 'Tinggi'],
        ];

        return array_replace_recursive($data, $ubahan);
    }

    public function test_operator_menyimpan_hasil_lengkap_satu_peserta(): void
    {
        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap())
            ->assertRedirect(route('skoring.edit', $this->participant))
            ->assertSessionHas('status', 'hasil-tersimpan');

        $this->assertDatabaseHas('cfit_results', ['test_participant_id' => $this->participant->id, 'iq_manual' => 100]);
        $this->assertDatabaseHas('epps_results', [
            'test_participant_id' => $this->participant->id,
            'konsistensi_kategori' => 'Cukup Jujur',
        ]);
        $this->assertSame(15, EppsScore::whereHas('eppsResult', fn ($q) => $q->where('test_participant_id', $this->participant->id))->count());
        $this->assertDatabaseHas('learning_style_results', ['test_participant_id' => $this->participant->id, 'visual' => 10]);
        $this->assertDatabaseHas('interest_results', ['test_participant_id' => $this->participant->id, 'minat_1' => 'R']);
    }

    public function test_audit_log_tidak_memuat_nama_atau_nisn(): void
    {
        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap());

        $log = AuditLog::where('aksi', 'simpan_hasil')->firstOrFail();
        $isi = json_encode([$log->data_lama, $log->data_baru]);

        $this->assertStringNotContainsString('Nama Rahasia Siswa', $isi);
        $this->assertStringNotContainsString('9988776655', $isi);
    }

    public function test_jumlah_gaya_belajar_selain_tiga_puluh_ditolak(): void
    {
        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap(['gaya' => ['visual' => 10, 'auditori' => 10, 'kinestetik' => 9]]))
            ->assertSessionHasErrors('gaya');

        $this->assertDatabaseMissing('learning_style_results', ['test_participant_id' => $this->participant->id]);
    }

    public function test_kategori_epps_di_luar_daftar_ditolak(): void
    {
        $kode = EppsVariable::query()->orderBy('urutan')->value('kode');

        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap(['epps' => ['kategori' => [$kode => 'Rebdah']]]))
            ->assertSessionHasErrors("epps.kategori.$kode");

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $this->participant->id]);
    }

    public function test_versi_lama_ditolak_tanpa_menyimpan_apa_pun(): void
    {
        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap(['versi' => '2000-01-01 00:00:00']))
            ->assertSessionHasErrors('versi');

        $this->assertDatabaseMissing('cfit_results', ['test_participant_id' => $this->participant->id]);
    }

    public function test_peserta_yang_sudah_bukan_draf_tidak_bisa_diisi(): void
    {
        $this->participant->update(['status' => TestParticipant::STATUS_SIAP_DITELAAH]);

        $this->actingAs($this->operator())
            ->put(route('skoring.update', $this->participant), $this->dataLengkap())
            ->assertForbidden();
    }

    public function test_asesor_tidak_bisa_mengisi_hasil(): void
    {
        $asesor = User::factory()->create();
        $asesor->assignRole('asesor');

        $this->actingAs($asesor)
            ->get(route('skoring.edit', $this->participant))
            ->assertForbidden();
    }
}

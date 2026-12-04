<?php

namespace Tests\Feature;

use App\Models\ClassRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Filter halaman Skor (jenis institusi, nama institusi, kelas) dan filter yang dipertahankan di halaman Siswa. */
class SkorFilterTest extends TestCase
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

    /** Peserta draf di sekolah (dan kelas) tertentu, dengan sesi tes yang sama. */
    private function peserta(string $namaSiswa, School $sekolah, ?ClassRoom $kelas = null): TestParticipant
    {
        $siswa = Student::create([
            'school_id' => $sekolah->id,
            'class_id' => $kelas?->id,
            'nama' => $namaSiswa,
            'jenis_kelamin' => 'L',
        ]);
        $sesi = TestSession::firstOrCreate(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03'], ['ruang' => 'Lab']);

        return TestParticipant::create([
            'test_session_id' => $sesi->id,
            'student_id' => $siswa->id,
            'status' => TestParticipant::STATUS_DRAF,
            'no_urut' => TestParticipant::where('test_session_id', $sesi->id)->count() + 1,
        ]);
    }

    // ---------------------------------------------------------------- Skor

    public function test_menu_entri_hasil_sekarang_bernama_skor(): void
    {
        $this->actingAs($this->operator())->get(route('skoring.index'))
            ->assertOk()
            ->assertSee('>Skor<', false)
            ->assertDontSee('Entri hasil</span>', false);
    }

    public function test_daftar_peserta_belum_muncul_sebelum_ada_filter(): void
    {
        $sekolah = School::create(['nama' => 'SMA Skor']);
        $this->peserta('Siswa Tersembunyi', $sekolah);

        $this->actingAs($this->operator())->get(route('skoring.index'))
            ->assertOk()
            ->assertSee('Pilih minimal satu filter')
            ->assertDontSee('Siswa Tersembunyi');
    }

    public function test_filter_jenis_institusi_hanya_menampilkan_peserta_dari_jenis_itu(): void
    {
        $sekolah = School::create(['nama' => 'SMA Jenis', 'jenis' => School::JENIS_SEKOLAH]);
        $perorangan = School::create(['nama' => 'Bu Ani', 'jenis' => School::JENIS_PERORANGAN]);
        $this->peserta('Siswa Sekolah', $sekolah);
        $this->peserta('Siswa Perorangan', $perorangan);

        $this->actingAs($this->operator())->get(route('skoring.index', ['jenis' => School::JENIS_PERORANGAN]))
            ->assertOk()
            ->assertSee('Siswa Perorangan')
            ->assertDontSee('Siswa Sekolah');
    }

    public function test_filter_nama_institusi_dan_kelas_dipakai_bersama(): void
    {
        $sekolahA = School::create(['nama' => 'SMA A']);
        $sekolahB = School::create(['nama' => 'SMA B']);
        $kelasA1 = ClassRoom::create(['school_id' => $sekolahA->id, 'nama' => 'X-1']);
        $kelasA2 = ClassRoom::create(['school_id' => $sekolahA->id, 'nama' => 'X-2']);
        $this->peserta('Siswa X1', $sekolahA, $kelasA1);
        $this->peserta('Siswa X2', $sekolahA, $kelasA2);
        $this->peserta('Siswa B', $sekolahB);

        $operator = $this->operator();

        $this->actingAs($operator)->get(route('skoring.index', ['sekolah' => $sekolahA->id]))
            ->assertSee('Siswa X1')->assertSee('Siswa X2')->assertDontSee('Siswa B');

        $this->actingAs($operator)->get(route('skoring.index', ['sekolah' => $sekolahA->id, 'kelas' => $kelasA1->id]))
            ->assertSee('Siswa X1')->assertDontSee('Siswa X2')->assertDontSee('Siswa B');
    }

    public function test_kelas_dari_institusi_lain_diabaikan(): void
    {
        $sekolahA = School::create(['nama' => 'SMA A']);
        $sekolahB = School::create(['nama' => 'SMA B']);
        $kelasB = ClassRoom::create(['school_id' => $sekolahB->id, 'nama' => 'X-B']);
        $this->peserta('Siswa A', $sekolahA);

        $this->actingAs($this->operator())->get(route('skoring.index', ['sekolah' => $sekolahA->id, 'kelas' => $kelasB->id]))
            ->assertOk()
            ->assertSee('Siswa A');
    }

    public function test_peserta_yang_sudah_final_tidak_muncul_di_daftar_skor(): void
    {
        $sekolah = School::create(['nama' => 'SMA Final']);
        $peserta = $this->peserta('Siswa Final', $sekolah);
        $peserta->update(['status' => TestParticipant::STATUS_FINAL]);

        $this->actingAs($this->operator())->get(route('skoring.index', ['sekolah' => $sekolah->id]))
            ->assertOk()
            ->assertDontSee('Siswa Final');
    }

    // ---------------------------------------------------------------- Siswa: filter dipertahankan setelah simpan

    public function test_setelah_simpan_siswa_filter_sekolah_dan_kelas_tetap_terpilih(): void
    {
        $sekolah = School::create(['nama' => 'SMA Tetap']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A']);

        $this->actingAs($this->operator())
            ->post(route('peserta.store'), [
                'sekolah' => $sekolah->id,
                'kelas' => $kelas->id,
                'cari' => 'Dummy',
                'school_id' => $sekolah->id,
                'class_id' => $kelas->id,
                'nama' => 'Siswa Baru',
                'nisn' => '0000000003',
                'jenis_kelamin' => 'P',
            ])
            ->assertRedirect(route('peserta.index', ['sekolah' => $sekolah->id, 'kelas' => $kelas->id, 'cari' => 'Dummy']))
            ->assertSessionHas('status', 'siswa-tersimpan');
    }

    public function test_formulir_siswa_membawa_filter_sebagai_isian_tersembunyi(): void
    {
        $sekolah = School::create(['nama' => 'SMA Bawa']);

        $this->actingAs($this->operator())->get(route('peserta.index', ['sekolah' => $sekolah->id]))
            ->assertOk()
            ->assertSee('<input type="hidden" name="sekolah" value="'.$sekolah->id.'">', false);
    }

    // ---------------------------------------------------------------- jenis institusi

    public function test_jenis_institusi_tersimpan_dan_bisa_diubah(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->post(route('institusi.store'), ['nama' => 'Bu Sari', 'jenis' => School::JENIS_PERORANGAN])
            ->assertSessionHasNoErrors();
        $sekolah = School::where('nama', 'Bu Sari')->firstOrFail();
        $this->assertSame(School::JENIS_PERORANGAN, $sekolah->jenis);

        $this->actingAs($operator)->put(route('institusi.update', $sekolah), ['nama' => 'Bu Sari', 'jenis' => School::JENIS_SEKOLAH])
            ->assertSessionHasNoErrors();
        $this->assertSame(School::JENIS_SEKOLAH, $sekolah->fresh()->jenis);
    }

    public function test_jenis_institusi_harus_sekolah_atau_perorangan(): void
    {
        $this->actingAs($this->operator())->post(route('institusi.store'), ['nama' => 'Lainnya', 'jenis' => 'lembaga'])
            ->assertSessionHasErrors('jenis');
    }

    public function test_data_lama_institusi_otomatis_berjenis_sekolah(): void
    {
        $sekolah = School::create(['nama' => 'SMA Lama']);

        $this->assertSame(School::JENIS_SEKOLAH, $sekolah->fresh()->jenis);
    }
}

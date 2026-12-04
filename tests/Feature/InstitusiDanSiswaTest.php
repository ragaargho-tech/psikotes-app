<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Data institusi (INS-1, INS-2) serta ubah dan hapus siswa (PSR-1, PSR-2). */
class InstitusiDanSiswaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function pengguna(string $peran = 'operator'): User
    {
        $user = User::factory()->create();
        $user->assignRole($peran);

        return $user;
    }

    private function siswa(School $sekolah, string $nama = 'Siswa Dummy'): Student
    {
        return Student::create(['school_id' => $sekolah->id, 'nama' => $nama, 'jenis_kelamin' => 'L', 'nisn' => '0000000001']);
    }

    // ---------------------------------------------------------------- akses dan tampilan

    #[DataProvider('peranTanpaAkses')]
    public function test_hanya_operator_dan_admin_yang_bisa_membuka_data_institusi(string $peran): void
    {
        $this->actingAs($this->pengguna($peran))->get(route('institusi.index'))->assertForbidden();
    }

    /** @return array<string, array<int, string>> */
    public static function peranTanpaAkses(): array
    {
        return ['skorer' => ['skorer'], 'asesor' => ['asesor'], 'kepala_lab' => ['kepala_lab']];
    }

    public function test_menu_institusi_ada_di_sidebar_bagian_data(): void
    {
        $this->actingAs($this->pengguna())->get(route('institusi.index'))
            ->assertOk()
            ->assertSeeInOrder(['DATA', 'Institusi', 'Siswa'])
            ->assertSee('href="'.route('institusi.index').'"', false);
    }

    public function test_halaman_institusi_punya_formulir_daftar_ikon_aksi_dan_popup_konfirmasi(): void
    {
        $sekolah = School::create(['nama' => 'SMA Dummy', 'alamat' => 'Jl. Contoh 1']);

        $this->actingAs($this->pengguna())->get(route('institusi.index'))
            ->assertOk()
            ->assertSee('data-area="INS-1"', false)
            ->assertSee('data-area="INS-2"', false)
            ->assertSee('Tambah institusi')
            ->assertSee('SMA Dummy')
            ->assertSee('data-lucide="pencil"', false)
            ->assertSee('data-lucide="trash-2"', false)
            ->assertSee('data-hapus-url="'.route('institusi.destroy', $sekolah).'"', false)
            ->assertSee('id="dialog-hapus"', false);
    }

    public function test_halaman_siswa_punya_ikon_ubah_hapus_dan_popup_konfirmasi(): void
    {
        $siswa = $this->siswa(School::create(['nama' => 'SMA Dummy']));

        $this->actingAs($this->pengguna())->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('href="'.route('peserta.edit', $siswa).'"', false)
            ->assertSee('data-hapus-url="'.route('peserta.destroy', $siswa).'"', false)
            ->assertSee('id="dialog-hapus"', false);
    }

    // ---------------------------------------------------------------- institusi

    public function test_tambah_institusi_dan_tercatat_di_audit_log(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('institusi.store'), ['nama' => 'SMK Dummy', 'alamat' => 'Malang'])
            ->assertRedirect(route('institusi.index'))
            ->assertSessionHas('status', 'institusi-tersimpan');

        $this->assertDatabaseHas('schools', ['nama' => 'SMK Dummy', 'alamat' => 'Malang']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_institusi', 'tabel' => 'schools']);
    }

    public function test_nama_institusi_wajib_dan_tidak_boleh_kembar(): void
    {
        School::create(['nama' => 'SMA Dummy']);
        $operator = $this->pengguna();

        $this->actingAs($operator)->post(route('institusi.store'), ['nama' => ''])->assertSessionHasErrors('nama');
        $this->actingAs($operator)->post(route('institusi.store'), ['nama' => 'SMA Dummy'])->assertSessionHasErrors('nama');
        $this->assertSame(1, School::count());
    }

    public function test_ubah_institusi_mengisi_formulir_lalu_menyimpan(): void
    {
        $sekolah = School::create(['nama' => 'SMA Lama']);
        $operator = $this->pengguna();

        $this->actingAs($operator)->get(route('institusi.edit', $sekolah))
            ->assertOk()
            ->assertSee('Ubah institusi')
            ->assertSee('value="SMA Lama"', false)
            ->assertSee('Simpan perubahan');

        // Nama sendiri tidak dianggap kembar saat diubah.
        $this->actingAs($operator)->put(route('institusi.update', $sekolah), ['nama' => 'SMA Lama', 'alamat' => 'Batu'])->assertSessionHasNoErrors();
        $this->actingAs($operator)->put(route('institusi.update', $sekolah), ['nama' => 'SMA Baru'])
            ->assertRedirect(route('institusi.index'))
            ->assertSessionHas('status', 'institusi-diubah');

        $this->assertSame('SMA Baru', $sekolah->fresh()->nama);
        $this->assertSame(['nama' => 'SMA Lama', 'alamat' => 'Batu', 'jenis' => 'sekolah'], AuditLog::where('aksi', 'ubah_institusi')->latest('id')->first()->data_lama);
    }

    public function test_hapus_institusi_kosong_ikut_menghapus_kelasnya(): void
    {
        $sekolah = School::create(['nama' => 'SMA Kosong']);
        ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A']);

        $this->actingAs($this->pengguna())->delete(route('institusi.destroy', $sekolah))
            ->assertRedirect(route('institusi.index'))
            ->assertSessionHas('status', 'institusi-dihapus');

        $this->assertDatabaseMissing('schools', ['id' => $sekolah->id]);
        $this->assertDatabaseMissing('classes', ['school_id' => $sekolah->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hapus_institusi', 'record_id' => $sekolah->id]);
    }

    public function test_institusi_yang_masih_punya_siswa_tidak_bisa_dihapus(): void
    {
        $sekolah = School::create(['nama' => 'SMA Berisi']);
        $this->siswa($sekolah);

        $this->actingAs($this->pengguna())->delete(route('institusi.destroy', $sekolah))
            ->assertRedirect(route('institusi.index'))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('schools', ['id' => $sekolah->id]);
    }

    // ---------------------------------------------------------------- siswa

    public function test_ubah_siswa_mengisi_formulir_dan_audit_log_tanpa_nama_atau_nisn(): void
    {
        $sekolah = School::create(['nama' => 'SMA Dummy']);
        $siswa = $this->siswa($sekolah, 'Nama Lama Dummy');
        $operator = $this->pengguna();

        $this->actingAs($operator)->get(route('peserta.edit', $siswa))
            ->assertOk()
            ->assertSee('Ubah siswa')
            ->assertSee('value="Nama Lama Dummy"', false);

        $this->actingAs($operator)->put(route('peserta.update', $siswa), [
            'school_id' => $sekolah->id,
            'nama' => 'Nama Baru Dummy',
            'nisn' => '0000000002',
            'jenis_kelamin' => 'P',
        ])->assertRedirect(route('peserta.index'))->assertSessionHas('status', 'siswa-diubah');

        $siswa->refresh();
        $this->assertSame('Nama Baru Dummy', $siswa->nama);
        $this->assertSame('P', $siswa->jenis_kelamin);

        $log = AuditLog::where('aksi', 'ubah_siswa')->firstOrFail();
        $isiLog = json_encode([$log->data_lama, $log->data_baru]);
        $this->assertStringNotContainsString('Dummy', $isiLog);
        $this->assertStringNotContainsString('0000000002', $isiLog);
        $this->assertContains('nama', $log->data_baru['kolom']);
    }

    public function test_hapus_siswa_yang_belum_ikut_tes(): void
    {
        $siswa = $this->siswa(School::create(['nama' => 'SMA Dummy']));

        $this->actingAs($this->pengguna())->delete(route('peserta.destroy', $siswa))
            ->assertRedirect(route('peserta.index'))
            ->assertSessionHas('status', 'siswa-dihapus');

        $this->assertDatabaseMissing('students', ['id' => $siswa->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hapus_siswa', 'record_id' => $siswa->id, 'data_baru' => null]);
    }

    public function test_siswa_yang_sudah_terdaftar_di_sesi_tes_tidak_bisa_dihapus(): void
    {
        $sekolah = School::create(['nama' => 'SMA Dummy']);
        $siswa = $this->siswa($sekolah);
        $sesi = TestSession::create(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03']);
        TestParticipant::create(['test_session_id' => $sesi->id, 'student_id' => $siswa->id, 'status' => TestParticipant::STATUS_DRAF]);

        $this->actingAs($this->pengguna())->delete(route('peserta.destroy', $siswa))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('students', ['id' => $siswa->id]);
    }

    public function test_peran_lain_tidak_bisa_mengubah_atau_menghapus_siswa(): void
    {
        $siswa = $this->siswa(School::create(['nama' => 'SMA Dummy']));
        $skorer = $this->pengguna('skorer');

        $this->actingAs($skorer)->delete(route('peserta.destroy', $siswa))->assertForbidden();
        $this->actingAs($skorer)->put(route('peserta.update', $siswa), ['nama' => 'X'])->assertForbidden();
        $this->assertDatabaseHas('students', ['id' => $siswa->id, 'nama' => 'Siswa Dummy']);
    }

    // ---------------------------------------------------------------- filter dan pencarian siswa (PSR)

    public function test_formulir_siswa_tidak_lagi_memuat_isian_nis_dan_hanya_nisn(): void
    {
        $this->actingAs($this->pengguna())->get(route('peserta.index'))
            ->assertOk()
            ->assertDontSee('name="nis"', false)
            ->assertSee('name="nisn"', false);
    }

    public function test_filter_sekolah_dan_kelas_memilih_nilai_awal_formulir_siswa(): void
    {
        $sekolah = School::create(['nama' => 'SMA Filter']);
        $kelas = ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A', 'angkatan' => '2026']);

        $this->actingAs($this->pengguna())->get(route('peserta.index', ['sekolah' => $sekolah->id, 'kelas' => $kelas->id]))
            ->assertOk()
            ->assertSee('<option value="'.$sekolah->id.'" selected>', false)
            ->assertSee('<option value="'.$kelas->id.'" data-sekolah="'.$sekolah->id.'" selected>', false)
            ->assertSee('X-A (angkatan 2026)');
    }

    public function test_daftar_siswa_hanya_menampilkan_sekolah_dan_kelas_yang_difilter(): void
    {
        $sekolahA = School::create(['nama' => 'SMA A']);
        $sekolahB = School::create(['nama' => 'SMA B']);
        $kelasA1 = ClassRoom::create(['school_id' => $sekolahA->id, 'nama' => 'X-1']);
        $kelasA2 = ClassRoom::create(['school_id' => $sekolahA->id, 'nama' => 'X-2']);

        Student::create(['school_id' => $sekolahA->id, 'class_id' => $kelasA1->id, 'nama' => 'Siswa Kelas Satu', 'jenis_kelamin' => 'L']);
        Student::create(['school_id' => $sekolahA->id, 'class_id' => $kelasA2->id, 'nama' => 'Siswa Kelas Dua', 'jenis_kelamin' => 'L']);
        Student::create(['school_id' => $sekolahB->id, 'class_id' => null, 'nama' => 'Siswa Sekolah Lain', 'jenis_kelamin' => 'P']);

        $operator = $this->pengguna();

        $this->actingAs($operator)->get(route('peserta.index', ['sekolah' => $sekolahA->id, 'kelas' => $kelasA1->id]))
            ->assertSee('Siswa Kelas Satu')
            ->assertDontSee('Siswa Kelas Dua')
            ->assertDontSee('Siswa Sekolah Lain');

        $this->actingAs($operator)->get(route('peserta.index', ['sekolah' => $sekolahA->id]))
            ->assertSee('Siswa Kelas Satu')
            ->assertSee('Siswa Kelas Dua')
            ->assertDontSee('Siswa Sekolah Lain');
    }

    public function test_kelas_dari_sekolah_lain_diabaikan_saat_filter(): void
    {
        $sekolahA = School::create(['nama' => 'SMA A']);
        $sekolahB = School::create(['nama' => 'SMA B']);
        $kelasB = ClassRoom::create(['school_id' => $sekolahB->id, 'nama' => 'X-B']);
        Student::create(['school_id' => $sekolahA->id, 'nama' => 'Siswa A', 'jenis_kelamin' => 'L']);

        $this->actingAs($this->pengguna())->get(route('peserta.index', ['sekolah' => $sekolahA->id, 'kelas' => $kelasB->id]))
            ->assertOk()
            ->assertSee('Siswa A')
            ->assertDontSee('<option value="'.$kelasB->id.'" data-sekolah="'.$sekolahB->id.'" selected>', false);
    }

    public function test_cari_siswa_berdasarkan_nama_atau_nisn(): void
    {
        $sekolah = School::create(['nama' => 'SMA Cari']);
        Student::create(['school_id' => $sekolah->id, 'nama' => 'Budi Dummy', 'nisn' => '1111111111', 'jenis_kelamin' => 'L']);
        Student::create(['school_id' => $sekolah->id, 'nama' => 'Sari Dummy', 'nisn' => '2222222222', 'jenis_kelamin' => 'P']);
        $operator = $this->pengguna();

        $this->actingAs($operator)->get(route('peserta.index', ['cari' => 'Budi']))
            ->assertSee('Budi Dummy')->assertDontSee('Sari Dummy');

        $this->actingAs($operator)->get(route('peserta.index', ['cari' => '2222']))
            ->assertSee('Sari Dummy')->assertDontSee('Budi Dummy');
    }

    public function test_pencarian_siswa_tanpa_hasil_menampilkan_pesan(): void
    {
        $this->actingAs($this->pengguna())->get(route('peserta.index', ['cari' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('Tidak ada siswa yang cocok');
    }

    // ---------------------------------------------------------------- pencarian institusi dan kelas angkatan (INS)

    public function test_cari_institusi_berdasarkan_nama_atau_alamat(): void
    {
        School::create(['nama' => 'SMA Malang', 'alamat' => 'Jl. Merdeka']);
        School::create(['nama' => 'SMK Batu', 'alamat' => 'Jl. Pahlawan']);

        $this->actingAs($this->pengguna())->get(route('institusi.index', ['cari' => 'Merdeka']))
            ->assertSee('SMA Malang')->assertDontSee('SMK Batu');

        $this->actingAs($this->pengguna())->get(route('institusi.index', ['cari' => 'SMK']))
            ->assertSee('SMK Batu')->assertDontSee('SMA Malang');
    }

    public function test_tambah_kelas_dengan_angkatan_dari_formulir_institusi(): void
    {
        $sekolah = School::create(['nama' => 'SMA Kelas']);
        $operator = $this->pengguna();

        $this->actingAs($operator)->get(route('institusi.edit', $sekolah))
            ->assertOk()
            ->assertSee('Kelas dan angkatan')
            ->assertSee('name="kelas_angkatan"', false);

        $this->actingAs($operator)->post(route('institusi.kelas.store', $sekolah), ['kelas_nama' => 'X-A', 'kelas_angkatan' => '2026'])
            ->assertRedirect(route('institusi.edit', $sekolah))
            ->assertSessionHas('status', 'kelas-tersimpan');

        $this->assertDatabaseHas('classes', ['school_id' => $sekolah->id, 'nama' => 'X-A', 'angkatan' => '2026']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'tambah_kelas', 'record_id' => $sekolah->id]);
    }

    public function test_kelas_kembar_di_institusi_yang_sama_ditolak_dengan_galat_di_kolom_kelas(): void
    {
        $sekolah = School::create(['nama' => 'SMA Kembar']);
        ClassRoom::create(['school_id' => $sekolah->id, 'nama' => 'X-A']);

        $this->actingAs($this->pengguna())->post(route('institusi.kelas.store', $sekolah), ['kelas_nama' => 'X-A'])
            ->assertSessionHasErrors(['kelas_nama']);

        $this->assertSame(1, ClassRoom::where('school_id', $sekolah->id)->count());
    }

    public function test_formulir_kelas_hanya_muncul_saat_mengubah_institusi(): void
    {
        $this->actingAs($this->pengguna())->get(route('institusi.index'))
            ->assertOk()
            ->assertDontSee('name="kelas_nama"', false)
            ->assertSee('Simpan institusi dulu', false);
    }
}

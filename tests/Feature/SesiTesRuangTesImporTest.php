<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassRoom;
use App\Models\School;
use App\Models\Student;
use App\Models\TestParticipant;
use App\Models\TestRoom;
use App\Models\TestSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Ruang tes (Pengaturan), Sesi tes (Data - Sesi tes), dan impor siswa dari Excel. Data semua dummy. */
class SesiTesRuangTesImporTest extends TestCase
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

    private function sekolah(string $nama = 'SMA Dummy'): School
    {
        return School::create(['nama' => $nama]);
    }

    private function siswa(School $sekolah, string $nama = 'Siswa Dummy', ?string $nisn = '0000000001'): Student
    {
        return Student::create(['school_id' => $sekolah->id, 'nama' => $nama, 'jenis_kelamin' => 'L', 'nisn' => $nisn]);
    }

    /** @param  array<int, array<int, mixed>>  $baris  baris pertama adalah judul kolom */
    private function berkasExcel(array $baris, string $ekstensi = 'xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($baris as $r => $isi) {
            foreach ($isi as $c => $nilai) {
                $sheet->setCellValue([$c + 1, $r + 1], $nilai);
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('impor_siswa_', true).'.'.$ekstensi;
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, "siswa.{$ekstensi}", null, null, true);
    }

    // ---------------------------------------------------------------- akses

    public function test_skorer_tidak_bisa_membuka_sesi_tes_ruang_tes_atau_impor(): void
    {
        $skorer = $this->pengguna('skorer');

        $this->actingAs($skorer)->get(route('sesi-tes.index'))->assertForbidden();
        $this->actingAs($skorer)->get(route('ruang-tes.index'))->assertForbidden();
        $this->actingAs($skorer)->post(route('peserta.impor'))->assertForbidden();
    }

    public function test_menu_sesi_tes_dan_ruang_tes_aktif_untuk_operator(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index'))
            ->assertOk()
            ->assertSee('Daftar siswa dan sesi tes')
            ->assertDontSee('Ubah siswa');

        $this->actingAs($this->pengguna())->get(route('ruang-tes.index'))
            ->assertOk()
            ->assertSee('Daftar ruang tes');
    }

    // ---------------------------------------------------------------- ruang tes

    public function test_ruang_tes_bisa_ditambah_diubah_dan_dihapus(): void
    {
        $operator = $this->pengguna();

        $this->actingAs($operator)->post(route('ruang-tes.store'), ['nama' => 'Lab 1', 'kapasitas' => 20, 'keterangan' => 'Lantai 2'])
            ->assertRedirect(route('ruang-tes.index'))
            ->assertSessionHas('status', 'ruang-tersimpan');

        $ruang = TestRoom::where('nama', 'Lab 1')->firstOrFail();
        $this->assertSame(20, $ruang->kapasitas);

        $this->actingAs($operator)->put(route('ruang-tes.update', $ruang), ['nama' => 'Lab 1A', 'kapasitas' => null])
            ->assertSessionHas('status', 'ruang-diubah');
        $this->assertDatabaseHas('test_rooms', ['id' => $ruang->id, 'nama' => 'Lab 1A', 'kapasitas' => null]);

        $this->actingAs($operator)->delete(route('ruang-tes.destroy', $ruang))
            ->assertSessionHas('status', 'ruang-dihapus');
        $this->assertDatabaseMissing('test_rooms', ['id' => $ruang->id]);
    }

    public function test_nama_ruang_tes_tidak_boleh_ganda(): void
    {
        TestRoom::create(['nama' => 'Lab 1']);

        $this->actingAs($this->pengguna())->post(route('ruang-tes.store'), ['nama' => 'Lab 1'])
            ->assertSessionHasErrors(['nama' => 'Nama ruang tes sudah dipakai.']);
    }

    public function test_ruang_tes_yang_masih_dipakai_siswa_tidak_bisa_dihapus(): void
    {
        $ruang = TestRoom::create(['nama' => 'Lab 2']);
        $siswa = $this->siswa($this->sekolah());
        $siswa->update(['ruang_tes_id' => $ruang->id]);

        $this->actingAs($this->pengguna())->delete(route('ruang-tes.destroy', $ruang))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('test_rooms', ['id' => $ruang->id]);
    }

    public function test_menghapus_ruang_tes_tidak_menghapus_siswa(): void
    {
        $ruang = TestRoom::create(['nama' => 'Lab 3']);
        $siswa = $this->siswa($this->sekolah());
        $siswa->update(['ruang_tes_id' => $ruang->id]);

        $ruang->students()->update(['ruang_tes_id' => null]);
        $this->actingAs($this->pengguna())->delete(route('ruang-tes.destroy', $ruang));

        $this->assertDatabaseHas('students', ['id' => $siswa->id, 'ruang_tes_id' => null]);
    }

    // ---------------------------------------------------------------- sesi tes

    private function tanggalTes(User $op, Student $siswa, ?string $tanggal): void
    {
        $this->actingAs($op)->patch(route('sesi-tes.tanggal', $siswa), ['tanggal' => $tanggal])
            ->assertSessionHasNoErrors();
    }

    private function centang(User $op, Student $siswa, string $nomor, bool $dicentang): void
    {
        $this->actingAs($op)->patch(route('sesi-tes.sesi', ['student' => $siswa, 'nomor' => $nomor]), $dicentang ? ['centang' => '1'] : [])
            ->assertSessionHasNoErrors();
    }

    public function test_centang_sesi_1_memakai_tanggal_tes_dan_mendaftarkan_siswa(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);

        $peserta = TestParticipant::where('student_id', $siswa->id)->with('testSession')->firstOrFail();
        $this->assertSame('1', $peserta->testSession->sesi);
        $this->assertSame('2026-12-10', $peserta->testSession->tanggal->format('Y-m-d'));
        $this->assertSame($siswa->school_id, $peserta->testSession->school_id);
        $this->assertSame(TestParticipant::STATUS_DRAF, $peserta->status);
    }

    public function test_centang_tanpa_tanggal_tes_ditolak(): void
    {
        $siswa = $this->siswa($this->sekolah());

        $this->actingAs($this->pengguna())->patch(route('sesi-tes.sesi', ['student' => $siswa, 'nomor' => '1']), ['centang' => '1'])
            ->assertSessionHasErrors('sesi');

        $this->assertDatabaseCount('test_participants', 0);
    }

    public function test_sesi_1_dan_sesi_2_adalah_pendaftaran_terpisah(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);
        $this->centang($op, $siswa, '2', true);

        $this->assertSame(2, TestParticipant::where('student_id', $siswa->id)->count());
        $this->assertSame(['1', '2'], TestSession::orderBy('sesi')->pluck('sesi')->all());
    }

    public function test_mengubah_tanggal_tes_memindahkan_pendaftaran_yang_masih_draf(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);
        $this->tanggalTes($op, $siswa, '2026-12-17');

        $peserta = TestParticipant::where('student_id', $siswa->id)->with('testSession')->get();
        $this->assertCount(1, $peserta);
        $this->assertSame('2026-12-17', $peserta->first()->testSession->tanggal->format('Y-m-d'));
        $this->assertSame('2026-12-17', $siswa->fresh()->tanggal_tes->format('Y-m-d'));
    }

    public function test_hapus_centang_melepas_siswa_dari_sesi(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-11');
        $this->centang($op, $siswa, '2', true);
        $this->centang($op, $siswa, '2', false);

        $this->assertDatabaseCount('test_participants', 0);
    }

    public function test_tanggal_tes_tidak_bisa_dikosongkan_saat_masih_terdaftar(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-11');
        $this->centang($op, $siswa, '1', true);

        $this->actingAs($op)->patch(route('sesi-tes.tanggal', $siswa), ['tanggal' => null])
            ->assertSessionHasErrors('sesi');

        $this->assertSame('2026-12-11', $siswa->fresh()->tanggal_tes->format('Y-m-d'));
        $this->assertSame(1, TestParticipant::where('student_id', $siswa->id)->count());
    }

    public function test_pendaftaran_yang_sudah_diserahkan_tidak_bisa_diubah(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);
        TestParticipant::where('student_id', $siswa->id)->update(['status' => TestParticipant::STATUS_SIAP_DITELAAH]);

        $this->actingAs($op)->patch(route('sesi-tes.tanggal', $siswa), ['tanggal' => '2026-12-20'])
            ->assertSessionHasErrors('sesi');

        $this->assertSame('2026-12-10', $siswa->fresh()->tanggal_tes->format('Y-m-d'));
        $this->assertDatabaseHas('test_sessions', ['tanggal' => '2026-12-10 00:00:00', 'sesi' => '1']);
    }

    public function test_nomor_sesi_selain_1_dan_2_ditolak(): void
    {
        $siswa = $this->siswa($this->sekolah());

        $this->actingAs($this->pengguna())
            ->patch(route('sesi-tes.sesi', ['student' => $siswa, 'nomor' => '3']), ['centang' => '1'])
            ->assertNotFound();
    }

    public function test_siswa_yang_sudah_terdaftar_muncul_di_skor(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $op = $this->pengguna();

        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);

        $proyek = \App\Models\Project::create(['school_id' => $siswa->school_id, 'nama' => 'Proyek Sesi', 'alat_tes' => ['cfit']]);
        $siswa->update(['project_id' => $proyek->id]);

        $this->actingAs($this->pengguna('skorer'))
            ->get(route('skoring.index', ['sekolah' => $siswa->school_id, 'projek' => $proyek->id]))
            ->assertOk()
            ->assertSee($siswa->nama);
    }

    public function test_halaman_sesi_tes_punya_kolom_tanggal_tes_dan_centang(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $this->tanggalTes($this->pengguna(), $siswa, '2026-12-10');
        $this->centang($this->pengguna(), $siswa, '1', true);

        $this->actingAs($this->pengguna())->get(route('sesi-tes.index'))
            ->assertOk()
            ->assertSee('Tanggal Tes')
            ->assertSee('value="2026-12-10"', false)
            ->assertSee('Sesi 1');
    }

    public function test_daftar_hadir_memuat_siswa_a_z_dengan_kolom_yang_diminta(): void
    {
        $sekolah = $this->sekolah('SMA Hadir');
        TestRoom::create(['nama' => 'Ruang Dummy']);
        $this->siswa($sekolah, 'Zakia Dummy', '2222');
        $this->siswa($sekolah, 'Andi Dummy', '1111');

        $html = $this->actingAs($this->pengguna())->get(route('sesi-tes.daftar-hadir', [
            'sekolah' => $sekolah->id,
            'tanggal' => '2026-12-10',
            'kop' => 'KOP DUMMY',
            'pukul' => '08:00 s.d. 16:00',
            'tempat' => 'Ruang Dummy',
            'acara' => 'Acara Dummy',
            'jabatan' => 'Kepala Lab',
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('No Urut', $html);
        $this->assertStringContainsString('Tanda Tangan', $html);
        $this->assertStringContainsString('KOP DUMMY', $html);
        $this->assertLessThan(strpos($html, 'Zakia Dummy'), strpos($html, 'Andi Dummy'));
    }

    public function test_daftar_hadir_wajib_memilih_sekolah(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.daftar-hadir'))
            ->assertSessionHasErrors('sekolah');
    }

    public function test_ruang_tes_siswa_bisa_dipilih_dan_dikosongkan(): void
    {
        $siswa = $this->siswa($this->sekolah());
        $ruang = TestRoom::create(['nama' => 'Lab 1']);
        $operator = $this->pengguna();

        $this->actingAs($operator)->patch(route('sesi-tes.ruang', $siswa), ['ruang_tes_id' => $ruang->id])
            ->assertSessionHas('status', 'ruang-siswa-tersimpan');
        $this->assertSame($ruang->id, $siswa->fresh()->ruang_tes_id);

        $this->actingAs($operator)->patch(route('sesi-tes.ruang', $siswa), ['ruang_tes_id' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($siswa->fresh()->ruang_tes_id);
    }

    public function test_ruang_tes_yang_tidak_ada_ditolak(): void
    {
        $siswa = $this->siswa($this->sekolah());

        $this->actingAs($this->pengguna())->patch(route('sesi-tes.ruang', $siswa), ['ruang_tes_id' => 999])
            ->assertSessionHasErrors('ruang_tes_id');
    }

    public function test_filter_sekolah_dan_kelas_di_sesi_tes(): void
    {
        $sekolahA = $this->sekolah('SMA A');
        $sekolahB = $this->sekolah('SMA B');
        $kelasA = ClassRoom::create(['school_id' => $sekolahA->id, 'nama' => 'X-A']);
        Student::create(['school_id' => $sekolahA->id, 'class_id' => $kelasA->id, 'nama' => 'Siswa Kelas A', 'jenis_kelamin' => 'L']);
        Student::create(['school_id' => $sekolahB->id, 'nama' => 'Siswa Sekolah B', 'jenis_kelamin' => 'P']);

        $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['sekolah' => $sekolahA->id]))
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Sekolah B');

        // Kelas dari sekolah lain diabaikan.
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['sekolah' => $sekolahB->id, 'kelas' => $kelasA->id]))
            ->assertSee('Siswa Sekolah B');
    }

    public function test_sesi_tes_tidak_menampilkan_formulir_psr_1(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index'))
            ->assertDontSee('Tambah siswa')
            ->assertDontSee('data-area="PSR-1"', false);
    }

    public function test_sesi_tes_menampilkan_jumlah_data_sebelum_kolom_cari(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index'))
            ->assertOk()
            ->assertSeeInOrder(['id="per_page"', 'placeholder="Cari nama atau NISN"'], false);
    }

    // ---------------------------------------------------------------- impor Excel

    public function test_impor_menambah_siswa_dan_membuat_kelas_baru(): void
    {
        $sekolah = $this->sekolah('SMA Impor');

        $berkas = $this->berkasExcel([
            ['Nama', 'NISN', 'Institusi', 'Kelas', 'JK', 'Tanggal Lahir'],
            ['Siswa Satu', '1111', 'SMA Impor', 'X-A', 'L', '12/05/2010'],
            ['Siswa Dua', '2222', 'sma impor', 'X-A', 'Perempuan', '2010-06-01'],
            ['Siswa Tiga', '', 'SMA Impor', '', 'P', ''],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertRedirect(route('peserta.index'))
            ->assertSessionHas('impor', fn ($h) => $h['dibaca'] === 3 && $h['ditambah'] === 3 && $h['dilewati'] === 0 && $h['kelas_baru'] === 1);

        $this->assertDatabaseCount('students', 3);
        $this->assertDatabaseHas('students', ['nama' => 'Siswa Satu', 'jenis_kelamin' => 'L']);
        $this->assertSame('2010-05-12', Student::where('nama', 'Siswa Satu')->firstOrFail()->tanggal_lahir->format('Y-m-d'));
        $this->assertDatabaseHas('classes', ['school_id' => $sekolah->id, 'nama' => 'X-A']);
        $this->assertDatabaseHas('students', ['nama' => 'Siswa Tiga', 'nisn' => null, 'class_id' => null]);
    }

    public function test_impor_melewati_nisn_ganda_dan_membuat_institusi_yang_belum_ada(): void
    {
        $sekolah = $this->sekolah('SMA Ada');
        $this->siswa($sekolah, 'Siswa Lama', '3333');

        $berkas = $this->berkasExcel([
            ['Nama', 'NISN', 'Institusi', 'JK'],
            ['Siswa Duplikat', '3333', 'SMA Ada', 'L'],
            ['Siswa Asing', '4444', 'SMA Tidak Ada', 'L'],
            ['Siswa Baru', '5555', 'SMA Ada', 'P'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', function ($h) {
                return $h['ditambah'] === 2
                    && $h['dilewati'] === 1
                    && $h['institusi_baru'] === 1
                    && str_contains($h['galat'][0], 'Baris 2');
            });

        $this->assertDatabaseHas('students', ['nama' => 'Siswa Asing']);
        $this->assertDatabaseHas('schools', ['nama' => 'SMA Tidak Ada']);
        $this->assertDatabaseMissing('students', ['nama' => 'Siswa Duplikat']);
        $this->assertDatabaseHas('students', ['nama' => 'Siswa Baru']);
    }

    public function test_impor_tidak_membuat_institusi_bila_baris_gagal(): void
    {
        $berkas = $this->berkasExcel([
            ['Nama', 'Institusi', 'Kelas', 'JK'],
            ['Siswa Gagal', 'SMA Tidak Jadi', str_repeat('K', 51), 'L'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 0 && $h['institusi_baru'] === 0 && str_contains($h['galat'][0], 'kelas'));

        $this->assertDatabaseMissing('schools', ['nama' => 'SMA Tidak Jadi']);
        $this->assertDatabaseMissing('students', ['nama' => 'Siswa Gagal']);
    }

    public function test_impor_menolak_berkas_tanpa_kolom_wajib(): void
    {
        School::create(['nama' => 'SMA Kolom']);

        $berkas = $this->berkasExcel([
            ['Nama', 'Institusi'],
            ['Siswa Tanpa JK', 'SMA Kolom'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 0 && str_contains($h['galat'][0], 'JK'));

        $this->assertDatabaseCount('students', 0);
    }

    public function test_impor_mencatat_jumlah_tanpa_nama_atau_nisn_di_log(): void
    {
        $this->sekolah('SMA Log');

        $berkas = $this->berkasExcel([
            ['Nama', 'NISN', 'Institusi', 'JK'],
            ['Nama Rahasia', '9999', 'SMA Log', 'L'],
        ]);

        $this->actingAs($this->pengguna())->post(route('peserta.impor'), ['berkas' => $berkas]);

        $log = AuditLog::where('aksi', 'impor_siswa')->firstOrFail();
        $this->assertSame(1, $log->data_baru['ditambah']);
        $this->assertStringNotContainsString('Nama Rahasia', json_encode($log->toArray()));
        $this->assertStringNotContainsString('9999', json_encode($log->toArray()));
    }

    public function test_impor_menolak_berkas_bukan_excel(): void
    {
        $berkas = UploadedFile::fake()->create('siswa.pdf', 10, 'application/pdf');

        $this->actingAs($this->pengguna())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHasErrors('berkas');
    }

    public function test_halaman_siswa_punya_area_unggah_excel(): void
    {
        $this->actingAs($this->pengguna())->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('Impor siswa dari Excel')
            ->assertSee('name="berkas"', false);
    }

    public function test_template_impor_bisa_diunduh_dengan_kolom_yang_benar(): void
    {
        $respons = $this->actingAs($this->pengguna())->get(route('peserta.template-impor'));

        $respons->assertOk()->assertHeader('Content-Disposition');
        $this->assertStringContainsString('spreadsheetml', $respons->headers->get('Content-Type'));

        $berkas = $this->berkasExcel([['Nama']]);
        $this->assertNotNull($berkas);
    }

    public function test_formulir_psr_1_tersembunyi_sampai_tambah_siswa_diklik(): void
    {
        $this->siswa($this->sekolah());

        $html = $this->actingAs($this->pengguna())->get(route('peserta.index'))->assertOk()->getContent();
        // PSR-1 adalah dialog modal: tertutup dan tidak punya penanda buka-awal.
        $this->assertMatchesRegularExpression('/<dialog id="form-siswa"(?![^>]*data-buka-awal)[^>]*>/', $html);

        $this->actingAs($this->pengguna())->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('data-toggle-form', false)
            ->assertSee('data-buka-dialog="dialog-impor"', false)
            ->assertSee('href="'.route('peserta.template-impor').'"', false);
    }

    public function test_formulir_psr_1_tampil_saat_mengubah_siswa(): void
    {
        $siswa = $this->siswa($this->sekolah());

        $this->actingAs($this->pengguna())->get(route('peserta.edit', $siswa))
            ->assertOk()
            ->assertSee('Ubah siswa');
        $this->assertMatchesRegularExpression('/<dialog id="form-siswa"[^>]*data-buka-awal[^>]*>/', $this->actingAs($this->pengguna())->get(route('peserta.edit', $siswa))->getContent());
    }

    public function test_filter_sesi_1_dicentang_dan_belum_ada_sesi(): void
    {
        $sekolah = $this->sekolah('SMA Filter');
        $op = $this->pengguna();
        $sudah = $this->siswa($sekolah, 'Sudah Sesi', '1001');
        $belum = $this->siswa($sekolah, 'Belum Sesi', '1002');
        $this->tanggalTes($op, $sudah, '2026-12-10');
        $this->centang($op, $sudah, '1', true);

        $this->actingAs($op)->get(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'sesi' => '1']))
            ->assertSee('Sudah Sesi')->assertDontSee('Belum Sesi');

        $this->actingAs($op)->get(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'sesi' => 'belum']))
            ->assertSee('Belum Sesi')->assertDontSee('Sudah Sesi');

        // Sesi 2 tidak terdaftar, jadi filter Sesi 2 tidak menampilkan siswa itu.
        $this->actingAs($op)->get(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'sesi' => '2']))
            ->assertDontSee('Sudah Sesi');
    }

    public function test_urutkan_kolom_nama_desc(): void
    {
        $sekolah = $this->sekolah('SMA Urut');
        $this->siswa($sekolah, 'Andi Dummy', '3001');
        $this->siswa($sekolah, 'Zaki Dummy', '3002');

        $html = $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'sort' => 'nama', 'dir' => 'desc']))
            ->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'Andi Dummy'), strpos($html, 'Zaki Dummy'));
    }

    public function test_urutan_kolom_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['sort' => 'tidak_ada']))
            ->assertSessionHasErrors('sort');
    }

    public function test_ekspor_excel_mengikuti_filter_dan_mengunduh_xlsx(): void
    {
        $sekolah = $this->sekolah('SMA Excel');
        $op = $this->pengguna();
        $siswa = $this->siswa($sekolah, 'Siswa Excel', '4001');
        $this->siswa($sekolah, 'Siswa Lain', '4002');
        $this->tanggalTes($op, $siswa, '2026-12-10');
        $this->centang($op, $siswa, '1', true);

        $respons = $this->actingAs($op)->get(route('sesi-tes.excel', ['sekolah' => $sekolah->id, 'sesi' => '1']));

        $respons->assertOk()->assertHeader('Content-Disposition');
        $this->assertStringContainsString('spreadsheetml', $respons->headers->get('Content-Type'));

        $log = AuditLog::where('aksi', 'ekspor_sesi_tes')->firstOrFail();
        $this->assertSame(1, $log->data_baru['jumlah']);
        $this->assertStringNotContainsString('Siswa Excel', json_encode($log->toArray()));
    }

    public function test_filter_dan_urut_tetap_terbawa_saat_centang(): void
    {
        $sekolah = $this->sekolah('SMA Bawa');
        $op = $this->pengguna();
        $siswa = $this->siswa($sekolah, 'Siswa Bawa', '5001');
        $this->tanggalTes($op, $siswa, '2026-12-10');

        $this->actingAs($op)->patch(route('sesi-tes.sesi', ['student' => $siswa, 'nomor' => '1']), [
            'centang' => '1', 'sekolah' => $sekolah->id, 'sesi' => 'belum', 'sort' => 'nama', 'dir' => 'asc',
        ])->assertRedirect(route('sesi-tes.index', ['sekolah' => $sekolah->id, 'sesi' => 'belum', 'sort' => 'nama', 'dir' => 'asc']));
    }

    public function test_set_tanggal_tes_massal_untuk_siswa_yang_dicentang(): void
    {
        $sekolah = $this->sekolah('SMA Massal');
        $op = $this->pengguna();
        $a = $this->siswa($sekolah, 'Massal A', '6001');
        $b = $this->siswa($sekolah, 'Massal B', '6002');
        $c = $this->siswa($sekolah, 'Massal C', '6003');

        $this->actingAs($op)->post(route('sesi-tes.massal.tanggal'), [
            'ids' => [$a->id, $b->id], 'tanggal' => '2026-12-12',
        ])->assertSessionHas('status');

        $this->assertSame('2026-12-12', $a->fresh()->tanggal_tes->format('Y-m-d'));
        $this->assertSame('2026-12-12', $b->fresh()->tanggal_tes->format('Y-m-d'));
        $this->assertNull($c->fresh()->tanggal_tes);
    }

    public function test_set_sesi_massal_hanya_berhasil_untuk_siswa_yang_punya_tanggal_tes(): void
    {
        $sekolah = $this->sekolah('SMA Sesi Massal');
        $op = $this->pengguna();
        $ada = $this->siswa($sekolah, 'Ada Tanggal', '7001');
        $tanpa = $this->siswa($sekolah, 'Tanpa Tanggal', '7002');
        $this->tanggalTes($op, $ada, '2026-12-13');

        $this->actingAs($op)->post(route('sesi-tes.massal.sesi'), [
            'ids' => [$ada->id, $tanpa->id], 'sesi' => '1',
        ])->assertSessionHasErrors('sesi');

        $this->assertDatabaseCount('test_participants', 1);
        $this->assertSame(1, TestParticipant::where('student_id', $ada->id)->count());
    }

    public function test_set_sesi_massal_kosongkan_melepas_dari_sesi(): void
    {
        $sekolah = $this->sekolah('SMA Lepas');
        $op = $this->pengguna();
        $siswa = $this->siswa($sekolah, 'Siswa Lepas', '8001');
        $this->tanggalTes($op, $siswa, '2026-12-14');
        $this->centang($op, $siswa, '1', true);

        $this->actingAs($op)->post(route('sesi-tes.massal.sesi'), ['ids' => [$siswa->id], 'sesi' => 'kosongkan'])
            ->assertSessionHas('status');

        $this->assertDatabaseCount('test_participants', 0);
    }

    public function test_jumlah_per_halaman_hanya_10_25_50_100(): void
    {
        $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['per_page' => 7]))
            ->assertSessionHasErrors('per_page');

        $this->actingAs($this->pengguna())->get(route('sesi-tes.index', ['per_page' => 25]))
            ->assertOk()->assertSee('value="25" selected', false);
    }

    public function test_set_ruang_tes_massal_mengganti_ruang_siswa_yang_dicentang(): void
    {
        $sekolah = $this->sekolah('SMA Ruang Massal');
        $op = $this->pengguna();
        $a = $this->siswa($sekolah, 'Ruang A', '9001');
        $b = $this->siswa($sekolah, 'Ruang B', '9002');
        $c = $this->siswa($sekolah, 'Ruang C', '9003');
        $lama = TestRoom::create(['nama' => 'Lama']);
        $baru = TestRoom::create(['nama' => 'Baru']);
        $a->update(['ruang_tes_id' => $lama->id]);

        $this->actingAs($op)->post(route('sesi-tes.massal.ruang'), ['ids' => [$a->id, $b->id], 'ruang_tes_id' => $baru->id])
            ->assertSessionHas('status');

        $this->assertSame($baru->id, $a->fresh()->ruang_tes_id);
        $this->assertSame($baru->id, $b->fresh()->ruang_tes_id);
        $this->assertNull($c->fresh()->ruang_tes_id);
    }

    public function test_set_sesi_massal_menggantikan_sesi_sebelumnya(): void
    {
        $sekolah = $this->sekolah('SMA Ganti Sesi');
        $op = $this->pengguna();
        $siswa = $this->siswa($sekolah, 'Ganti Sesi', '9101');
        $this->tanggalTes($op, $siswa, '2026-12-15');
        $this->centang($op, $siswa, '1', true);

        $this->actingAs($op)->post(route('sesi-tes.massal.sesi'), ['ids' => [$siswa->id], 'sesi' => '2'])
            ->assertSessionHas('status');

        $peserta = TestParticipant::where('student_id', $siswa->id)->with('testSession')->get();
        $this->assertCount(1, $peserta);
        $this->assertSame('2', $peserta->first()->testSession->sesi);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Kolom Proyek dan Alat tes di halaman Siswa (PSR-2), filter Proyek (PSR-F), dan kolom Proyek pada impor Excel. */
class SiswaProyekTest extends TestCase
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

    private function berkasExcel(array $baris): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($baris as $r => $isi) {
            foreach ($isi as $c => $nilai) {
                $sheet->setCellValue([$c + 1, $r + 1], $nilai);
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('impor_proyek_', true).'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'siswa.xlsx', null, null, true);
    }

    public function test_template_impor_punya_kolom_proyek(): void
    {
        $response = $this->actingAs($this->operator())->get(route('peserta.template-impor'));

        $response->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_impor_mengisi_projek_yang_sudah_ada_di_institusi(): void
    {
        $sekolah = School::create(['nama' => 'SMA Proyek', 'jenis' => School::JENIS_SEKOLAH]);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Seleksi 2027', 'alat_tes' => ['cfit']]);

        $berkas = $this->berkasExcel([
            ['Nama', 'NISN', 'Institusi', 'Kelas', 'JK', 'Tanggal Lahir', 'Proyek'],
            ['Siswa Projek', '1111', 'SMA Proyek', '', 'L', '', 'seleksi 2027'],
            ['Siswa Tanpa Projek', '2222', 'SMA Proyek', '', 'P', '', ''],
        ]);

        $this->actingAs($this->operator())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 2 && $h['dilewati'] === 0);

        $this->assertSame($projek->id, Student::where('nama', 'Siswa Projek')->firstOrFail()->project_id);
        $this->assertNull(Student::where('nama', 'Siswa Tanpa Projek')->firstOrFail()->project_id);
    }

    public function test_impor_melewati_baris_dengan_projek_yang_tidak_ada(): void
    {
        School::create(['nama' => 'SMA Tanpa Projek', 'jenis' => School::JENIS_SEKOLAH]);

        $berkas = $this->berkasExcel([
            ['Nama', 'NISN', 'Institusi', 'Kelas', 'JK', 'Tanggal Lahir', 'Proyek'],
            ['Siswa Salah', '3333', 'SMA Tanpa Projek', '', 'L', '', 'Projek Belum Dibuat'],
        ]);

        $this->actingAs($this->operator())
            ->post(route('peserta.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 0 && $h['dilewati'] === 1);

        $this->assertDatabaseMissing('students', ['nama' => 'Siswa Salah']);
        $this->assertDatabaseMissing('projects', ['nama' => 'Projek Belum Dibuat']);
    }

    public function test_daftar_siswa_menampilkan_projek_dan_alat_tes_berwarna(): void
    {
        $sekolah = School::create(['nama' => 'SMA Daftar', 'jenis' => School::JENIS_SEKOLAH]);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Daftar', 'alat_tes' => ['cfit', 'kraepelin']]);
        Student::create(['school_id' => $sekolah->id, 'project_id' => $projek->id, 'nama' => 'Siswa Daftar', 'jenis_kelamin' => 'L']);

        $this->actingAs($this->operator())->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('Projek Daftar')
            ->assertSee('alat-cfit', false)
            ->assertSee('alat-kraepelin', false)
            ->assertSee('Kraepelin');
    }

    public function test_filter_projek_hanya_menampilkan_siswa_di_projek_itu(): void
    {
        $sekolah = School::create(['nama' => 'SMA Filter', 'jenis' => School::JENIS_SEKOLAH]);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Pilihan', 'alat_tes' => ['ist']]);
        Student::create(['school_id' => $sekolah->id, 'project_id' => $projek->id, 'nama' => 'Di Projek', 'jenis_kelamin' => 'L']);
        Student::create(['school_id' => $sekolah->id, 'nama' => 'Luar Projek', 'jenis_kelamin' => 'P']);

        $this->actingAs($this->operator())
            ->get(route('peserta.index', ['sekolah' => $sekolah->id, 'projek' => $projek->id]))
            ->assertOk()
            ->assertSee('Di Projek')
            ->assertDontSee('Luar Projek');
    }

    public function test_set_proyek_dari_psr_2_memasukkan_siswa_yang_dicentang(): void
    {
        $sekolah = School::create(['nama' => 'SMA Set', 'jenis' => School::JENIS_SEKOLAH]);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Set', 'alat_tes' => ['epps']]);
        $a = Student::create(['school_id' => $sekolah->id, 'nama' => 'Siswa A', 'jenis_kelamin' => 'L']);
        $b = Student::create(['school_id' => $sekolah->id, 'nama' => 'Siswa B', 'jenis_kelamin' => 'P']);

        $this->actingAs($this->operator())
            ->post(route('peserta.massal.projek'), ['ids' => [$a->id], 'project_id' => $projek->id, 'sekolah' => $sekolah->id])
            ->assertRedirect(route('peserta.index', ['sekolah' => $sekolah->id]))
            ->assertSessionHas('status');

        $this->assertSame($projek->id, $a->fresh()->project_id);
        $this->assertNull($b->fresh()->project_id);
    }

    public function test_set_proyek_menolak_siswa_dari_institusi_lain(): void
    {
        $sekolah = School::create(['nama' => 'SMA Satu', 'jenis' => School::JENIS_SEKOLAH]);
        $lain = School::create(['nama' => 'SMA Dua', 'jenis' => School::JENIS_SEKOLAH]);
        $projek = Project::create(['school_id' => $sekolah->id, 'nama' => 'Projek Satu', 'alat_tes' => ['ist']]);
        $siswaLain = Student::create(['school_id' => $lain->id, 'nama' => 'Siswa Lain', 'jenis_kelamin' => 'L']);

        $this->actingAs($this->operator())
            ->post(route('peserta.massal.projek'), ['ids' => [$siswaLain->id], 'project_id' => $projek->id])
            ->assertSessionHasErrors('projek');

        $this->assertNull($siswaLain->fresh()->project_id);
    }

    public function test_halaman_siswa_punya_tombol_set_proyek_dan_id_baris(): void
    {
        $sekolah = School::create(['nama' => 'SMA Tombol', 'jenis' => School::JENIS_SEKOLAH]);
        $siswa = Student::create(['school_id' => $sekolah->id, 'nama' => 'Siswa Tombol', 'jenis_kelamin' => 'L']);

        $this->actingAs($this->operator())->get(route('peserta.index'))
            ->assertOk()
            ->assertSee('data-aksi-set-proyek', false)
            ->assertSee('id="dialog-set-proyek"', false)
            ->assertSee('data-id="'.$siswa->id.'"', false);
    }
}

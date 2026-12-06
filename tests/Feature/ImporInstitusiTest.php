<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** Impor institusi dari Excel (menu Institusi). Data semua dummy. */
class ImporInstitusiTest extends TestCase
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

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('impor_institusi_', true).'.'.$ekstensi;
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, "institusi.{$ekstensi}", null, null, true);
    }

    // ---------------------------------------------------------------- akses

    public function test_skorer_tidak_bisa_mengimpor_institusi(): void
    {
        $this->actingAs($this->pengguna('skorer'))->post(route('institusi.impor'))->assertForbidden();
        $this->actingAs($this->pengguna('skorer'))->get(route('institusi.template-impor'))->assertForbidden();
    }

    // ---------------------------------------------------------------- impor

    public function test_impor_menambah_institusi_dari_nama_saja(): void
    {
        $berkas = $this->berkasExcel([
            ['Nama Institusi'],
            ['SMA Impor Satu'],
            ['SMK Impor Dua'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('institusi.impor'), ['berkas' => $berkas])
            ->assertRedirect(route('institusi.index'))
            ->assertSessionHas('impor', fn ($h) => $h['dibaca'] === 2 && $h['ditambah'] === 2 && $h['dilewati'] === 0 && $h['galat'] === []);

        $this->assertDatabaseHas('schools', ['nama' => 'SMA Impor Satu', 'jenis' => School::JENIS_SEKOLAH, 'alamat' => null]);
        $this->assertDatabaseHas('schools', ['nama' => 'SMK Impor Dua', 'jenis' => School::JENIS_SEKOLAH]);
    }

    public function test_impor_membaca_alamat_dan_jenis_perorangan(): void
    {
        $berkas = $this->berkasExcel([
            ['Nama Institusi', 'Jenis', 'Alamat'],
            ['Budi Santoso', 'Perorangan', 'Jl. Contoh No. 5'],
        ]);

        $this->actingAs($this->pengguna())->post(route('institusi.impor'), ['berkas' => $berkas]);

        $this->assertDatabaseHas('schools', [
            'nama' => 'Budi Santoso',
            'jenis' => School::JENIS_PERORANGAN,
            'alamat' => 'Jl. Contoh No. 5',
        ]);
    }

    public function test_impor_melewati_nama_ganda_tanpa_membedakan_huruf_dan_baris_tanpa_nama(): void
    {
        School::create(['nama' => 'SMA Sudah Ada', 'jenis' => School::JENIS_SEKOLAH]);

        $berkas = $this->berkasExcel([
            ['Nama Institusi', 'Jenis'],
            ['sma sudah ada', 'Sekolah'],
            ['', 'Sekolah'],
            ['SMA Baru', 'Sekolah'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('institusi.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', function ($h) {
                return $h['dibaca'] === 3
                    && $h['ditambah'] === 1
                    && $h['dilewati'] === 2
                    && str_contains($h['galat'][0], 'Baris 2') && str_contains($h['galat'][0], 'sudah ada')
                    && str_contains($h['galat'][1], 'Baris 3') && str_contains($h['galat'][1], 'nama');
            });

        $this->assertSame(1, School::where('nama', 'SMA Sudah Ada')->count());
        $this->assertDatabaseHas('schools', ['nama' => 'SMA Baru']);
    }

    public function test_impor_melewati_jenis_yang_tidak_dikenali(): void
    {
        $berkas = $this->berkasExcel([
            ['Nama Institusi', 'Jenis'],
            ['Institusi Jenis Salah', 'Universitas'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('institusi.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 0 && str_contains($h['galat'][0], 'jenis'));

        $this->assertDatabaseMissing('schools', ['nama' => 'Institusi Jenis Salah']);
    }

    public function test_impor_menolak_berkas_tanpa_kolom_nama_institusi(): void
    {
        $berkas = $this->berkasExcel([
            ['Alamat'],
            ['Jl. Tanpa Nama'],
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('institusi.impor'), ['berkas' => $berkas])
            ->assertSessionHas('impor', fn ($h) => $h['ditambah'] === 0 && str_contains($h['galat'][0], 'Nama Institusi'));

        $this->assertDatabaseCount('schools', 0);
    }

    public function test_impor_menolak_berkas_bukan_excel(): void
    {
        $berkas = UploadedFile::fake()->create('institusi.pdf', 10, 'application/pdf');

        $this->actingAs($this->pengguna())
            ->post(route('institusi.impor'), ['berkas' => $berkas])
            ->assertSessionHasErrors(['berkas' => 'Berkas harus berformat .xlsx, .xls, atau .csv.']);
    }

    public function test_impor_mencatat_jumlah_di_log_tanpa_nama_institusi(): void
    {
        $berkas = $this->berkasExcel([
            ['Nama Institusi'],
            ['Institusi Rahasia Log'],
        ]);

        $this->actingAs($this->pengguna())->post(route('institusi.impor'), ['berkas' => $berkas]);

        $log = AuditLog::where('aksi', 'impor_institusi')->firstOrFail();
        $this->assertSame(['dibaca' => 1, 'ditambah' => 1, 'dilewati' => 0], $log->data_baru);
        $this->assertStringNotContainsString('Institusi Rahasia Log', json_encode($log->toArray()));
    }

    // ---------------------------------------------------------------- template dan tampilan

    public function test_template_impor_institusi_bisa_diunduh_dengan_kolom_yang_benar(): void
    {
        $respons = $this->actingAs($this->pengguna())->get(route('institusi.template-impor'));

        $respons->assertOk();
        $this->assertStringContainsString('template-impor-institusi.xlsx', $respons->headers->get('content-disposition'));

        // Isi unduhan dibaca lagi: judul kolom harus sesuai yang dikenali ImporInstitusiService.
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('template_institusi_', true).'.xlsx';
        file_put_contents($path, $respons->streamedContent());
        $sheet = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx())->load($path)->getActiveSheet();

        $this->assertSame(['Nama Institusi', 'Jenis', 'Alamat'], array_values($sheet->rangeToArray('A1:C1', null, true, true, false)[0]));
    }

    public function test_halaman_institusi_menampilkan_tombol_dan_dialog_impor(): void
    {
        $this->actingAs($this->pengguna())->get(route('institusi.index'))
            ->assertOk()
            ->assertSee('data-buka-dialog="dialog-impor-institusi"', false)
            ->assertSee('id="dialog-impor-institusi"', false)
            ->assertSee('href="'.route('institusi.template-impor').'"', false)
            ->assertSee('action="'.route('institusi.impor').'"', false);
    }

    public function test_keterangan_jumlah_hasil_mengikuti_halaman_yang_sedang_dibuka(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            School::create(['nama' => sprintf('Institusi %02d', $i), 'jenis' => School::JENIS_SEKOLAH]);
        }

        $this->actingAs($this->pengguna())->get(route('institusi.index'))
            ->assertSee('Menampilkan 1–15 dari 17 hasil.', false);

        $this->actingAs($this->pengguna())->get(route('institusi.index', ['page' => 2]))
            ->assertSee('Menampilkan 16–17 dari 17 hasil.', false);
    }

    public function test_halaman_institusi_menampilkan_laporan_impor(): void
    {
        $this->actingAs($this->pengguna())
            ->withSession(['impor' => ['dibaca' => 3, 'ditambah' => 2, 'dilewati' => 1, 'galat' => ['Baris 4: nama institusi kosong.']]])
            ->get(route('institusi.index'))
            ->assertSee('2</strong> institusi ditambahkan', false)
            ->assertSee('Baris 4: nama institusi kosong.');
    }
}

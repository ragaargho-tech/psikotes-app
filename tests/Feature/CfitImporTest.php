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
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CfitImporTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CfitNormSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    private function pesertaDraf(string $nisn, string $nama, string $sekolahNama = 'SMK Impor'): TestParticipant
    {
        $sekolah = School::firstOrCreate(['nama' => $sekolahNama], ['jenis' => School::JENIS_SEKOLAH]);
        $siswa = Student::create([
            'school_id' => $sekolah->id, 'nama' => $nama, 'nisn' => $nisn, 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2010-05-01',
        ]);
        $sesi = TestSession::firstOrCreate(['school_id' => $sekolah->id, 'tanggal' => '2026-12-03', 'sesi' => 1]);

        return TestParticipant::create([
            'test_session_id' => $sesi->id, 'student_id' => $siswa->id, 'status' => TestParticipant::STATUS_DRAF,
        ]);
    }

    /** Berkas template CFIT yang sudah diisi: identitas di kolom A–C, jawaban di kotak empat bagian. */
    private function berkas(string $nisn, string $nama, string $institusi = 'SMK Impor', string $jenisSoal = '3A', string $huruf = 'C'): UploadedFile
    {
        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet();
        $identitas = [['NISN', $nisn], ['Nama', $nama], ['Jenis kelamin (L/P)', 'L'], ['Tanggal lahir', '2010-05-01'], ['Nama institusi', $institusi], ['Jenis soal', $jenisSoal]];
        foreach ($identitas as $i => [$label, $isi]) {
            $lembar->setCellValue('A'.(3 + $i), $label);
            $lembar->setCellValue('B'.(3 + $i), ':');
            $lembar->setCellValue('C'.(3 + $i), $isi);
        }

        foreach ([1 => 13, 2 => 14, 3 => 13, 4 => 10] as $bagian => $jumlah) {
            $kolom = ['A', 'D', 'G', 'J'][$bagian - 1];
            $huruf2 = chr(ord($kolom) + 1);
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $lembar->setCellValue($kolom.(11 + $nomor), $nomor);
                $lembar->setCellValue($huruf2.(11 + $nomor), $huruf);
            }
        }

        $jalur = tempnam(sys_get_temp_dir(), 'cfit').'.xlsx';
        (new Xlsx($buku))->save($jalur);

        return new UploadedFile($jalur, 'template.xlsx', null, null, true);
    }

    public function test_impor_mencocokkan_nisn_dan_mengisi_jawaban(): void
    {
        $peserta = $this->pesertaDraf('1234567890', 'Siswa Impor');

        $this->actingAs($this->operator())->post(route('skoring.impor'), [
            'alat' => 'cfit',
            'berkas' => $this->berkas('1234567890', 'Nama Berbeda'),
        ])->assertRedirect(route('skoring.cfit', [$peserta]))
            ->assertSessionHas('status', 'cfit-diimpor');

        $jawaban = CfitJawaban::where('test_participant_id', $peserta->id)->firstOrFail();
        $this->assertSame('impor', $jawaban->sumber);
        $this->assertSame(str_repeat('C', 50), $jawaban->jawaban);
        $this->assertSame('3A', $jawaban->jenis_soal);
    }

    public function test_halaman_cfit_mengunci_input_setelah_impor(): void
    {
        $peserta = $this->pesertaDraf('1234567890', 'Siswa Impor');
        CfitJawaban::create(['test_participant_id' => $peserta->id, 'skala' => 'skala 3', 'jenis_soal' => '3A', 'jawaban' => str_repeat('C', 50), 'sumber' => 'impor']);

        $html = $this->actingAs($this->operator())->get(route('skoring.cfit', [$peserta]))->assertOk()->getContent();

        $this->assertSame(50, substr_count($html, 'class="cfit-jawab"'));
        $this->assertSame(50, substr_count($html, 'autocomplete="off" disabled'));
        $this->assertStringNotContainsString('Simpan jawaban', $html);
        $this->assertStringContainsString('dikunci', $html);
    }

    public function test_institusi_tidak_sama_ditolak(): void
    {
        $this->pesertaDraf('1234567890', 'Siswa Impor');

        $this->actingAs($this->operator())->post(route('skoring.impor'), [
            'alat' => 'cfit',
            'berkas' => $this->berkas('1234567890', 'Siswa Impor', 'SMA Lain'),
        ])->assertSessionHasErrors(['berkas']);
    }

    public function test_nisn_tidak_ditemukan_ditolak(): void
    {
        $this->pesertaDraf('1234567890', 'Siswa Impor');

        $this->actingAs($this->operator())->post(route('skoring.impor'), [
            'alat' => 'cfit',
            'berkas' => $this->berkas('9999999999', 'Siswa Lain'),
        ])->assertSessionHasErrors(['berkas']);
    }

    public function test_jenis_soal_tidak_dikenal_ditolak(): void
    {
        $this->pesertaDraf('1234567890', 'Siswa Impor');

        $this->actingAs($this->operator())->post(route('skoring.impor'), [
            'alat' => 'cfit',
            'berkas' => $this->berkas('1234567890', 'Siswa Impor', 'SMK Impor', '9Z'),
        ])->assertSessionHasErrors(['berkas']);
    }

    public function test_template_unduhan_memuat_identitas(): void
    {
        $this->actingAs($this->operator())->get(route('skoring.impor.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

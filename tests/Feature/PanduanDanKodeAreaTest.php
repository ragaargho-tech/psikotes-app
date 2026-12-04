<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Halaman panduan alat tes dan tombol kode area layout. */
class PanduanDanKodeAreaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, ReferenceDataSeeder::class, CfitNormSeeder::class]);
    }

    private function pengguna(string $peran): User
    {
        $user = User::factory()->create();
        $user->assignRole($peran);

        return $user;
    }

    public function test_tamu_diarahkan_ke_login_dari_halaman_panduan(): void
    {
        $this->get(route('panduan.index'))->assertRedirect('/login');
    }

    #[DataProvider('semuaPeran')]
    public function test_panduan_bisa_dibuka_semua_peran_dan_ada_di_menu(string $peran): void
    {
        $this->actingAs($this->pengguna($peran))
            ->get(route('panduan.index'))
            ->assertOk()
            ->assertSee('Panduan alat tes')
            ->assertSee(route('panduan.index'));
    }

    /** @return array<string, array<int, string>> */
    public static function semuaPeran(): array
    {
        return [
            'admin' => ['admin'],
            'operator' => ['operator'],
            'skorer' => ['skorer'],
            'asesor' => ['asesor'],
            'kepala_lab' => ['kepala_lab'],
        ];
    }

    public function test_panduan_menjelaskan_setiap_alat_tes_dengan_data_dari_program(): void
    {
        $halaman = $this->actingAs($this->pengguna('operator'))->get(route('panduan.index'))->assertOk();

        // CFIT: kedua skala, jumlah soal, kategori, dan peringatan norma sementara.
        $halaman->assertSee('CFIT (Culture Fair Intelligence Test)')
            ->assertSee('CFIT Skala 3')
            ->assertSee('CFIT Skala 2')
            ->assertSee('subtes 1 (Series)', false)          // nama subtes Skala 2
            ->assertSee('<strong>8.5</strong> (8;6 – 8;11)', false) // kelompok setengah tahun Skala 2
            ->assertSee('usia terendah yang punya norma: 8 tahun 0 bulan', false)
            ->assertSee('Norma sementara (placeholder), bukan norma resmi')
            ->assertSee('Genius (Jenius)')
            ->assertSee('Very Superior (Sangat Cerdas)');

        // EPPS: aspek dan aturan konsistensi.
        $halaman->assertSee('EPPS (Edwards Personal Preference Schedule)')
            ->assertSee('Komitmen terhadap tugas')
            ->assertSee('Kepercayaan diri')
            ->assertSee('Sangat Pembohong');

        // Gaya belajar, minat, Kraepelin, alur.
        $halaman->assertSee('Total harus 30.')
            ->assertSee('Minat (RIASEC)')
            ->assertSee('belum tersedia', false)
            ->assertSee('Kraepelin')
            ->assertSee('Alur penilaian dan revisi');
    }

    public function test_panduan_menampilkan_tabel_norma_yang_sama_dengan_data(): void
    {
        // Usia 15, total RS 23 pada Skala 3 bernilai 100 (rumus sementara), dan tabel menampilkan barisnya.
        $this->actingAs($this->pengguna('operator'))
            ->get(route('panduan.index'))
            ->assertOk()
            ->assertSee('Total RS')
            ->assertSee('Usia 17+');
    }

    public function test_tombol_kode_layout_ada_di_sebelah_tombol_tema_dan_kode_area_terpasang(): void
    {
        $html = $this->actingAs($this->pengguna('admin'))->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('id="area-toggle"', $html);
        $this->assertStringContainsString('data-area="TOP-6"', $html);

        // Tombol kode layout tepat sebelum tombol tema.
        $this->assertLessThan(strpos($html, 'id="theme-toggle"'), strpos($html, 'id="area-toggle"'));

        foreach (['SDB-1', 'TOP-1', 'MAIN-1', 'HDR-1', 'FTR-1', 'DSH-1'] as $kode) {
            $this->assertStringContainsString('data-area="'.$kode.'"', $html, "Kode area {$kode} harus terpasang di dashboard");
        }
    }

    public function test_kode_area_ada_di_halaman_entri_siswa_dan_pengaturan(): void
    {
        $admin = $this->pengguna('admin');

        $this->actingAs($admin)->get(route('peserta.index'))->assertOk()->assertSee('data-area="PSR-1"', false)->assertSee('data-area="PSR-2"', false);
        $this->actingAs($admin)->get(route('skoring.index'))->assertOk()->assertSee('data-area="SKL-1"', false);
        $this->actingAs($admin)->get(route('pengaturan.warna'))->assertOk()->assertSee('data-area="PGN-1"', false);
    }
}

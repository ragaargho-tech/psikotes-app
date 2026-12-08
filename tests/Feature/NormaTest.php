<?php

namespace Tests\Feature;

use App\Models\CfitScale;
use App\Models\NormCfit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengaturan Norma: daftar norma yang digunakan dan rincian norma CFIT (data dummy). */
class NormaTest extends TestCase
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

    private function skalaDanNormaDummy(string $sumber = NormCfit::SUMBER_PLACEHOLDER, string $skala = CfitScale::SKALA_3): void
    {
        CfitScale::create([
            'skala' => $skala,
            'label' => 'CFIT '.ucfirst($skala),
            'aktif' => true,
            'batas_subtes' => ['1' => 13, '2' => 14, '3' => 12, '4' => 8],
            'nama_subtes' => null,
        ]);

        NormCfit::create([
            'skala' => $skala,
            'usia_min' => 13,
            'usia_max' => 13,
            'usia_bulan_min' => 13 * 12,
            'usia_bulan_max' => 13 * 12 + 4,
            'kelompok' => '13',
            'total_rs' => 31,
            'iq' => 137,
            'sumber' => $sumber,
        ]);
    }

    // ---------------------------------------------------------------- akses

    public function test_admin_dan_operator_bisa_membuka_pengaturan_norma(): void
    {
        $this->actingAs($this->pengguna('admin'))->get(route('pengaturan.norma.index'))->assertOk();
        $this->actingAs($this->pengguna('operator'))->get(route('pengaturan.norma.index'))->assertOk();
    }

    public function test_peran_lain_tidak_bisa_membuka_pengaturan_norma(): void
    {
        $this->actingAs($this->pengguna('skorer'))->get(route('pengaturan.norma.index'))->assertForbidden();
        $this->actingAs($this->pengguna('asesor'))->get(route('pengaturan.norma.show', 'cfit'))->assertForbidden();
    }

    public function test_menu_pengaturan_norma_ada_di_sidebar_sistem(): void
    {
        $this->actingAs($this->pengguna())->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['SISTEM', 'Pengaturan Norma'])
            ->assertSee('href="'.route('pengaturan.norma.index').'"', false);
    }

    // ---------------------------------------------------------------- daftar dan rincian

    public function test_daftar_menampilkan_kartu_cfit_dengan_status_sementara(): void
    {
        $this->skalaDanNormaDummy(NormCfit::SUMBER_PLACEHOLDER);

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.index'))
            ->assertOk()
            ->assertSee('Culture Fair Intelligence Test')
            ->assertSee('title="CFIT Skala 3"', false)
            ->assertSee('Norma sementara')
            ->assertSee('href="'.route('pengaturan.norma.show', 'cfit').'"', false);
    }

    public function test_daftar_menampilkan_status_resmi_bila_semua_norma_resmi(): void
    {
        $this->skalaDanNormaDummy(NormCfit::SUMBER_RESMI);

        // Kartu CFIT resmi. Kartu PAPI (kamus belum lengkap) tetap sementara, jadi hanya satu "Norma sementara".
        $html = $this->actingAs($this->pengguna())->get(route('pengaturan.norma.index'))
            ->assertOk()
            ->assertSee('Norma resmi')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Norma sementara'));
    }

    public function test_daftar_menampilkan_belum_dimuat_bila_belum_ada_data(): void
    {
        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.index'))
            ->assertOk()
            ->assertSee('Belum dimuat');
    }

    public function test_tab_skala_2_menampilkan_kelompok_usia_dalam_tahun_dan_bulan(): void
    {
        $this->skalaDanNormaDummy(NormCfit::SUMBER_PLACEHOLDER, CfitScale::SKALA_2);

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 2]))
            ->assertOk()
            ->assertSee('13;0 – 13;4');
    }

    public function test_kelompok_dengan_batas_atas_1199_ditampilkan_ke_atas(): void
    {
        $this->skalaDanNormaDummy(NormCfit::SUMBER_PLACEHOLDER, CfitScale::SKALA_2);
        NormCfit::where('kelompok', '13')->update(['usia_bulan_max' => 1199]);

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 2]))
            ->assertOk()
            ->assertSee('13;0 ke atas');
    }

    public function test_tab_skala_3_menampilkan_tabel_b_dari_gambar(): void
    {
        $this->skalaDanNormaDummy();

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 3]))
            ->assertOk()
            ->assertSee('data-tabel-norma-b', false)
            ->assertSee('13,0 – 13,4', false)
            ->assertSee('≥ 17,0', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_tab_skala_2_menyatakan_tabel_manual_belum_dimuat(): void
    {
        CfitScale::create([
            'skala' => CfitScale::SKALA_2,
            'label' => 'CFIT Skala 2',
            'aktif' => true,
            'batas_subtes' => ['1' => 12, '2' => 14, '3' => 12, '4' => 8],
            'nama_subtes' => null,
        ]);

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 2]))
            ->assertOk()
            ->assertSee('CFIT Skala 2')
            ->assertDontSee('data-tabel-norma-b', false);
    }

    public function test_tabel_b_berisi_19_baris_dan_6_kolom_usia(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/cfit_tabel_b_skala3.json')), true);

        $this->assertCount(6, $data['kelompok_usia']);
        $this->assertCount(19, $data['baris']);
        $this->assertSame(49, $data['baris'][0]['skor_total']);
        $this->assertSame(31, $data['baris'][18]['skor_total']);

        foreach ($data['baris'] as $baris) {
            $this->assertCount(6, $baris['iq']);
        }
    }

    public function test_rincian_cfit_tetap_terbuka_saat_belum_ada_data_skala(): void
    {
        // Tanpa skala aktif, tab IQ menjadi tab pertama dan tetap tampil.
        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', 'cfit'))
            ->assertOk()
            ->assertSee('data-tabel-kategori-iq', false)
            ->assertSee('Sangat superior');
    }

    public function test_tab_iq_menampilkan_tabel_kategori_iq(): void
    {
        $this->skalaDanNormaDummy();

        $this->actingAs($this->pengguna())->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'iq']))
            ->assertOk()
            ->assertSee('data-tabel-kategori-iq', false)
            ->assertSee('≤ 79')
            ->assertSee('Di bawah rata-rata')
            ->assertSee('120 – 129')
            ->assertSee('Superior')
            ->assertSee('≥ 130')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('data-tabel-norma-b', false);
    }

    public function test_kode_norma_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs($this->pengguna())->get('/pengaturan/norma/tidak-ada')->assertNotFound();
    }
}

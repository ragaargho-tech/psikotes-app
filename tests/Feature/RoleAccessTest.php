<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/telaah')->assertRedirect('/login');
    }

    public function test_pengguna_bisa_menyimpan_warna_aksen_dan_sidebar(): void
    {
        $user = $this->userWithRole('operator');

        $this->actingAs($user)
            ->patch('/pengaturan/warna', ['warna_aksen' => 'hijau', 'warna_sidebar' => 'slate'])
            ->assertRedirect('/pengaturan/warna');

        $user->refresh();
        $this->assertSame('hijau', $user->warna_aksen);
        $this->assertSame('slate', $user->warna_sidebar);
        $this->assertSame('#10b981', $user->accentColor());

        $this->actingAs($user)
            ->get('/pengaturan/warna')
            ->assertOk()
            ->assertSee('Warna aksen');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSee('--primary: #10b981', false);
    }

    public function test_warna_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->userWithRole('operator'))
            ->patch('/pengaturan/warna', ['warna_aksen' => 'pink', 'warna_sidebar' => 'navy'])
            ->assertSessionHasErrors('warna_aksen');
    }

    public function test_operator_tidak_bisa_membuka_layar_telaah_asesor(): void
    {
        $this->actingAs($this->userWithRole('operator'))
            ->get('/telaah')
            ->assertForbidden();
    }

    public function test_kepala_lab_tidak_bisa_membuka_layar_telaah_asesor(): void
    {
        $this->actingAs($this->userWithRole('kepala_lab'))
            ->get('/telaah')
            ->assertForbidden();
    }

    public function test_asesor_bisa_membuka_layar_telaah(): void
    {
        $this->actingAs($this->userWithRole('asesor'))
            ->get('/telaah')
            ->assertOk();
    }

    public function test_operator_bisa_membuka_input_peserta_dan_entri_hasil(): void
    {
        $operator = $this->userWithRole('operator');

        $this->actingAs($operator)->get('/peserta')->assertOk();
        $this->actingAs($operator)->get('/skoring')->assertOk();
    }

    public function test_asesor_tidak_bisa_membuka_entri_hasil(): void
    {
        $this->actingAs($this->userWithRole('asesor'))->get('/skoring')->assertForbidden();
    }

    public function test_menu_sidebar_mengikuti_peran(): void
    {
        $this->actingAs($this->userWithRole('operator'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('peserta.index'))
            ->assertDontSee(route('telaah.index'));

        $this->actingAs($this->userWithRole('asesor'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('telaah.index'))
            ->assertSee(route('laporan.index'))
            ->assertDontSee(route('peserta.index'));
    }

    public function test_admin_bisa_membuka_semua_layar_peran_lain(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['/admin', '/peserta', '/skoring', '/telaah', '/laporan'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_menu_sidebar_admin_memuat_semua_layar(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('peserta.index'))
            ->assertSee(route('skoring.index'))
            ->assertSee(route('telaah.index'))
            ->assertSee(route('laporan.index'));
    }

    public function test_kepala_lab_tetap_tidak_bisa_membuka_entri_hasil(): void
    {
        $this->actingAs($this->userWithRole('kepala_lab'))->get('/skoring')->assertForbidden();
    }

    public function test_admin_lolos_gate_khusus_asesor_saat_akses_penuh_aktif(): void
    {
        Gate::define('revisi-nilai', fn (User $user) => $user->hasRole('asesor'));
        config(['akses.admin_akses_penuh' => true]);

        $this->assertTrue($this->userWithRole('admin')->can('revisi-nilai'));
        $this->assertFalse($this->userWithRole('operator')->can('revisi-nilai'));
        $this->assertTrue($this->userWithRole('asesor')->can('revisi-nilai'));
    }

    public function test_admin_ditolak_gate_khusus_asesor_saat_akses_penuh_dimatikan(): void
    {
        Gate::define('revisi-nilai', fn (User $user) => $user->hasRole('asesor'));
        config(['akses.admin_akses_penuh' => false]);

        $this->assertFalse($this->userWithRole('admin')->can('revisi-nilai'));
    }

    public function test_akses_penuh_admin_tidak_aktif_di_produksi_walau_diset_true(): void
    {
        Gate::define('revisi-nilai', fn (User $user) => $user->hasRole('asesor'));
        config(['akses.admin_akses_penuh' => true]);
        $this->app['env'] = 'production';

        $this->assertFalse($this->userWithRole('admin')->can('revisi-nilai'));
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $user = $this->userWithRole('operator');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah-total'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'salah-total'])
            ->assertSessionHasErrors('email');

        $this->assertTrue(RateLimiter::tooManyAttempts(strtolower($user->email).'|127.0.0.1', 5));
    }
}

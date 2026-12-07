<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Form institusi (INS-1) tampil sebagai dialog: dibuka dari +Instansi atau ikon ubah. */
class InstitusiDialogTest extends TestCase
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

    public function test_daftar_menampilkan_tombol_instansi_dan_dialog_tertutup(): void
    {
        $this->actingAs($this->operator())->get(route('institusi.index'))
            ->assertOk()
            ->assertSee('+ Instansi')
            ->assertSee('id="dialog-institusi"', false)
            ->assertDontSee('dialogInstitusi.showModal();', false);
    }

    public function test_tambah_dan_ubah_membuka_dialog_otomatis(): void
    {
        $user = $this->operator();
        $sekolah = School::create(['nama' => 'SMA Dummy', 'jenis' => School::JENIS_SEKOLAH]);

        $this->actingAs($user)->get(route('institusi.index', ['tambah' => 1]))
            ->assertOk()
            ->assertSee('dialogInstitusi.showModal();', false);

        $this->actingAs($user)->get(route('institusi.edit', $sekolah))
            ->assertOk()
            ->assertSee('Ubah institusi')
            ->assertSee('dialogInstitusi.showModal();', false);
    }
}

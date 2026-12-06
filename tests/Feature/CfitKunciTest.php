<?php

namespace Tests\Feature;

use App\Models\CfitKunci;
use App\Models\User;
use Database\Seeders\CfitNormSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CfitKunciTest extends TestCase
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

    /** @return array<int, array<int, string>> */
    private function kunciPenuh(string $huruf = 'B'): array
    {
        $data = [];
        foreach ([1 => 13, 2 => 14, 3 => 13, 4 => 10] as $bagian => $jumlah) {
            for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                $data[$bagian][$nomor] = $huruf;
            }
        }

        return $data;
    }

    public function test_tab_kunci_soal_menampilkan_jenis_3a_dan_50_butir(): void
    {
        $html = $this->actingAs($this->operator())
            ->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'kunci']))
            ->assertOk()
            ->assertSee('Kunci soal')
            ->getContent();

        $this->assertStringContainsString('<option value="3A" selected>3A</option>', $html);
        $this->assertSame(50, substr_count($html, 'class="cfit-jawab"'));
    }

    public function test_kunci_tersimpan_per_jenis_tes_dan_dimuat_ulang(): void
    {
        $user = $this->operator();

        $this->actingAs($user)->put(route('pengaturan.norma.kunci.simpan', ['kode' => 'cfit']), [
            'jenis' => '3A',
            'kunci' => $this->kunciPenuh('b'),
        ])->assertRedirect()
            ->assertSessionHas('status', 'kunci-tersimpan');

        $this->assertSame(str_repeat('B', 50), CfitKunci::where('jenis_tes', '3A')->value('kunci'));

        $html = $this->actingAs($user)
            ->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'kunci', 'jenis' => '3A']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Terisi 50 dari 50 butir', $html);
        $this->assertStringContainsString('value="B"', $html);
    }

    public function test_tiap_jenis_tes_membuka_kuncinya_sendiri(): void
    {
        config(['cfit_kunci.jenis' => [
            '3A' => ['label' => 'Jenis tes 3A', 'skala' => 'skala 3'],
            '3B' => ['label' => 'Jenis tes 3B', 'skala' => 'skala 3'],
        ]]);
        $user = $this->operator();

        $this->actingAs($user)->put(route('pengaturan.norma.kunci.simpan', ['kode' => 'cfit']), [
            'jenis' => '3B',
            'kunci' => $this->kunciPenuh('D'),
        ])->assertSessionHasNoErrors();

        $html = $this->actingAs($user)
            ->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'kunci', 'jenis' => '3A']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Terisi 0 dari 50 butir', $html);
        $this->assertStringContainsString('<option value="3B"', $html);

        $html3b = $this->actingAs($user)
            ->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'kunci', 'jenis' => '3B']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Terisi 50 dari 50 butir', $html3b);
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->operator())->put(route('pengaturan.norma.kunci.simpan', ['kode' => 'cfit']), [
            'jenis' => '9Z',
            'kunci' => $this->kunciPenuh('A'),
        ])->assertSessionHasErrors(['jenis']);
    }
}

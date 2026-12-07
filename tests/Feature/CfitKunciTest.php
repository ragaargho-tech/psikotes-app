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
                $data[$bagian][$nomor] = [0 => $huruf, 1 => ''];
            }
        }

        return $data;
    }

    public function test_tab_kunci_soal_menampilkan_jenis_3a_dan_50_butir_dengan_dua_kotak(): void
    {
        $html = $this->actingAs($this->operator())
            ->get(route('pengaturan.norma.show', ['kode' => 'cfit', 'skala' => 'kunci']))
            ->assertOk()
            ->assertSee('Kunci soal')
            ->getContent();

        $this->assertStringContainsString('<option value="3A" selected>3A</option>', $html);
        // 50 butir, masing-masing dua kotak kunci (pertama dan kedua).
        $this->assertSame(100, substr_count($html, 'class="cfit-jawab"'));
    }

    public function test_kunci_tersimpan_per_jenis_tes_dan_dimuat_ulang(): void
    {
        $user = $this->operator();

        $this->actingAs($user)->put(route('pengaturan.norma.kunci.simpan', ['kode' => 'cfit']), [
            'jenis' => '3A',
            'kunci' => $this->kunciPenuh('b'),
        ])->assertRedirect()
            ->assertSessionHas('status', 'kunci-tersimpan');

        $this->assertSame(str_repeat('B.', 50), CfitKunci::where('jenis_tes', '3A')->value('kunci'));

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

    public function test_tiap_butir_bisa_punya_dua_kunci_dan_kunci_kedua_sama_dikosongkan(): void
    {
        $user = $this->operator();
        $data = $this->kunciPenuh('B');
        $data[1][1] = [0 => 'A', 1 => 'B'];   // dua kunci berbeda: AB
        $data[1][2] = [0 => 'C', 1 => 'c'];   // kunci kedua sama dengan yang pertama: disimpan C.
        $data[1][3] = [0 => '', 1 => 'D'];    // hanya kunci kedua: .D

        $this->actingAs($user)->put(route('pengaturan.norma.kunci.simpan', ['kode' => 'cfit']), [
            'jenis' => '3A',
            'kunci' => $data,
        ])->assertSessionHas('status', 'kunci-tersimpan');

        $tersimpan = CfitKunci::where('jenis_tes', '3A')->value('kunci');
        $this->assertSame('AB', substr($tersimpan, 0, 2));
        $this->assertSame('C.', substr($tersimpan, 2, 2));
        $this->assertSame('.D', substr($tersimpan, 4, 2));
        $this->assertSame(100, strlen($tersimpan));
    }
}

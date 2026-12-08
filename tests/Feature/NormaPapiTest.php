<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PapiKamus;
use App\Models\User;
use App\Support\PapiStandar;
use Database\Seeders\PapiKamusSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengaturan Norma > PAPI Kostick: kartu di daftar, rincian per kode, simpan dengan validasi, dan sinkron ke skoring. */
class NormaPapiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PapiKamusSeeder::class);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        return $user;
    }

    /** Payload formulir: semua baris kamus, dengan isian asli kecuali yang diganti. */
    private function payload(array $ganti = []): array
    {
        $kamus = [];
        foreach (PapiKamus::query()->orderBy('urutan')->get() as $b) {
            $kamus[$b->id] = ['simbol' => $b->simbol, 'nilai' => $b->nilai];
        }

        return ['kamus' => array_replace_recursive($kamus, $ganti)];
    }

    private function idKode(string $kode, int $nomor = 1): int
    {
        return PapiKamus::query()->where('kode', $kode)->orderBy('urutan')->skip($nomor - 1)->value('id');
    }

    public function test_daftar_norma_menampilkan_kartu_papi_dengan_ringkasan_kamus(): void
    {
        $this->actingAs($this->operator())
            ->get(route('pengaturan.norma.index'))
            ->assertOk()
            ->assertSee('PAPI Kostick')
            ->assertSee('14 dari 20 kode')
            ->assertSee('71 baris kamus')
            ->assertSee('Norma sementara')
            ->assertSee(route('pengaturan.norma.show', 'papi'), false);
    }

    public function test_rincian_papi_menampilkan_panel_per_kode_dan_kode_kosong_tetap_disediakan(): void
    {
        $html = $this->actingAs($this->operator())
            ->get(route('pengaturan.norma.show', 'papi'))
            ->assertOk()
            ->assertSee('Kode belum ada di kamus: PAPI_L, PAPI_I, PAPI_T, PAPI_V, PAPI_P, PAPI_W', false)
            ->assertDontSee('Angka belum tercakup')
            ->assertSee('class="norma-papi-panel"', false)
            ->getContent();

        $this->assertSame(20, substr_count($html, 'class="norma-papi-panel"'));
        // Kode tanpa kamus punya panel dan lima baris isian kosong.
        $this->assertStringContainsString('data-kode-papi="L"', $html);
        $this->assertSame(5, preg_match_all('/name="kamus_baru\[L\]\[\d\]\[simbol\]"/', $html));
        $this->assertStringContainsString('name="kamus_baru[L][0][simbol]"', $html);
        $this->assertStringNotContainsString('placeholder="0"', $html);
    }

    public function test_simpan_mengubah_simbol_dan_nilai_lalu_tercatat_di_log(): void
    {
        $id = $this->idKode('G');

        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload([$id => ['simbol' => '0-2', 'nilai' => 2]]))
            ->assertRedirect(route('pengaturan.norma.show', 'papi'))
            ->assertSessionHas('status', 'kamus-tersimpan')
            ->assertSessionHas('diubah', 1);

        $this->assertDatabaseHas('papi_kamus', ['id' => $id, 'simbol' => '0-2', 'nilai' => 2]);

        $log = AuditLog::where('aksi', 'ubah_norma_papi')->firstOrFail();
        $this->assertSame(['kode' => 'G', 'simbol' => '0-1', 'nilai' => 1], $log->data_lama[$id]);
        $this->assertSame(['kode' => 'G', 'simbol' => '0-2', 'nilai' => 2], $log->data_baru[$id]);
    }

    public function test_perubahan_norma_langsung_dipakai_skor_skoring(): void
    {
        // Angka mentah 0 untuk PAPI_G semula bernilai 1. Setelah norma diubah, nilainya 4.
        $this->assertSame(1, PapiStandar::untuk('0'.str_repeat('.', 19))[0]['standar']);

        $id = $this->idKode('G');
        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload([$id => ['simbol' => '0', 'nilai' => 4]]));

        $this->assertSame(4, PapiStandar::untuk('0'.str_repeat('.', 19))[0]['standar']);
    }

    public function test_simpan_tanpa_perubahan_tidak_menulis_log(): void
    {
        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload())
            ->assertSessionHas('status', 'kamus-tidak-berubah');

        $this->assertDatabaseMissing('audit_logs', ['aksi' => 'ubah_norma_papi']);
    }

    public function test_simpan_ditolak_bila_angka_yang_sama_bernilai_berbeda_dalam_satu_kode(): void
    {
        // PAPI_G: "0-1" bernilai 1, baris kedua memakai angka 1 dengan nilai 3 → bentrok.
        $kedua = $this->idKode('G', 2);

        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload([$kedua => ['simbol' => '1', 'nilai' => 3]]))
            ->assertSessionHasErrors("kamus.{$kedua}.simbol");

        $this->assertDatabaseHas('papi_kamus', ['id' => $kedua, 'simbol' => '2-3', 'nilai' => 2]);
    }

    public function test_simpan_ditolak_bila_simbol_tidak_dikenali_atau_nilai_di_luar_1_sampai_5(): void
    {
        $id = $this->idKode('G');

        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload([$id => ['simbol' => 'abc', 'nilai' => 2]]))
            ->assertSessionHasErrors("kamus.{$id}.simbol");

        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload([$id => ['simbol' => '0-1', 'nilai' => 6]]))
            ->assertSessionHasErrors("kamus.{$id}.nilai");

        $this->assertDatabaseMissing('audit_logs', ['aksi' => 'ubah_norma_papi']);
    }

    public function test_simpan_hanya_bisa_dilakukan_peran_yang_berhak(): void
    {
        $skorer = User::factory()->create();
        $skorer->assignRole('skorer');

        $this->actingAs($skorer)->put(route('pengaturan.norma.papi.simpan'), $this->payload())->assertForbidden();
    }

    public function test_kode_tanpa_kamus_bisa_ditambah_baris_baru_lalu_dipakai_skoring(): void
    {
        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload() + ['kamus_baru' => ['L' => [0 => ['simbol' => '0-1', 'nilai' => 2]]]])
            ->assertSessionHas('status', 'kamus-tersimpan')
            ->assertSessionHas('diubah', 1);

        $this->assertDatabaseHas('papi_kamus', ['kode' => 'L', 'simbol' => '0-1', 'nilai' => 2]);
        // PAPI_L ada di posisi kedua; angka mentah 0 bernilai 2 sesuai baris baru.
        $this->assertSame(2, PapiStandar::untuk('.0'.str_repeat('.', 18))[1]['standar']);
        $this->assertNotNull(AuditLog::where('aksi', 'ubah_norma_papi')->first());
    }

    public function test_baris_baru_tanpa_nilai_atau_bentrok_ditolak(): void
    {
        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload() + ['kamus_baru' => ['L' => [0 => ['simbol' => '0-1', 'nilai' => '']]]])
            ->assertSessionHasErrors('kamus_baru.L.0.nilai');

        // PAPI_G sudah punya angka 0 bernilai 1; baris baru untuk G dengan angka 0 bernilai 3 bentrok.
        $this->actingAs($this->operator())
            ->put(route('pengaturan.norma.papi.simpan'), $this->payload() + ['kamus_baru' => ['G' => [0 => ['simbol' => '0', 'nilai' => 3]]]])
            ->assertSessionHasErrors('kamus_baru.G.0.simbol');

        $this->assertDatabaseMissing('papi_kamus', ['kode' => 'L']);
    }
}

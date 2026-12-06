<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Filter di menu Skor (HDR-F) hanya berjalan setelah tombol Filter ditekan. */
class SkorFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_halaman_skor_punya_tombol_filter_dan_tidak_mengirim_otomatis(): void
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $this->actingAs($user)->get(route('skoring.index'))
            ->assertOk()
            ->assertSee('data-area="HDR-F"', false)
            ->assertSee('>Filter</button>', false)
            ->assertDontSee("document.getElementById('filter-skor').submit()", false);
    }
}

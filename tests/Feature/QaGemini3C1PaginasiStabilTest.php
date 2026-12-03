<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FilterAkun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** C1 (laporan QA): pagination /super-admin/akun tidak stabil karena ->latest() tanpa tie-breaker. */
class QaGemini3C1PaginasiStabilTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_pakai_id_sebagai_tie_breaker_setelah_created_at(): void
    {
        $sql = FilterAkun::terapkan(User::query(), FilterAkun::dari(request()))->toSql();

        $this->assertMatchesRegularExpression('/order by .*created_at.* desc, .*id.* desc/i', $sql);
    }

    public function test_urutan_akun_dengan_created_at_sama_tetap_stabil_lintas_request(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $samaDetik = now();
        User::factory()->count(10)->create(['role' => 'extras', 'created_at' => $samaDetik, 'updated_at' => $samaDetik]);

        $urutan1 = $this->actingAs($sa)->get(route('super-admin.akun.index', ['role' => 'extras']))
            ->assertOk()->viewData('users')->pluck('id')->all();
        $urutan2 = $this->actingAs($sa)->get(route('super-admin.akun.index', ['role' => 'extras']))
            ->assertOk()->viewData('users')->pluck('id')->all();

        $this->assertSame($urutan1, $urutan2, 'Urutan halaman harus identik di request berulang walau created_at sama.');
        $this->assertCount(10, $urutan1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MOBILE-3 (laporan Luna, retest mobile): overflow horizontal ~12px di
 * /super-admin/dashboard pada 360px, diukur via Playwright (document.body.scrollWidth
 * vs window.innerWidth, tidak dikomit - lihat MOBILE-2 soal keterbatasan infra test
 * browser). Elemen penyebab: .sa-card di dalam .sa-command-grid (grid-template-columns:
 * 1fr) tidak punya min-width:0, jadi track grid ikut melebar sesuai konten anaknya yang
 * tidak bisa wrap (<x-navigasi-timeline> 3 tab skala). Halaman admin/client/extras
 * dashboard, /super-admin/akun, dan /invoice TIDAK overflow di 360px maupun 390px - cuma
 * halaman ini yang bermasalah.
 */
class QaGemini3Mobile3Test extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_sa_command_grid_punya_min_width_nol(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $html = $this->actingAs($sa)->get(route('super-admin.dashboard'))->assertOk()->getContent();

        $start = strpos($html, 'class="sa-command-grid"');
        $this->assertNotFalse($start);
        $blok = substr($html, $start, 1200);

        $this->assertSame(2, substr_count($blok, 'min-width: 0;'), 'Kedua kartu di dalam sa-command-grid harus punya min-width:0 (cegah track grid melebar karena anak yang tidak wrap).');
    }
}

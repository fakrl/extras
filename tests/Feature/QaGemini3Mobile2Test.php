<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MOBILE-2 (laporan Luna, retest mobile): dua overflow CSS di viewport 360-390px.
 * Diverifikasi visual via Playwright sekali pakai (tidak dikomit, proyek ini belum
 * punya infra Dusk/Playwright formal) - assertion di sini cuma menjaga aturan CSS-nya
 * tidak hilang/kebalik di refactor berikutnya.
 */
class QaGemini3Mobile2Test extends TestCase
{
    use RefreshDatabase;

    public function test_hp_mock_stack_punya_margin_cadangan_untuk_hero_float_mobile(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/\.hp-mock-stack\s*\{\s*margin-bottom:\s*\d+px/s', $html);
    }

    public function test_tahap_perlu_dibatasi_lebar_tab_dan_boleh_wrap(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('.tahap-perlu {', $html);
        $this->assertMatchesRegularExpression('/\.tahap-perlu\s*\{[^}]*max-width:\s*100%/s', $html);
        $this->assertStringNotContainsString('white-space: nowrap; }', $this->ambilBlokTahapPerlu($html));
    }

    private function ambilBlokTahapPerlu(string $html): string
    {
        preg_match('/\.tahap-perlu\s*\{[^}]*\}/s', $html, $m);

        return $m[0] ?? '';
    }
}

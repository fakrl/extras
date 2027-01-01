<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Support\LandingPageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Poster portofolio: grid statis maksimal 6 item. Roster publik menampilkan maksimal 12 kartu. */
class CbLandingTanpaDuplikatTest extends TestCase
{
    use RefreshDatabase;

    private function cast(int $n, int $dari = 1): void
    {
        for ($i = $dari; $i < $dari + $n; $i++) {
            $user = User::factory()->create(['role' => 'extras', 'username' => "cast_{$i}"]);
            $p = ExtrasProfile::create(['user_id' => $user->id, 'foto_profil_path' => "x/{$i}.jpg"]);
            $p->forceFill(['izin_tampil_publik' => true, 'tampil_di_beranda' => true, 'tampil_di_beranda_at' => now()->addSeconds($i)])->save();
            $p->generateShareToken();
            $settings = LandingPageSettings::current();
            $settings['shortcut_profile_ids'] = array_values(array_unique([...$settings['shortcut_profile_ids'], $p->id]));
            LandingPageSettings::save($settings);
        }
    }

    private function porto(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $proyek = CastingProject::create([
                'admin_id' => User::factory()->create(['role' => 'admin'])->id, 'nama_produksi' => "Film {$i}", 'share_token' => Str::random(32),
                'deadline' => today()->subDays(20), 'kuota' => 5, 'status' => 'ditutup', 'client_request_status' => 'disetujui',
                'tampil_portofolio' => true, 'poster_path' => "posters/film-{$i}.jpg", 'portofolio_judul' => "Porto {$i}", 'portofolio_tahun' => 2020 + $i,
            ]);
            $settings = LandingPageSettings::current();
            $settings['portfolio_project_ids'] = array_values(array_unique([...($settings['portfolio_project_ids'] ?? []), $proyek->id]));
            LandingPageSettings::save($settings);
        }
    }

    private function html(): string
    {
        return $this->get('/')->assertOk()->getContent();
    }

    private function hitung(string $html, string $pola): int
    {
        return substr_count($html, $pola);
    }

    public function test_konstanta_bernama(): void
    {
        $this->assertSame([12, 8], [HomeController::CAST_TAMPIL, HomeController::PORTO_MAKS]);
    }

    public function test_tanpa_data_bagian_tidak_muncul_dan_roster_publik_muncul_meski_kurang_dari_empat(): void
    {
        $html = $this->html();
        $this->assertStringNotContainsString('id="cast"', $html);
        $this->assertStringNotContainsString('id="portofolio"', $html);
        $this->cast(1);
        $this->assertStringContainsString('id="cast"', $this->html());
    }

    public function test_cast_tampil_tanpa_duplikat(): void
    {
        $this->cast(7);
        $html = $this->html();
        $this->assertSame(7, $this->hitung($html, 'class="cast-card"'));
        $this->assertStringNotContainsString('data-dup', $html);
        preg_match_all('/@cast_\d+</', $html, $m);
        $this->assertCount(7, $m[0]);
        $this->assertCount(7, array_unique($m[0]));
    }

    public function test_cast_dibatasi_maksimal_12(): void
    {
        $this->cast(20);
        $html = $this->html();
        $this->assertSame(12, $this->hitung($html, 'class="cast-card"'));
        $this->assertStringNotContainsString('data-dup', $html);
    }

    public function test_porto_satu_set_tanpa_duplikat_dan_batas(): void
    {
        $this->porto(2);
        $html = $this->html();
        $this->assertSame(2, $this->hitung($html, 'class="porto-card"'));
        $this->assertStringNotContainsString('data-dup', $html);

        $this->porto(10);
        $html = $this->html();
        $this->assertSame(6, $this->hitung($html, 'class="porto-card"'));
        $this->assertStringNotContainsString('data-dup', $html);
    }

    public function test_portofolio_menggunakan_grid_tanpa_carousel(): void
    {
        $this->cast(5);
        $this->porto(3);
        $html = $this->html();
        $this->assertStringContainsString('class="porto-static-grid" data-motion-stagger="portfolio"', $html);
        $this->assertStringNotContainsString('data-carousel', $html);
        $this->assertStringNotContainsString('marquee-nav', $html);
    }

    /**
     * Regression guard (bukan simulasi klik sungguhan - itu di-verifikasi manual via
     * screenshot/puppeteer, lihat DEV-NOTES): setPointerCapture cuma boleh dipanggil
     * SETELAH threshold drag terlampaui (di dalam blok `if (!moved ...)`), dan cuma
     * untuk pointerType mouse - supaya klik polos (tanpa drag) tetap membuka tautan
     * kartu di semua pointer type, dan swipe sentuh/pen tetap pakai scroll native.
     */
    public function test_landing_tidak_memuat_script_carousel(): void
    {
        $html = $this->html();
        $this->assertStringNotContainsString('setPointerCapture(pointerId)', $html);
        $this->assertStringNotContainsString('autoDir', $html);
    }
}

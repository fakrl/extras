<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Support\LandingPageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SPEC.md Bagian CK: landing ringkas, hapus About/Visi-Misi/Services/footer-cta/modal,
 * tambah Cara Kerja + FAQ, Cast & Portofolio pindah setelah Lowongan.
 */
class CkLandingRingkasTest extends TestCase
{
    use RefreshDatabase;

    public function test_blok_lama_hilang_dan_blok_baru_ada(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['Visi', 'Misi', 'Karyawan', 'Tahun Berdiri', 'InDrive', 'welcome-modal', 'Kenapa<br>JBTB', 'Tentang Kami'] as $hilang) {
            $this->assertStringNotContainsString($hilang, $html);
        }

        foreach (['id="cara-kerja"', 'id="faq"', 'id="lowongan"'] as $ada) {
            $this->assertStringContainsString($ada, $html);
        }
    }

    public function test_faq_default_mengikuti_landing_page_settings(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $faq = substr($html, (int) strpos($html, 'id="faq"'));

        $faqDefault = LandingPageSettings::defaults()['faqs'];
        $this->assertSame(count($faqDefault), substr_count($faq, 'class="lowongan-item"'));
        foreach (array_column($faqDefault, 'question') as $pertanyaan) {
            $this->assertStringContainsString($pertanyaan, $faq);
        }
    }

    public function test_nav_dan_footer_tautan_baru(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('#tentang', $html);
        $this->assertStringNotContainsString('#layanan', $html);
        $this->assertStringContainsString('#cara-kerja', $html);
        $this->assertStringContainsString('#faq', $html);
        $this->assertStringContainsString('PT. JBTB Casting Creative Group', $html);
        $this->assertStringContainsString('NIB terdaftar OSS', $html);
    }

    public function test_hero_uses_profile_action_greeting_and_no_hero_cta(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="lp-hero-greeting" data-auth-greeting', $html);
        $this->assertStringContainsString('Selamat datang', $html);
        $this->assertStringContainsString("authGreeting.textContent = authHour < 11 ? 'Selamat pagi'", $html);
        $this->assertStringContainsString('nav-profile-action', $html);
        $this->assertStringContainsString('aria-label="Profil"', $html);
        $this->assertStringNotContainsString('class="cta-row"', $html);
    }

    public function test_hero_roster_collage_only_renders_for_public_profiles(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('<div class="lp-hero-collage"', $html);

        $extras = User::factory()->create(['role' => 'extras', 'username' => 'talent_publik']);
        $profile = ExtrasProfile::create([
            'user_id' => $extras->id,
            'nama_asli' => 'Talent Publik',
            'foto_profil_path' => 'profiles/talent-publik.jpg',
        ]);
        $profile->forceFill(['izin_tampil_publik' => true, 'tampil_di_beranda' => true])->save();
        $profile->generateShareToken();
        $settings = LandingPageSettings::defaults();
        $settings['shortcut_profile_ids'] = [$profile->id];
        LandingPageSettings::save($settings);

        $this->get('/')->assertOk()->assertSee('<div class="lp-hero-collage"', false);
    }

    public function test_roster_has_public_info_dynamic_category_filters_and_featured_in_same_grid(): void
    {
        $extras = User::factory()->create(['role' => 'extras', 'username' => 'talent_pilihan']);
        $profile = ExtrasProfile::create([
            'user_id' => $extras->id,
            'nama_asli' => 'Talent Pilihan',
            'foto_profil_path' => 'profiles/talent-pilihan.jpg',
        ]);
        $profile->forceFill(['izin_tampil_publik' => true, 'tampil_di_beranda' => true])->save();
        $profile->generateShareToken();
        $settings = LandingPageSettings::defaults();
        $settings['shortcut_profile_ids'] = [$profile->id];
        LandingPageSettings::save($settings);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="cast-info-button"', $html);
        $this->assertStringContainsString('id="cast-info-note" hidden', $html);
        $this->assertStringContainsString('aria-label="Filter kategori talent"', $html);
        $this->assertStringContainsString('data-cast-chip data-kategori="', $html);
        $this->assertStringContainsString('class="cast-grid"', $html);
        $this->assertStringContainsString('class="cast-featured-label">Pilihan</span>', $html);
        $this->assertStringNotContainsString('id="featured-extras"', $html);
    }

    public function test_tidak_merender_carousel_portofolio_kosong_dan_menghormati_reduced_motion(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="portofolio"', $html);
        $this->assertStringNotContainsString('class="marquee"', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
    }

    public function test_portofolio_lebih_dari_dua_tetap_grid_dengan_stagger_dan_hover_ringan(): void
    {
        $ids = [];
        foreach (range(1, 4) as $number) {
            $ids[] = CastingProject::factory()->create([
                'nama_produksi' => 'Film Portofolio '.$number,
                'tampil_portofolio' => true,
                'poster_path' => 'portofolio/'.$number.'.jpg',
            ])->id;
        }
        $settings = LandingPageSettings::defaults();
        $settings['portfolio_project_ids'] = $ids;
        LandingPageSettings::save($settings);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'class="porto-card" data-motion-stagger-item'));
        $this->assertStringContainsString('class="porto-static-grid" data-motion-stagger="portfolio"', $html);
        $this->assertStringNotContainsString('data-carousel', $html);
        $this->assertStringContainsString('.porto-card:hover', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
    }

    public function test_portofolio_tanpa_poster_tidak_memunculkan_kartu_placeholder(): void
    {
        CastingProject::factory()->create([
            'nama_produksi' => 'Film Tanpa Poster',
            'tampil_portofolio' => true,
            'poster_path' => null,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="portofolio"', $html);
        $this->assertStringNotContainsString('ti-movie', $html);
    }
}

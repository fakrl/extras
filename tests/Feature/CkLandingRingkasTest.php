<?php

namespace Tests\Feature;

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

    public function test_tidak_merender_carousel_portofolio_kosong_dan_menghormati_reduced_motion(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="portofolio"', $html);
        $this->assertStringNotContainsString('class="marquee"', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
    }
}

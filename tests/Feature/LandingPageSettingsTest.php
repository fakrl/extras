<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Support\LandingPageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingPageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_settings_are_only_available_to_the_dev_super_admin(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('super-admin.landing-settings'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('super-admin.landing-settings'))
            ->assertForbidden();

        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'extras']);
        $this->actingAs($dev)
            ->get(route('super-admin.landing-settings'))
            ->assertOk()
            ->assertSeeText('Landing Page Setting');
    }

    public function test_unmodified_landing_keeps_its_existing_sections_and_faqs(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['id="beranda"', 'id="cara-kerja"', 'id="lowongan"', 'id="faq"'] as $section) {
            $this->assertStringContainsString($section, $html);
        }

        $faq = substr($html, (int) strpos($html, 'id="faq"'));
        $this->assertSame(6, substr_count($faq, 'class="lowongan-item"'));
        $this->assertStringContainsString('Daftarnya bayar?', $faq);
    }

    public function test_dev_can_configure_sections_faq_and_public_profile_shortcuts(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'extras']);
        $extras = User::factory()->create(['role' => 'extras', 'username' => 'pilihan_dev']);
        $profile = ExtrasProfile::create([
            'user_id' => $extras->id,
            'nama_asli' => 'Profil pilihan',
            'foto_profil_path' => 'profiles/pilihan.jpg',
        ]);
        $profile->forceFill(['izin_tampil_publik' => true, 'tampil_di_beranda' => true])->save();
        $profile->generateShareToken();

        $this->actingAs($dev)
            ->put(route('super-admin.landing-settings'), [
                'sections' => ['hero' => '1', 'jobs' => '1', 'roster' => '1', 'faq' => '1'],
                'faq_questions' => ['Pertanyaan pilihan?', 'Pertanyaan kedua?', 'Pertanyaan ketiga?', 'Pertanyaan keempat?', 'Pertanyaan kelima?'],
                'faq_answers' => ['Jawaban pilihan.', 'Jawaban kedua.', 'Jawaban ketiga.', 'Jawaban keempat.', 'Jawaban kelima.'],
                'shortcut_profile_ids' => [$profile->id],
            ])
            ->assertRedirect(route('super-admin.landing-settings'))
            ->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="beranda"', $html);
        $this->assertStringNotContainsString('id="cara-kerja"', $html);
        $this->assertStringContainsString('id="faq"', $html);
        $this->assertStringContainsString('Pertanyaan pilihan?', $html);
        $this->assertStringNotContainsString('Daftarnya bayar?', $html);
        $this->assertStringContainsString('@pilihan_dev', $html);
        $this->assertStringContainsString('Pertanyaan kedua?', $html);
        $this->assertStringContainsString('Pertanyaan kelima?', $html);
        $this->assertStringContainsString(route('public.extras.profile', $profile->share_token), $html);
        $this->assertStringContainsString('class="cast-featured-label">Pilihan</span>', $html);
    }

    public function test_dev_can_edit_landing_copy_and_the_homepage_renders_it(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $copy = LandingPageSettings::defaults()['copy'];
        $copy['hero_eyebrow'] = 'Talent untuk cerita baru';
        $copy['services'][0]['title'] = 'Kenalkan profilmu';
        $copy['services'][0]['body'] = 'Pilih foto yang kamu izinkan untuk tampil.';

        $this->actingAs($dev)->put(route('super-admin.landing-settings'), [
            'sections' => array_fill_keys(array_keys(LandingPageSettings::defaults()['sections']), '1'),
            'copy' => $copy,
            'faq_questions' => [],
            'faq_answers' => [],
        ])->assertRedirect(route('super-admin.landing-settings'))->assertSessionHasNoErrors();

        $this->assertSame('Talent untuk cerita baru', LandingPageSettings::current()['copy']['hero_eyebrow']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Talent untuk cerita baru', $html);
        $this->assertStringContainsString('Kenalkan profilmu', $html);
        $this->assertStringContainsString('Pilih foto yang kamu izinkan untuk tampil.', $html);
    }

    public function test_dev_selects_at_most_six_portfolio_posters_and_the_landing_uses_only_selected_ones(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        Storage::fake('public');
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $projects = collect(range(1, 7))->map(fn ($number) => CastingProject::factory()->create([
            'client_id' => $client->id,
            'poster_path' => "posters/{$number}.jpg",
            'tampil_portofolio' => true,
            'nama_produksi' => "Judul Film {$number}",
        ]));

        $this->actingAs($dev)->put(route('super-admin.landing-settings'), [
            'sections' => ['portfolio' => '1'],
            'portfolio_project_ids' => $projects->take(6)->pluck('id')->all(),
            'portfolio_poster' => UploadedFile::fake()->image('poster-pilihan.jpg'),
            'faq_questions' => [],
            'faq_answers' => [],
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $posterPath = LandingPageSettings::current()['portfolio_poster'];
        $this->assertStringContainsString('Judul Film 1', $html);
        $this->assertStringNotContainsString('Judul Film 7', $html);
        $this->assertStringContainsString(asset('storage/'.$posterPath), $html);

        $this->actingAs($dev)->put(route('super-admin.landing-settings'), [
            'sections' => ['portfolio' => '1'],
            'portfolio_project_ids' => [$projects->first()->id],
            'faq_questions' => [],
            'faq_answers' => [],
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('class="porto-static-grid"', $html);
        $this->assertStringNotContainsString('class="marquee"', $html);

        $this->from(route('super-admin.landing-settings'))->put(route('super-admin.landing-settings'), [
            'sections' => ['portfolio' => '1'],
            'portfolio_project_ids' => $projects->pluck('id')->all(),
            'faq_questions' => [],
            'faq_answers' => [],
        ])->assertRedirect(route('super-admin.landing-settings'))
            ->assertSessionHasErrors(['portfolio_project_ids']);
    }

    public function test_landing_settings_fa_q_and_profile_fields_are_in_collapsible_sections_with_six_choice_lock(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        $html = $this->actingAs($dev)->get(route('super-admin.landing-settings'))->assertOk()->getContent();

        $this->assertStringContainsString('<details open aria-labelledby="landing-faq-title"', $html);
        $this->assertStringContainsString('<details open aria-labelledby="landing-shortcuts-title"', $html);
        $this->assertStringContainsString('checked >= 6 && !input.checked', $html);
        $this->assertStringContainsString('Dipilih 0 dari 6', $html);
    }

    public function test_dev_cannot_select_a_profile_without_public_display_permission(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $extras = User::factory()->create(['role' => 'extras', 'username' => 'privat_dev']);
        $profile = ExtrasProfile::create([
            'user_id' => $extras->id,
            'nama_asli' => 'Profil privat',
            'foto_profil_path' => 'profiles/privat.jpg',
        ]);
        $profile->forceFill(['izin_tampil_publik' => false, 'tampil_di_beranda' => true])->save();
        $profile->generateShareToken();

        $this->actingAs($dev)
            ->from(route('super-admin.landing-settings'))
            ->put(route('super-admin.landing-settings'), [
                'sections' => [],
                'faq_questions' => [],
                'faq_answers' => [],
                'shortcut_profile_ids' => [$profile->id],
            ])
            ->assertRedirect(route('super-admin.landing-settings'))
            ->assertSessionHasErrors('shortcut_profile_ids');

        $this->assertStringNotContainsString($profile->share_token, $this->get('/')->assertOk()->getContent());
    }
}

<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Support\LandingPageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Restyle Sorot: headline hero dari config('brand.hero_title') dengan kata aksen
 * italic-serif, dan statistik hero cuma tampil kalau datanya nyata (bukan karangan).
 */
class HeroSorotTest extends TestCase
{
    use RefreshDatabase;

    public function test_headline_hero_dari_config_dengan_aksen_italic(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $raw = config('brand.hero_title');
        preg_match('/\*(.+?)\*/', $raw, $m);
        $kataAksen = $m[1];

        $this->assertStringContainsString('<span class="hp-accent-serif">'.$kataAksen.'</span>', $html);
        $this->assertStringNotContainsString('*'.$kataAksen.'*', $html);
    }

    public function test_statistik_hero_tersembunyi_kalau_tidak_ada_data_nyata(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('class="hp-stats"', $html);
        $this->assertStringNotContainsString('class="hp-hero-float"', $html);
        $this->assertStringNotContainsString('class="hp-hero-visual"', $html);
        $this->assertStringContainsString('class="lp-hero-grid lp-hero-grid-no-photos"', $html);
    }

    public function test_statistik_hero_tampil_dengan_angka_asli_saat_ada_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CastingProject::factory()->create([
            'admin_id' => $admin->id,
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => now()->addDays(10),
            'kuota' => 5,
        ]);
        ExtrasProfile::create(['user_id' => User::factory()->create(['role' => 'extras'])->id]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="hp-stats"', $html);
        $this->assertMatchesRegularExpression('/hp-stat-num" data-motion-roll>1<\/span><span class="hp-stat-label">Casting dibuka/', $html);
        $this->assertMatchesRegularExpression('/hp-stat-num" data-motion-roll>1<\/span><span class="hp-stat-label">Peran dibuka/', $html);
        $this->assertMatchesRegularExpression('/hp-stat-num" data-motion-roll>5<\/span><span class="hp-stat-label">Kuota talent dibutuhkan/', $html);
        $this->assertMatchesRegularExpression('/hp-stat-num" data-motion-roll>1<\/span><span class="hp-stat-label">Talent terdaftar/', $html);
        $this->assertStringContainsString('class="hp-hero-float"', $html);
        $this->assertStringContainsString('Sedang dibuka 1 casting, 1 peran', $html);
    }

    public function test_lowongan_aktif_muncul_di_hero_sebelum_daftar_lowongan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CastingProject::factory()->create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Film Demo Aktif',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => now()->addDays(10),
            'kuota' => 5,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $hero = strpos($html, 'id="hero-lowongan"');
        $jobs = strpos($html, 'id="lowongan"');
        $project = strpos($html, 'Film Demo Aktif');

        $this->assertNotFalse($hero);
        $this->assertNotFalse($jobs);
        $this->assertNotFalse($project);
        $this->assertLessThan($jobs, $hero);
        $this->assertLessThan($jobs, $project);
    }

    public function test_hero_uses_public_talent_photos_instead_of_mock_cards(): void
    {
        $allowedProfiles = collect();
        foreach (['cast_a', 'cast_b', 'cast_c', 'cast_d'] as $username) {
            $user = User::factory()->create(['role' => 'extras', 'username' => $username]);
            $profile = ExtrasProfile::create([
                'user_id' => $user->id,
                'nama_asli' => 'Nama '.$username,
                'foto_profil_path' => 'x/'.$username.'.jpg',
            ]);
            $profile->forceFill([
                'izin_tampil_publik' => true,
                'tampil_di_beranda' => true,
                'tampil_di_beranda_at' => now(),
            ])->save();
            $profile->generateShareToken();
            $allowedProfiles->push($profile);
        }

        $privateUser = User::factory()->create(['role' => 'extras', 'username' => 'private_cast']);
        $privateProfile = ExtrasProfile::create([
            'user_id' => $privateUser->id,
            'nama_asli' => 'Nama privat',
            'foto_profil_path' => 'x/private_cast.jpg',
        ]);
        $privateProfile->forceFill([
            'izin_tampil_publik' => false,
            'tampil_di_beranda' => true,
            'tampil_di_beranda_at' => now(),
        ])->save();
        $privateProfile->generateShareToken();
        $settings = LandingPageSettings::defaults();
        $settings['shortcut_profile_ids'] = $allowedProfiles->pluck('id')->all();
        LandingPageSettings::save($settings);

        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/<img\b(?=[^>]*\bclass="lp-collage-img")(?=[^>]*\bsrc="([^"]+)")[^>]*>/i', $html, $matches);
        $allowedPhotoUrls = $allowedProfiles
            ->map(fn (ExtrasProfile $profile) => route('public.extras.foto', $profile->share_token).'?thumb=1')
            ->all();

        $this->assertCount(3, $matches[1]);
        foreach ($matches[1] as $photoUrl) {
            $this->assertContains($photoUrl, $allowedPhotoUrls);
        }
        $this->assertStringNotContainsString(
            route('public.extras.foto', $privateProfile->share_token).'?thumb=1',
            $html
        );
        $this->assertStringNotContainsString('hp-mock-card', $html);
    }

    /**
     * Guard anti-hotlink: semua <img>/<source> dengan src absolut http(s) harus
     * satu host dengan aplikasi sendiri (asset()/route() aman) - bukan domain luar
     * (situs referensi Sorot, Unsplash, dll).
     */
    public function test_landing_tanpa_gambar_eksternal_hotlink(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $hostSendiri = parse_url(config('app.url'), PHP_URL_HOST);

        preg_match_all('/<(?:img|source)[^>]+src="(https?:\/\/[^"]*)"/i', $html, $m);

        foreach ($m[1] as $src) {
            $this->assertSame($hostSendiri, parse_url($src, PHP_URL_HOST), "Gambar dari domain luar terdeteksi: {$src}");
        }
    }
}

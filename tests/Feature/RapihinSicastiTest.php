<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Support\LandingPageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RapihinSicastiTest extends TestCase
{
    use RefreshDatabase;

    private function proyekTerbuka(array $attrs = []): CastingProject
    {
        return CastingProject::factory()->create(array_merge([
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => now()->addDays(7),
            'share_token' => Str::random(32),
        ], $attrs));
    }

    private function profilPublik(string $username, ?string $email = null): ExtrasProfile
    {
        $user = User::factory()->create([
            'role' => 'extras',
            'username' => $username,
            'status' => 'aktif',
            'email' => $email ?? $username.'@example.com',
        ]);
        $profile = ExtrasProfile::create([
            'user_id' => $user->id,
            'nama_asli' => 'Talent '.$username,
            'foto_profil_path' => 'extras/'.$username.'.jpg',
        ]);
        $profile->forceFill(['izin_tampil_publik' => true, 'tampil_di_beranda' => true])->save();
        $profile->generateShareToken();

        return $profile->fresh();
    }

    public function test_statistik_landing_peran_dan_kuota_tidak_tertukar(): void
    {
        $project = $this->proyekTerbuka(['nama_produksi' => 'Iklan Minuman Segar', 'kuota' => 12]);
        $project->classes()->create(['nama_kelas' => 'Peran Utama', 'kuota_kelas' => 6, 'budget_client' => 100000]);
        $project->classes()->create(['nama_kelas' => 'Peran Pendukung', 'kuota_kelas' => 6, 'budget_client' => 100000]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Sedang dibuka 1 casting, 2 peran', $html);
        $this->assertStringContainsString('Kuota talent dibutuhkan', $html);
        $this->assertStringNotContainsString('12 peran', $html);
        $this->assertMatchesRegularExpression('/data-motion-roll>12<\/span><span class="hp-stat-label">Kuota talent dibutuhkan/', $html);
        $this->assertMatchesRegularExpression('/data-motion-roll>2<\/span><span class="hp-stat-label">Peran dibuka/', $html);
    }

    public function test_roster_kosong_di_setting_section_disembunyikan(): void
    {
        $this->profilPublik('talent_acakan');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="cast"', $html);
        $this->assertStringNotContainsString('@talent_acakan', $html);
    }

    public function test_roster_menampilkan_tepat_yang_dipilih_di_setting(): void
    {
        $a = $this->profilPublik('talent_satu');
        $b = $this->profilPublik('talent_dua');
        $c = $this->profilPublik('talent_tiga');
        $this->profilPublik('talent_tidak_dipilih');

        $settings = LandingPageSettings::defaults();
        $settings['shortcut_profile_ids'] = [$a->id, $b->id, $c->id];
        LandingPageSettings::save($settings);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('@talent_satu', $html);
        $this->assertStringContainsString('@talent_dua', $html);
        $this->assertStringContainsString('@talent_tiga', $html);
        $this->assertStringNotContainsString('@talent_tidak_dipilih', $html);
    }

    public function test_akun_seed_tidak_tampil_publik_dan_tidak_terhitung(): void
    {
        $seed = $this->profilPublik('spiderman', 'dimas@extras.test');
        $settings = LandingPageSettings::defaults();
        $settings['shortcut_profile_ids'] = [$seed->id];
        LandingPageSettings::save($settings);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('@spiderman', $html);

        $this->get(route('public.extras.profile', $seed->share_token))->assertNotFound();
    }

    public function test_casting_publik_bisa_dibuka_tanpa_login_dan_cta_lamar_ke_login(): void
    {
        $project = $this->proyekTerbuka(['nama_produksi' => 'Film Tanpa Poster', 'poster_path' => null]);
        $project->classes()->create(['nama_kelas' => 'Figuran Pasar', 'kuota_kelas' => 4, 'kriteria' => 'Dewasa', 'budget_client' => 999999]);
        $project->shootingDates()->create(['tanggal' => now()->addDays(10)]);

        $this->get(route('public.casting.index'))
            ->assertOk()
            ->assertSee('Film Tanpa Poster')
            ->assertSee('poster-placeholder', false);

        $this->get(route('public.casting.show', $project->share_token))
            ->assertOk()
            ->assertSee('Film Tanpa Poster')
            ->assertSee('Figuran Pasar')
            ->assertSee('Lamar')
            ->assertSee(route('login', ['casting' => $project->id]), false)
            ->assertDontSee('999999');

        $this->get('/')->assertOk()
            ->assertSee(route('public.casting.index'), false)
            ->assertSee(route('public.casting.show', $project->slugPublik()), false);
    }

    public function test_absensi_proyek_tanpa_extras_tidak_mengklaim_tervalidasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->proyekTerbuka(['admin_id' => $admin->id]);
        $project->shootingDates()->create(['tanggal' => today()]);

        $this->actingAs($admin)
            ->get(route('admin.attendance.index', ['project' => $project->id]))
            ->assertOk()
            ->assertSee('Belum ada extras pada proyek ini')
            ->assertDontSee('Semua extras sudah tervalidasi')
            ->assertDontSee('Semua sudah diabsen');
    }

    public function test_konteks_god_mode_bertahan_dan_banner_tampil_di_halaman_super_admin(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin', 'name' => 'Developer']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Konteks Tetap']);

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $admin->id,
        ])->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Mode developer. Sedang melihat data')
            ->assertSee('Admin Konteks Tetap')
            ->assertSee('Ganti konteks')
            ->assertSee('Keluar konteks');

        // Pindah ke halaman role lain tidak menghapus konteks Admin.
        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $admin->id,
        ])->get(route('extras.profile.edit'))
            ->assertOk()
            ->assertSessionHas('dev_context_user_id', $admin->id)
            ->assertSee('Pilih konteks');
    }

    public function test_tidak_ada_literal_backslash_n_di_dashboard(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);

        $html = $this->actingAs($sa)->get(route('super-admin.dashboard'))->assertOk()->getContent();
        $tanpaScript = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);

        $this->assertStringNotContainsString('@endsection\\n', $tanpaScript);
        $this->assertStringNotContainsString('@endif\\n', $tanpaScript);
        $this->assertStringStartsWith('<!DOCTYPE', ltrim($html));
    }

    public function test_branding_publik_sicasti_dan_footer_tanpa_link_dobel(): void
    {
        $this->get('/privacy-policy')->assertOk()
            ->assertSee('<title>Kebijakan Privasi | SiCasti</title>', false)
            ->assertDontSee('JBTB Casting</span>', false);
        $this->get('/syarat-ketentuan')->assertOk()
            ->assertSee('SiCasti</title>', false);

        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, (int) strpos($html, '<footer'));
        $this->assertSame(1, substr_count($footer, 'Tentang SiCasti'));
    }

    public function test_halaman_gaji_extras_berjudul_konsisten(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.projects.index', ['bayar' => 'extras']))
            ->assertOk()
            ->assertSee('Gaji Extras')
            ->assertSee('Belum dibayar per extras');
    }

    public function test_casting_slug_tanpa_token_dan_redirect_login(): void
    {
        $project = $this->proyekTerbuka(['nama_produksi' => 'Film Lama Tanpa Token', 'share_token' => null]);

        $this->get('/casting/'.$project->slugPublik())->assertOk()->assertSee('Film Lama Tanpa Token');
        $this->get('/')->assertOk()->assertSee('/casting/'.$project->slugPublik(), false);

        $extras = User::factory()->create(['role' => 'extras', 'status' => 'aktif']);
        $this->get('/login?casting='.$project->id)->assertOk();
        $this->actingAs($extras);
        // Session intended_casting_id dibaca arahkanSetelahLogin lewat login asli:
        $this->post('/logout');
        $this->get('/login?casting='.$project->id);
        $this->post('/login', ['email' => $extras->email, 'password' => 'password'])
            ->assertRedirect(route('extras.projects.show', $project));
    }

    public function test_auth_casting_context_aman_dan_link_silang_mempertahankan_parameter(): void
    {
        $project = $this->proyekTerbuka([
            'nama_produksi' => 'Iklan Konteks Aman',
            'deadline' => now()->addDays(5),
        ]);
        $project->classes()->create(['nama_kelas' => 'Figuran', 'kuota_kelas' => 3, 'budget_client' => 987654]);

        $this->get('/login?casting='.$project->id)
            ->assertOk()
            ->assertSee('data-casting-context', false)
            ->assertSee('Iklan Konteks Aman')
            ->assertSee(route('register', ['casting' => $project->id]), false)
            ->assertDontSee('987654')
            ->assertSessionHas('intended_casting_id', $project->id);

        $this->get('/register?casting='.$project->id)
            ->assertOk()
            ->assertSee('Iklan Konteks Aman')
            ->assertSee(route('login', ['casting' => $project->id]), false)
            ->assertSessionHas('intended_casting_id', $project->id);

        $this->get('/login?casting=999999')
            ->assertOk()
            ->assertDontSee('data-casting-context', false)
            ->assertSessionMissing('intended_casting_id');
    }

    public function test_branding_legal_jbtb_tetap_tetapi_sistem_publik_sicasti(): void
    {
        $this->get('/privacy-policy')->assertOk()
            ->assertSee('PT. JBTB Casting Creative Group')
            ->assertSee('Kembali ke Beranda SiCasti')
            ->assertDontSee('Beranda JBTB')
            ->assertDontSee('sistem JBTB');
        $this->get('/syarat-ketentuan')->assertOk()
            ->assertSee('PT. JBTB Casting Creative Group')
            ->assertSee('mendaftar lewat SiCasti');
    }
}

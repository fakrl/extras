<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotionUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_lowongan_cards_are_stagger_targets_and_empty_state_is_not(): void
    {
        $emptyContent = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Belum ada lowongan casting yang terbuka saat ini.', $emptyContent);
        $this->assertDoesNotMatchRegularExpression(
            '/<[^>]*\bdata-motion-stagger-item\b[^>]*>Belum ada lowongan casting yang terbuka saat ini\./',
            $emptyContent,
        );

        $project = CastingProject::factory()->create([
            'nama_produksi' => 'Lowongan Motion Test',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-motion-stagger="lowongan"', $content);
        $this->assertStringContainsString('data-motion-stagger-item', $content);
        $this->assertStringContainsString('id="sicasti-motion-ui"', $content);
        $this->assertStringContainsString($project->nama_produksi, $content);
    }

    public function test_extras_lowongan_cards_are_stagger_targets(): void
    {
        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);
        $project = CastingProject::factory()->create([
            'nama_produksi' => 'Lowongan Extras Motion',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);

        $content = $this->actingAs($extras)
            ->get(route('extras.projects.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-motion-stagger="lowongan"', $content);
        $this->assertStringContainsString('data-motion-stagger-item', $content);
        $this->assertStringContainsString($project->nama_produksi, $content);
    }

    public function test_account_lists_stagger_visible_account_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $extras = User::factory()->create(['role' => 'extras', 'username' => 'motion_talent']);
        ExtrasProfile::create(['user_id' => $extras->id]);

        foreach ([[], ['tampil' => 'daftar']] as $query) {
            $content = $this->actingAs($admin)
                ->get(route('admin.akun.extras', $query))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('data-motion-stagger="accounts"', $content);
            $this->assertStringContainsString('data-motion-stagger-item', $content);
            $this->assertStringContainsString('@motion_talent', $content);
        }
    }

    public function test_shared_motion_runtime_is_loaded_by_auth_and_app_layouts(): void
    {
        $authContent = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('id="sicasti-motion-ui"', $authContent);
        $this->assertStringContainsString('<svg class="auth-wave"', $authContent);
        $this->assertStringContainsString('transition: d 600ms cubic-bezier', $authContent);
        $this->assertStringContainsString('transition: transform 600ms cubic-bezier(.22, .75, .2, 1)', $authContent);
        $this->assertStringContainsString('place-items: center', $authContent);
        $this->assertStringContainsString('width: min(100%, 1160px)', $authContent);
        $this->assertStringContainsString('transform: translateX(138.1%)', $authContent);
        $this->assertStringContainsString('transform: translateX(-72.5%)', $authContent);
        $this->assertStringContainsString('data-auth-mode-content="login"', $authContent);
        $this->assertStringContainsString('data-auth-mode-content="register"', $authContent);
        $this->assertStringContainsString('window.history.pushState', $authContent);
        $this->assertStringContainsString('window.addEventListener(\'popstate\'', $authContent);
        $this->assertStringNotContainsString('transition: left 600ms', $authContent);
        $this->assertStringNotContainsString('transition: width 600ms', $authContent);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $authContent);
        $this->assertStringContainsString('@media (max-width: 1023px)', $authContent);
        $this->assertStringContainsString('.auth-mode-content.is-entering', $authContent);
        $this->assertStringContainsString('window.setTimeout(function () { panel.classList.remove(\'is-entering\'); }, 220)', $authContent);

        $registerContent = $this->get('/register')->assertOk()->getContent();
        $this->assertStringContainsString('auth-shell--register', $registerContent);
        $this->assertStringContainsString('<svg class="auth-wave"', $registerContent);

        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);

        $appContent = $this->actingAs($extras)
            ->get(route('extras.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="sicasti-motion-ui"', $appContent);
        $this->assertStringContainsString('theme-circle-reveal', $appContent);
        $this->assertStringContainsString('window.sicastiThemeTransition', $appContent);
        $this->assertStringContainsString('startViewTransition', $appContent);
        $this->assertStringContainsString('theme-fade-out', $appContent);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $appContent);
        $this->assertStringContainsString('(hover: hover) and (pointer: fine)', $appContent);
        $this->assertStringContainsString('transform: translateY(-4px) scale(1.01)', $appContent);
        $this->assertStringContainsString('transform: scale(.985)', $appContent);
        $this->assertStringContainsString('index * 40', $appContent);
        $this->assertStringContainsString('.dash-stat-card strong', $appContent);
    }

    public function test_dashboard_chart_transition_has_reduced_motion_aware_weekly_schedule_and_tabs(): void
    {
        $sa = User::factory()->create(['role' => 'super_admin']);
        $project = CastingProject::factory()->create([
            'nama_produksi' => 'Jadwal Kalender Motion',
            'client_request_status' => 'disetujui',
        ]);
        $project->shootingDates()->create(['tanggal' => today()->startOfWeek()->addDays(2)->toDateString()]);

        $saHtml = $this->actingAs($sa)->get(route('super-admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('data-stat-tab="populasi"', $saHtml);
        $this->assertStringContainsString('data-stat-panel="finansial"', $saHtml);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $saHtml);
        $this->assertStringContainsString('Jadwal Kalender Motion', $saHtml);

        $admin = User::factory()->create(['role' => 'admin']);
        $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString("animation: { duration: 520, easing: 'easeOutCubic' }", $adminHtml);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevSuperAdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_super_admin_menu_groups_role_functions_and_places_settings_after_monitoring(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        $html = $this->actingAs($dev)->get(route('super-admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('sidebar-dev-monitoring', $html);
        $this->assertStringContainsString('sidebar-dev-role', $html);
        $this->assertStringNotContainsString('sidebar-dev-role" open', $html);
        $this->assertStringNotContainsString('sidebar-dev-monitoring" open', $html);
        $this->assertSame(4, substr_count($html, 'sidebar-dropdown sidebar-dev-role'));
        $monitoringStart = strpos($html, 'sidebar-dropdown sidebar-dev-monitoring');
        $landingStart = strpos($html, 'Landing Page Setting');
        $monitoringHtml = substr($html, $monitoringStart, $landingStart - $monitoringStart);
        $this->assertLessThan($monitoringStart, strpos($html, 'Dashboard</a>'));
        $this->assertSame(4, substr_count($monitoringHtml, 'sidebar-dropdown sidebar-dev-role'));
        $this->assertStringContainsString('>Client<', $html);
        $this->assertStringContainsString('Log Aktivitas', $html);
        $this->assertStringContainsString('Landing Page Setting', $html);
        $this->assertStringContainsString('href="http://localhost:9999/ubah-password"', $html);
        $this->assertStringContainsString('href="http://localhost:9999/super-admin/landing-settings"', $html);
        $this->assertSame(1, substr_count($html, '> Log Aktivitas</a>'));
        $this->assertStringNotContainsString('href="http://localhost:9999/super-admin/monitoring"', $html);
        $this->assertStringContainsString('Log Aktivitas', $monitoringHtml);
        $this->assertLessThan(strpos($html, 'Landing Page Setting'), $monitoringStart);
        $this->assertLessThan(strpos($html, 'Landing Page Setting'), strpos($html, 'Log Aktivitas'));
        $this->assertLessThan(strpos($html, '> Setting</a>'), strpos($html, 'Landing Page Setting'));
    }

    public function test_context_role_accordion_opens_on_its_dashboard(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $target = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);

        $this->actingAs($dev)->post(route('super-admin.mode.mulai'), [
            'mode' => 'admin',
            'user_id' => $target->id,
        ])->assertRedirect('/admin/dashboard');

        $html = $this->get('/admin/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('sidebar-dropdown sidebar-dev-role" open', $html);
        $this->assertSame(1, substr_count($html, 'sidebar-dropdown sidebar-dev-role" open'));
        $this->assertStringContainsString('Sedang melihat data', $html);
    }
}

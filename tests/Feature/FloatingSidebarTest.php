<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FloatingSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_sidebar_uses_floating_desktop_surface_and_resets_for_mobile_modes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'aktif']);

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('position: sticky;', $html);
        $this->assertStringContainsString('margin: 16px 0 16px 16px;', $html);
        $this->assertStringContainsString('border-radius: var(--md-shape-xl, 28px);', $html);
        $this->assertStringContainsString('box-shadow: 0 8px 30px rgba(0, 0, 0, 0.14);', $html);
        $this->assertStringContainsString('.app-shell { flex-direction: column; gap: 0; }', $html);
        $this->assertStringContainsString('.nav-laci .sidebar {', $html);
        $this->assertStringContainsString('transition: width .2s ease, padding .2s ease;', $html);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthThemeToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_render_a_persistent_theme_toggle(): void
    {
        foreach (['/login', '/register'] as $uri) {
            $content = $this->get($uri)->assertOk()->getContent();

            $this->assertStringContainsString('class="auth-theme-toggle" data-theme-toggle', $content);
            $this->assertStringContainsString('aria-label="Ganti tema"', $content);
            $this->assertStringContainsString("localStorage.setItem('jbtb-theme-v2', theme)", $content);
            $this->assertStringContainsString('prefers-reduced-motion: reduce', $content);
        }
    }
}

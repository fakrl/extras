<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSinglePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_routes_render_both_forms_in_the_centered_auth_card(): void
    {
        $login = $this->get('/login')->assertOk()->getContent();
        $register = $this->get('/register')->assertOk()->getContent();

        $this->assertStringContainsString('data-auth-mode="login"', $login);
        $this->assertStringContainsString('data-auth-mode-content="register"', $login);
        $this->assertStringContainsString('data-auth-mode-content="login"', $login);
        $this->assertMatchesRegularExpression('/data-auth-mode-content="register"\\s+hidden/', $login);
        $this->assertStringContainsString('data-auth-mode="register"', $register);
        $this->assertStringContainsString('data-auth-mode-content="login"', $register);
        $this->assertStringContainsString('data-auth-mode-content="register"', $register);
        $this->assertMatchesRegularExpression('/data-auth-mode-content="login"\\s+hidden/', $register);
        $this->assertStringContainsString('class="auth-card" aria-label="Akun SiCasti"', $login);
        $this->assertStringContainsString('window.history.pushState', $login);
        $this->assertStringContainsString("window.addEventListener('popstate'", $login);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $login);
        $this->assertStringContainsString('font-size: 16px', $login);
        $this->assertStringContainsString('width: min(100%, 1160px)', $login);
        $this->assertStringContainsString('height: min(820px, calc(100dvh - 48px)); min-height: 680px', $login);
        $this->assertStringContainsString('.auth-card { transition: height 280ms cubic-bezier(.2, .75, .2, 1); }', $login);
        $this->assertStringContainsString('var targetCardHeight = card.scrollHeight;', $login);
        $this->assertStringContainsString("card.style.height = 'auto';", $login);
        $this->assertDoesNotMatchRegularExpression('/\.auth-(?:form|brand)-panel\s*\{[^}]*overflow-y\s*:/s', $login);
        $this->assertStringContainsString('action="'.route('login').'"', $login);
        $this->assertStringContainsString('action="'.route('register').'"', $register);
        if (GoogleController::aktif()) {
            $this->assertStringContainsString('href="'.route('google.redirect', ['mode' => 'login']).'"', $login);
        }
    }

    public function test_failed_login_and_registration_keep_their_own_mode_and_errors(): void
    {
        $loginError = $this->followingRedirects()->from('/login')->post('/login', [
            'email' => 'belum-ada@example.test',
            'password' => 'tidak-benar',
        ])->assertOk()->getContent();
        $this->assertStringContainsString('data-auth-mode="login"', $loginError);
        $this->assertStringContainsString('input-error', $loginError);
        $this->assertMatchesRegularExpression('/data-auth-mode-content="register"\\s+hidden/', $loginError);

        $registerError = $this->followingRedirects()->from('/register')->post('/register', [])->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-auth-mode="register"', $registerError);
        $this->assertStringContainsString('input-error', $registerError);
        $this->assertMatchesRegularExpression('/data-auth-mode-content="login"\\s+hidden/', $registerError);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_kena_rate_limit_pada_percobaan_keenam(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@x.com', 'password' => 'salah']);
        }

        $response = $this->post('/login', ['email' => 'x@x.com', 'password' => 'salah']);

        $response->assertStatus(429);
    }

    public function test_reset_password_kena_rate_limit_pada_percobaan_keenam(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.update'), [
                'token' => 'token-salah',
                'email' => 'x@x.com',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ]);
        }

        $response = $this->post(route('password.update'), [
            'token' => 'token-salah',
            'email' => 'x@x.com',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertStatus(429);
    }

    public function test_halaman_404_tampil_untuk_url_ngaco(): void
    {
        $this->get('/url-ngaco-xyz')
            ->assertStatus(404)
            ->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_response_punya_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Content-Security-Policy');
    }

    /**
     * Portfolio preview (fakrul.dev): HANYA halaman depan publik ("/", route
     * 'home') boleh di-embed iframe, HANYA dari fakrul.dev. Route lain tetap
     * DENY/none - lihat test di bawah.
     */
    public function test_halaman_depan_boleh_di_embed_dari_fakrul_dev(): void
    {
        $response = $this->get('/');

        $response->assertHeaderMissing('X-Frame-Options');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self' https://fakrul.dev https://www.fakrul.dev", $csp);
        // Direktif CSP lain tidak boleh hilang cuma karena nambah frame-ancestors.
        $this->assertStringContainsString("default-src 'self'", $csp);
    }

    public function test_route_non_landing_tetap_deny_tidak_ikut_boleh_di_embed(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('fakrul.dev', $csp);
    }

    public function test_hsts_tidak_muncul_di_environment_testing(): void
    {
        $response = $this->get('/login');

        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_session_secure_cookie_tidak_dipaksa_true_di_environment_testing(): void
    {
        $this->get('/login');

        $this->assertNotTrue(config('session.secure'));
    }
}

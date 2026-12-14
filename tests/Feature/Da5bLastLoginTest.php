<?php

namespace Tests\Feature;

use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class Da5bLastLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_id' => 'id-tes', 'services.google.client_secret' => 'rahasia']);
    }

    public function test_password_login_records_last_login_without_touching_updated_at_or_model_events(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);
        $updatedAt = $user->updated_at->toDateTimeString();
        $modelEvents = 0;
        User::saving(function () use (&$modelEvents) {
            $modelEvents++;
        });
        User::saved(function () use (&$modelEvents) {
            $modelEvents++;
        });
        User::updating(function () use (&$modelEvents) {
            $modelEvents++;
        });
        User::updated(function () use (&$modelEvents) {
            $modelEvents++;
        });

        $this->travel(1)->minute();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($user->dashboardUrl());

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertSame($updatedAt, $user->fresh()->updated_at->toDateTimeString());
        $this->assertSame(0, $modelEvents);
    }

    public function test_failed_password_login_does_not_record_last_login(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'password' => bcrypt('password'),
        ]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_blocked_account_does_not_record_last_login(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => 'nonaktif',
            'password' => bcrypt('password'),
        ]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_trashed_user_login_event_does_not_record_last_login(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user->delete();

        event(new Login('web', $user, false));

        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_google_login_records_last_login(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_EXTRAS,
            'email' => 'google@ph.test',
            'google_id' => 'google-1',
        ]);
        ExtrasProfile::create(['user_id' => $user->id]);
        $google = (new SocialiteUser)->map([
            'id' => 'google-1',
            'email' => 'google@ph.test',
            'name' => 'Budi Google',
        ]);
        Socialite::shouldReceive('driver->user')->andReturn($google);

        $this->get('/auth/google/callback')->assertRedirect('/extras/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_extras_cards_show_dormant_badge_only_when_last_login_is_null(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $extras = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        ExtrasProfile::create(['user_id' => $extras->id]);
        $listingUrls = [
            [$admin, route('admin.akun.extras')],
            [$superAdmin, route('super-admin.akun.index', ['role' => 'extras'])],
        ];

        foreach ($listingUrls as [$viewer, $url]) {
            $this->actingAs($viewer)->get($url)->assertOk()->assertSee('Belum pernah login');
        }

        $extras->forceFill(['last_login_at' => now()])->save();

        foreach ($listingUrls as [$viewer, $url]) {
            $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('Belum pernah login');
        }
    }
}

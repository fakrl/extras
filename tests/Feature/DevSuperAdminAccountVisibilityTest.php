<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevSuperAdminAccountVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_account_is_hidden_from_account_lists_and_global_search(): void
    {
        config(['app.dev_super_admin_email' => 'dev-god@example.test']);

        $dev = User::factory()->create([
            'name' => 'Dev God Account',
            'email' => 'dev-god@example.test',
            'role' => User::ROLE_EXTRAS,
        ]);
        $regular = User::factory()->create([
            'name' => 'Extras Visible',
            'role' => User::ROLE_EXTRAS,
        ]);
        $regularClient = User::factory()->create([
            'name' => 'Client Visible',
            'role' => User::ROLE_CLIENT,
        ]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $extrasHtml = $this->actingAs($admin)
            ->get(route('admin.akun.extras'))
            ->assertOk()
            ->getContent();
        $this->assertFalse(str_contains($extrasHtml, $dev->name), 'Dev account appears in the Admin Extras list.');
        $this->assertTrue(str_contains($extrasHtml, $regular->name), 'Regular Extras account is missing from the Admin list.');

        $accountsHtml = $this->actingAs($superAdmin)
            ->get(route('super-admin.akun.index'))
            ->assertOk()
            ->getContent();
        $this->assertFalse(str_contains($accountsHtml, $dev->name), 'Dev account appears in Super Admin account list.');
        $this->assertTrue(str_contains($accountsHtml, $regular->name), 'Regular Extras account is missing from Super Admin list.');

        $dev->forceFill(['role' => User::ROLE_CLIENT])->save();
        $clientsHtml = $this->actingAs($admin)
            ->get(route('admin.akun.client'))
            ->assertOk()
            ->getContent();
        $this->assertFalse(str_contains($clientsHtml, $dev->name), 'Dev account appears in the Admin Client list.');
        $this->assertTrue(str_contains($clientsHtml, $regularClient->name), 'Regular Client account is missing from the Admin list.');

        $this->actingAs($superAdmin)
            ->getJson(route('super-admin.search', ['q' => 'Dev God']))
            ->assertOk()
            ->assertJsonPath('akun', []);
    }
}

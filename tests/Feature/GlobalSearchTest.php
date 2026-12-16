<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_search_returns_empty_results_without_validation_error(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->getJson(route('super-admin.search'))
            ->assertOk()
            ->assertExactJson(['proyek' => [], 'akun' => []]);
    }

    public function test_invalid_search_shows_human_validation_message_without_raw_parameter_name(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $response = $this->actingAs($superAdmin)
            ->getJson(route('super-admin.search', ['q' => 'a']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.q.0', 'Masukkan minimal 2 karakter untuk mencari.');

        $this->assertStringNotContainsString('q', $response->json('message'));
        $this->assertStringNotContainsString('q', $response->json('errors.q.0'));
    }

    public function test_search_url_redirects_back_to_dashboard_instead_of_opening_a_separate_page(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.search'))
            ->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_search_api_returns_project_and_account_results_for_the_topbar(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $project = CastingProject::factory()->create(['nama_produksi' => 'Film Pencarian Nusantara']);
        $account = User::factory()->create(['name' => 'Talent Pencarian', 'email' => 'talent-search@example.test', 'role' => User::ROLE_EXTRAS]);

        $this->actingAs($superAdmin)
            ->getJson(route('super-admin.search', ['q' => 'Pencarian']))
            ->assertOk()
            ->assertJsonPath('proyek.0.label', $project->nama_produksi)
            ->assertJsonPath('akun.0.label', $account->name);
    }

    public function test_search_opens_from_the_topbar_next_to_theme_instead_of_sidebar_menu(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('global-search-toggle')
            ->assertSee('global-search-panel')
            ->assertSeeInOrder(['id="global-search-toggle"', 'id="theme-toggle"']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\EventShootingDate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUiPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_actions_dropdown_and_tag_tools_are_separated_as_advanced_options(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)->get(route('super-admin.akun.index'))
            ->assertOk()
            ->assertSee('top: calc(100% + 6px)', false)
            ->assertSee('Fitur lanjutan, kelola tag');
    }

    public function test_project_list_uses_balanced_columns_and_wrapping_action_buttons(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('table-layout: fixed', false)
            ->assertSee('tp-c-proyek { width: 25%', false)
            ->assertSee('white-space: nowrap', false);
    }

    public function test_attendance_page_places_controls_schedule_and_action_summary_before_extras_list(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::factory()->create(['admin_id' => $admin->id]);
        EventShootingDate::create(['casting_project_id' => $project->id, 'tanggal' => now()->toDateString()]);

        $response = $this->actingAs($admin)->get(route('admin.attendance.index'));
        $response->assertOk()->assertSee('absen-controls', false)->assertSee('absen-jadwal', false)->assertSee('absen-perlu', false);
        $response->assertSee('grid-template-columns: repeat(3, minmax(0, 1fr))', false)
            ->assertSee('class="card absen-controls"', false)
            ->assertSee('absen-control-fields', false)
            ->assertSee('role="table" aria-label="Daftar absensi extras"', false)
            ->assertSee('absen-roster-actions', false)
            ->assertSee('btn-icon', false);
    }

    public function test_extras_management_uses_four_column_card_grid(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('admin.akun.extras'))
            ->assertOk()
            ->assertSee('repeat(4, minmax(0, 1fr))', false)
            ->assertSee('akx-card-grid', false);
    }

    public function test_client_request_and_schedule_cards_use_compact_centered_layout(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $this->actingAs($client)->get(route('client.projects.request'))
            ->assertOk()
            ->assertSee('client-request-card', false)
            ->assertSee('max-width: 680px; margin: 0 auto', false);
    }

    public function test_admin_project_menu_groups_invoices_with_project_actions(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Tagihan Extras')
            ->assertSee(route('admin.projects.index', ['bayar' => 'extras']), false);
    }
}

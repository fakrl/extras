<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClientGroupLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_a_project_group_whatsapp_link_from_client_management(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::factory()->create(['admin_id' => $admin->id]);

        $this->actingAs($admin)
            ->patch(route('admin.akun.client.group-link', $project), ['link_grup' => 'https://chat.whatsapp.com/example'])
            ->assertRedirect();

        $this->assertDatabaseHas('casting_projects', [
            'id' => $project->id,
            'link_grup' => 'https://chat.whatsapp.com/example',
        ]);
    }

    public function test_admin_cannot_change_group_link_for_unassigned_project(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $other = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::factory()->create(['admin_id' => $other->id]);

        $this->actingAs($admin)
            ->patch(route('admin.akun.client.group-link', $project), ['link_grup' => 'https://chat.whatsapp.com/example'])
            ->assertForbidden();

        $this->assertNull($project->fresh()->link_grup);
    }

    public function test_client_management_offers_personal_contact_and_project_group_controls(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'nomor_wa' => '628123456789']);
        $project = CastingProject::factory()->create(['admin_id' => $admin->id, 'client_id' => $client->id]);

        $this->actingAs($admin)
            ->get(route('admin.akun.client', ['proyek' => $project->id]))
            ->assertOk()
            ->assertSee('Hubungi Client via WhatsApp')
            ->assertSee('Tautan grup WhatsApp')
            ->assertSee(route('admin.akun.client.group-link', $project));
    }
}

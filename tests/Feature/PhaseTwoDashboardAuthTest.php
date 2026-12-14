<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseTwoDashboardAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_render_live_public_trust_counts(): void
    {
        User::factory()->count(2)->create(['role' => 'extras', 'status' => 'aktif']);
        User::factory()->create(['role' => 'extras', 'status' => 'nonaktif']);

        CastingProject::factory()->create([
            'nama_produksi' => 'Lowongan Publik',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);
        CastingProject::factory()->create([
            'nama_produksi' => 'Proyek Tertutup',
            'status' => 'ditutup',
            'client_request_status' => 'disetujui',
        ]);

        foreach (['/login', '/register'] as $path) {
            $content = $this->get($path)->assertOk()->getContent();

            $this->assertTrue(str_contains($content, '<strong>2</strong> talent terdaftar'));
            $this->assertTrue(str_contains($content, '<strong>1</strong> lowongan aktif'));
            $this->assertFalse(str_contains($content, 'Proyek Tertutup'));
        }
    }

    public function test_subpage_back_link_falls_back_to_role_dashboard(): void
    {
        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);

        $content = $this->actingAs($extras)->get('/extras/lowongan')->assertOk()->getContent();
        $this->assertTrue(str_contains($content, 'href="/extras/dashboard"'), 'Subpage must fall back to the Extras dashboard.');
        $this->assertTrue(str_contains($content, 'portal-back'), 'Subpage must expose the mobile back control.');

        $dashboard = $this->actingAs($extras)->get('/extras/dashboard')->assertOk()->getContent();
        $this->assertFalse(str_contains($dashboard, 'class="portal-back"'), 'Dashboard root must not show a back control.');
    }

    public function test_client_can_use_owned_request_as_a_project_template(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $project = CastingProject::factory()->create([
            'client_id' => $client->id,
            'nama_produksi' => 'Iklan Lama',
            'budget_total' => 12500000,
            'brief_catatan' => 'Brief lama untuk kebutuhan template.',
        ]);
        $project->classes()->create([
            'nama_kelas' => 'Warga',
            'kuota_kelas' => 4,
            'kriteria' => 'Usia dewasa',
        ]);
        $project->shootingDates()->create([
            'tanggal' => today()->addDays(14),
            'lokasi' => 'Bandung',
        ]);

        $this->actingAs($client)
            ->get(route('client.projects.request', ['template' => $project->id]))
            ->assertOk()
            ->assertSee('Iklan Lama')
            ->assertSee('12500000')
            ->assertSee('Brief lama untuk kebutuhan template.')
            ->assertSee('Bandung');
    }

    public function test_client_review_search_is_submitted_and_applied_by_server(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'admin']);
        $project = CastingProject::factory()->create([
            'admin_id' => $admin->id,
            'client_id' => $client->id,
            'client_request_status' => 'disetujui',
        ]);

        foreach (['target_kandidat', 'lain_kandidat'] as $username) {
            $profile = ExtrasProfile::create([
                'user_id' => User::factory()->create(['role' => 'extras', 'username' => $username])->id,
            ]);
            ProjectApplication::create([
                'casting_project_id' => $project->id,
                'extras_id' => $profile->id,
                'status_partisipasi' => 'diajukan_ke_client',
            ]);
        }

        $response = $this->actingAs($client)
            ->get(route('client.reviews.show', [$project, 'q' => 'target_kandidat']))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('value="target_kandidat"', false);

        $this->assertSame(1, $response->viewData('applications')->count());
        $this->assertSame('target_kandidat', $response->viewData('applications')->first()->extras->user->username);
    }

    public function test_extras_lowongan_filter_counts_have_live_targets(): void
    {
        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);
        CastingProject::factory()->count(2)->create([
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);

        $this->actingAs($extras)->get(route('extras.projects.index'))
            ->assertOk()
            ->assertSee('data-filter-count="all">2', false)
            ->assertSee('data-filter-count="urgent"', false)
            ->assertSee('data-filter-count="kuota"', false);
    }

    public function test_extras_dashboard_popover_can_be_forced_closed_while_hovered(): void
    {
        $view = File::get(resource_path('views/extras/dashboard.blade.php'));

        $this->assertStringContainsString('.dash-stat-card.is-closed .dash-hover-popover', $view);
    }

    public function test_role_dashboards_declare_tablet_reflow_rules(): void
    {
        foreach ([
            'extras/dashboard.blade.php',
            'client/dashboard.blade.php',
            'admin/dashboard.blade.php',
            'super-admin/dashboard.blade.php',
        ] as $path) {
            $view = File::get(resource_path('views/'.$path));

            $this->assertStringContainsString('@media (max-width: 860px)', $view, $path.' needs a tablet layout rule.');
            $this->assertStringContainsString('@media (max-width: 640px)', $view, $path.' needs a mobile layout rule.');
        }
    }

}

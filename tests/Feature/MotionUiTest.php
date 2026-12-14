<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotionUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_lowongan_cards_are_stagger_targets_and_empty_state_is_not(): void
    {
        $emptyContent = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Belum ada lowongan casting yang terbuka saat ini.', $emptyContent);
        $this->assertDoesNotMatchRegularExpression(
            '/<[^>]*\bdata-motion-stagger-item\b[^>]*>Belum ada lowongan casting yang terbuka saat ini\./',
            $emptyContent,
        );

        $project = CastingProject::factory()->create([
            'nama_produksi' => 'Lowongan Motion Test',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-motion-stagger="lowongan"', $content);
        $this->assertStringContainsString('data-motion-stagger-item', $content);
        $this->assertStringContainsString('id="sicasti-motion-ui"', $content);
        $this->assertStringContainsString($project->nama_produksi, $content);
    }

    public function test_extras_lowongan_cards_are_stagger_targets(): void
    {
        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);
        $project = CastingProject::factory()->create([
            'nama_produksi' => 'Lowongan Extras Motion',
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
            'deadline' => today()->addDays(3),
        ]);

        $content = $this->actingAs($extras)
            ->get(route('extras.projects.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-motion-stagger="lowongan"', $content);
        $this->assertStringContainsString('data-motion-stagger-item', $content);
        $this->assertStringContainsString($project->nama_produksi, $content);
    }

    public function test_account_lists_stagger_visible_account_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $extras = User::factory()->create(['role' => 'extras', 'username' => 'motion_talent']);
        ExtrasProfile::create(['user_id' => $extras->id]);

        foreach ([[], ['tampil' => 'daftar']] as $query) {
            $content = $this->actingAs($admin)
                ->get(route('admin.akun.extras', $query))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('data-motion-stagger="accounts"', $content);
            $this->assertStringContainsString('data-motion-stagger-item', $content);
            $this->assertStringContainsString('@motion_talent', $content);
        }
    }

    public function test_shared_motion_runtime_is_loaded_by_auth_and_app_layouts(): void
    {
        $authContent = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('id="sicasti-motion-ui"', $authContent);
        $this->assertStringContainsString('transition: opacity 150ms ease-out', $authContent);
        $this->assertStringContainsString('transition-duration: 220ms, 220ms, 220ms, 220ms, 220ms;', $authContent);
        $this->assertStringContainsString('(timestamp - startedAt) / 220', $authContent);

        $extras = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $extras->id]);

        $appContent = $this->actingAs($extras)
            ->get(route('extras.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="sicasti-motion-ui"', $appContent);
    }
}

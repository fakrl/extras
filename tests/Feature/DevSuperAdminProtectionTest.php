<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevSuperAdminProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.dev_super_admin_email' => 'dev@example.test']);
    }

    public function test_public_talent_stat_excludes_dev_super_admin(): void
    {
        $regular = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        ExtrasProfile::create(['user_id' => $regular->id]);

        $dev = User::factory()->create(['role' => User::ROLE_EXTRAS, 'email' => 'dev@example.test']);
        ExtrasProfile::create(['user_id' => $dev->id]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertTrue(str_contains($html, '<span class="hp-stat-num">1</span><span class="hp-stat-label">Talent terdaftar</span>'), 'Statistik publik harus mengecualikan akun dev.');
    }

    public function test_dev_super_admin_sees_each_role_menu_without_changing_role(): void
    {
        $dev = User::factory()->create(['role' => User::ROLE_EXTRAS, 'email' => 'dev@example.test']);

        $html = $this->actingAs($dev)->get(route('admin.akun.extras'))->assertOk()->getContent();

        foreach (['Manajemen Akun', 'Log Aktivitas', 'Kelola Akun', 'Absensi Lapangan', 'Ajukan Proyek', 'Pilih Kandidat', 'Lowongan Casting'] as $menu) {
            $this->assertTrue(str_contains($html, $menu), "Menu {$menu} harus terlihat untuk akun dev.");
        }
        $this->assertSame(User::ROLE_EXTRAS, $dev->fresh()->role);
    }

    public function test_other_admin_cannot_deactivate_dev_super_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $dev = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'dev@example.test']);

        $this->actingAs($admin)
            ->patch(route('super-admin.admins.toggle-status', $dev))
            ->assertForbidden();

        $this->assertSame('aktif', $dev->fresh()->status);
    }

    public function test_other_admin_cannot_delete_dev_super_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $dev = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'dev@example.test']);

        $this->actingAs($admin)
            ->delete(route('super-admin.admins.destroy', $dev))
            ->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $dev->id]);
    }

    public function test_dev_super_admin_can_access_foreign_client_and_admin_projects(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::factory()->create(['client_id' => $client->id, 'admin_id' => $admin->id]);
        $dev = User::factory()->create(['role' => User::ROLE_EXTRAS, 'email' => 'dev@example.test']);

        $this->assertTrue($project->milikClient($dev));
        $this->assertTrue($project->dikelolaOleh($dev));
        $this->assertSame([$project->id], CastingProject::query()->milikClient($dev)->pluck('id')->all());
        $this->assertSame([$project->id], CastingProject::query()->dikelolaOleh($dev)->pluck('id')->all());
    }

    public function test_dev_super_admin_is_excluded_from_automatic_pruning(): void
    {
        $dev = User::factory()->create([
            'role' => User::ROLE_EXTRAS,
            'email' => 'dev@example.test',
            'asal_akun' => 'mandiri',
            'created_at' => now()->subDays(40),
        ]);
        ExtrasProfile::create(['user_id' => $dev->id]);

        $this->assertFalse(User::mangkrak()->whereKey($dev->id)->exists());
        $this->assertSame(0, User::hapusMangkrak([$dev]));
        $this->assertDatabaseHas('users', ['id' => $dev->id]);
    }
}

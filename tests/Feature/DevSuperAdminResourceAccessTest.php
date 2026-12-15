<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevSuperAdminResourceAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.dev_super_admin_email' => 'dev@example.test']);
    }

    public function test_regular_extras_cannot_confirm_another_talents_payment(): void
    {
        [$application, $otherExtras] = $this->applicationForOtherTalent();

        $this->actingAs($otherExtras)
            ->post(route('payments.confirm', $application))
            ->assertForbidden();
    }

    public function test_dev_super_admin_can_confirm_another_talents_payment(): void
    {
        [$application] = $this->applicationForOtherTalent();
        $devUser = User::factory()->create(['role' => User::ROLE_EXTRAS, 'email' => 'dev@example.test']);
        ExtrasProfile::create(['user_id' => $devUser->id]);

        $this->actingAs($devUser)
            ->post(route('payments.confirm', $application))
            ->assertSessionHas('status');

        $this->assertSame('dikonfirmasi_diterima', $application->payment->fresh()->status);
    }

    /** @return array{ProjectApplication, User} */
    private function applicationForOtherTalent(): array
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek Tes Dev God Mode',
            'deadline' => now()->addDays(7),
            'kuota' => 5,
        ]);
        $target = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        $targetProfile = ExtrasProfile::create(['user_id' => $target->id]);
        $application = ProjectApplication::create([
            'casting_project_id' => $project->id,
            'extras_id' => $targetProfile->id,
            'status_partisipasi' => 'lolos',
        ]);
        $application->payment()->create(['status' => 'ditransfer']);
        $otherExtras = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        ExtrasProfile::create(['user_id' => $otherExtras->id]);

        return [$application, $otherExtras];
    }
}

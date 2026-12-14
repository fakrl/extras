<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Da5bAccountSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function extras(int $umurHari, string $asal = 'mandiri'): User
    {
        $user = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        $user->forceFill([
            'created_at' => now()->subDays($umurHari),
            'asal_akun' => $asal,
        ])->save();
        ExtrasProfile::create(['user_id' => $user->id]);

        return $user;
    }

    private function logCreateUser(User $actor, User $subject, string $role, string $action, string $type, string $at): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'role' => $role,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $subject->id,
            'description' => 'Fixture',
            'created_at' => $at,
        ]);
    }

    public function test_backfill_uses_only_proven_create_user_logs(): void
    {
        $paths = glob(database_path('migrations/*_add_da5b_account_safety_fields_to_users_table.php'));
        $this->assertCount(1, $paths, 'DA.5b account safety migration is missing.');

        $migration = require $paths[0];
        $migration->down();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $extras = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        $otherExtras = User::factory()->create(['role' => User::ROLE_EXTRAS]);
        $clientSubject = User::factory()->create(['role' => User::ROLE_CLIENT]);

        $this->logCreateUser($admin, $extras, 'admin', 'CREATE_USER', User::class, '2026-01-01 10:00:00');
        $this->logCreateUser($superAdmin, $extras, 'super_admin', 'CREATE_USER', User::class, '2026-01-02 10:00:00');
        $this->logCreateUser($admin, $otherExtras, 'admin', 'CREATE_USER', ExtrasProfile::class, '2026-01-01 08:00:00');
        $this->logCreateUser($admin, $otherExtras, 'admin', 'UPDATE_USER', User::class, '2026-01-01 09:00:00');
        $this->logCreateUser($client, $otherExtras, 'client', 'CREATE_USER', User::class, '2026-01-01 09:30:00');
        $this->logCreateUser($admin, $clientSubject, 'admin', 'CREATE_USER', User::class, '2026-01-01 09:45:00');
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $extras->id, 'user_id' => $admin->id]);

        $migrationQueries = [];
        $captureQueries = true;
        DB::listen(function (QueryExecuted $query) use (&$captureQueries, &$migrationQueries) {
            if ($captureQueries) {
                $migrationQueries[] = strtolower($query->sql);
            }
        });

        $migration->up();
        $captureQueries = false;

        $actorRestorationQueries = array_filter($migrationQueries, fn ($sql) => str_contains($sql, 'select exists') && str_contains($sql, 'users')
            || str_starts_with(trim($sql), 'update') && str_contains($sql, 'activity_logs') && str_contains($sql, 'user_id'));
        $this->assertLessThanOrEqual(2, count($actorRestorationQueries));

        $this->assertDatabaseHas('users', [
            'id' => $extras->id,
            'asal_akun' => 'admin',
            'dibuat_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherExtras->id,
            'asal_akun' => 'belum_diperiksa',
            'dibuat_oleh' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $clientSubject->id,
            'asal_akun' => null,
            'dibuat_oleh' => null,
        ]);

        $extras->forceFill(['last_login_at' => '2026-01-03 10:00:00'])->save();
        $this->assertInstanceOf(Carbon::class, $extras->fresh()->last_login_at);
    }

    public function test_admin_created_extras_are_marked_admin_and_never_pruned(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $created = [];

        foreach ([
            [$admin, 'admin.akun.extras.store', 'dibuat_admin'],
            [$superAdmin, 'super-admin.extras.store', 'dibuat_sa'],
        ] as [$actor, $route, $username]) {
            $this->actingAs($actor)->post(route($route), [
                'name' => 'Extras '.$username,
                'username' => $username,
                'nomor_wa' => '081234567890',
            ])->assertRedirect();

            $user = User::where('username', $username)->firstOrFail();
            $this->assertSame('admin', $user->asal_akun);
            $this->assertSame($actor->id, $user->dibuat_oleh);
            $this->assertTrue($user->dibuatOleh->is($actor));
            $user->forceFill(['created_at' => now()->subDays(40)])->save();
            $created[] = $user;
        }

        $this->assertSame(0, User::mangkrak()->whereKey(array_map(fn ($user) => $user->id, $created))->count());
        $this->actingAs($admin)->post(route('admin.users.prune'))->assertRedirect();

        foreach ($created as $user) {
            $this->assertNotNull(User::find($user->id));
        }
    }

    public function test_unknown_origin_is_protected_until_admin_review(): void
    {
        $reminderCandidate = $this->extras(25, 'belum_diperiksa');
        $scheduledCandidate = $this->extras(40, 'belum_diperiksa');
        $manualCandidate = $this->extras(40, 'belum_diperiksa');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->travel(-8)->days();
        $scheduledCandidate->kabari('Pengingat', 'Pengingat', jenis: 'peringatan_mangkrak');
        $this->travelBack();

        $this->artisan('akun:peringatkan-mangkrak')->assertSuccessful();
        $this->artisan('akun:hapus-mangkrak')->assertSuccessful();
        $this->actingAs($admin)->post(route('admin.users.prune'))->assertRedirect();

        $this->assertSame(0, $reminderCandidate->notifications()->where('data->jenis', 'peringatan_mangkrak')->count());
        $this->assertNotNull(User::find($reminderCandidate->id));
        $this->assertNotNull(User::find($scheduledCandidate->id));
        $this->assertNotNull(User::find($manualCandidate->id));

        $manualCandidate->forceFill(['asal_akun' => 'mandiri'])->save();
        $this->actingAs($admin)->post(route('admin.users.prune'))->assertRedirect();
        $this->assertNull(User::withTrashed()->find($manualCandidate->id));
    }

    public function test_admin_can_view_only_unresolved_extras_origins(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unresolved = $this->extras(40, 'belum_diperiksa');
        $reviewed = $this->extras(40, 'mandiri');
        $nonExtras = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $nonExtras->forceFill(['asal_akun' => 'belum_diperiksa'])->save();

        $this->actingAs($admin)
            ->get(route('admin.akun.extras.asal'))
            ->assertOk()
            ->assertSee($unresolved->username)
            ->assertDontSee($reviewed->username)
            ->assertDontSee($nonExtras->username);

        $this->get(route('admin.akun.extras'))
            ->assertOk()
            ->assertSee('1 akun Extras belum diketahui asalnya')
            ->assertSee(route('admin.akun.extras.asal'));
    }

    public function test_reviewing_as_mandiri_makes_unknown_extras_eligible_for_pruning_and_is_audited(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unknown = $this->extras(40, 'belum_diperiksa');

        $this->actingAs($admin)
            ->patch(route('admin.akun.extras.asal.update', $unknown), ['asal_akun' => 'mandiri'])
            ->assertRedirect(route('admin.akun.extras.asal'));

        $this->assertSame('mandiri', $unknown->fresh()->asal_akun);
        $this->assertNull($unknown->fresh()->dibuat_oleh);
        $this->assertTrue(User::mangkrak()->whereKey($unknown->id)->exists());
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'role' => User::ROLE_ADMIN,
            'action' => 'REVIEW_USER_ORIGIN',
            'subject_type' => User::class,
            'subject_id' => $unknown->id,
        ]);
    }

    public function test_reviewing_as_admin_keeps_unknown_extras_protected_and_records_valid_creator(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creator = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $unknown = $this->extras(40, 'belum_diperiksa');

        $this->actingAs($admin)
            ->patch(route('admin.akun.extras.asal.update', $unknown), [
                'asal_akun' => 'admin',
                'dibuat_oleh' => $creator->id,
            ])
            ->assertRedirect(route('admin.akun.extras.asal'));

        $this->assertSame('admin', $unknown->fresh()->asal_akun);
        $this->assertSame($creator->id, $unknown->fresh()->dibuat_oleh);
        $this->assertFalse(User::mangkrak()->whereKey($unknown->id)->exists());
    }

    public function test_reviewing_as_mandiri_does_not_retain_an_admin_creator(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creator = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $unknown = $this->extras(40, 'belum_diperiksa');

        $this->actingAs($admin)
            ->patch(route('admin.akun.extras.asal.update', $unknown), [
                'asal_akun' => 'mandiri',
                'dibuat_oleh' => $creator->id,
            ])
            ->assertRedirect(route('admin.akun.extras.asal'));

        $this->assertSame('mandiri', $unknown->fresh()->asal_akun);
        $this->assertNull($unknown->fresh()->dibuat_oleh);
    }

    public function test_stale_origin_review_cannot_overwrite_an_existing_decision(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $creator = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $unknown = $this->extras(40, 'belum_diperiksa');
        $stale = $unknown->fresh();

        DB::table('users')->where('id', $unknown->id)->update([
            'asal_akun' => 'admin',
            'dibuat_oleh' => $creator->id,
        ]);

        $request = Request::create('/admin/akun/extras/'.$unknown->id.'/asal', 'PATCH', [
            'asal_akun' => 'mandiri',
        ]);
        $request->setUserResolver(fn () => $admin);

        try {
            app(UserManagementController::class)->updateAsalUsulExtras($request, $stale);
            $this->fail('A stale review must not replace a completed origin decision.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $this->assertSame('admin', $unknown->fresh()->asal_akun);
        $this->assertSame($creator->id, $unknown->fresh()->dibuat_oleh);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'REVIEW_USER_ORIGIN',
            'subject_id' => $unknown->id,
        ]);
    }

    public function test_invalid_origin_creator_and_non_extras_review_are_rejected_without_changing_unknown_origin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $unknown = $this->extras(40, 'belum_diperiksa');

        $this->actingAs($admin)
            ->patch(route('admin.akun.extras.asal.update', $unknown), ['asal_akun' => 'client'])
            ->assertSessionHasErrors('asal_akun');

        $this->patch(route('admin.akun.extras.asal.update', $unknown), [
            'asal_akun' => 'admin',
            'dibuat_oleh' => $client->id,
        ])->assertSessionHasErrors('dibuat_oleh');

        $this->patch(route('admin.akun.extras.asal.update', $unknown), [
            'asal_akun' => 'admin',
            'dibuat_oleh' => 999999,
        ])->assertSessionHasErrors('dibuat_oleh');

        $this->patch(route('admin.akun.extras.asal.update', $client), ['asal_akun' => 'mandiri'])
            ->assertForbidden();

        $this->assertSame('belum_diperiksa', $unknown->fresh()->asal_akun);
        $this->assertNull($unknown->fresh()->dibuat_oleh);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'REVIEW_USER_ORIGIN']);
    }

    public function test_any_project_application_protects_self_registered_extras(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $project = CastingProject::create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek DA.5b',
            'deadline' => now()->addDays(7),
            'kuota' => 5,
        ]);
        $reminderCandidate = $this->extras(25);
        $scheduledCandidate = $this->extras(40);
        $manualCandidate = $this->extras(40);

        foreach ([[$reminderCandidate, 'selesai_produksi'], [$scheduledCandidate, 'selesai_produksi'], [$manualCandidate, 'lolos']] as [$user, $status]) {
            ProjectApplication::create([
                'casting_project_id' => $project->id,
                'extras_id' => $user->extrasProfile->id,
                'status_partisipasi' => $status,
                'grade' => $status === 'lolos' ? 'A' : null,
            ]);
        }

        $this->travel(-8)->days();
        $scheduledCandidate->kabari('Pengingat', 'Pengingat', jenis: 'peringatan_mangkrak');
        $this->travelBack();

        $this->artisan('akun:peringatkan-mangkrak')->assertSuccessful();
        $this->artisan('akun:hapus-mangkrak')->assertSuccessful();
        $this->actingAs($admin)->post(route('admin.users.prune'))->assertRedirect();

        foreach ([$reminderCandidate, $scheduledCandidate, $manualCandidate] as $user) {
            $this->assertNotNull(User::find($user->id));
            $this->assertSame(0, $user->notifications()->where('data->jenis', 'peringatan_mangkrak')->where('created_at', '>=', now()->subMinute())->count());
        }
    }

    public function test_deleted_creator_does_not_make_admin_origin_prunable(): void
    {
        $creator = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = $this->extras(40, 'admin');
        $user->forceFill(['dibuat_oleh' => $creator->id])->save();
        $creator->forceDelete();

        $this->assertNull($user->fresh()->dibuat_oleh);
        $this->assertSame('admin', $user->fresh()->asal_akun);
        $this->assertFalse(User::mangkrak()->whereKey($user->id)->exists());

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->post(route('admin.users.prune'))->assertRedirect();
        $this->assertNotNull(User::find($user->id));
    }

    public function test_self_registration_sets_mandiri_origin(): void
    {
        $this->post(route('register'), [
            'name' => 'Extras Mandiri',
            'email' => 'mandiri@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju_privasi' => '1',
        ])->assertRedirect('/extras/profil/lengkapi');

        $user = User::where('email', 'mandiri@example.test')->firstOrFail();
        $this->assertSame('mandiri', $user->asal_akun);
        $this->assertNull($user->dibuat_oleh);
    }

    public function test_google_registration_sets_mandiri_origin(): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
        $google = (new SocialiteUser)->map(['id' => 'da5b-google', 'email' => 'google@example.test', 'name' => 'Google Extras']);
        Socialite::shouldReceive('driver->user')->andReturn($google);

        $this->get('/auth/google/callback')->assertRedirect(route('google.lanjut'));
        $this->post(route('google.daftar'), ['setuju_privasi' => '1'])->assertRedirect('/extras/profil/lengkapi');

        $user = User::where('email', 'google@example.test')->firstOrFail();
        $this->assertSame('mandiri', $user->asal_akun);
        $this->assertNull($user->dibuat_oleh);
    }

    public function test_provenance_fields_cannot_be_mass_assigned(): void
    {
        $creator = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->expectException(MassAssignmentException::class);

        User::create([
            'name' => 'Untrusted Extras',
            'email' => 'untrusted@example.test',
            'password' => 'password',
            'role' => User::ROLE_EXTRAS,
            'status' => 'aktif',
            'asal_akun' => 'admin',
            'dibuat_oleh' => $creator->id,
        ]);
    }
}

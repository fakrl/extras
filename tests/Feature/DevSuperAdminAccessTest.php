<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DevSuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'super_admin', 'korlap', 'client', 'extras'] as $role) {
            Route::match(['get', 'post'], '/_test/dev-super-admin/'.$role, static function (Request $request) {
                return response($request->user()->role);
            })->middleware(['web', 'auth', 'role:'.$role]);
        }
    }

    public function test_dev_super_admin_email_bypasses_all_role_gates_and_keeps_its_role(): void
    {
        config(['app.dev_super_admin_email' => 'dev-root@example.test']);
        $user = User::factory()->create([
            'email' => 'dev-root@example.test',
            'role' => 'extras',
        ]);

        $this->actingAs($user);

        foreach (['admin', 'super_admin', 'korlap', 'client', 'extras'] as $role) {
            $this->get('/_test/dev-super-admin/'.$role)
                ->assertOk()
                ->assertSeeText('extras');
        }

        $this->post('/_test/dev-super-admin/admin')
            ->assertOk()
            ->assertSeeText('extras');
    }

    public function test_dev_super_admin_does_not_enter_an_existing_view_as_session(): void
    {
        config(['app.dev_super_admin_email' => 'dev-root@example.test']);
        $dev = User::factory()->create([
            'email' => 'dev-root@example.test',
            'role' => 'super_admin',
        ]);
        $target = User::factory()->create(['role' => 'extras']);

        $this->actingAs($dev)
            ->withSession(['sa_mode' => 'extras', 'sa_view_user_id' => $target->id])
            ->get('/_test/dev-super-admin/admin')
            ->assertOk()
            ->assertSeeText('super_admin')
            ->assertSessionMissing('sa_mode');
    }

    public function test_other_accounts_remain_denied_by_role_gate(): void
    {
        config(['app.dev_super_admin_email' => 'dev-root@example.test']);
        $user = User::factory()->create(['role' => 'extras']);

        $this->actingAs($user)
            ->post('/_test/dev-super-admin/admin')
            ->assertForbidden();
    }

    public function test_regular_super_admin_can_still_write_in_admin_mode(): void
    {
        config(['app.dev_super_admin_email' => '']);
        $user = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($user)
            ->withSession(['sa_mode' => 'admin'])
            ->post('/_test/dev-super-admin/admin')
            ->assertOk()
            ->assertSeeText('super_admin');
    }
}

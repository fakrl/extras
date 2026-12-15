<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DevSuperAdminAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.dev_super_admin_email' => 'dev@example.test']);
        Route::middleware(['web', 'auth'])->post('/__dev-audit-write', fn () => response()->noContent())->name('dev.audit.write');
        Route::middleware(['web', 'auth'])->get('/__dev-audit-sensitive', fn () => response()->noContent())->name('contracts.dev-sensitive-test');
        Route::middleware(['web', 'auth'])->get('/__dev-audit-menu', fn () => response()->noContent())->name('dev.menu.test');
    }

    public function test_dev_super_admin_writes_and_sensitive_reads_are_logged_but_menu_reads_are_not(): void
    {
        $dev = User::factory()->create(['role' => User::ROLE_EXTRAS, 'email' => 'dev@example.test']);

        $this->actingAs($dev)->post('/__dev-audit-write')->assertNoContent();
        $this->actingAs($dev)->get('/__dev-audit-sensitive')->assertNoContent();
        $this->actingAs($dev)->get('/__dev-audit-menu')->assertNoContent();

        $this->assertSame(2, ActivityLog::where('user_id', $dev->id)->count());
        $this->assertSame(1, ActivityLog::where('user_id', $dev->id)->where('action', 'DEV_SUPER_ADMIN_WRITE')->count());
        $this->assertSame(1, ActivityLog::where('user_id', $dev->id)->where('action', 'DEV_SUPER_ADMIN_SENSITIVE_READ')->count());
    }
}

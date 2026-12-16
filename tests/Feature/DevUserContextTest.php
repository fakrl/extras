<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DevUserContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_getting_an_extras_personal_page_without_context_opens_picker_on_same_page(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $returnTo = route('extras.profile.edit');

        $this->actingAs($dev)
            ->get($returnTo)
            ->assertOk()
            ->assertSee('id="dev-context-dialog"', false)
            ->assertSee('Pilih akun Extras');
    }

    public function test_korlap_personal_menu_uses_korlap_context_picker(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        $this->actingAs($dev)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('id="dev-context-dialog"', false)
            ->assertSee('Pilih akun Korlap');
    }

    public function test_shared_admin_attendance_url_uses_the_role_of_the_menu_that_opened_it(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $admin->id,
        ])->get(route('admin.attendance.index', ['dev_role' => 'korlap']))
            ->assertOk()
            ->assertSee('Pilih akun Korlap')
            ->assertDontSee('Pilih akun Admin');

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'korlap',
            'dev_context_user_id' => User::factory()->create(['role' => 'korlap'])->id,
        ])->get(route('admin.attendance.index', ['dev_role' => 'admin']))
            ->assertOk()
            ->assertSee('Pilih akun Admin')
            ->assertDontSee('Pilih akun Korlap');
    }

    public function test_korlap_honor_menu_keeps_korlap_context_after_an_admin_context(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $admin->id,
        ])->get(route('admin.work-history', ['dev_role' => 'korlap']))
            ->assertOk()
            ->assertSee('Pilih akun Korlap')
            ->assertDontSee('Pilih akun Admin');
    }

    public function test_dev_sidebar_opens_role_picker_without_a_separate_pick_account_menu_item(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        $this->actingAs($dev)->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Pilih akun');
    }

    public function test_dev_riwayat_kerja_uses_admin_context_and_does_not_switch_to_korlap(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Riwayat Pilihan']);
        $korlap = User::factory()->create(['role' => 'korlap', 'name' => 'Korlap Salah Konteks']);

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $admin->id,
        ])->get(route('admin.work-history'))
            ->assertOk()
            ->assertSee('Sedang melihat data')
            ->assertSee('Admin Riwayat Pilihan')
            ->assertDontSee('Korlap Salah Konteks')
            ->assertSee('Pilih akun Admin')
            ->assertDontSee('Pilih akun Korlap');
    }

    public function test_dev_admin_monitoring_filters_projects_to_the_selected_admin_pic(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $target = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'admin']);
        CastingProject::factory()->create([
            'admin_id' => $target->id,
            'nama_produksi' => 'Proyek PIC Admin Konteks',
            'client_request_status' => 'disetujui',
        ]);
        CastingProject::factory()->create([
            'admin_id' => $other->id,
            'nama_produksi' => 'Proyek PIC Admin Lain',
            'client_request_status' => 'disetujui',
        ]);

        $this->actingAs($dev)->withSession([
            'dev_context_role' => 'admin',
            'dev_context_user_id' => $target->id,
        ])->get(route('super-admin.monitoring.admin'))
            ->assertOk()
            ->assertSee('Proyek PIC Admin Konteks')
            ->assertDontSee('Proyek PIC Admin Lain');
    }

    public function test_ordinary_extras_does_not_receive_dev_context_picker(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $extras = User::factory()->create(['role' => 'extras', 'status' => 'aktif']);
        ExtrasProfile::factory()->create(['user_id' => $extras->id]);

        $this->actingAs($extras)
            ->get(route('extras.dashboard'))
            ->assertOk()
            ->assertDontSee('dev-context-dialog');
    }

    public function test_client_personal_menu_opens_its_inline_context_picker(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        $this->actingAs($dev)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('id="dev-context-dialog"', false)
            ->assertSee('Pilih akun Client');
    }

    public function test_dev_projects_menu_shows_projects_without_selecting_an_admin_account(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $firstAdmin = User::factory()->create(['role' => 'admin']);
        $secondAdmin = User::factory()->create(['role' => 'admin']);
        $first = CastingProject::factory()->create(['client_id' => $client->id, 'admin_id' => $firstAdmin->id, 'nama_produksi' => 'Proyek Semua Satu']);
        $second = CastingProject::factory()->create(['client_id' => $client->id, 'admin_id' => $secondAdmin->id, 'nama_produksi' => 'Proyek Semua Dua']);

        $this->actingAs($dev)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Proyek Semua Satu')
            ->assertSee('Proyek Semua Dua');

        $this->assertDatabaseHas('casting_projects', ['id' => $first->id]);
        $this->assertDatabaseHas('casting_projects', ['id' => $second->id]);
    }

    public function test_dev_can_select_an_extras_context_and_existing_pages_render_that_user(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $target = User::factory()->create([
            'name' => 'Akun Konteks Pilihan',
            'role' => 'extras',
            'username' => 'konteks_pilihan',
            'status' => 'aktif',
        ]);
        ExtrasProfile::factory()->create(['user_id' => $target->id, 'nama_asli' => 'Profil Konteks Pilihan']);

        $this->actingAs($dev)
            ->post(route('super-admin.mode.mulai'), [
                'mode' => 'extras',
                'user_id' => $target->id,
                'kembali' => '/extras/profil/lengkapi',
            ])
            ->assertRedirect('/extras/profil/lengkapi')
            ->assertSessionHas('dev_context_user_id', $target->id)
            ->assertSessionMissing('sa_mode');

        $response = $this->get(route('extras.profile.edit'));
        $response
            ->assertOk()
            ->assertSee('Sedang melihat data')
            ->assertSee('Akun Konteks Pilihan');

        $this->assertSame($dev->id, Auth::id());
        $log = ActivityLog::query()->where('action', 'DEV_CONTEXT_SELECTED')->latest('id')->firstOrFail();
        $this->assertSame($dev->id, $log->user_id);
        $this->assertSame($target->id, $log->subject_id);
        $this->assertSame('extras', $log->properties['target_role']);
    }

    public function test_dev_context_picker_supports_every_role_group(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);

        foreach (['admin', 'korlap', 'client', 'extras'] as $role) {
            $target = User::factory()->create(['role' => $role, 'status' => 'aktif']);
            $this->actingAs($dev)
                ->get(route('super-admin.mode.pilih', ['mode' => $role]))
                ->assertOk();

            $this->post(route('super-admin.mode.mulai'), ['mode' => $role, 'user_id' => $target->id])
                ->assertRedirect($target->dashboardUrl())
                ->assertSessionHas('dev_context_role', $role)
                ->assertSessionHas('dev_context_user_id', $target->id)
                ->assertSessionMissing('sa_mode');

            $this->get($target->dashboardUrl())
                ->assertOk()
                ->assertSee('Sedang melihat data')
                ->assertSee($target->name);

            $this->post(route('super-admin.mode.keluar'));
        }
    }

    public function test_dev_cannot_select_protected_or_inactive_extras_as_context(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $protected = User::factory()->create([
            'role' => 'extras',
            'status' => 'aktif',
            'is_protected' => true,
        ]);

        $this->actingAs($dev)
            ->post(route('super-admin.mode.mulai'), [
                'mode' => 'extras',
                'user_id' => $protected->id,
            ])
            ->assertForbidden()
            ->assertSessionMissing('dev_context_user_id');
    }

    public function test_regular_super_admin_keeps_view_as_behavior_without_dev_context(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $target = User::factory()->create([
            'name' => 'Akun ViewAs Lama',
            'role' => 'extras',
            'username' => 'viewas_lama',
            'status' => 'aktif',
        ]);
        ExtrasProfile::factory()->create(['user_id' => $target->id]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.mode.mulai'), ['mode' => 'extras', 'user_id' => $target->id])
            ->assertRedirect($target->dashboardUrl())
            ->assertSessionHas('sa_mode', 'extras')
            ->assertSessionMissing('dev_context_user_id');

        $this->get(route('extras.profile.edit'))
            ->assertOk()
            ->assertSee('sebagai Extras')
            ->assertSee('Mode lihat saja');
    }

    public function test_dev_can_clear_context_and_the_choice_is_logged(): void
    {
        config(['app.dev_super_admin_email' => 'dev@example.test']);
        $dev = User::factory()->create(['email' => 'dev@example.test', 'role' => 'super_admin']);
        $target = User::factory()->create(['role' => 'extras', 'status' => 'aktif']);

        $this->actingAs($dev)
            ->withSession(['dev_context_user_id' => $target->id])
            ->post(route('super-admin.mode.keluar'))
            ->assertRedirect(route('super-admin.dashboard'))
            ->assertSessionMissing('dev_context_user_id');

        $this->assertSame(1, ActivityLog::where('user_id', $dev->id)->where('action', 'DEV_CONTEXT_CLEARED')->count());
    }
}

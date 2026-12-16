<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CastingProject;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProjectApplication;
use App\Models\User;
use Database\Seeders\SeribuAkunSkenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SeribuAkunSkenarioSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_one_thousand_accounts_and_all_requested_scenarios_idempotently(): void
    {
        config(['app.env' => 'local']);
        Storage::fake('local');

        $seeder = new SeribuAkunSkenarioSeeder;
        $seeder->run();

        $expected = [
            'users_total' => 1000,
            'users_extras' => 940,
            'users_client' => 20,
            'users_admin' => 20,
            'users_korlap' => 15,
            'users_super_admin' => 5,
            'profiles_complete' => 700,
            'profiles_incomplete' => 240,
            'accounts_self_registered' => 470,
            'accounts_admin_created' => 470,
            'accounts_dormant_over_30_days' => 80,
            'accounts_inactive' => 40,
            'profiles_with_grade' => 180,
            'projects' => 40,
            'applications' => count(ProjectApplication::LABELS),
            'applications_rejected' => 1,
            'attendance_present' => 1,
            'attendance_absent' => 1,
            'attendance_pending_validation' => 1,
            'honor_paid' => 2,
            'honor_unpaid' => 1,
            'invoices_unsigned' => 10,
            'invoices_admin_signed' => 10,
            'invoices_client_signed_only' => 10,
            'invoices_fully_signed' => 10,
        ];
        $counts = $seeder->scenarioCounts();
        $this->assertSame($expected, array_intersect_key($counts, $expected));
        $this->assertSame(20, $counts['projects_status_dibuka']);
        $this->assertSame(20, $counts['projects_status_ditutup']);
        $this->assertSame(80, User::mangkrak()->where('email', 'like', 'dummy.scale.extras.%@example.test')->count());
        foreach (['draft', 'menunggu_acc', 'disetujui', 'ditolak', 'perlu_revisi'] as $status) {
            $this->assertSame(8, $counts['projects_request_'.$status]);
        }
        foreach (array_keys(ProjectApplication::LABELS) as $status) {
            $this->assertSame(1, $counts['applications_'.$status]);
        }

        $this->assertSame(2, CastingProject::where('nama_produksi', 'like', 'Demo Skala 1000 %')->distinct('status')->count('status'));
        $this->assertSame(count(ProjectApplication::LABELS), ProjectApplication::whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->distinct('status_partisipasi')->count('status_partisipasi'));

        $seeder->run();

        $this->assertSame(1000, User::where('email', 'like', 'dummy.scale.%@example.test')->count());
        $this->assertSame(40, CastingProject::where('nama_produksi', 'like', 'Demo Skala 1000 %')->count());
        $this->assertSame(count(ProjectApplication::LABELS), ProjectApplication::whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count());
        $this->assertSame(3, Attendance::whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count());
        $this->assertSame(40, Invoice::whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count());
        $this->assertSame(3, Payment::whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count());
    }

    public function test_it_refuses_to_run_outside_local_and_staging(): void
    {
        config(['app.env' => 'production']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('hanya boleh dijalankan di local atau staging');

        (new SeribuAkunSkenarioSeeder)->run();
    }
}

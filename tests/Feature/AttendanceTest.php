<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function buatAplikasi(?User $korlap = null): ProjectApplication
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $extrasUser = User::factory()->create(['role' => 'extras']);
        $extras = ExtrasProfile::create(['user_id' => $extrasUser->id]);

        $project = CastingProject::create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek Test',
            'deadline' => now()->addDays(7),
            'kuota' => 5,
        ]);

        $project->shootingDates()->create(['tanggal' => today()]);
        if ($korlap) {
            $project->adminAssignments()->create(['user_id' => $korlap->id, 'assigned_by' => $admin->id, 'status_log' => 'berjalan']);
        }

        return ProjectApplication::create([
            'casting_project_id' => $project->id,
            'extras_id' => $extras->id,
            'status_partisipasi' => 'lolos',
        ]);
    }

    public function test_korlap_bisa_akses_halaman_absensi(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $this->buatAplikasi();

        $response = $this->actingAs($korlap)->get(route('admin.attendance.index'));

        $response->assertOk();
    }

    public function test_admin_bisa_akses_halaman_absensi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->buatAplikasi();

        $response = $this->actingAs($admin)->get(route('admin.attendance.index'));

        $response->assertOk();
    }

    public function test_absensi_menu_masih_menampilkan_proyek_lama_yang_punya_data_absensi(): void
    {
        $application = $this->buatAplikasi();
        $project = $application->castingProject;
        $admin = User::findOrFail($project->admin_id);
        $shootingDate = $project->shootingDates->first();
        $shootingDate->update(['tanggal' => today()->subMonths(2)]);
        Attendance::create([
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
            'dicatat_oleh' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.attendance.index'));

        $response->assertOk();
        $this->assertTrue($response->viewData('projects')->contains('id', $project->id));
    }

    public function test_hari_ini_timeline_does_not_expand_to_selected_shooting_date(): void
    {
        $application = $this->buatAplikasi();
        $project = $application->castingProject;
        $admin = User::findOrFail($project->admin_id);
        $hariIni = $project->shootingDates->first();
        $besok = $project->shootingDates()->create(['tanggal' => today()->addDay()]);

        $response = $this->actingAs($admin)->get(route('admin.attendance.index', [
            'project' => $project->id,
            'tanggal' => $besok->id,
            'skala' => 'hari',
            'mulai' => today()->toDateString(),
        ]));

        $response->assertOk();
        $this->assertSame(
            [$hariIni->id],
            $response->viewData('agendaEvents')->pluck('id')->all(),
        );
    }

    public function test_korlap_bisa_tandai_hadir(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $application = $this->buatAplikasi($korlap);
        $shootingDate = $application->castingProject->shootingDates->first();

        $response = $this->actingAs($korlap)->post(route('admin.attendance.store', $application), [
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
            'dicatat_oleh' => $korlap->id,
        ]);
    }

    public function test_korlap_bisa_tandai_tidak_hadir(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $application = $this->buatAplikasi($korlap);
        $shootingDate = $application->castingProject->shootingDates->first();

        $response = $this->actingAs($korlap)->post(route('admin.attendance.store', $application), [
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'tidak_hadir',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'tidak_hadir',
        ]);
    }

    public function test_korlap_bisa_submit_catatan_lapangan_dari_halaman_absensi(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $application = $this->buatAplikasi($korlap);

        $response = $this->actingAs($korlap)->post(route('admin.applications.catatan', $application), [
            'jenis' => 'catatan',
            'isi' => 'Datang tepat waktu.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('field_notes', [
            'project_application_id' => $application->id,
            'korlap_id' => $korlap->id,
        ]);
    }

    #[DataProvider('peranTanpaAksesProvider')]
    public function test_role_lain_ditolak_403_di_halaman(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->buatAplikasi();

        $response = $this->actingAs($user)->get(route('admin.attendance.index'));

        $response->assertStatus(403);
    }

    #[DataProvider('peranTanpaAksesProvider')]
    public function test_role_lain_ditolak_403_saat_tandai_absen(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $application = $this->buatAplikasi();
        $shootingDate = $application->castingProject->shootingDates->first();

        $response = $this->actingAs($user)->post(route('admin.attendance.store', $application), [
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
        ]);

        $response->assertStatus(403);
    }

    public static function peranTanpaAksesProvider(): array
    {
        return [
            ['extras'],
            ['client'],
        ];
    }

    public function test_submit_absen_dua_kali_update_bukan_duplikat(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $application = $this->buatAplikasi($korlap);
        $shootingDate = $application->castingProject->shootingDates->first();

        $this->actingAs($korlap)->post(route('admin.attendance.store', $application), [
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
        ]);

        $this->actingAs($korlap)->post(route('admin.attendance.store', $application), [
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'tidak_hadir',
            'catatan' => 'Sakit, izin.',
        ]);

        $this->assertSame(1, Attendance::where('project_application_id', $application->id)
            ->where('event_shooting_date_id', $shootingDate->id)
            ->count());

        $this->assertDatabaseHas('attendances', [
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'tidak_hadir',
            'catatan' => 'Sakit, izin.',
        ]);
    }

    public function test_unique_constraint_mencegah_duplikat_langsung_di_db(): void
    {
        $korlap = User::factory()->create(['role' => 'korlap']);
        $application = $this->buatAplikasi($korlap);
        $shootingDate = $application->castingProject->shootingDates->first();

        Attendance::create([
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'hadir',
            'dicatat_oleh' => $korlap->id,
        ]);

        $this->expectException(QueryException::class);

        Attendance::create([
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $shootingDate->id,
            'status' => 'tidak_hadir',
            'dicatat_oleh' => $korlap->id,
        ]);
    }
}

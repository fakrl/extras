<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OfflineAttendanceQueueTest extends TestCase
{
    use RefreshDatabase;

    private function application(): ProjectApplication
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'extras']);
        $extras = ExtrasProfile::create(['user_id' => $user->id]);
        $project = CastingProject::create([
            'admin_id' => $admin->id,
            'nama_produksi' => 'Proyek Offline',
            'deadline' => now()->addDays(7),
            'kuota' => 5,
        ]);

        return ProjectApplication::create([
            'casting_project_id' => $project->id,
            'extras_id' => $extras->id,
            'status_partisipasi' => 'lolos',
        ]);
    }

    public function test_selfie_offline_dapat_dikirim_setelah_tanggal_acara_lewat(): void
    {
        $application = $this->application();
        $event = $application->castingProject->shootingDates()->create(['tanggal' => today()->subDay()]);
        $user = $application->extras->user;

        $this->actingAs($user)->postJson(route('extras.absensi.selfie', $application), [
            'foto' => UploadedFile::fake()->image('selfie.jpg'),
            'event_shooting_date_id' => $event->id,
            'submission_uuid' => '22bd5a09-8f9a-4772-b6ce-67d49d2b29b7',
        ])->assertOk()->assertJson(['ok' => true, 'status' => 'queued']);

        $this->assertDatabaseHas('attendances', [
            'project_application_id' => $application->id,
            'event_shooting_date_id' => $event->id,
            'submission_uuid' => '22bd5a09-8f9a-4772-b6ce-67d49d2b29b7',
            'status_validasi' => 'menunggu',
        ]);
    }

    public function test_retry_dengan_uuid_yang_sama_tidak_menggandakan_absensi(): void
    {
        $application = $this->application();
        $event = $application->castingProject->shootingDates()->create(['tanggal' => today()]);
        $user = $application->extras->user;
        $payload = [
            'event_shooting_date_id' => $event->id,
            'submission_uuid' => '602bf954-26b9-4e4a-8615-3a786c718726',
        ];

        $this->actingAs($user)->postJson(route('extras.absensi.selfie', $application), $payload + [
            'foto' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertOk()->assertJson(['status' => 'queued']);
        $this->actingAs($user)->postJson(route('extras.absensi.selfie', $application), $payload + [
            'foto' => UploadedFile::fake()->image('selfie-retry.jpg'),
        ])->assertOk()->assertJson(['status' => 'already_recorded']);

        $this->assertSame(1, Attendance::where('project_application_id', $application->id)->count());
    }

    public function test_tanggal_acara_milik_proyek_lain_ditolak(): void
    {
        $application = $this->application();
        $other = $this->application();
        $event = $other->castingProject->shootingDates()->create(['tanggal' => today()]);

        $this->actingAs($application->extras->user)->postJson(route('extras.absensi.selfie', $application), [
            'foto' => UploadedFile::fake()->image('selfie.jpg'),
            'event_shooting_date_id' => $event->id,
            'submission_uuid' => 'af97edc3-e2f1-432e-b5f1-b0a188933a71',
        ])->assertUnprocessable()->assertJsonValidationErrors('event_shooting_date_id');
    }

    public function test_extras_lain_ditolak_mengirim_selfie_untuk_pendaftaran_pemilik(): void
    {
        $application = $this->application();
        $otherUser = User::factory()->create(['role' => 'extras']);
        ExtrasProfile::create(['user_id' => $otherUser->id]);
        $event = $application->castingProject->shootingDates()->create(['tanggal' => today()]);

        $this->actingAs($otherUser)->postJson(route('extras.absensi.selfie', $application), [
            'foto' => UploadedFile::fake()->image('selfie.jpg'),
            'event_shooting_date_id' => $event->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('attendances', ['project_application_id' => $application->id]);
    }
}

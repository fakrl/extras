<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEditExtrasProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_extras_profile_editor_without_private_fields(): void
    {
        $profile = $this->profile();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get($this->editUrl($profile->user))
            ->assertOk()
            ->assertDontSee('name="nama_asli"', false)
            ->assertDontSee('name="nik"', false)
            ->assertDontSee('name="rekening"', false)
            ->assertDontSee('Nama Asli')
            ->assertDontSee('NIK')
            ->assertDontSee('rekening')
            ->assertDontSee('izin_tampil_publik')
            ->assertDontSee('Privasi')
            ->assertDontSee('bagian-privasi');
    }

    public function test_admin_can_update_profile_without_changing_protected_fields_or_consent(): void
    {
        $profile = $this->profile([
            'nama_asli' => 'Nama Rahasia',
            'nik' => '3174012345678901',
            'rekening' => 'BCA 1234567890',
            'izin_tampil_publik' => true,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put($this->updateUrl($profile->user), [
            'bagian' => 'data_diri',
            'username' => 'extrasbaru',
            'usia' => 28,
            'gender' => 'wanita',
            'tinggi_badan' => 170,
            'nama_asli' => 'Nama Diubah',
            'nik' => '1234567890123456',
            'rekening' => 'Bank 998877',
            'izin_present' => 1,
            'izin_tampil_publik' => 0,
            'tampil_di_beranda' => 1,
        ])->assertRedirect($this->editUrl($profile->user).'#bagian-data_diri');

        $profile->refresh();
        $this->assertSame('Nama Rahasia', $profile->nama_asli);
        $this->assertSame('3174012345678901', $profile->nik);
        $this->assertSame('BCA 1234567890', $profile->rekening);
        $this->assertTrue($profile->izin_tampil_publik);
        $this->assertFalse($profile->tampil_di_beranda);
        $this->assertSame(28, $profile->usia);
        $this->assertSame('extrasbaru', $profile->user->username);

        $this->actingAs($admin)->put($this->updateUrl($profile->user), [
            'bagian' => 'privasi',
            'izin_present' => 1,
            'izin_tampil_publik' => 0,
        ])->assertSessionHasErrors('bagian');
        $this->assertTrue($profile->fresh()->izin_tampil_publik);
    }

    public function test_super_admin_can_write_when_in_admin_mode(): void
    {
        $profile = $this->profile();
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)->withSession(['sa_mode' => 'admin'])
            ->put($this->updateUrl($profile->user), [
                'bagian' => 'data_diri',
                'username' => 'saeditprofile',
                'usia' => 31,
            ])->assertRedirect($this->editUrl($profile->user).'#bagian-data_diri');

        $this->assertSame(31, $profile->fresh()->usia);
    }

    public function test_non_admin_roles_cannot_open_profile_editor(): void
    {
        $profile = $this->profile();

        foreach (['korlap', 'client', 'extras'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get($this->editUrl($profile->user))->assertForbidden();
            $this->actingAs($user)->put($this->updateUrl($profile->user), ['bagian' => 'data_diri'])
                ->assertForbidden();
        }
    }

    public function test_super_admin_cannot_write_without_admin_mode(): void
    {
        $profile = $this->profile();
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)->put($this->updateUrl($profile->user), [
            'bagian' => 'data_diri',
            'username' => 'saeditprofile',
            'usia' => 31,
        ])->assertForbidden();
    }

    public function test_admin_cannot_edit_non_extras_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($admin)->get($this->editUrl($client))->assertForbidden();
        $this->actingAs($admin)->put($this->updateUrl($client), ['bagian' => 'data_diri'])
            ->assertForbidden();
    }

    public function test_admin_upload_uses_private_profile_media_and_client_access_guard(): void
    {
        Storage::fake('local');
        $profile = $this->profile();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post($this->mediaUrl($profile->user, 'foto/ajax'), [
            'foto' => UploadedFile::fake()->image('portrait.jpg'),
        ])->assertOk()->assertJsonStructure(['url']);

        $storedProfile = $profile->fresh();
        $this->assertNotEmpty($storedProfile->foto_profil_path);
        $this->assertStringStartsWith('extras/'.$profile->id.'/foto/', $storedProfile->foto_profil_path);
        $this->assertTrue(Storage::disk('local')->exists($storedProfile->foto_profil_path));

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('extras.media.foto', $storedProfile))->assertForbidden();
    }

    public function test_admin_uploads_additional_photo_through_existing_private_media_route(): void
    {
        Storage::fake('local');
        $profile = $this->profile();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post($this->mediaUrl($profile->user, 'foto-tambahan/2/ajax'), [
            'foto' => UploadedFile::fake()->image('gallery.jpg'),
        ])->assertOk()->assertJsonStructure(['url']);

        $storedProfile = $profile->fresh();
        $path = $storedProfile->fotoTambahan()->get(2);
        $this->assertNotEmpty($path);
        $this->assertTrue(Storage::disk('local')->exists($path));

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)
            ->get(route('extras.media.foto-tambahan', [$storedProfile, 2]))
            ->assertForbidden();
    }

    public function test_admin_uploads_video_through_existing_private_media_route(): void
    {
        Storage::fake('local');
        config(['app.staging.video_upload_enabled' => true]);
        $profile = $this->profile();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post($this->mediaUrl($profile->user, 'video/ajax'), [
            'video' => UploadedFile::fake()->create('intro.mp4', 64, 'video/mp4'),
        ])->assertOk()->assertJsonStructure(['url']);

        $storedProfile = $profile->fresh();
        $this->assertNotEmpty($storedProfile->video_profil_path);
        $this->assertTrue(Storage::disk('local')->exists($storedProfile->video_profil_path));

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('extras.media.video', $storedProfile))->assertForbidden();
        $this->actingAs($profile->user)->get(route('extras.media.video', $storedProfile))->assertForbidden();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->get(route('extras.media.video', $storedProfile))->assertOk();
        auth()->logout();
        $this->get(route('extras.media.video', $storedProfile))->assertRedirect(route('login'));
    }

    public function test_video_embed_accepts_youtube_and_google_drive_but_rejects_other_hosts(): void
    {
        $profile = $this->profile();

        $profile->forceFill(['video_profil_path' => 'https://youtu.be/abcdefghijk']);
        $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', $profile->videoEmbedUrl());

        $profile->forceFill(['video_profil_path' => 'https://drive.google.com/file/d/Abcdefghijk_123456789/preview']);
        $this->assertSame('https://drive.google.com/file/d/Abcdefghijk_123456789/preview', $profile->videoEmbedUrl());

        $profile->forceFill(['video_profil_path' => 'https://drive.google.com/open?id=Abcdefghijk_123456789']);
        $this->assertSame('https://drive.google.com/file/d/Abcdefghijk_123456789/preview', $profile->videoEmbedUrl());

        $profile->forceFill(['video_profil_path' => 'https://youtube.com.example.org/watch?v=abcdefghijk']);
        $this->assertNull($profile->videoEmbedUrl());
    }

    public function test_profile_edit_activity_log_contains_no_sensitive_values(): void
    {
        $profile = $this->profile([
            'nama_asli' => 'Nama Rahasia',
            'nik' => '3174012345678901',
            'rekening' => 'BCA 1234567890',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Uji']);

        $this->actingAs($admin)->put($this->updateUrl($profile->user), [
            'bagian' => 'data_diri',
            'username' => 'extraslog',
            'usia' => 29,
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'UPDATE_EXTRAS_PROFILE')->firstOrFail();
        $this->assertSame('Admin Admin Uji mengisi profil extras @extraslog', $log->description);
        $this->assertNull($log->properties);
        $this->assertStringNotContainsString('3174012345678901', $log->description);
        $this->assertStringNotContainsString('1234567890', $log->description);
    }

    private function profile(array $attributes = []): ExtrasProfile
    {
        $user = User::factory()->create(['role' => 'extras']);

        return ExtrasProfile::factory()->create(array_merge(['user_id' => $user->id], $attributes));
    }

    private function editUrl(User $user): string
    {
        return "/admin/extras/{$user->id}/profil/edit";
    }

    private function updateUrl(User $user): string
    {
        return "/admin/extras/{$user->id}/profil";
    }

    private function mediaUrl(User $user, string $kind): string
    {
        return "/admin/extras/{$user->id}/profil/{$kind}";
    }
}

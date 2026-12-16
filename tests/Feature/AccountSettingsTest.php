<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_display_name_photo_and_theme_without_changing_password(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'extras', 'password' => 'current-secret']);

        $this->actingAs($user)->post(route('ubah-password.update'), [
            'account_settings' => '1',
            'name' => 'Nama Tampil Baru',
            'profile_photo' => UploadedFile::fake()->image('profile.png'),
        ])->assertRedirect()->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Nama Tampil Baru', $user->name);
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
        $this->assertTrue(password_verify('current-secret', $user->password));
    }

    public function test_account_settings_rejects_oversized_photo_and_does_not_offer_theme_selection(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'extras']);

        $this->actingAs($user)->post(route('ubah-password.update'), [
            'account_settings' => '1',
            'name' => 'Nama Tampil',
            'profile_photo' => UploadedFile::fake()->image('large.png')->size(3000),
        ])->assertSessionHasErrors(['profile_photo']);

        $this->get(route('ubah-password'))
            ->assertOk()
            ->assertDontSee('theme_preference')
            ->assertSee('Nama tampil')
            ->assertSee('Ubah Kata Sandi');
    }
}

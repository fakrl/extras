<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MediaDisk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaR2Test extends TestCase
{
    use RefreshDatabase;

    private function aktifkanR2Palsu(): void
    {
        config([
            'filesystems.r2.key' => 'kunci-uji',
            'filesystems.r2.secret' => 'rahasia-uji',
            'filesystems.r2.endpoint' => 'https://contoh.r2.cloudflarestorage.com',
            'filesystems.r2.public.bucket' => 'publik-uji',
            'filesystems.r2.private.bucket' => 'privat-uji',
        ]);
        Storage::fake('r2_public');
        Storage::fake('r2_private');
    }

    public function test_tanpa_env_r2_jatuh_ke_disk_lokal(): void
    {
        config([
            'filesystems.r2.key' => null,
            'filesystems.r2.secret' => null,
            'filesystems.r2.endpoint' => null,
            'filesystems.r2.public.bucket' => null,
            'filesystems.r2.private.bucket' => null,
        ]);

        $this->assertSame('public', MediaDisk::publicName());
        $this->assertSame('local', MediaDisk::privateName());
        $this->assertNull(MediaDisk::privateTemporaryUrl('absensi/1/selfie.jpg'));
        $this->assertStringContainsString('/storage/posters/a.jpg', MediaDisk::publicUrl('posters/a.jpg'));
    }

    public function test_klasifikasi_publik_dan_privat(): void
    {
        $this->assertTrue(MediaDisk::isPublicPath('posters/film.jpg'));
        $this->assertTrue(MediaDisk::isPublicPath('landing/poster.jpg'));
        $this->assertTrue(MediaDisk::isPublicPath('profile-photos/a.jpg'));
        $this->assertFalse(MediaDisk::isPublicPath('absensi/1/selfie.jpg'));
        $this->assertFalse(MediaDisk::isPublicPath('payments/bukti-transfer/a.jpg'));
        $this->assertFalse(MediaDisk::isPublicPath('extras/1/foto/a.jpg'));
        $this->assertFalse(MediaDisk::isPublicPath('project-attachments/1/ktp.pdf'));
    }

    public function test_url_publik_dan_signed_url_privat_saat_r2_aktif(): void
    {
        $this->aktifkanR2Palsu();
        Storage::disk('r2_public')->put('posters/film.jpg', 'isi-poster');
        Storage::disk('r2_private')->put('absensi/1/selfie.jpg', 'isi-selfie');

        $this->assertSame('r2_public', MediaDisk::publicName());
        $this->assertSame('r2_private', MediaDisk::privateName());
        $this->assertStringContainsString('posters/film.jpg', MediaDisk::publicUrl('posters/film.jpg'));

        $signed = MediaDisk::privateTemporaryUrl('absensi/1/selfie.jpg', 5);
        $this->assertNotNull($signed);
        $this->assertMatchesRegularExpression('/(signature=|expiration=)/', $signed);
    }

    public function test_hapus_hanya_object_terkait(): void
    {
        $this->aktifkanR2Palsu();
        Storage::disk('r2_public')->put('posters/a.jpg', 'a');
        Storage::disk('r2_public')->put('posters/b.jpg', 'b');
        Storage::disk('r2_private')->put('absensi/1/selfie.jpg', 's');

        MediaDisk::deletePublic('posters/a.jpg');

        Storage::disk('r2_public')->assertMissing('posters/a.jpg');
        Storage::disk('r2_public')->assertExists('posters/b.jpg');
        Storage::disk('r2_private')->assertExists('absensi/1/selfie.jpg');
    }

    public function test_command_dry_run_tidak_menyalin_dan_execute_idempotent(): void
    {
        $this->aktifkanR2Palsu();
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('posters/film.jpg', 'isi-poster');
        Storage::disk('local')->put('absensi/1/selfie.jpg', 'isi-selfie');

        $this->artisan('media:migrasi-r2')->assertSuccessful();
        Storage::disk('r2_public')->assertMissing('posters/film.jpg');
        Storage::disk('r2_private')->assertMissing('absensi/1/selfie.jpg');

        $this->artisan('media:migrasi-r2', ['--execute' => true])->assertSuccessful();
        Storage::disk('r2_public')->assertExists('posters/film.jpg');
        Storage::disk('r2_private')->assertExists('absensi/1/selfie.jpg');
        // Sumber tidak dihapus.
        Storage::disk('public')->assertExists('posters/film.jpg');
        Storage::disk('local')->assertExists('absensi/1/selfie.jpg');

        // Ulang: idempotent, tetap sukses dan isi sama.
        $this->artisan('media:migrasi-r2', ['--execute' => true])->assertSuccessful();
        $this->assertSame('isi-selfie', Storage::disk('r2_private')->get('absensi/1/selfie.jpg'));
    }

    public function test_command_execute_tanpa_konfigurasi_r2_gagal_jelas(): void
    {
        config([
            'filesystems.r2.key' => null,
            'filesystems.r2.secret' => null,
            'filesystems.r2.endpoint' => null,
            'filesystems.r2.public.bucket' => null,
            'filesystems.r2.private.bucket' => null,
        ]);

        $this->artisan('media:migrasi-r2', ['--execute' => true])->assertFailed();
    }

    public function test_selfie_absensi_tetap_ditolak_untuk_user_lain(): void
    {
        // Guard IDOR lama tetap berlaku: tamu tidak bisa membuka foto absensi.
        $this->get(route('admin.absensi.foto', 1))->assertRedirect(route('login'));

        $extras = User::factory()->create(['role' => 'extras']);
        $this->actingAs($extras)->get(route('admin.absensi.foto', 1))->assertNotFound();
    }
}

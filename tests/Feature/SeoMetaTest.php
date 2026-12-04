<?php

namespace Tests\Feature;

use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * SPEC BB: halaman pribadi noindex, preview share (OG) di event/profil/homepage.
 */
class SeoMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_punya_og_dan_noindex(): void
    {
        $project = CastingProject::create([
            'admin_id' => User::factory()->create(['role' => 'admin'])->id,
            'nama_produksi' => 'Iklan Minuman Segar',
            'share_token' => Str::random(32),
            'deadline' => now()->addDays(7),
            'kuota' => 5,
            'status' => 'dibuka',
        ]);

        $this->get(route('public.event.show', $project->share_token))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Iklan Minuman Segar">', false)
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('PH Rahasia');

        $this->get(route('public.event.show', 'token-salah'))
            ->assertSee('<meta property="og:title" content="Pendaftaran Ditutup">', false);
    }

    /**
     * Fase 2 (OG profil publik): izin_tampil_publik=false -> HALAMAN tetap 200
     * (perilaku lama, cuma gerbang status akun aktif yang berlaku, tidak diubah),
     * tapi NOL og:* dan noindex eksplisit. dimas.rk dibuat TANPA izin_tampil_publik
     * eksplisit (default migrasi: false) - jadi ini sekaligus tes default aman.
     */
    public function test_profil_tanpa_izin_tampil_publik_nol_og_tapi_halaman_tetap_jalan(): void
    {
        $user = User::factory()->create(['role' => 'extras', 'username' => 'dimas.rk']);
        $token = ExtrasProfile::create(['user_id' => $user->id])->generateShareToken();

        $html = $this->get(route('public.extras.profile', $token))->assertOk()->getContent();

        $this->assertStringContainsString('noindex, nofollow', $html);
        $this->assertStringNotContainsString('property="og:title"', $html);
        $this->assertStringNotContainsString('property="og:image"', $html);
        $this->assertStringNotContainsString('property="og:description"', $html);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('noindex', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:image"', false);
    }

    public function test_profil_izin_tampil_publik_true_punya_og_title_alias_bukan_nama_asli(): void
    {
        $user = User::factory()->create(['role' => 'extras', 'username' => 'spiderman_test']);
        $profile = ExtrasProfile::create([
            'user_id' => $user->id,
            'izin_tampil_publik' => true,
            'nama_asli' => 'Nama Asli Sangat Rahasia',
            'nik' => '3276019912340099',
            'rekening' => 'BCA 1234567890 a.n. Nama Asli Sangat Rahasia',
        ]);
        $token = $profile->generateShareToken();

        $html = $this->get(route('public.extras.profile', $token))->assertOk()->getContent();

        $this->assertStringContainsString('property="og:title" content="@spiderman_test di '.config('brand.name'), $html);
        $this->assertStringContainsString('<meta property="og:locale" content="id_ID">', $html);

        // (b) og:title/og:description/seluruh halaman tidak pernah membocorkan data sensitif.
        $this->assertStringNotContainsString('Nama Asli Sangat Rahasia', $html);
        $this->assertStringNotContainsString('3276019912340099', $html);
        $this->assertStringNotContainsString('1234567890', $html);
    }

    /**
     * (a) izin_tampil_publik=false: nol og:*, DAN foto varian OG tidak boleh
     * ter-generate/dilayani walau URL ?og=1 ditebak langsung - beda dari foto
     * biasa/?thumb=1 yang tetap bisa diakses lewat token (perilaku lama, tidak berubah).
     */
    public function test_izin_tampil_publik_false_foto_og_tidak_bocor_lewat_url_langsung(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'extras', 'username' => 'privat_test']);
        $profile = ExtrasProfile::create(['user_id' => $user->id, 'izin_tampil_publik' => false]);
        $token = $profile->generateShareToken();
        $path = 'demo/foto-privat-og-test.jpg';
        Storage::disk('local')->put($path, file_get_contents(public_path('images/og/default-1200x630.jpg')));
        $profile->update(['foto_profil_path' => $path]);

        $this->get(route('public.extras.foto', $token).'?og=1')->assertNotFound();
        $this->assertFalse(Storage::disk('local')->exists(preg_replace('/\.jpg$/', '-og.jpg', $path)), 'Varian OG tidak boleh ikut ter-generate ke disk.');

        // Foto biasa/thumb tetap seperti sebelumnya (perilaku lama, tidak diubah).
        $this->get(route('public.extras.foto', $token))->assertOk();
    }

    /** (a2) Sama seperti foto(), tapi untuk fotoTambahan() - gerbang og=1 harus konsisten. */
    public function test_izin_tampil_publik_false_foto_tambahan_og_tidak_bocor_lewat_url_langsung(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'extras', 'username' => 'privat_tambahan_test']);
        $profile = ExtrasProfile::create(['user_id' => $user->id, 'izin_tampil_publik' => false]);
        $token = $profile->generateShareToken();
        $path = 'demo/foto-tambahan-privat-og-test.jpg';
        Storage::disk('local')->put($path, file_get_contents(public_path('images/og/default-1200x630.jpg')));
        $profile->forceFill(['foto_tambahan' => [1 => $path]])->save();

        $this->get(route('public.extras.foto-tambahan', [$token, 1]).'?og=1')->assertNotFound();
        $this->assertFalse(Storage::disk('local')->exists(preg_replace('/\.jpg$/', '-og.jpg', $path)), 'Varian OG tidak boleh ikut ter-generate ke disk.');

        // Foto tambahan biasa (non-og) tetap publik by design, tidak diubah.
        $this->get(route('public.extras.foto-tambahan', [$token, 1]))->assertOk();
    }

    /** (c) og:image absolut https, dan URL itu sungguh mengembalikan 200 image/jpeg. */
    public function test_og_image_url_absolut_https_dan_200_image_jpeg(): void
    {
        Storage::fake('local');
        $appUrlAsli = config('app.url');
        URL::forceScheme('https');
        config(['app.url' => 'https://sicasti.site']);

        try {
            $user = User::factory()->create(['role' => 'extras', 'username' => 'og_image_test']);
            $profile = ExtrasProfile::create(['user_id' => $user->id, 'izin_tampil_publik' => true]);
            $token = $profile->generateShareToken();
            $path = 'demo/foto-og-image-test.jpg';
            Storage::disk('local')->put($path, file_get_contents(public_path('images/og/default-1200x630.jpg')));
            $profile->update(['foto_profil_path' => $path]);

            $html = $this->get(route('public.extras.profile', $token))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/property="og:image" content="(https:\/\/[^"]+)"/', $html);
            preg_match('/property="og:image" content="(https:\/\/[^"]+)"/', $html, $m);
            $this->assertStringContainsString('?og=1', $m[1]);

            $imgResponse = $this->get(parse_url($m[1], PHP_URL_PATH).'?'.parse_url($m[1], PHP_URL_QUERY));
            $imgResponse->assertOk();
            $this->assertSame('image/jpeg', $imgResponse->headers->get('Content-Type'));
        } finally {
            URL::forceScheme(null);
            config(['app.url' => $appUrlAsli]);
        }
    }

    /** (d) landing punya semua tag OG/Twitter wajib. */
    public function test_landing_punya_semua_tag_og_wajib(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['og:title', 'og:description', 'og:type', 'og:url', 'og:site_name', 'og:locale', 'og:image'] as $prop) {
            $this->assertStringContainsString('property="'.$prop.'"', $html, "Tag {$prop} tidak ditemukan di landing.");
        }
        $this->assertStringContainsString('og:site_name" content="SiCasti"', $html);
        $this->assertStringContainsString('og:locale" content="id_ID"', $html);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
    }

    /** Pengerasan: file asli korup/bukan gambar -> 404, nol file ter-generate ke disk. */
    public function test_og_file_asli_korup_404_tanpa_file_tergenerate(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'extras', 'username' => 'korup_test']);
        $profile = ExtrasProfile::create(['user_id' => $user->id, 'izin_tampil_publik' => true]);
        $token = $profile->generateShareToken();
        $path = 'demo/foto-korup-test.jpg';
        Storage::disk('local')->put($path, 'BUKAN-ISI-GAMBAR-SAMA-SEKALI, cuma teks biasa');
        $profile->update(['foto_profil_path' => $path]);

        $this->get(route('public.extras.foto', $token).'?og=1')->assertNotFound();
        $this->assertFalse(
            Storage::disk('local')->exists(preg_replace('/\.jpg$/', '-og.jpg', $path)),
            'File asli korup tidak boleh menghasilkan file OG apa pun di disk.'
        );
    }

    /**
     * (opsional) Foto dengan EXIF Orientation=6 (device landscape, perlu rotasi
     * 90 CW buat tampil benar) harus terkoreksi SEBELUM crop, bukan ditampilkan
     * miring. Foto uji: separuh kiri merah, separuh kanan biru (2000x1000).
     * Setelah rotasi 90 CW (imagerotate($img, -90, 0) di controller) yang benar,
     * hasil jadi 1000x2000 dengan separuh ATAS merah/separuh BAWAH biru - crop
     * cover 1200x630 (pita tengah vertikal) jadi: atas crop = merah, bawah = biru.
     * Kalau rotasi TIDAK dikoreksi, crop malah ambil pita tengah horizontal dari
     * citra asli 2000x1000 (area kiri+kanan campur merah-biru di baris yang sama),
     * jadi atas dan bawah crop bakal sama-sama campuran, bukan merah-lalu-biru.
     */
    public function test_og_hormati_exif_orientation_foto_tidak_miring(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'extras', 'username' => 'exif_test']);
        $profile = ExtrasProfile::create(['user_id' => $user->id, 'izin_tampil_publik' => true]);
        $token = $profile->generateShareToken();
        $path = 'demo/foto-exif-test.jpg';
        Storage::disk('local')->put($path, $this->buatFotoDenganExifOrientation6());
        $profile->update(['foto_profil_path' => $path]);

        $response = $this->get(route('public.extras.foto', $token).'?og=1')->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));

        $hasil = imagecreatefromstring($response->streamedContent());
        $this->assertNotFalse($hasil, 'Output OG harus berupa JPEG valid.');
        $this->assertSame(1200, imagesx($hasil));
        $this->assertSame(630, imagesy($hasil));

        $warnaAtas = imagecolorsforindex($hasil, imagecolorat($hasil, 600, 50));
        $warnaBawah = imagecolorsforindex($hasil, imagecolorat($hasil, 600, 580));
        imagedestroy($hasil);

        $this->assertGreaterThan($warnaAtas['blue'], $warnaAtas['red'], 'Bagian atas crop seharusnya kemerahan (rotasi EXIF terkoreksi).');
        $this->assertGreaterThan($warnaBawah['red'], $warnaBawah['blue'], 'Bagian bawah crop seharusnya kebiruan (rotasi EXIF terkoreksi).');
    }

    /** JPEG 2000x1000 (kiri merah/kanan biru) + segmen APP1 EXIF Orientation=6 manual. */
    private function buatFotoDenganExifOrientation6(): string
    {
        $lebar = 2000;
        $tinggi = 1000;
        $img = imagecreatetruecolor($lebar, $tinggi);
        $merah = imagecolorallocate($img, 220, 20, 20);
        $biru = imagecolorallocate($img, 20, 20, 220);
        imagefilledrectangle($img, 0, 0, (int) ($lebar / 2) - 1, $tinggi - 1, $merah);
        imagefilledrectangle($img, (int) ($lebar / 2), 0, $lebar - 1, $tinggi - 1, $biru);
        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = ob_get_clean();
        imagedestroy($img);

        $tiffHeader = 'II'.pack('v', 42).pack('V', 8);
        $ifd0 = pack('v', 1)
            .pack('vvV', 0x0112, 3, 1).pack('v', 6)."\x00\x00"
            .pack('V', 0);
        $exifBlock = "Exif\x00\x00".$tiffHeader.$ifd0;
        $app1 = "\xFF\xE1".pack('n', strlen($exifBlock) + 2).$exifBlock;

        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }
}

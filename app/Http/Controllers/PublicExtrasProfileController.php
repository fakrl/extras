<?php

namespace App\Http\Controllers;

use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicExtrasProfileController extends Controller
{
    public function show(string $token)
    {
        $profile = ExtrasProfile::where('share_token', $token)->firstOrFail();
        $profile->load(['categories', 'user']);
        $this->abortUnlessAktif($profile);

        $fotosArr = $profile->fotoTambahan()->keys()->map(fn ($slot) => [
            'url' => route('public.extras.foto-tambahan', [$token, $slot]),
            'alt' => 'Foto '.$slot,
        ])->all();

        // D22/BJ.1: cuma kategori grup publik (bukan Look/Warna kulit/Lainnya) boleh
        // masuk og:description - dipakai di sini, bukan cuma halaman, biar preview share pun aman.
        $ogPublikTags = $profile->categories->whereNotIn('grup', ExtrasCategory::GRUP_PRIVAT)->pluck('nama');

        return view('public.extras-profile', compact('profile', 'token', 'fotosArr', 'ogPublikTags'));
    }

    public function foto(Request $request, string $token): StreamedResponse|Response
    {
        $profile = ExtrasProfile::where('share_token', $token)->firstOrFail();
        $this->abortUnlessAktif($profile);
        abort_unless($profile->foto_profil_path, 404);

        // Varian OG (?og=1) cuma boleh di-generate/dilayani kalau extras memang
        // mengizinkan tampil publik - beda dari foto biasa/?thumb=1 yang tetap
        // bisa diakses lewat token apa adanya (perilaku lama, tidak diubah).
        if ($request->boolean('og')) {
            abort_unless($profile->izin_tampil_publik, 404);
        }

        return $this->fotoResponse($request, $profile->foto_profil_path);
    }

    public function fotoTambahan(Request $request, string $token, int $slot): StreamedResponse|Response
    {
        $profile = ExtrasProfile::where('share_token', $token)->firstOrFail();
        $this->abortUnlessAktif($profile);
        $path = $profile->fotoTambahan()->get($slot);
        abort_unless($path, 404);

        return $this->fotoResponse($request, $path);
    }

    /**
     * DB (perf): roster publik pakai ?thumb=1 (400px) biar landing tidak tarik foto
     * full-size untuk sekadar avatar grid. Cache-Control public + ETag/Last-Modified
     * (via Symfony Response::isNotModified()) biar browser lewat 304 di kunjungan
     * ulang, bukan download ulang tiap request.
     */
    private function fotoResponse(Request $request, string $path): StreamedResponse|Response
    {
        if ($request->boolean('thumb')) {
            $thumbPath = ExtrasProfile::thumbPath($path);
            if (! Storage::disk('local')->exists($thumbPath)) {
                Storage::disk('local')->put($thumbPath, ExtrasProfile::buatThumbDariPath($path));
            }
            $path = $thumbPath;
        } elseif ($request->boolean('og')) {
            $ogPath = $this->ogImagePath($path);
            if (! Storage::disk('local')->exists($ogPath)) {
                Storage::disk('local')->put($ogPath, $this->buatOgDariPath($path));
            }
            $path = $ogPath;
        }

        $response = Storage::disk('local')->response($path);
        $response->setEtag(md5($path.Storage::disk('local')->lastModified($path)));
        $response->setLastModified(now()->createFromTimestamp(Storage::disk('local')->lastModified($path)));
        $response->setPublic();
        $response->setMaxAge(86400);
        $response->isNotModified($request);

        return $response;
    }

    /**
     * Akun nonaktif/melanggar/soft-deleted TIDAK boleh tampil publik lewat token share.
     * User::user() soft-deleted otomatis null (global scope SoftDeletes), jadi ikut ter-404 di sini.
     */
    private function abortUnlessAktif(ExtrasProfile $profile): void
    {
        abort_unless($profile->user?->status === 'aktif', 404);
    }

    /** Path varian Open Graph (1200x630) untuk sebuah path foto. */
    private function ogImagePath(string $path): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path).'-og.jpg';
    }

    /**
     * Lazy-generate varian Open Graph: cover-crop (tengah) ke persis 1200x630,
     * JPEG q80 - pure GD (tanpa queue/symlink/fungsi terblokir InfinityFree),
     * sama seperti ExtrasProfile::buatThumbDariPath() tapi crop bukan cuma skala.
     */
    private function buatOgDariPath(string $path): string
    {
        $asli = imagecreatefromstring(Storage::disk('local')->get($path));
        $lebarAsli = imagesx($asli);
        $tinggiAsli = imagesy($asli);
        $lebar = 1200;
        $tinggi = 630;
        $rasioTarget = $lebar / $tinggi;
        $rasioAsli = $lebarAsli / $tinggiAsli;

        if ($rasioAsli > $rasioTarget) {
            $cropTinggi = $tinggiAsli;
            $cropLebar = (int) round($tinggiAsli * $rasioTarget);
        } else {
            $cropLebar = $lebarAsli;
            $cropTinggi = (int) round($lebarAsli / $rasioTarget);
        }
        $offsetX = (int) (($lebarAsli - $cropLebar) / 2);
        $offsetY = (int) (($tinggiAsli - $cropTinggi) / 2);

        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagecopyresampled($hasil, $asli, 0, 0, $offsetX, $offsetY, $lebar, $tinggi, $cropLebar, $cropTinggi);

        ob_start();
        imagejpeg($hasil, null, 80);

        return ob_get_clean();
    }
}

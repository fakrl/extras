<?php

namespace App\Http\Controllers;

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

        return view('public.extras-profile', compact('profile', 'token', 'fotosArr'));
    }

    public function foto(Request $request, string $token): StreamedResponse|Response
    {
        $profile = ExtrasProfile::where('share_token', $token)->firstOrFail();
        $this->abortUnlessAktif($profile);
        abort_unless($profile->foto_profil_path, 404);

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
}

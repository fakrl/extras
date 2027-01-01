<?php

namespace App\Http\Controllers\Extras;

use App\Exceptions\NikDuplikatException;
use App\Http\Controllers\Controller;
use App\Models\CastingProject;
use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use App\Models\ProjectApplication;
use App\Services\ExtrasProfileEditor;
use App\Support\MediaDisk;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Tampilan read-only, persis apa yang dilihat Admin saat cross-check
     * (RF-14), supaya Extras bisa tau "gini nih tampilan gua" sebelum/sesudah
     * isi profil. Beda dari edit() yang isinya form input.
     */
    public function show(Request $request)
    {
        $profile = $request->user()->extrasProfile;

        // Akun yang belum pernah isi profil sama sekali: view read-only ini
        // asumsi $profile selalu ada (foto_profil_path, grade_saat_ini, dst
        // diakses langsung tanpa null-check). Daripada bikin view null-safe
        // di puluhan tempat, arahkan ke form lengkapi profil dulu.
        if (! $profile) {
            return redirect()->route('extras.profile.edit')
                ->with('error', 'Lengkapi profil kamu dulu sebelum bisa melihat tampilan profil.');
        }

        $profile->generateShareToken();

        return view('extras.profile-show', ['profile' => $profile]);
    }

    /**
     * RF-06: Extras melengkapi profil (usia, gender, tinggi badan, ukuran
     * baju, warna kulit, riwayat pengalaman, bahasa, rate card, video, foto,
     * portofolio/sosmed).
     */
    public function edit(Request $request)
    {
        // Sama kayak show(): akun yang extras_profiles-nya kosong (seharusnya
        // tidak terjadi lewat alur registrasi normal - lihat RegisterController
        // - tapi bisa kejadian di akun test/seed manual) butuh instance kosong
        // biar form render, bukan crash. update() di bawah bikin baris
        // extras_profiles begitu bagian pertama disimpan (lihat profilAtauBaru()).
        $profile = $request->user()->extrasProfile;
        if (! $profile) {
            $profile = new ExtrasProfile;
            // View baca $profile->user->username/nomor_wa (kolom lintas-role
            // yang disimpan di tabel users, bukan extras_profiles) - instance
            // baru belum tersimpan jadi relasi ini nggak bisa di-lazy-load
            // dari DB, set manual dari user yang lagi login.
            $profile->setRelation('user', $request->user());
        }

        // CL.1.2: status kelengkapan pakai kriteria yang sama persis dengan
        // profilLengkap(), cuma dipecah per field biar bisa ditautkan ke
        // bagiannya masing-masing.
        $kurangDaftar = collect([
            'foto_profil_path' => ['label' => 'foto', 'anchor' => 'bagian-foto'],
            'usia' => ['label' => 'usia', 'anchor' => 'bagian-data_diri'],
            'gender' => ['label' => 'jenis kelamin', 'anchor' => 'bagian-data_diri'],
            'tinggi_badan' => ['label' => 'tinggi badan', 'anchor' => 'bagian-data_diri'],
        ])->filter(fn ($info, $field) => ! $profile->{$field})->values();

        // CL.1.5: akun baru/profil belum lengkap, bagian Data Diri auto-terbuka.
        $dataDiriBelumLengkap = ! $profile->nama_asli || ! $profile->user->username
            || ! $profile->usia || ! $profile->gender || ! $profile->tinggi_badan;

        return view('extras.profile-edit', [
            'profile' => $profile,
            'fotoTambahan' => $this->fotoTambahanPerSlot($profile),
            'tagGroups' => ExtrasCategory::perGrup(),
            'kurangDaftar' => $kurangDaftar,
            'dataDiriBelumLengkap' => $dataDiriBelumLengkap,
        ]);
    }

    /**
     * Array 4 slot (index 1-4), isi path foto kalau ada atau null kalau
     * kosong, biar view tinggal loop 1..4 tanpa perlu cek collection manual.
     */
    private function fotoTambahanPerSlot(?ExtrasProfile $profile): array
    {
        if (! $profile) {
            return [1 => null, 2 => null, 3 => null, 4 => null];
        }

        $bySlot = $profile->fotoTambahan();

        return [
            1 => $bySlot->get(1),
            2 => $bySlot->get(2),
            3 => $bySlot->get(3),
            4 => $bySlot->get(4),
        ];
    }

    /**
     * CL.2: profil sekarang mode baca + ubah per bagian, satu submit cuma
     * menyimpan satu bagian (field `bagian` tersembunyi dari form). Validasi
     * & penulisan kolom di-scope ketat ke bagian itu saja lewat method
     * simpan*() di bawah, supaya bagian lain yang sedang tidak diubah tidak
     * ikut tertimpa/terhapus.
     */
    public function update(Request $request, ExtrasProfileEditor $editor): RedirectResponse
    {
        $bagian = $request->string('bagian')->value();
        $editor->save($request, $request->user());

        // SPEC.md Bagian B5: return-to-intent begitu lengkapi-profil (langkah
        // WAJIB pasca-registrasi, RF-06, TIDAK di-skip) selesai, kalau
        // datang dari link event publik dan proyeknya masih valid, lempar ke
        // halaman apply proyek itu, bukan ke halaman profil biasa. Dipanggil
        // di update() (bukan cuma dari alur registrasi) SENGAJA, self-
        // correcting lewat session pull(), cuma "nyala" sekali tepat setelah
        // token itu di-set, lalu hilang, jadi aman dipanggil di sini juga
        // untuk edit profil biasa berikutnya (session key sudah kosong).
        $eventToken = $request->session()->pull('intended_event_token');
        $castingId = $request->session()->pull('intended_casting_id');
        if ($eventToken || $castingId) {
            $project = $castingId
                ? CastingProject::find($castingId)
                : CastingProject::where('share_token', $eventToken)->first();

            if ($project && $project->menerimaPendaftaran()) {
                return redirect()->route('extras.projects.show', $project)
                    ->with('status', 'Profil berhasil disimpan. Yuk lanjut apply ke proyek ini!');
            }

            return redirect(route('extras.profile.edit').'#bagian-'.$bagian)->with('status', 'Profil berhasil disimpan. Sayangnya proyek dari link yang kamu buka sudah tidak menerima pendaftaran.');
        }

        // CL.1.1: balik ke halaman Profil, di anchor bagian yang baru disimpan.
        return redirect(route('extras.profile.edit').'#bagian-'.$bagian)->with('status', 'Profil berhasil disimpan.');
    }

    public function generateShareLink(Request $request): JsonResponse
    {
        $profile = $request->user()->extrasProfile;
        $token = $profile->generateShareToken();

        return response()->json([
            'token' => $token,
            'url' => route('public.extras.profile', $token),
        ]);
    }

    /**
     * RF-04: form KTP+rekening, cuma muncul setelah Extras dinyatakan lolos
     * (halaman kontrak menautkan ke sini kalau NIK belum ada).
     * SENGAJA terpisah dari profile-edit biasa (data minimization UU PDP).
     */
    public function lengkapiKtp(Request $request, ProjectApplication $application)
    {
        $this->pastikanMilikSendiri($request, $application);

        return view('extras.lengkapi-ktp', compact('application'));
    }

    public function simpanKtp(Request $request, ProjectApplication $application): RedirectResponse
    {
        $this->pastikanMilikSendiri($request, $application);

        $data = $request->validate([
            'nik' => ['required', 'digits:16'],
            'rekening' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $application->extras->lengkapiKtp($data['nik'], $data['rekening'] ?? null);
        } catch (NikDuplikatException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with('error', 'NIK ini sudah terdaftar di akun lain, hubungi Admin kalau ini kesalahan.');
        }

        $application->extras->siapkanKontrakLolos();

        return redirect()->route('contracts.show', $application)->with('status', 'NIK & rekening berhasil disimpan.');
    }

    private function pastikanMilikSendiri(Request $request, ProjectApplication $application): void
    {
        abort_unless($application->extras_id === $request->user()->extrasProfile->id, 403);
        abort_unless($application->status_partisipasi === 'lolos', 403);
    }

    /**
     * RF-06: upload/ganti foto profil. Terpisah dari update() biasa karena
     * file harus divalidasi jenis & ukurannya, dan path hasil upload TIDAK
     * boleh datang dari request langsung (lihat catatan mass-assignment di
     * model ExtrasProfile).
     */
    public function uploadFoto(Request $request, ExtrasProfileEditor $editor): RedirectResponse
    {
        $editor->uploadFoto($request, $request->user());

        return redirect('/extras/profil/lengkapi')->with('status', 'Foto profil berhasil diperbarui.');
    }

    /**
     * RF-06: upload/ganti video perkenalan.
     */
    public function uploadVideo(Request $request, ExtrasProfileEditor $editor): RedirectResponse
    {
        $editor->uploadVideo($request, $request->user());

        return redirect('/extras/profil/lengkapi')->with('status', 'Video perkenalan berhasil diperbarui.');
    }

    /**
     * RF-06 (perluasan): upload/ganti foto tambahan di slot 1-4 (foto model/
     * visual sisi lain, di luar foto profil utama). Slot yang sama di-replace,
     * bukan menumpuk baris baru.
     */
    public function uploadFotoTambahan(Request $request, int $slot, ExtrasProfileEditor $editor): RedirectResponse
    {
        $editor->uploadFotoTambahan($request, $request->user(), $slot);

        return redirect('/extras/profil/lengkapi')->with('status', 'Foto berhasil diperbarui.');
    }

    public function uploadFotoJson(Request $request, ExtrasProfileEditor $editor): JsonResponse
    {
        $profile = $editor->uploadFoto($request, $request->user());

        return response()->json([
            'url' => route('extras.media.foto', $profile).'?t='.time(),
        ]);
    }

    public function uploadVideoJson(Request $request, ExtrasProfileEditor $editor): JsonResponse
    {
        $profile = $editor->uploadVideo($request, $request->user());

        return response()->json([
            'url' => route('extras.media.video', $profile).'?t='.time(),
        ]);
    }

    public function uploadFotoTambahanJson(Request $request, int $slot, ExtrasProfileEditor $editor): JsonResponse
    {
        $profile = $editor->uploadFotoTambahan($request, $request->user(), $slot);

        return response()->json([
            'url' => route('extras.media.foto-tambahan', [$profile, $slot]).'?t='.time(),
        ]);
    }

    /**
     * Hapus foto tambahan di slot tertentu, slot jadi kosong lagi.
     */
    public function hapusFotoTambahan(Request $request, int $slot, ExtrasProfileEditor $editor): RedirectResponse
    {
        $editor->hapusFotoTambahan($request->user(), $slot);

        return redirect('/extras/profil/lengkapi')->with('status', 'Foto berhasil dihapus.');
    }

    /**
     * Serve foto tambahan (slot 1-4) dari private disk. Otorisasi sama
     * seperti foto profil utama (pemilik/Admin/Client).
     */
    public function fotoTambahanStream(Request $request, ExtrasProfile $extrasProfile, int $slot): StreamedResponse
    {
        $this->pastikanBolehLihatMedia($request, $extrasProfile);

        $path = $extrasProfile->fotoTambahan()->get($slot);
        abort_unless($path, 404);

        return $this->fotoResponse($request, $this->resolveFotoPath($path, $request->boolean('thumb')));
    }

    /**
     * Serve foto profil dari private disk. Otorisasi manual (bukan cuma role
     * middleware) karena resource yang sama diakses beberapa pihak berbeda:
     * pemilik sendiri, Admin (semua), atau Client (RF-14 & CLAUDE.md
     * §5, foto/video boleh dilihat Client, beda dari sosmed/portofolio yang tidak).
     */
    public function fotoStream(Request $request, ExtrasProfile $extrasProfile): StreamedResponse
    {
        $this->pastikanBolehLihatMedia($request, $extrasProfile);

        abort_unless($extrasProfile->foto_profil_path, 404);

        return $this->fotoResponse($request, $this->resolveFotoPath($extrasProfile->foto_profil_path, $request->boolean('thumb')));
    }

    /**
     * DB (perf): private, max-age sama seperti sebelumnya (21600) + ETag/Last-Modified
     * (Symfony Response::isNotModified()) biar browser dapat 304 di kunjungan ulang.
     */
    private function fotoResponse(Request $request, string $path): StreamedResponse
    {
        $response = Storage::disk(MediaDisk::privateName())->response($path);
        $response->setEtag(md5($path.Storage::disk(MediaDisk::privateName())->lastModified($path)));
        $response->setLastModified(now()->createFromTimestamp(Storage::disk(MediaDisk::privateName())->lastModified($path)));
        $response->setPrivate();
        $response->setMaxAge(21600);
        $response->isNotModified($request);

        return $response;
    }

    /**
     * RF-06 (perluasan): ?thumb=1 minta varian 400px. Foto lama (sebelum fitur resize ada)
     * belum punya thumbnail di disk - generate sekali di sini (lazy), bukan migrasi massal,
     * biar nggak ada proses artisan terpisah yang harus dijalankan buat foto lama.
     */
    private function resolveFotoPath(string $path, bool $thumb): string
    {
        if (! $thumb) {
            return $path;
        }

        $thumbPath = ExtrasProfile::thumbPath($path);
        if (! Storage::disk(MediaDisk::privateName())->exists($thumbPath)) {
            Storage::disk(MediaDisk::privateName())->put($thumbPath, ExtrasProfile::buatThumbDariPath($path));
        }

        return $thumbPath;
    }

    /**
     * Serve video perkenalan dari private disk. Otorisasi sama seperti foto.
     */
    public function videoStream(Request $request, ExtrasProfile $extrasProfile): StreamedResponse
    {
        abort_unless($request->user()?->isAnyAdmin(), 403, 'Video perkenalan hanya bisa dilihat Admin.');

        abort_unless($extrasProfile->video_profil_path, 404);

        return Storage::disk(MediaDisk::privateName())->response($extrasProfile->video_profil_path);
    }

    private function pastikanBolehLihatMedia(Request $request, ExtrasProfile $extrasProfile): void
    {
        $user = $request->user();

        $bolehLihat = $user->id === $extrasProfile->user_id
            || $user->isAnyAdmin()
            || ($user->isClient() && $extrasProfile->applications()->terlihatClient()
                ->whereHas('castingProject', fn ($q) => $q->milikClient($user))->exists());

        abort_unless($bolehLihat, 403, 'Anda tidak memiliki akses ke media ini.');
    }
}

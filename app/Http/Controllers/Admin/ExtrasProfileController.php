<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Services\ExtrasProfileEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtrasProfileController extends Controller
{
    public function edit(User $user): View
    {
        $this->ensureExtras($user);

        $profile = $user->extrasProfile;
        if (! $profile) {
            $profile = new ExtrasProfile;
            $profile->setRelation('user', $user);
        }
        $profile->loadMissing(['categories', 'user']);

        $kurangDaftar = collect([
            'foto_profil_path' => ['label' => 'foto', 'anchor' => 'bagian-foto'],
            'usia' => ['label' => 'usia', 'anchor' => 'bagian-data_diri'],
            'gender' => ['label' => 'jenis kelamin', 'anchor' => 'bagian-data_diri'],
            'tinggi_badan' => ['label' => 'tinggi badan', 'anchor' => 'bagian-data_diri'],
        ])->filter(fn ($info, $field) => ! $profile->{$field})->values();

        return view('extras.profile-edit', [
            'profile' => $profile,
            'fotoTambahan' => $profile->exists
                ? [1 => $profile->fotoTambahan()->get(1), 2 => $profile->fotoTambahan()->get(2), 3 => $profile->fotoTambahan()->get(3), 4 => $profile->fotoTambahan()->get(4)]
                : [1 => null, 2 => null, 3 => null, 4 => null],
            'tagGroups' => ExtrasCategory::perGrup(),
            'kurangDaftar' => $kurangDaftar,
            'dataDiriBelumLengkap' => ! $user->username || ! $profile->usia || ! $profile->gender || ! $profile->tinggi_badan,
            'adminEditing' => true,
        ]);
    }

    public function update(Request $request, ExtrasProfileEditor $editor, User $user): RedirectResponse
    {
        $this->ensureExtras($user);
        $editor->save($request, $user, true);
        $this->logEdit($request, $user);

        return redirect(route('admin.extras.profil.edit', $user).'#bagian-'.$request->string('bagian')->value())
            ->with('status', 'Profil extras berhasil diperbarui.');
    }

    public function uploadFoto(Request $request, ExtrasProfileEditor $editor, User $user): RedirectResponse
    {
        $this->ensureExtras($user);
        $editor->uploadFoto($request, $user);
        $this->logEdit($request, $user);

        return redirect()->route('admin.extras.profil.edit', $user)->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function uploadFotoJson(Request $request, ExtrasProfileEditor $editor, User $user): JsonResponse
    {
        $this->ensureExtras($user);
        $profile = $editor->uploadFoto($request, $user);
        $this->logEdit($request, $user);

        return response()->json(['url' => route('extras.media.foto', $profile).'?t='.time()]);
    }

    public function uploadVideoJson(Request $request, ExtrasProfileEditor $editor, User $user): JsonResponse
    {
        $this->ensureExtras($user);
        $profile = $editor->uploadVideo($request, $user);
        $this->logEdit($request, $user);

        return response()->json(['url' => route('extras.media.video', $profile).'?t='.time()]);
    }

    public function uploadFotoTambahan(Request $request, ExtrasProfileEditor $editor, User $user, int $slot): RedirectResponse
    {
        $this->ensureExtras($user);
        $editor->uploadFotoTambahan($request, $user, $slot);
        $this->logEdit($request, $user);

        return redirect()->route('admin.extras.profil.edit', $user)->with('status', 'Foto berhasil diperbarui.');
    }

    public function uploadFotoTambahanJson(Request $request, ExtrasProfileEditor $editor, User $user, int $slot): JsonResponse
    {
        $this->ensureExtras($user);
        $profile = $editor->uploadFotoTambahan($request, $user, $slot);
        $this->logEdit($request, $user);

        return response()->json(['url' => route('extras.media.foto-tambahan', [$profile, $slot]).'?t='.time()]);
    }

    public function hapusFotoTambahan(Request $request, ExtrasProfileEditor $editor, User $user, int $slot): RedirectResponse
    {
        $this->ensureExtras($user);
        $editor->hapusFotoTambahan($user, $slot);
        $this->logEdit($request, $user);

        return redirect()->route('admin.extras.profil.edit', $user)->with('status', 'Foto berhasil dihapus.');
    }

    private function ensureExtras(User $user): void
    {
        abort_unless($user->role === 'extras', 403);
    }

    private function logEdit(Request $request, User $target): void
    {
        $extrasIdentifier = $target->username ? '@'.$target->username : 'ID '.$target->id;

        ActivityLog::record(
            'UPDATE_EXTRAS_PROFILE',
            "Admin {$request->user()->name} mengisi profil extras {$extrasIdentifier}",
            $target,
        );
    }
}

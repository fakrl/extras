<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CastingProject;
use App\Models\ProjectAttachment;
use App\Models\User;
use App\Support\MediaDisk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectAttachmentController extends Controller
{
    public static function bolehAkses(User $user, CastingProject $project): bool
    {
        return $user->isSuperAdmin() || ($user->isAdmin() && $project->dikelolaOleh($user))
            || $project->milikClient($user);
    }

    public function store(Request $request, CastingProject $castingProject): RedirectResponse
    {
        $user = $request->user();
        abort_unless(self::bolehAkses($user, $castingProject), 403);
        if (! $castingProject->milikClient($user)) {
            abort_unless($user->modeSa() !== 'korlap', 403, 'Hanya Admin yang bisa mengunggah lampiran.');
            $this->authorize('kelola', $castingProject);
        }

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ProjectAttachment::RULE_FILE,
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        ProjectAttachment::unggah($castingProject, $data['files'], $request->user(), $data['keterangan'] ?? null);

        return back()->with('status', count($data['files']).' lampiran diunggah.');
    }

    public function download(Request $request, ProjectAttachment $projectAttachment): StreamedResponse
    {
        abort_unless(self::bolehAkses($request->user(), $projectAttachment->castingProject), 403);

        return Storage::disk(MediaDisk::privateName())->download($projectAttachment->path, $projectAttachment->nama_asli);
    }

    public function destroy(Request $request, ProjectAttachment $projectAttachment): RedirectResponse
    {
        $user = $request->user();
        $project = $projectAttachment->castingProject;
        // B3 (temuan reviewer): pengunggah sendiri selalu boleh hapus uploadnya, termasuk kalau
        // sudah tidak mengelola proyek lagi. Selain pengunggah, cuma Super Admin - BUKAN sekadar
        // dikelolaOleh, karena itu bikin Admin PIC bisa hapus lampiran yang diunggah Client/orang lain.
        $pengunggah = (int) $projectAttachment->uploaded_by === $user->id;
        $bolehHapus = $pengunggah || $user->isSuperAdmin();
        abort_unless(($pengunggah || self::bolehAkses($user, $project)) && $bolehHapus, 403, 'Hanya pengunggah atau Super Admin yang bisa menghapus lampiran ini.');

        Storage::disk(MediaDisk::privateName())->delete($projectAttachment->path);
        $projectAttachment->delete();

        ActivityLog::record(
            'PROJECT_ATTACHMENT_DELETED',
            "Lampiran '{$projectAttachment->nama_asli}' dihapus dari proyek '{$project->nama_produksi}'",
            $project
        );

        return back()->with('status', 'Lampiran dihapus.');
    }
}

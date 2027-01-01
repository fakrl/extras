<?php

namespace App\Http\Controllers;

use App\Models\CastingProject;
use Illuminate\Http\Request;

/**
 * Daftar dan detail casting publik. Tamu boleh melihat tanpa login.
 * Nama client hanya tampil bila proyek mengizinkan, budget client dan
 * catatan internal tidak pernah dikirim ke view publik.
 */
class PublicCastingController extends Controller
{
    public function index(Request $request)
    {
        $projects = CastingProject::where('status', 'dibuka')
            ->where('client_request_status', 'disetujui')
            ->when($request->boolean('urgent'), fn ($q) => $q->where('is_urgent', true))
            ->with(['client:id,name,nama_perusahaan', 'classes:id,casting_project_id,nama_kelas,kuota_kelas', 'shootingDates:id,casting_project_id,tanggal'])
            ->orderBy('deadline')
            ->get()
            ->filter(fn ($p) => $p->menerimaPendaftaran())
            ->values();

        return view('public.casting-index', [
            'projects' => $projects,
            'urgentSaja' => $request->boolean('urgent'),
        ]);
    }

    public function show(Request $request, string $token)
    {
        $project = CastingProject::where('share_token', $token)->first();
        if (! $project && preg_match('/^(\d+)(?:-|$)/', $token, $m)) {
            $project = CastingProject::find((int) $m[1]);
        }
        $valid = $project && $project->menerimaPendaftaran();

        if (! $valid) {
            return view('public.casting-show', ['valid' => false]);
        }

        $user = $request->user();
        if ($user && ! $user->isExtras()) {
            return redirect($user->dashboardUrl());
        }

        $project->load([
            'client:id,name,nama_perusahaan',
            'classes' => fn ($q) => $q->select('id', 'casting_project_id', 'nama_kelas', 'kriteria', 'kuota_kelas')
                ->withTerisi()->with('categories:id,nama'),
            'shootingDates:id,casting_project_id,tanggal',
        ]);

        return view('public.casting-show', [
            'valid' => true,
            'project' => $project,
            'sudahLoginExtras' => (bool) $user,
        ]);
    }
}

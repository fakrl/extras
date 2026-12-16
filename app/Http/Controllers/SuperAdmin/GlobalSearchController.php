<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CastingProject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function search(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(
            ['q' => 'nullable|string|min:2|max:100'],
            [
                'q.string' => 'Kata pencarian harus berupa teks.',
                'q.min' => 'Masukkan minimal 2 karakter untuk mencari.',
                'q.max' => 'Kata pencarian maksimal 100 karakter.',
            ],
            ['q' => 'kata pencarian'],
        );
        $q = trim((string) ($data['q'] ?? ''));

        $proyek = $q === '' ? collect() : CastingProject::where('nama_produksi', 'like', "%$q%")
            ->limit(5)->get(['id', 'nama_produksi', 'status']);

        $akun = $q === '' ? collect() : User::bukanDevSuperAdmin()
            ->where(fn ($users) => $users->where('name', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%"))
            ->limit(5)->get(['id', 'name', 'email', 'role']);

        $results = [
            'proyek' => $proyek->map(fn ($p) => [
                'label' => $p->nama_produksi,
                'sub' => $p->status,
                'url' => route('admin.projects.index'),
            ]),
            'akun' => $akun->map(fn ($u) => [
                'label' => $u->name,
                'sub' => $u->email.' · '.$u->role,
                'url' => route('super-admin.admins.show', $u),
            ]),
        ];

        if (! $request->expectsJson() && ! $request->ajax()) {
            return redirect()->route('super-admin.dashboard');
        }

        return response()->json($results);
    }
}

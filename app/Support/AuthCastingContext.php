<?php

namespace App\Support;

use App\Models\CastingProject;
use Illuminate\Http\Request;

/**
 * Konteks casting untuk halaman auth. Hanya proyek publik yang masih
 * menerima pendaftaran yang boleh ditampilkan, dan hanya data aman
 * yang diteruskan ke view.
 */
class AuthCastingContext
{
    /** @return array{id:int,nama:string,deadline:?string}|null */
    public static function dariRequest(Request $request): ?array
    {
        $castingId = $request->query('casting', $request->session()->get('intended_casting_id'));

        if (! is_numeric($castingId) || (int) $castingId < 1) {
            $request->session()->forget('intended_casting_id');

            return null;
        }

        $project = CastingProject::query()
            ->select(['id', 'nama_produksi', 'status', 'client_request_status', 'deadline', 'kuota'])
            ->find((int) $castingId);

        if (! $project || ! $project->menerimaPendaftaran()) {
            $request->session()->forget('intended_casting_id');

            return null;
        }

        $request->session()->put('intended_casting_id', $project->id);

        return [
            'id' => $project->id,
            'nama' => $project->nama_produksi,
            'deadline' => $project->deadline?->translatedFormat('d F Y'),
        ];
    }
}

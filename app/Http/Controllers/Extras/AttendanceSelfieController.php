<?php

namespace App\Http\Controllers\Extras;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ProjectApplication;
use App\Support\MediaDisk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceSelfieController extends Controller
{
    public function store(Request $request, ProjectApplication $application): RedirectResponse|JsonResponse
    {
        abort_unless(
            $application->extras_id === $request->user()->extrasProfile?->id,
            403
        );

        if (! in_array($application->status_partisipasi, ProjectApplication::STATUS_LOLOS_KE_ATAS, true)) {
            return $this->respond($request, 'Absen selfie hanya untuk proyek yang sudah kamu lolos.', false);
        }

        $validated = $request->validate([
            'foto' => ['required', 'image', 'max:'.config('app.staging.photo_max_kb')],
            'event_shooting_date_id' => ['nullable', 'integer', Rule::exists('event_shooting_dates', 'id')->where('casting_project_id', $application->casting_project_id)],
            'submission_uuid' => ['nullable', 'uuid'],
        ]);

        $shootingDateId = $validated['event_shooting_date_id'] ?? $application->castingProject
            ->shootingDates()->whereDate('tanggal', today())->value('id');

        if (! $shootingDateId) {
            return $this->respond($request, 'Hari ini bukan jadwal shooting proyek ini, absen selfie belum bisa dikirim.', false);
        }

        $shootingDate = $application->castingProject->shootingDates()->find($shootingDateId);
        if (! $shootingDate || $shootingDate->tanggal->isAfter(today())) {
            return $this->respond($request, 'Absen selfie hanya bisa dikirim untuk jadwal yang sudah berlangsung.', false);
        }

        if (! empty($validated['submission_uuid'])) {
            $duplicate = Attendance::where('submission_uuid', $validated['submission_uuid'])->first();
            if ($duplicate) {
                abort_unless($duplicate->project_application_id === $application->id, 409);

                return $this->respond($request, null, true, 'already_recorded');
            }
        }

        $existing = Attendance::where('project_application_id', $application->id)
            ->where('event_shooting_date_id', $shootingDateId)
            ->first();

        if ($existing && $existing->status_validasi !== 'menunggu') {
            return $request->expectsJson()
                ? $this->respond($request, null, true, 'already_recorded')
                : back()->with('error', 'Absensi hari ini sudah divalidasi Korlap.');
        }

        $path = $request->file('foto')->store('absensi/'.$application->id, MediaDisk::privateName());

        $attendance = Attendance::updateOrCreate(
            [
                'project_application_id' => $application->id,
                'event_shooting_date_id' => $shootingDateId,
            ],
            [
                'status' => 'hadir',
                'dicatat_oleh' => $request->user()->id,
                'foto_path' => $path,
                'submission_uuid' => $validated['submission_uuid'] ?? null,
                'status_validasi' => 'menunggu',
                'catatan' => 'Selfie Absensi Extras (Hybrid On-Site)',
            ]
        );

        ActivityLog::record(
            'SUBMIT_SELFIE_ATTENDANCE',
            "Extras {$request->user()->name} mengirimkan selfie absensi di lokasi shooting untuk proyek {$application->castingProject->nama_produksi}",
            $attendance
        );

        return $request->expectsJson()
            ? $this->respond($request, null, true, 'queued')
            : back()->with('status', 'Selfie absensi berhasil dikirim, menunggu validasi Korlap di lokasi.');
    }

    private function respond(Request $request, ?string $message, bool $ok, ?string $status = null): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'ok' => $ok,
                'status' => $status,
                'message' => $message,
            ], static fn ($value) => $value !== null));
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }
}

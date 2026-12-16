<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\CastingProject;
use App\Models\ClientReview;
use App\Models\Contract;
use App\Models\EventShootingDate;
use App\Models\ExtrasProfile;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProjectApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/** Opt-in, repeatable scenario data. Run with db:seed --class=SeribuAkunSkenarioSeeder. */
class SeribuAkunSkenarioSeeder extends Seeder
{
    private array $accounts = [];

    private array $counts = [];

    public function run(): void
    {
        if (! in_array(config('app.env'), ['local', 'staging'], true)) {
            throw new \RuntimeException('SeribuAkunSkenarioSeeder hanya boleh dijalankan di local atau staging.');
        }

        $this->makeAccounts();
        $this->makeProfiles();
        $this->makeProjectsAndWorkflows();

        $this->counts = [
            'users_total' => User::where('email', 'like', 'dummy.scale.%@example.test')->count(),
            'users_extras' => User::where('email', 'like', 'dummy.scale.extras.%@example.test')->count(),
            'users_client' => User::where('email', 'like', 'dummy.scale.client.%@example.test')->count(),
            'users_admin' => User::where('email', 'like', 'dummy.scale.admin.%@example.test')->count(),
            'users_korlap' => User::where('email', 'like', 'dummy.scale.korlap.%@example.test')->count(),
            'users_super_admin' => User::where('email', 'like', 'dummy.scale.super.%@example.test')->count(),
            'profiles_complete' => ExtrasProfile::whereIn('user_id', $this->extrasIds())->whereNotNull('foto_profil_path')->whereNotNull('usia')->whereNotNull('gender')->whereNotNull('tinggi_badan')->count(),
            'profiles_incomplete' => ExtrasProfile::whereIn('user_id', $this->extrasIds())->where(fn ($q) => $q->whereNull('foto_profil_path')->orWhereNull('usia')->orWhereNull('gender')->orWhereNull('tinggi_badan'))->count(),
            'accounts_self_registered' => User::whereIn('id', $this->extrasIds())->where('asal_akun', 'mandiri')->count(),
            'accounts_admin_created' => User::whereIn('id', $this->extrasIds())->where('asal_akun', 'admin')->count(),
            'accounts_dormant_over_30_days' => User::whereIn('id', $this->extrasIds())->whereNull('last_login_at')->where('created_at', '<=', now()->subDays(31))->count(),
            'accounts_inactive' => User::whereIn('id', $this->extrasIds())->where('status', 'nonaktif')->count(),
            'profiles_with_grade' => ExtrasProfile::whereIn('user_id', $this->extrasIds())->whereNotNull('grade_saat_ini')->count(),
            'projects' => CastingProject::where('nama_produksi', 'like', 'Demo Skala 1000 %')->count(),
            'applications' => ProjectApplication::whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'applications_rejected' => ProjectApplication::where('status_partisipasi', 'ditolak')->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'attendance_present' => Attendance::where('status', 'hadir')->where('status_validasi', 'tervalidasi')->whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'attendance_absent' => Attendance::where('status', 'tidak_hadir')->where('status_validasi', 'tervalidasi')->whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'attendance_pending_validation' => Attendance::where('status_validasi', 'menunggu')->whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'honor_paid' => Payment::whereIn('status', ['ditransfer', 'dikonfirmasi_diterima'])->whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'honor_unpaid' => Payment::where('status', 'belum_dibayar')->whereHas('projectApplication.castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'invoices_unsigned' => Invoice::whereNull('ttd_admin_signature_path')->whereNull('ttd_client_signature_path')->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'invoices_admin_signed' => Invoice::whereNotNull('ttd_admin_signature_path')->whereNull('ttd_client_signature_path')->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'invoices_client_signed_only' => Invoice::whereNull('ttd_admin_signature_path')->whereNotNull('ttd_client_signature_path')->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
            'invoices_fully_signed' => Invoice::whereNotNull('ttd_admin_signature_path')->whereNotNull('ttd_client_signature_path')->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count(),
        ];

        foreach (CastingProject::LABELS as $status => $label) {
            $this->counts['projects_status_'.$status] = CastingProject::where('nama_produksi', 'like', 'Demo Skala 1000 %')->where('status', $status)->count();
        }
        foreach (['draft', 'menunggu_acc', 'disetujui', 'ditolak', 'perlu_revisi'] as $status) {
            $this->counts['projects_request_'.$status] = CastingProject::where('nama_produksi', 'like', 'Demo Skala 1000 %')->where('client_request_status', $status)->count();
        }
        foreach (ProjectApplication::LABELS as $status => $label) {
            $this->counts['applications_'.$status] = ProjectApplication::where('status_partisipasi', $status)->whereHas('castingProject', fn ($q) => $q->where('nama_produksi', 'like', 'Demo Skala 1000 %'))->count();
        }

        foreach ($this->counts as $scenario => $count) {
            $this->command?->info("{$scenario}: {$count}");
        }
    }

    /** @return array<string, int> */
    public function scenarioCounts(): array
    {
        return $this->counts;
    }

    private function makeAccounts(): void
    {
        $password = Hash::make('demo-password');

        foreach ([
            User::ROLE_ADMIN => 20,
            User::ROLE_KORLAP => 15,
            User::ROLE_CLIENT => 20,
            User::ROLE_SUPER_ADMIN => 5,
            User::ROLE_EXTRAS => 940,
        ] as $role => $total) {
            $prefix = match ($role) {
                User::ROLE_ADMIN => 'admin',
                User::ROLE_KORLAP => 'korlap',
                User::ROLE_CLIENT => 'client',
                User::ROLE_SUPER_ADMIN => 'super',
                default => 'extras',
            };

            for ($i = 1; $i <= $total; $i++) {
                $code = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                $email = "dummy.scale.{$prefix}.{$code}@example.test";
                $isDormant = $role === User::ROLE_EXTRAS && $i >= 701 && $i <= 859 && $i % 2 === 1;
                $createdAt = $isDormant
                    ? now()->subDays(45 + ($i % 20))
                    : ($role === User::ROLE_EXTRAS && $i > 700
                        ? now()->subDays($i % 30)
                        : now()->subDays($i % 90));
                $user = User::firstOrNew(['email' => $email]);
                $user->forceFill([
                    'name' => ucfirst($prefix).' Demo '.$code,
                    'username' => "demo_{$prefix}_{$code}",
                    'password' => $password,
                    'role' => $role,
                    'status' => $role === User::ROLE_EXTRAS && $i <= 40 ? 'nonaktif' : 'aktif',
                    'email_verified_at' => $createdAt,
                    'privasi_disetujui_at' => $role === User::ROLE_EXTRAS ? $createdAt : null,
                    'created_at' => $createdAt,
                    'updated_at' => now(),
                ])->save();

                $user->forceFill([
                    'asal_akun' => $role === User::ROLE_EXTRAS && $i % 2 === 0 ? 'admin' : 'mandiri',
                    'dibuat_oleh' => $role === User::ROLE_EXTRAS && $i % 2 === 0 ? $this->staffId(User::ROLE_ADMIN, 1) : null,
                    'last_login_at' => $isDormant ? null : now()->subDays($i % 20),
                ])->save();

                $this->accounts[$prefix][$i] = $user;
            }
        }
    }

    private function staffId(string $role, int $index): ?int
    {
        $prefix = match ($role) {
            User::ROLE_ADMIN => 'admin',
            User::ROLE_KORLAP => 'korlap',
            default => 'super',
        };

        return $this->accounts[$prefix][$index]?->id ?? null;
    }

    private function makeProfiles(): void
    {
        Storage::disk('local')->put('demo-scale/avatar.svg', $this->avatarSvg());

        foreach ($this->accounts['extras'] as $i => $user) {
            $complete = $i <= 700;
            $profile = ExtrasProfile::firstOrNew(['user_id' => $user->id]);
            $profile->forceFill($complete ? [
                'nik' => sprintf('9999999999%06d', $i),
                'nama_asli' => $user->name,
                'usia' => 18 + ($i % 40),
                'gender' => $i % 2 ? 'Pria' : 'Wanita',
                'tinggi_badan' => 150 + ($i % 41),
                'berat_badan' => 48 + ($i % 35),
                'ukuran_baju' => ['S', 'M', 'L', 'XL'][$i % 4],
                'bahasa' => 'Indonesia',
                'rate_card' => 150000 + ($i % 5 * 25000),
                'foto_profil_path' => 'demo-scale/avatar.svg',
                'grade_saat_ini' => $i <= 180 ? ['A', 'B', 'C'][$i % 3] : null,
                'grade_diberikan_at' => $i <= 180 ? now()->subDays($i % 30) : null,
            ] : [
                'nama_asli' => $user->name,
                'usia' => null,
                'gender' => null,
                'tinggi_badan' => null,
                'foto_profil_path' => null,
                'grade_saat_ini' => null,
                'grade_diberikan_at' => null,
            ])->save();
        }
    }

    private function makeProjectsAndWorkflows(): void
    {
        $statuses = ['dibuka', 'ditutup'];
        $projects = [];
        for ($i = 1; $i <= 40; $i++) {
            $code = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $client = $this->accounts['client'][($i - 1) % 20 + 1];
            $admin = $this->accounts['admin'][($i - 1) % 20 + 1];
            $project = CastingProject::updateOrCreate(['nama_produksi' => "Demo Skala 1000 {$code}"], [
                'admin_id' => $admin->id,
                'client_id' => $client->id,
                'deadline' => today()->addDays($i),
                'kuota' => 20,
                'status' => $statuses[($i - 1) % count($statuses)],
                'client_request_status' => ['draft', 'menunggu_acc', 'disetujui', 'ditolak', 'perlu_revisi'][($i - 1) % 5],
                'nama_produksi' => "Demo Skala 1000 {$code}",
            ]);
            $projects[$i] = $project;

            Invoice::updateOrCreate(['casting_project_id' => $project->id], [
                'ttd_admin_signature_path' => match ($i % 4) {
                    1, 3 => 'demo-scale/signatures/admin.svg',
                    default => null,
                },
                'ttd_client_signature_path' => match ($i % 4) {
                    2, 3 => 'demo-scale/signatures/client.svg',
                    default => null,
                },
                'nominal' => 1000000 + ($i * 10000),
                'status_bayar' => $i % 2 ? 'belum' : 'lunas',
                'dibayar_at' => $i % 2 ? null : now()->subDays($i),
            ]);
        }

        Storage::disk('local')->put('demo-scale/signatures/admin.svg', $this->signatureSvg('Admin Demo'));
        Storage::disk('local')->put('demo-scale/signatures/client.svg', $this->signatureSvg('Client Demo'));

        $shootingDates = [];
        foreach ($projects as $i => $project) {
            $shootingDates[$i] = EventShootingDate::updateOrCreate([
                'casting_project_id' => $project->id,
                'tanggal' => today()->addDays($i),
            ], ['lokasi' => 'Lokasi Demo '.$i, 'jam_mulai' => '08:00', 'jam_selesai' => '17:00']);
        }

        $applicationStatuses = array_keys(ProjectApplication::LABELS);
        $applications = [];
        foreach ($applicationStatuses as $i => $status) {
            $project = $projects[$i + 1];
            $profile = $this->accounts['extras'][$i + 1]->extrasProfile;
            $application = ProjectApplication::updateOrCreate([
                'casting_project_id' => $project->id,
                'extras_id' => $profile->id,
            ], [
                'status_partisipasi' => $status,
                'grade' => $i < 3 ? ['A', 'B', 'C'][$i] : null,
                'fee_final' => in_array($status, ['deal', 'diajukan_ke_client', 'lolos', 'kontrak_ditandatangani', 'selesai_produksi'], true) ? 200000 + ($i * 10000) : null,
            ]);
            $applications[] = $application;

            if ($status === 'ditolak') {
                $application->update(['alasan_tolak' => 'Skenario data demo.']);
                ClientReview::updateOrCreate([
                    'project_application_id' => $application->id,
                    'client_id' => $project->client_id,
                ], ['keputusan' => 'reject', 'grade_client' => null]);
            } elseif (in_array($status, ['lolos', 'kontrak_ditandatangani', 'selesai_produksi'], true)) {
                ClientReview::updateOrCreate([
                    'project_application_id' => $application->id,
                    'client_id' => $project->client_id,
                ], ['keputusan' => 'approve', 'grade_client' => ['A', 'B', 'C'][$i % 3]]);
            }
        }

        foreach (array_slice($applications, 0, 4) as $i => $application) {
            Contract::updateOrCreate(['project_application_id' => $application->id], [
                'pdf_path' => 'demo-scale/contracts/contract.svg',
                'ttd_admin_signature_path' => $i >= 1 ? 'demo-scale/signatures/admin.svg' : null,
                'ttd_extras_signature_path' => $i >= 2 ? 'demo-scale/signatures/extras.svg' : null,
                'signed_at' => $i >= 2 ? now()->subDays($i) : null,
            ]);
        }
        Storage::disk('local')->put('demo-scale/contracts/contract.svg', $this->signatureSvg('Kontrak Demo'));
        Storage::disk('local')->put('demo-scale/signatures/extras.svg', $this->signatureSvg('Extras Demo'));

        foreach ([
            ['belum_dibayar', null], ['ditransfer', now()->subDays(2)],
            ['dikonfirmasi_diterima', now()->subDays(3)],
        ] as $i => [$status, $transferAt]) {
            $application = $applications[$i + 6];
            Payment::updateOrCreate(['project_application_id' => $application->id], [
                'status' => $status,
                'bukti_transfer_path' => $transferAt ? 'demo-scale/payments/transfer.svg' : null,
                'ditransfer_at' => $transferAt,
                'dikonfirmasi_at' => $status === 'dikonfirmasi_diterima' ? now()->subDay() : null,
            ]);
        }
        Storage::disk('local')->put('demo-scale/payments/transfer.svg', $this->signatureSvg('Transfer Demo'));

        foreach ([
            ['hadir', 'tervalidasi'], ['tidak_hadir', 'tervalidasi'], ['hadir', 'menunggu'],
        ] as $i => [$status, $validation]) {
            $application = $applications[$i + 5];
            $date = $shootingDates[$i + 6];
            Attendance::updateOrCreate([
                'project_application_id' => $application->id,
                'event_shooting_date_id' => $date->id,
            ], [
                'status' => $status,
                'dicatat_oleh' => $this->accounts['korlap'][$i + 1]->id,
                'status_validasi' => $validation,
                'divalidasi_oleh' => $validation === 'tervalidasi' ? $this->accounts['korlap'][$i + 1]->id : null,
                'divalidasi_at' => $validation === 'tervalidasi' ? now()->subDay() : null,
                'catatan' => 'Kehadiran skenario demo.',
            ]);
        }
    }

    private function extrasIds(): array
    {
        return array_map(fn (User $user) => $user->id, $this->accounts['extras']);
    }

    private function avatarSvg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160"><rect width="160" height="160" rx="80" fill="#dbeafe"/><circle cx="80" cy="60" r="30" fill="#64748b"/><path d="M24 152c4-37 25-56 56-56s52 19 56 56" fill="#64748b"/></svg>';
    }

    private function signatureSvg(string $label): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="100" viewBox="0 0 320 100"><rect width="320" height="100" fill="#fff"/><path d="M24 66c24-45 25 23 48-10s25 17 45-8 16 25 36 1 22 25 40 0 20 14 46-8" fill="none" stroke="#334155" stroke-width="3" stroke-linecap="round"/><text x="16" y="92" font-family="sans-serif" font-size="10" fill="#64748b">'.$label.'</text></svg>';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'user_id', 'role', 'action', 'subject_type', 'subject_id',
    'description', 'properties', 'ip_address', 'user_agent', 'created_at',
])]
class ActivityLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public const ACTION_LABELS = [
        'DEV_CONTEXT_SELECTED' => 'Memilih konteks user',
        'DEV_CONTEXT_CLEARED' => 'Mengosongkan konteks user',
        'APPLY_PROJECT' => 'Daftar lowongan',
        'INVITE_EXTRAS' => 'Undang Extras ke proyek',
        'INVITE_ACCEPT' => 'Terima undangan proyek',
        'INVITE_DECLINE' => 'Tolak undangan proyek',
        'INVITE_CANCEL' => 'Batalkan undangan proyek',
        'APPROVE_PROJECT_REQUEST' => 'ACC pengajuan proyek',
        'REJECT_PROJECT_REQUEST' => 'Tolak pengajuan proyek',
        'SUBMIT_PROJECT_REQUEST' => 'Ajukan proyek',
        'CONFIRM_PAYMENT' => 'Konfirmasi pembayaran',
        'DISPUTE_PAYMENT' => 'Sengketakan pembayaran',
        'RESOLVE_DISPUTE' => 'Selesaikan sengketa pembayaran',
        'UPLOAD_PAYOUT_TRANSFER' => 'Unggah bukti transfer',
        'STAFF_PAYROLL_PAID' => 'Bayar honor staf',
        'UPDATE_HONOR' => 'Ubah honor staf',
        'VALIDATE_ATTENDANCE' => 'Validasi absensi',
        'REJECT_ATTENDANCE' => 'Tolak absensi',
        'SUBMIT_SELFIE_ATTENDANCE' => 'Absen selfie',
        'SIGN_CONTRACT' => 'TTD kontrak',
        'SIGN_INVOICE' => 'TTD invoice',
        'UPLOAD_CUSTOM_INVOICE_DOC' => 'Unggah dokumen invoice',
        'REVIEW_CANDIDATE_REJECT' => 'Tolak kandidat',
        'SET_EXTRAS_GRADE' => 'Atur grade Extras',
        'UPDATE_EXTRAS_KATEGORI' => 'Ubah kategori Extras',
        'UPDATE_EXTRAS_PROFILE' => 'Isi profil Extras',
        'REVIEW_USER_ORIGIN' => 'Tinjau asal akun',
        'TOGGLE_EXTRAS_BERANDA' => 'Atur Extras di beranda',
        'TOGGLE_EXTRAS_FAVORIT' => 'Atur Extras Favorit',
        'UPDATE_PORTOFOLIO' => 'Atur portofolio beranda',
        'UPDATE_LINEUP_BREAKDOWN' => 'Ubah lineup',
        'CREATE_USER' => 'Buat akun',
        'DELETE_USER' => 'Arsipkan akun',
        'RESTORE_USER' => 'Pulihkan akun',
        'UPDATE_USER' => 'Ubah akun',
        'TOGGLE_USER_STATUS' => 'Aktif/nonaktifkan akun',
        'RESET_USER_PASSWORD' => 'Reset password',
        'PRUNE_ABANDONED_USERS' => 'Bersihkan akun mangkrak',
        'AUTO_PRUNE_ABANDONED_USERS' => 'Hapus otomatis akun mangkrak',
        'SA_MODE_MULAI' => 'Mulai mode Monitoring',
        'SA_MODE_KELUAR' => 'Keluar mode Monitoring',
        'DEV_SUPER_ADMIN_WRITE' => 'Aksi tulis dev super admin',
        'DEV_SUPER_ADMIN_SENSITIVE_READ' => 'Membuka data sensitif sebagai dev super admin',
        'REMIND_ADMIN' => 'Ingatkan Admin',
        'REMIND_KORLAP' => 'Ingatkan Korlap',
        'REMIND_STAF' => 'Ingatkan staf',
        'CALLSHEET_EXPORT' => 'Ekspor callsheet',
        'CREATE_PROJECT' => 'Buat proyek',
        'UPDATE_PROJECT_PIC' => 'Ubah PIC/pengelola proyek',
        'ASSIGN_PIC_PROJECT' => 'Tugaskan PIC proyek',
        'REQUEST_REVISION_PROJECT' => 'Minta revisi pengajuan proyek',
        'REVIEW_CANDIDATE_LOCK' => 'Loloskan kandidat',
        'PROJECT_ATTACHMENT_UPLOADED' => 'Unggah lampiran proyek',
        'PROJECT_ATTACHMENT_DELETED' => 'Hapus lampiran proyek',
        'PROJECT_EXPENSE_ADDED' => 'Tambah pengeluaran proyek',
        'PROJECT_EXPENSE_DELETED' => 'Hapus pengeluaran proyek',
        'INVOICE_NOMINAL_SET' => 'Atur nominal invoice',
        'INVOICE_PAID' => 'Tandai invoice lunas',
        'TAG_DIBUAT' => 'Buat tag',
        'TAG_UBAH_GRUP' => 'Ubah grup tag',
        'TAG_GABUNG' => 'Gabungkan tag',
        'TAG_HAPUS' => 'Hapus tag',
        'HUBUNGKAN_GOOGLE' => 'Hubungkan akun Google',
        'PUTUS_GOOGLE' => 'Putuskan akun Google',
    ];

    public static function actionLabel(string $code): string
    {
        return self::ACTION_LABELS[$code] ?? ucfirst(strtolower(str_replace(['_', '.'], ' ', $code)));
    }

    /** CV.3: tautan ke sumber log untuk tiap jenis subjek yang dicatat. Subjek terhapus → null (teks biasa). */
    public function subjectUrl(): ?string
    {
        $s = $this->subject;

        return match (true) {
            $s instanceof User => route('super-admin.admins.show', $s),
            $s instanceof ExtrasProfile => route('super-admin.admins.show', $s->user_id),
            $s instanceof CastingProject => in_array($this->action, ['SIGN_INVOICE', 'UPLOAD_CUSTOM_INVOICE_DOC'], true)
                ? route('invoices.show', $s)
                : route('admin.projects.show', $s),
            $s instanceof ProjectApplication => $this->urlProjectApplication($s),
            $s instanceof Attendance => route('admin.attendance.index', ['project' => $s->projectApplication?->casting_project_id, 'tanggal' => $s->event_shooting_date_id]).'#app-'.$s->project_application_id,
            $s instanceof Contract => route('contracts.show', $s->project_application_id),
            $s instanceof Invoice => route('invoices.show', $s->casting_project_id),
            $s instanceof FeeNegotiation => route('admin.negotiations.show', $s->project_application_id),
            default => null,
        };
    }

    /** Lineup ber-anchor, kecuali log aksi pembayaran → halaman pembayaran. */
    private function urlProjectApplication(ProjectApplication $s): string
    {
        return in_array($this->action, ['UPLOAD_PAYOUT_TRANSFER', 'CONFIRM_PAYMENT', 'DISPUTE_PAYMENT', 'RESOLVE_DISPUTE'], true)
            ? route('payments.show', $s)
            : route('admin.projects.applicants', $s->casting_project_id).'#app-'.$s->id;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function ringkasanPerangkat(): string
    {
        $ua = $this->user_agent;
        if (! $ua) {
            return $this->ip_address ? "IP {$this->ip_address}" : 'Internal';
        }

        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Perangkat',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg') => 'Edge',
            str_contains($ua, 'Chrome') && ! str_contains($ua, 'Edg') => 'Chrome',
            str_contains($ua, 'Safari') && ! str_contains($ua, 'Chrome') => 'Safari',
            str_contains($ua, 'Firefox') => 'Firefox',
            default => 'Browser',
        };

        return "{$os} · {$browser}".($this->ip_address ? " ({$this->ip_address})" : '');
    }

    public function ikonPerangkat(): string
    {
        $ua = $this->user_agent;
        if (! $ua) {
            return 'ti-device-laptop';
        }

        return match (true) {
            str_contains($ua, 'Android') || str_contains($ua, 'iPhone') => 'ti-device-mobile',
            str_contains($ua, 'iPad') || str_contains($ua, 'Tablet') => 'ti-device-tablet',
            default => 'ti-device-desktop',
        };
    }

    /**
     * Catat aktivitas baru ke audit trail sistem.
     */
    public static function record(
        string $action,
        string $description,
        mixed $subject = null,
        array $properties = [],
        ?User $user = null
    ): self {
        $actor = $user ?? auth()->user();

        if ($sebagai = $actor?->modeSa()) {
            $properties['sebagai'] = $sebagai;
            $description .= ' (sebagai '.User::LABELS[$sebagai].')';
        }

        return static::create([
            'user_id' => $actor?->id,
            'role' => $actor?->role ?? 'system',
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject ? $subject->getKey() : null,
            'description' => $description,
            'properties' => ! empty($properties) ? $properties : null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\InAppNotification;
use App\Services\WhatsAppService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// 'role' & 'status' TETAP masuk $fillable (whitelist teknis, sama pola
// dengan ExtrasProfile::$foto_profil_path), proteksinya bukan dari sini,
// tapi karena tidak ada route/controller yang nerima 'role'/'status' mentah
// dari $request->all(); RegisterController & AdminManagementController
// selalu set literal/hasil validasi enum, bukan pass-through raw input.
#[Fillable(['name', 'nama_perusahaan', 'email', 'username', 'password', 'wajib_ganti_password', 'role', 'status', 'nomor_wa', 'honor_nominal', 'privasi_disetujui_at', 'profile_photo_path', 'theme_preference'])]
// nomor_wa masuk Hidden, bukan super rahasia (bukan NIK/rekening), tapi
// Kebijakan privasi: kontak Extras tidak ditampilkan untuk
// Client; defense-in-depth kalau nanti ada endpoint yang serialize
// User lewat relasi extras.user tanpa sengaja (Client\ReviewController sudah
// eager-load extras.user untuk kirim WA hasil seleksi).
#[Hidden(['password', 'remember_token', 'nomor_wa'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected static function booted(): void
    {
        static::updating(function (self $user): void {
            if ($user->isDevSuperAdmin() && $user->isDirty('status') && $user->status !== 'aktif') {
                abort(403, 'Akun dev super admin tidak dapat dinonaktifkan.');
            }
        });

        static::deleting(function (self $user): void {
            if ($user->isDevSuperAdmin()) {
                abort(403, 'Akun dev super admin tidak dapat dihapus.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_protected' => 'boolean',
            'wajib_ganti_password' => 'boolean',
            'privasi_disetujui_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * RF-37: normalisasi nomor WA ke format `62xxxxxxxxxx` (tanpa `+`/`0`
     * depan) satu tempat saja, sesuai format yang dipakai whatsapp-web.js
     * (`<nomor>@c.us`), supaya tidak campur-campur di database terlepas
     * format input (08xx, +62xx, 62xx).
     */
    protected function nomorWa(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => self::normalisasiWa($value));
    }

    // BO.1: buang non-digit; 0.. → 62.., 8.. → 628.., 62.. tetap; kosong/terlalu pendek/ngaco → null.
    public static function normalisasiWa(?string $nomor): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $nomor);
        $digits = match (true) {
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };

        return preg_match('/^62\d{8,13}$/', $digits) ? $digits : null;
    }

    public function nomorWaInternasional(): ?string
    {
        return self::normalisasiWa($this->nomor_wa);
    }

    // CD.1: tautan chat wa.me berisi pesan pembuka; null kalau nomor_wa kosong/tidak valid.
    public function tautanWa(string $pesan): ?string
    {
        $nomor = $this->nomorWaInternasional();

        return $nomor ? "https://wa.me/{$nomor}?text=".rawurlencode($pesan) : null;
    }

    public function diblokir(): bool
    {
        return $this->status !== 'aktif'
            || ($this->isExtras() && $this->extrasProfile?->status === 'melanggar');
    }

    /**
     * BM.1: satu pintu notifikasi. Selalu bikin notif in-app; email/WA opsional, statusnya
     * (`terkirim`/`gagal`/null = antre) disimpan di notifications.data. `kunci` = anti-dobel
     * reminder terjadwal: user yang sudah punya notif dengan kunci sama tidak dikirimi lagi.
     */
    public function kabari(string $judul, string $pesan, ?string $url = null, ?string $jenis = null, ?Mailable $email = null, ?string $wa = null, ?string $kunci = null): bool
    {
        if ($kunci && $this->notifications()->where('data->kunci', $kunci)->exists()) {
            return false;
        }

        $data = array_filter(['jenis' => $jenis, 'kunci' => $kunci]);
        if ($email) {
            try {
                Mail::to($this)->queue($email);
                $data['email'] = 'terkirim';
            } catch (\Throwable) {
                $data['email'] = 'gagal';
            }
        }
        if ($wa !== null) {
            $data['wa'] = null;
        }

        $notif = new InAppNotification($judul, $pesan, $url, $data);
        $notif->id = (string) Str::uuid();
        try {
            $this->notify($notif);
        } catch (\Throwable) {
        }

        if ($wa !== null) {
            app(WhatsAppService::class)->kirimNotifikasi($this, $jenis ?? 'umum', $wa, $notif->id);
        }

        return true;
    }

    public function extrasProfile(): HasOne
    {
        return $this->hasOne(ExtrasProfile::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dibuat_oleh');
    }

    public const HARI_MANGKRAK = 30;

    public function scopeBukanDevSuperAdmin($query)
    {
        $email = mb_strtolower(trim((string) config('app.dev_super_admin_email')));
        if ($email === '') {
            return $query;
        }

        $column = $query->getModel()->qualifyColumn('email');

        return $query->where(fn ($q) => $q->whereNull($column)->orWhereRaw("LOWER({$column}) <> ?", [$email]));
    }

    public function isDevSuperAdmin(): bool
    {
        $email = trim((string) config('app.dev_super_admin_email'));

        return $email !== '' && strcasecmp(trim((string) $this->email), $email) === 0;
    }

    /** Rule Prune: Extras >30 hari, profil tidak lengkap, 0 pendaftaran. BN.2: $hari lebih kecil = "akan mangkrak". */
    public function scopeMangkrak($query, int $hari = self::HARI_MANGKRAK)
    {
        return $query->bukanDevSuperAdmin()->where('role', self::ROLE_EXTRAS)
            ->where('asal_akun', 'mandiri')
            ->where('created_at', '<=', now()->subDays($hari))
            ->whereDoesntHave('extrasProfile.applications')
            ->where(fn ($q) => $q->whereDoesntHave('extrasProfile')
                ->orWhereHas('extrasProfile', fn ($ep) => $ep->whereNull('foto_profil_path')->orWhereNull('nik')));
    }

    /** BN.2: sudah dapat notif peringatan_mangkrak (opsional: paling lambat $sebelum). */
    public function scopeSudahDiperingatkan($query, $sebelum = null)
    {
        return $query->whereHas('notifications', fn ($n) => $n->where('data->jenis', 'peringatan_mangkrak')
            ->when($sebelum, fn ($q) => $q->where('created_at', '<=', $sebelum)));
    }

    /** BN.2: akan dihapus = masih belum lengkap sejak H-7 mangkrak & sudah diperingatkan. */
    public function scopeAkanDihapus($query)
    {
        return $query->mangkrak(self::HARI_MANGKRAK - 7)->sudahDiperingatkan();
    }

    /** Cara hapus tombol Prune & command akun:hapus-mangkrak. */
    public static function hapusMangkrak(iterable $users): int
    {
        $n = 0;
        foreach ($users as $u) {
            if ($u->isDevSuperAdmin()) {
                continue;
            }

            $u->extrasProfile?->categories()->detach();
            $u->extrasProfile?->forceDelete();
            $u->forceDelete();
            $n++;
        }

        return $n;
    }

    public function aktivitasTerakhir(): HasOne
    {
        return $this->hasOne(ActivityLog::class)->latestOfMany();
    }

    public function castingProjects(): HasMany
    {
        return $this->hasMany(CastingProject::class, 'admin_id');
    }

    public function adminProjectAssignments(): HasMany
    {
        return $this->hasMany(AdminProjectAssignment::class);
    }

    /** BM.1: proyek milik akun Client ini. */
    public function proyekClient(): HasMany
    {
        return $this->hasMany(CastingProject::class, 'client_id');
    }

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KORLAP = 'korlap';

    public const ROLE_CLIENT = 'client';

    public const ROLE_EXTRAS = 'extras';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN,
        self::ROLE_KORLAP,
        self::ROLE_CLIENT,
        self::ROLE_EXTRAS,
    ];

    public const LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_KORLAP => 'Korlap',
        self::ROLE_CLIENT => 'Client',
        self::ROLE_EXTRAS => 'Extras',
    ];

    public function label(): string
    {
        return self::LABELS[$this->role] ?? ucfirst(str_replace('_', ' ', $this->role));
    }

    public function badgeClass(): string
    {
        return 'badge-netral';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN || $this->isDevSuperAdmin();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isKorlap(): bool
    {
        return $this->role === self::ROLE_KORLAP;
    }

    public function isExtras(): bool
    {
        return $this->role === self::ROLE_EXTRAS;
    }

    public function isAnyAdmin(): bool
    {
        return $this->isDevSuperAdmin() || in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_ADMIN,
            self::ROLE_KORLAP,
        ], true);
    }

    // SPEC BD.6 / D10: godmode Super Admin untuk aksi Admin & Korlap. isAdmin()/isKorlap() tetap murni.
    public function bisaSebagaiAdmin(): bool
    {
        return $this->isDevSuperAdmin() || $this->isAdmin() || $this->isSuperAdmin();
    }

    public function bisaSebagaiKorlap(): bool
    {
        return $this->isDevSuperAdmin() || $this->isKorlap() || $this->isSuperAdmin();
    }

    // Mode Monitoring aktif (admin|korlap) kalau user ini Super Admin; null selain itu.
    public function modeSa(): ?string
    {
        if ($this->isDevSuperAdmin()) {
            return null;
        }

        $mode = request()->hasSession() ? request()->session()->get('sa_mode') : null;

        return $this->isSuperAdmin() && in_array($mode, [self::ROLE_ADMIN, self::ROLE_KORLAP], true) ? $mode : null;
    }

    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    /**
     * RF-03: satu-satunya sumber kebenaran untuk "role ini dashboard-nya
     * di mana", dipakai LoginController (setelah login), AppServiceProvider
     * (redirect kalau user yang sudah login coba akses /login), dan route
     * /dashboard (pintu masuk universal). Jangan duplikasi mapping ini di
     * tempat lain; kalau ada role baru, cukup ubah di sini.
     */
    public function dashboardUrl(): string
    {
        return match ($this->modeSa() ?? $this->role) {
            self::ROLE_SUPER_ADMIN => '/super-admin/dashboard',
            self::ROLE_ADMIN => '/admin/dashboard',
            self::ROLE_KORLAP => '/admin/absensi',
            self::ROLE_CLIENT => '/client/dashboard',
            self::ROLE_EXTRAS => '/extras/dashboard',
            default => '/login',
        };
    }
}

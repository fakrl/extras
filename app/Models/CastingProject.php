<?php

namespace App\Models;

use Database\Factories\CastingProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// 'share_token' TETAP masuk $fillable, tapi proteksinya bukan dari sini,
// sama pola dengan ExtrasProfile::foto_profil_path: cuma whitelist teknis,
// tidak ada route/controller yang nerima 'share_token' mentah dari request
// user. Satu-satunya jalur yang mengisi field ini adalah
// Admin\CastingProjectController::store() lewat Str::random(32) literal.
#[Fillable([
    'admin_id', 'nama_produksi', 'poster_path',
    'share_token', 'link_grup', 'deadline', 'kuota', 'budget_total',
    'is_urgent', 'nego_terbuka', 'status', 'client_request_status', 'brief_catatan', 'alasan_tolak', 'client_id',
    'tampil_portofolio', 'portofolio_judul', 'portofolio_jenis', 'portofolio_tahun', 'tampilkan_nama_client',
])]
class CastingProject extends Model
{
    /** @use HasFactory<CastingProjectFactory> */
    use HasFactory;

    protected $attributes = ['nego_terbuka' => true];

    const LABELS = [
        'dibuka' => 'Dibuka',
        'ditutup' => 'Ditutup',
    ];

    const BADGES = [
        'dibuka' => 'badge-aktif',
        'ditutup' => 'badge-netral',
    ];

    public function label(): string
    {
        return self::LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function badgeClass(): string
    {
        return self::BADGES[$this->status] ?? 'badge-netral';
    }

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'is_urgent' => 'boolean',
            'nego_terbuka' => 'boolean',
            'tampil_portofolio' => 'boolean',
            'portofolio_tahun' => 'integer',
            'tampilkan_nama_client' => 'boolean',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /** BM.2: nama Client/PH dari akun Client (pengganti kolom client_ph). */
    public function namaClient(): string
    {
        return $this->client?->nama_perusahaan ?: ($this->client?->name ?? '-');
    }

    /** CJ.1: Extras tidak boleh lihat nama Client/PH kecuali tampilkan_nama_client diaktifkan. */
    public function namaClientUntukExtras(): ?string
    {
        return $this->tampilkan_nama_client ? $this->namaClient() : null;
    }

    /** BN.1: JBTB-{tahun dibuat}-{id 3 digit}, tanpa kolom. */
    protected function kodeProyek(): Attribute
    {
        return Attribute::get(fn () => sprintf('JBTB-%d-%03d', ($this->created_at ?? now())->year, $this->id));
    }

    public function namaKode(): string
    {
        return "{$this->nama_produksi} ({$this->kode_proyek})";
    }

    /** BN.1: "JBTB-2026-012" / "2026-012" / "012" -> filter id (+ tahun); null kalau bukan pola kode. */
    public static function parseKode(string $cari): ?array
    {
        if (! preg_match('/^(?:JBTB-?)?(?:(\d{4})-)?(\d{1,6})$/i', trim($cari), $m)) {
            return null;
        }

        return ['tahun' => $m[1] ? (int) $m[1] : null, 'id' => (int) $m[2]];
    }

    public function scopeCariKode($query, string $cari)
    {
        $kode = self::parseKode($cari);

        return $kode
            ? $query->whereKey($kode['id'])->when($kode['tahun'], fn ($q, $t) => $q->whereYear('casting_projects.created_at', $t))
            : $query->whereRaw('1 = 0');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProjectExpense::class)->orderBy('tanggal');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class)->latest();
    }

    public function classes(): HasMany
    {
        return $this->hasMany(CastingProjectClass::class);
    }

    /** CN.3.2: total yang sudah dialokasikan Admin ke semua peran (budget per orang x kuota). */
    public function totalAlokasiBudget(): float
    {
        return (float) $this->classes->sum(fn ($k) => (float) $k->budget_client * $k->kuota_kelas);
    }

    /** CN.3.3: buka lowongan diblokir sampai SEMUA peran punya budget per orang. */
    public function semuaKelasPunyaBudget(): bool
    {
        return $this->classes->isNotEmpty() && $this->classes->every(fn ($k) => $k->budget_client !== null);
    }

    public function shootingDates(): HasMany
    {
        return $this->hasMany(EventShootingDate::class)->orderBy('tanggal');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ProjectApplication::class);
    }

    public function sudahAdaPenawaran(): bool
    {
        return FeeNegotiation::whereIn('project_application_id', $this->applications()->select('id'))->exists();
    }

    /** BK.4: dipanggil Admin/Client setelah menambah tanggal shooting; cuma tanggal yang baru dicek. */
    public function kabariBentrokJadwal(iterable $tanggalBaru): void
    {
        $tanggal = collect($tanggalBaru)->map(fn ($t) => Carbon::parse($t)->toDateString())->unique()->values();
        if ($tanggal->isEmpty()) {
            return;
        }

        $this->applications()
            ->whereIn('status_partisipasi', [...ProjectApplication::STATUS_PROSES, ...ProjectApplication::STATUS_PASTI])
            ->with('extras', 'castingProject.shootingDates')
            ->get()
            ->each(fn ($app) => $app->kabariBentrokPasti($tanggal, true));
    }

    public function adminAssignments(): HasMany
    {
        return $this->hasMany(AdminProjectAssignment::class);
    }

    /** CV.2: Korlap proyek ini (dari adminAssignments, bukan kolom baru) - butuh eager load adminAssignments.user. */
    public function korlap(): ?User
    {
        return $this->adminAssignments
            ->whereNull('dicabut_at')
            ->first(fn (AdminProjectAssignment $a) => $a->user?->isKorlap())
            ?->user;
    }

    /** BM.1: 1 proyek = 1 akun Client; satu-satunya cek akses Client ke proyek. */
    public function milikClient(User $user): bool
    {
        return $user->isDevSuperAdmin() || ($user->isClient() && (int) $this->client_id === $user->id);
    }

    public function scopeMilikClient($query, User $user)
    {
        return $user->isDevSuperAdmin() ? $query : $query->where('casting_projects.client_id', $user->id);
    }

    /**
     * CM.1: satu-satunya gerbang "proyek ini tanggung jawab siapa". Admin/Korlap
     * benar bila PIC (admin_id) atau ditugaskan (admin_project_assignments).
     * Super Admin benar HANYA saat mode Monitoring Admin/Korlap aktif (godmode dicabut).
     */
    public function dikelolaOleh(User $user): bool
    {
        if ($user->isDevSuperAdmin()) {
            return true;
        }

        if ($user->isSuperAdmin()) {
            return $user->modeSa() !== null;
        }

        return (int) $this->admin_id === $user->id
            || $this->adminAssignments()->where('user_id', $user->id)->whereNull('dicabut_at')->exists();
    }

    public function scopeDikelolaOleh($query, User $user)
    {
        if ($user->isDevSuperAdmin()) {
            return $query;
        }

        if ($user->isSuperAdmin()) {
            return $user->modeSa() !== null ? $query : $query->whereRaw('1 = 0');
        }

        // Daftar proyek Admin mengikuti PIC yang tercatat di proyek. Penugasan staf
        // tetap dipakai untuk otorisasi aksi, tetapi tidak memperluas daftar proyek.
        if ($user->isAdmin()) {
            return $query->where('casting_projects.admin_id', $user->id);
        }

        return $query->where(fn ($w) => $w->where('casting_projects.admin_id', $user->id)
            ->orWhereHas('adminAssignments', fn ($a) => $a->where('user_id', $user->id)->whereNull('dicabut_at')));
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, ProjectApplication::class);
    }

    public function payrolls(): HasManyThrough
    {
        return $this->hasManyThrough(StaffPayroll::class, AdminProjectAssignment::class);
    }

    /** BE.4: punya peran → penuh kalau SEMUA peran penuh; tanpa peran → kuota level-proyek (RF-56). */
    public function kuotaPenuh(): bool
    {
        $classes = $this->relationLoaded('classes') && $this->classes->every(fn ($c) => array_key_exists('terisi', $c->getAttributes()))
            ? $this->classes
            : $this->classes()->withTerisi()->get();

        if ($classes->isNotEmpty()) {
            return $classes->every(fn ($c) => $c->sisaKuota() === 0);
        }

        return $this->applications()->whereNotIn('status_partisipasi', ['ditolak', 'dibatalkan'])->count() >= $this->kuota;
    }

    /** BD.7: total terisi untuk ditampilkan (dashboard, daftar proyek) - definisi sama dgn kuotaPenuh(). */
    public function terisiKuota(): int
    {
        $classes = $this->relationLoaded('classes') && $this->classes->every(fn ($c) => array_key_exists('terisi', $c->getAttributes()))
            ? $this->classes
            : $this->classes()->withTerisi()->get();

        if ($classes->isNotEmpty()) {
            return (int) $classes->sum('terisi');
        }

        if (array_key_exists('applications_aktif_count', $this->getAttributes())) {
            return (int) $this->applications_aktif_count;
        }

        return $this->applications()->whereNotIn('status_partisipasi', ['ditolak', 'dibatalkan'])->count();
    }

    /** Eager-load helper: hitung applications_aktif_count sekaligus biar terisiKuota() tak query ulang per proyek tanpa kelas. */
    public function scopeWithApplicationsAktifCount($query)
    {
        return $query->withCount(['applications as applications_aktif_count' => fn ($q) => $q->whereNotIn('status_partisipasi', ['ditolak', 'dibatalkan'])]);
    }

    /** Target kuota untuk ditampilkan bareng terisiKuota(): jumlah kuota_kelas, atau kuota level-proyek. */
    /** Slug publik stabil tanpa kolom baru: id + nama produksi. */
    public function slugPublik(): string
    {
        return $this->id.'-'.Str::slug($this->nama_produksi ?: 'casting');
    }

    public function totalKuota(): int
    {
        $classes = $this->relationLoaded('classes') ? $this->classes : $this->classes()->get();

        return $classes->isNotEmpty() ? (int) $classes->sum('kuota_kelas') : (int) $this->kuota;
    }

    /**
     * RF-56: satu-satunya gerbang "masih bisa didaftarin" dipakai
     * PublicEventController, dan return-to-intent di ProfileController/
     * LoginController, supaya definisinya konsisten di mana pun dicek.
     */
    /** RF-11: lowongan yang masih menerima pendaftaran, deadline terdekat dulu. */
    public static function lowonganTerbuka(): Collection
    {
        return static::where('status', 'dibuka')->where('client_request_status', 'disetujui')
            ->with('client:id,name,nama_perusahaan')
            ->withCount(['applications as terisi' => fn ($q) => $q->whereIn('status_partisipasi', ['lolos', 'kontrak_ditandatangani', 'selesai_produksi'])])
            ->with(['classes' => fn ($q) => $q->withTerisi()->with('categories:id,nama'), 'shootingDates'])
            ->orderBy('deadline')
            ->get()
            ->filter(fn ($p) => $p->menerimaPendaftaran())
            ->values();
    }

    public function menerimaPendaftaran(): bool
    {
        return $this->status === 'dibuka'
            && $this->client_request_status === 'disetujui'
            && ! $this->deadline->isBefore(today())
            && ! $this->kuotaPenuh();
    }

    /**
     * CN: proyek disetujui tapi belum pernah dibuka sebagai lowongan (budget per
     * orang belum diatur Admin PIC) HARUS tidak terlihat oleh Extras. Satu-satunya
     * bukti valid "pernah dibuka" adalah ada yang berhasil mendaftar, karena
     * ProjectApplication cuma bisa dibuat lewat menerimaPendaftaran() di atas.
     */
    public function pernahDibuka(): bool
    {
        return $this->applications()->exists();
    }

    public function scopePernahDibuka($query)
    {
        return $query->whereHas('applications');
    }

    /**
     * RF-13/RF-22: extras yang punya keterlibatan aktif (Deal/Lolos ke atas,
     * belum selesai/batal) di proyek LAIN yang tanggal shooting-nya overlap
     * dengan proyek ini. Dipakai buat soft-warning, bukan blocking.
     */
    public function extrasIdsWithConflictingSchedule(): array
    {
        $tanggalProyekIni = $this->shootingDates()->pluck('tanggal');

        return ProjectApplication::query()
            ->whereIn('status_partisipasi', ProjectApplication::STATUS_AKTIF)
            ->where('casting_project_id', '!=', $this->id)
            ->whereHas('castingProject.shootingDates', function ($q) use ($tanggalProyekIni) {
                $q->whereIn('tanggal', $tanggalProyekIni);
            })
            ->pluck('extras_id')
            ->unique()
            ->all();
    }

    const TAHAP = [
        'menunggu_acc' => 'Menunggu ACC',
        'mendatang' => 'Mendatang',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    const TAHAP_BADGES = [
        'menunggu_acc' => 'badge-pending',
        'mendatang' => 'badge-netral',
        'berjalan' => 'badge-info',
        'selesai' => 'badge-aktif',
    ];

    /** AD-08: satu definisi "tanpa PIC/Client"; pengajuan Client yang belum disetujui tidak dihitung. */
    public function scopeTanpaPicClient($query)
    {
        return $query->whereNotIn('client_request_status', ['draft', 'menunggu_acc', 'ditolak'])
            ->where(fn ($q) => $q->whereNull('client_id')->orWhereNull('admin_id'));
    }

    /**
     * BD.2: tahap proyek dari tanggal shooting (bukan status lowongan dibuka/ditutup).
     * Menunggu ACC = pengajuan Client belum di-ACC. Sisanya hanya proyek disetujui:
     * Berjalan = shooting pertama <= hari ini <= shooting terakhir;
     * Mendatang = shooting pertama > hari ini, atau belum ada jadwal & lowongan dibuka;
     * Selesai = shooting terakhir < hari ini, atau belum ada jadwal & lowongan ditutup.
     */
    public function scopeDiTahap($query, string $tahap)
    {
        if ($tahap === 'menunggu_acc') {
            return $query->where('client_request_status', 'menunggu_acc');
        }

        $query->where('client_request_status', 'disetujui');
        $sebelum = fn ($q) => $q->whereDate('tanggal', '<=', today());
        $sesudah = fn ($q) => $q->whereDate('tanggal', '>=', today());

        return match ($tahap) {
            'berjalan' => $query->whereHas('shootingDates', $sebelum)->whereHas('shootingDates', $sesudah),
            'mendatang' => $query->whereDoesntHave('shootingDates', $sebelum)
                ->where(fn ($q) => $q->has('shootingDates')->orWhere('status', 'dibuka')),
            'selesai' => $query->where(fn ($q) => $q
                ->where(fn ($w) => $w->has('shootingDates')->whereDoesntHave('shootingDates', $sesudah))
                ->orWhere(fn ($w) => $w->doesntHave('shootingDates')->where('status', 'ditutup'))),
            default => $query,
        };
    }

    /**
     * BE.2: proyek yang punya tanggal shooting dalam [from, to]. Dipakai dashboard SA & daftar proyek.
     */
    public function scopeShootingDalam($query, $from, $to)
    {
        return $query->whereHas('shootingDates', fn ($q) => $q->whereDate('tanggal', '>=', $from)->whereDate('tanggal', '<=', $to));
    }

    public function tahap(): ?string
    {
        if ($this->client_request_status === 'menunggu_acc') {
            return 'menunggu_acc';
        }
        if ($this->client_request_status !== 'disetujui') {
            return null;
        }
        $awal = $this->shootingDates->min('tanggal');
        $akhir = $this->shootingDates->max('tanggal');

        return match (true) {
            ! $awal => $this->status === 'dibuka' ? 'mendatang' : 'selesai',
            $awal->isAfter(today()) => 'mendatang',
            $akhir->isBefore(today()) => 'selesai',
            default => 'berjalan',
        };
    }

    /** CE: tujuan undangan = proyek disetujui yang belum selesai (lowongan ditutup tetap boleh). */
    public function scopeUntukUndangan($query)
    {
        return $query->where(fn ($q) => $q->where(fn ($t) => $t->diTahap('mendatang'))->orWhere(fn ($t) => $t->diTahap('berjalan')));
    }

    public function bisaDiundang(): bool
    {
        return in_array($this->tahap(), ['mendatang', 'berjalan'], true);
    }

    /** BH.3: portofolio beranda cuma untuk proyek yang tahapnya selesai. */
    public function bisaPortofolio(): bool
    {
        return $this->tahap() === 'selesai';
    }

    public function rentangShooting(): string
    {
        $awal = $this->shootingDates->min('tanggal');
        $akhir = $this->shootingDates->max('tanggal');

        return match (true) {
            ! $awal => '-',
            $awal->isSameDay($akhir) => $awal->translatedFormat('d M Y'),
            $awal->format('Y-m') === $akhir->format('Y-m') => $awal->format('d').'–'.$akhir->translatedFormat('d M Y'),
            default => $awal->translatedFormat('d M').' – '.$akhir->translatedFormat('d M Y'),
        };
    }

    public function keteranganShooting(): ?string
    {
        $awal = $this->shootingDates->min('tanggal');
        $akhir = $this->shootingDates->max('tanggal');

        return match (true) {
            ! $awal => null,
            $awal->isAfter(today()) => 'dalam '.(int) today()->diffInDays($awal).' hari',
            $akhir->isBefore(today()) => 'selesai',
            default => 'berlangsung',
        };
    }

    public function isUrgent(): bool
    {
        if ($this->is_urgent) {
            return true;
        }

        // Otomatis H-3 jika shooting terdekat <= 3 hari dan kuota belum penuh
        $closestShooting = $this->shootingDates->where('tanggal', '>=', today())->min('tanggal');
        if ($closestShooting) {
            $daysLeft = (int) today()->diffInDays($closestShooting, false);
            if ($daysLeft >= 0 && $daysLeft <= 3 && ! $this->kuotaPenuh()) {
                return true;
            }
        }

        return false;
    }

    /** Versi query-level dari isUrgent(), dipakai supaya hitungan tab & hasil paginasi selalu konsisten. */
    public function scopeUrgent($query)
    {
        $belumPenuh = fn ($q) => $q->where(fn ($w) => $w
            ->whereHas('classes', fn ($c) => $c->whereRaw(
                '(select count(*) from project_applications pa where pa.casting_project_class_id = casting_project_classes.id and pa.status_partisipasi not in (\'ditolak\', \'dibatalkan\')) < casting_project_classes.kuota_kelas'
            ))
            ->orWhere(fn ($o) => $o->whereDoesntHave('classes')->whereRaw(
                '(select count(*) from project_applications pa2 where pa2.casting_project_id = casting_projects.id and pa2.status_partisipasi not in (\'ditolak\', \'dibatalkan\')) < casting_projects.kuota'
            )));

        return $query->where(fn ($w) => $w->where('is_urgent', true)
            ->orWhere(fn ($w2) => $w2
                ->whereHas('shootingDates', fn ($d) => $d->whereDate('tanggal', '>=', today())->whereDate('tanggal', '<=', today()->addDays(3)))
                ->where($belumPenuh)));
    }
}

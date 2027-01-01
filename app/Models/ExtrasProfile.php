<?php

namespace App\Models;

use App\Exceptions\NikDuplikatException;
use App\Support\MediaDisk;
use Database\Factories\ExtrasProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// 'status' SENGAJA tidak masuk $fillable, itu hasil kalkulasi sistem
// (RF-07/RF-08), cuma boleh berubah lewat recordCancellation() di bawah,
// bukan lewat mass-update dari request Extras sendiri.
// Lihat SECURITY-CHECKLIST.md poin 8 (Block field tampering).
//
// 'foto_profil_path' & 'video_profil_path' TETAP masuk $fillable, tapi
// proteksinya bukan dari $fillable, itu cuma whitelist teknis biar
// update() di dalam simpanFoto()/simpanVideo() nggak ditolak Laravel.
// Proteksi sebenarnya: tidak ada route/controller yang nerima input
// 'foto_profil_path' atau 'video_profil_path' langsung dari request user
// (lihat ProfileController::update(), field itu nggak divalidasi/dikirim
// di sana). Satu-satunya jalur yang mengisi kedua field ini adalah
// simpanFoto()/simpanVideo() di bawah, yang dipanggil dari endpoint upload
// khusus yang sudah validasi file (UploadedFile asli) + otorisasi pemilik.
#[Fillable([
    'user_id',
    'nik',
    'nama_asli',
    'usia',
    'gender',
    'tinggi_badan',
    'berat_badan',
    'ukuran_baju',
    'riwayat_pengalaman',
    'bahasa',
    'tautan_tambahan',
    'rate_card',
    'rekening',
    'foto_profil_path',
    'video_profil_path',
    'apresiasi',
    'apresiasi_catatan',
    'grade_saat_ini',
    'grade_diberikan_at',
    'izin_tampil_publik',
])]
class ExtrasProfile extends Model
{
    /** @use HasFactory<ExtrasProfileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'nama_asli' => 'encrypted',
            'rekening' => 'encrypted',
            'apresiasi' => 'boolean',
            'grade_diberikan_at' => 'datetime',
            'izin_tampil_publik' => 'boolean',
            'tampil_di_beranda' => 'boolean',
            'tampil_di_beranda_at' => 'datetime',
            // Array of {label, url}, RF-14 & CLAUDE.md §5: cuma dilihat
            // Extras & Admin, tidak pernah dikirim ke view Client.
            'tautan_tambahan' => 'array',
            'riwayat_pengalaman' => 'array',
            'foto_tambahan' => 'array',
        ];
    }

    /** Warna kulit dari tag grup "Warna kulit". */
    public function warnaKulit(): ?string
    {
        return $this->categories->firstWhere('grup', 'Warna kulit')?->nama;
    }

    /** BM.2/RF-08: pembatalan mendadak oleh Extras sendiri, satu-satunya sumber hitungan (dulu kolom cancel_count). */
    public function batalMendadak(): HasManyThrough
    {
        return $this->hasManyThrough(Cancellation::class, ProjectApplication::class, 'extras_id')
            ->where('cancellations.is_mendadak', true)
            ->where('cancellations.dibatalkan_oleh', 'extras');
    }

    public function scopeWithBatalMendadak($query)
    {
        return $query->withCount('batalMendadak as cancel_count');
    }

    /** Pakai hasil withBatalMendadak() kalau ada, kalau tidak hitung langsung. */
    protected function cancelCount(): Attribute
    {
        return Attribute::get(fn ($value) => (int) ($value ?? $this->batalMendadak()->count()));
    }

    /** BJ.3: riwayat pengalaman {judul, keterangan, tahun}, tahun terbaru di atas, tanpa tahun di bawah. */
    public function pengalamanUrut(): array
    {
        return collect($this->riwayat_pengalaman ?? [])->sortByDesc(fn ($p) => $p['tahun'] ?? 0)->values()->all();
    }

    public function pengalamanTeks(): string
    {
        return collect($this->pengalamanUrut())
            ->map(fn ($p) => $p['judul'].(empty($p['tahun']) ? '' : " ({$p['tahun']})").(empty($p['keterangan']) ? '' : " - {$p['keterangan']}"))
            ->implode("\n");
    }

    /** BH.2: tampil di beranda = izin Extras + persetujuan Admin + foto utama + akun aktif. */
    public function scopeTampilDiBeranda($query)
    {
        return $query->where('izin_tampil_publik', true)->where('tampil_di_beranda', true)
            ->whereNotNull('foto_profil_path')->whereNotNull('share_token')
            // Akun seed/demo memakai email *.test: tidak pernah tampil publik.
            ->whereHas('user', fn ($u) => $u->where('status', 'aktif')->whereNotNull('username')
                ->where('email', 'not like', '%.test'));
    }

    public function genderLabel(): ?string
    {
        return ['pria' => 'Laki-laki', 'wanita' => 'Perempuan'][strtolower((string) $this->gender)] ?? ($this->gender ? ucfirst($this->gender) : null);
    }

    /** EX-16/17: rekening milik sendiri, hanya 4 karakter terakhir yang terlihat. */
    public function rekeningTersamar(): ?string
    {
        if (! $this->rekening) {
            return null;
        }

        $digit = preg_replace('/\D/', '', (string) $this->rekening);

        return '•••• '.(strlen($digit) >= 4 ? substr($digit, -4) : '••••');
    }

    public function profilLengkap(): bool
    {
        return $this->foto_profil_path && $this->usia && $this->gender && $this->tinggi_badan;
    }

    /** CP.3: persen kelengkapan dari 10 field tetap, tiap field bernilai 10%. */
    public function persenKelengkapan(): int
    {
        $field = [
            (bool) $this->foto_profil_path,
            (bool) $this->usia,
            (bool) $this->gender,
            (bool) $this->tinggi_badan,
            (bool) $this->nama_asli,
            (bool) $this->user?->nomor_wa,
            $this->exists && $this->categories()->exists(),
            count($this->riwayat_pengalaman ?? []) >= 1,
            trim((string) $this->bahasa) !== '',
            $this->fotoTambahan()->count() >= 2,
        ];

        return (int) round((array_sum($field) / count($field)) * 100);
    }

    /**
     * RF-04: satu-satunya titik yang mengisi nik_hash, kolom teknis untuk
     * lookup duplikat, karena `nik` di-cast `encrypted` (IV random, tidak
     * bisa di-WHERE). Set-only (tidak ada `get`) supaya cast `encrypted`
     * bawaan tetap jalan normal saat baca. Return array men-set kedua kolom
     * sekaligus (lihat HasAttributes::setAttributeMarkedMutatedAttributeValue).
     */
    protected function nik(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (! $value) {
                    return ['nik' => null, 'nik_hash' => null];
                }

                $digits = preg_replace('/\D/', '', $value);

                if (strlen($digits) !== 16) {
                    throw new \InvalidArgumentException('NIK harus berupa 16 digit angka.');
                }

                return [
                    'nik' => $this->castAttributeAsEncryptedString('nik', $digits),
                    'nik_hash' => static::nikHash($digits),
                ];
            },
        );
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ExtrasCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ProjectApplication::class, 'extras_id');
    }

    /** BE.1: kontrak yang tertahan karena nama_asli/NIK kosong dibuat begitu Extras melengkapi. */
    public function siapkanKontrakLolos(): void
    {
        $this->applications()->where('status_partisipasi', 'lolos')->doesntHave('contract')
            ->with('castingProject')->get()->each->siapkanKontrakDanPembayaran();
    }

    /** BH.1: badge profil. "Sedang di proyek" = definisi filter BD.4 Manajemen Akun; `diundang` belum dihitung (Extras belum menerima). */
    public function statusTampil(): string
    {
        if (($this->user?->status ?? 'aktif') !== 'aktif' || $this->status === 'tidak_aktif') {
            return 'Tidak aktif';
        }

        return $this->applications()->whereNotIn('status_partisipasi', ['diundang', 'ditolak', 'dibatalkan', 'selesai_produksi'])->exists()
            ? 'Sedang di proyek' : 'Aktif';
    }

    /** BR.1: `terpilih_count` (lolos ke atas) buat rekap di Kelola Akun ▸ Extras. */
    public function scopeWithTerpilih($query)
    {
        return $query->withCount(['applications as terpilih_count' => fn ($q) => $q->whereIn('status_partisipasi', ProjectApplication::STATUS_LOLOS_KE_ATAS)]);
    }

    /** BA.4: `proyek_selesai_count` buat baris riwayat di kartu Extras. */
    public function scopeWithProyekSelesai($query)
    {
        return $query->withCount(['applications as proyek_selesai_count' => fn ($q) => $q->where('status_partisipasi', 'selesai_produksi')]);
    }

    /**
     * RF-06/BM.1: sampai 4 foto tambahan di luar foto utama, kolom json `foto_tambahan`
     * {slot: path}. Balikan: slot (1-4) => path, urut slot.
     */
    public function fotoTambahan(): Collection
    {
        return collect($this->foto_tambahan ?? [])->mapWithKeys(fn ($path, $slot) => [(int) $slot => $path])
            ->filter(fn ($path, $slot) => $path && $slot >= 1 && $slot <= 4)->sortKeys();
    }

    /**
     * URL embed video jika profil memiliki video YouTube atau Google Drive.
     */
    public function videoEmbedUrl(): ?string
    {
        $candidate = null;

        if ($this->video_profil_path && $this->tautanVideoDidukung($this->video_profil_path)) {
            $candidate = $this->video_profil_path;
        }

        if (! $candidate && ! empty($this->tautan_tambahan)) {
            foreach ($this->tautan_tambahan as $t) {
                if (! empty($t['url']) && $this->tautanVideoDidukung($t['url'])) {
                    $candidate = $t['url'];
                    break;
                }
            }
        }

        if (! $candidate) {
            return null;
        }

        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $candidate, $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }

        $host = parse_url($candidate, PHP_URL_HOST);
        if (in_array($host, ['drive.google.com', 'www.drive.google.com'], true)) {
            $path = parse_url($candidate, PHP_URL_PATH) ?? '';
            parse_str((string) parse_url($candidate, PHP_URL_QUERY), $query);
            $id = preg_match('~/file/d/([A-Za-z0-9_-]+)~', $path, $driveMatch) ? $driveMatch[1] : ($query['id'] ?? null);

            if ($id && preg_match('/^[A-Za-z0-9_-]{10,}$/', $id)) {
                return 'https://drive.google.com/file/d/'.$id.'/preview';
            }
        }

        return null;
    }

    private function tautanVideoDidukung(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($host, ['youtube.com', 'www.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com', 'youtu.be', 'drive.google.com', 'www.drive.google.com'], true);
    }

    /**
     * RF-13/BK.4: pendaftaran lain (proses/pasti) yang tanggal shooting-nya beririsan
     * dengan $tanggal. Satu-satunya sumber deteksi bentrok jadwal.
     */
    public function pendaftaranBentrok(iterable $tanggal, ?int $kecuali = null): Collection
    {
        return ProjectApplication::saringBentrok(
            $this->applications()
                ->whereIn('status_partisipasi', [...ProjectApplication::STATUS_PROSES, ...ProjectApplication::STATUS_PASTI])
                ->when($kecuali, fn ($q, $id) => $q->whereKeyNot($id))
                ->with('castingProject.shootingDates', 'castingProject.admin')
                ->get(),
            collect($tanggal)->map(fn ($t) => Carbon::parse($t)->toDateString())
        );
    }

    /**
     * RF-08: 3x pembatalan mendadak pada proyek berbeda -> status "melanggar".
     * Dipanggil dari logic Cancellation, bukan dari request user langsung.
     * forceFill() sengaja dipakai di sini (bukan update()), 'status' memang
     * sengaja tidak masuk $fillable (lihat komentar di atas), jadi update()
     * biasa cuma mendiskard perubahan ini diam-diam tanpa efek apa pun. Bug
     * ini ditemukan & diperbaiki 29 Agu 2026 saat verifikasi trigger RF-08.
     */
    public function recordCancellation(): void
    {
        if ($this->batalMendadak()->count() >= 3) {
            $this->forceFill(['status' => 'melanggar'])->save();
        }
    }

    /**
     * RF-04: dipanggil setelah Extras dinyatakan lolos, sebelum kontrak bisa
     * di-generate (gate di ContractController::show()). Satu-satunya
     * pemanggil sah untuk mengisi nik+rekening di titik ini, format NIK
     * (16 digit) diasumsikan sudah divalidasi form request di controller.
     */
    public function lengkapiKtp(string $nik, ?string $rekening): void
    {
        $hash = static::nikHash(preg_replace('/\D/', '', $nik));

        if (static::where('nik_hash', $hash)->where('id', '!=', $this->id)->exists()) {
            Log::warning('RF-04: percobaan simpan NIK duplikat', ['user_id' => $this->user_id]);

            throw new NikDuplikatException('NIK ini sudah terdaftar di akun lain, hubungi Admin kalau ini kesalahan.');
        }

        $this->nik = $nik;

        if ($rekening) {
            $this->rekening = $rekening;
        }

        $this->save();
    }

    private static function nikHash(string $digits): string
    {
        return hash_hmac('sha256', $digits, config('app.nik_hash_key'));
    }

    /**
     * RF-06: simpan foto profil ke private disk. Menghapus foto lama kalau
     * ada, supaya storage tidak menumpuk file yatim tiap kali Extras ganti foto.
     */
    public function simpanFoto(UploadedFile $file): void
    {
        $this->simpanMedia('foto_profil_path', $file, 'foto');
    }

    /**
     * RF-06: simpan video perkenalan ke private disk. Sama seperti foto,
     * video lama dihapus dulu supaya tidak menumpuk.
     */
    public function simpanVideo(UploadedFile $file): void
    {
        $this->simpanMedia('video_profil_path', $file, 'video');
    }

    private function simpanMedia(string $field, UploadedFile $file, string $folder): void
    {
        if ($this->{$field}) {
            Storage::disk(MediaDisk::privateName())->delete($this->{$field});
            Storage::disk(MediaDisk::privateName())->delete(self::thumbPath($this->{$field}));
        }

        $path = $folder === 'foto'
            ? self::simpanFotoDiresize($file, 'extras/'.$this->id.'/'.$folder)
            : $file->store('extras/'.$this->id.'/'.$folder, MediaDisk::privateName());
        $this->update([$field => $path]);
    }

    /**
     * RF-06 (perluasan): foto diresize max 1200px sisi terpanjang (kualitas JPEG 80) biar
     * storage nggak membengkak, sekalian bikin thumbnail 400px buat tampilan kartu/grid.
     */
    private static function simpanFotoDiresize(UploadedFile $file, string $folder): string
    {
        $path = $folder.'/'.Str::random(40).'.jpg';
        $asli = file_get_contents($file->getRealPath());
        Storage::disk(MediaDisk::privateName())->put($path, self::skalaJpeg($asli, 1200));
        Storage::disk(MediaDisk::privateName())->put(self::thumbPath($path), self::skalaJpeg($asli, 400));

        return $path;
    }

    /** Lazy-generate thumbnail 400px dari foto lama (sebelum fitur resize ada) yang disk-nya belum punya. */
    public static function buatThumbDariPath(string $path): string
    {
        return self::skalaJpeg(Storage::disk(MediaDisk::privateName())->get($path), 400);
    }

    private static function skalaJpeg(string $isiAsli, int $sisiMaksimal): string
    {
        $gambar = imagecreatefromstring($isiAsli);
        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        if (max($lebar, $tinggi) > $sisiMaksimal) {
            $skala = $sisiMaksimal / max($lebar, $tinggi);
            $gambar = imagescale($gambar, (int) round($lebar * $skala), (int) round($tinggi * $skala));
        }
        ob_start();
        imagejpeg($gambar, null, 80);

        return ob_get_clean();
    }

    /** Path thumbnail (400px) untuk sebuah path foto, dipakai juga buat lazy-generate foto lama. */
    public static function thumbPath(string $path): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path).'-thumb.jpg';
    }

    /**
     * RF-06 (perluasan): simpan/ganti foto tambahan di slot tertentu (1-4).
     * Upload baru ke slot yang sama REPLACE foto lama di slot itu (hapus file
     * fisik lama dulu), bukan menumpuk baris baru, sesuai keputusan "4 slot
     * yang bisa diganti-ganti", bukan galeri tak terbatas.
     */
    public function simpanFotoTambahan(int $slot, UploadedFile $file): void
    {
        abort_unless($slot >= 1 && $slot <= 4, 422, 'Slot foto tidak valid.');

        $foto = $this->fotoTambahan();
        if ($foto->has($slot)) {
            Storage::disk(MediaDisk::privateName())->delete($foto[$slot]);
            Storage::disk(MediaDisk::privateName())->delete(self::thumbPath($foto[$slot]));
        }

        $foto[$slot] = self::simpanFotoDiresize($file, 'extras/'.$this->id.'/foto-tambahan');
        $this->forceFill(['foto_tambahan' => $foto->sortKeys()->all()])->save();
    }

    /**
     * Hapus foto tambahan di slot tertentu (baris + file fisik), tanpa
     * menggeser slot lain, slot yang dihapus jadi kosong lagi, bisa diisi ulang.
     */
    public function hapusFotoTambahan(int $slot): void
    {
        $foto = $this->fotoTambahan();
        if ($foto->has($slot)) {
            Storage::disk(MediaDisk::privateName())->delete($foto[$slot]);
            Storage::disk(MediaDisk::privateName())->delete(self::thumbPath($foto[$slot]));
            $this->forceFill(['foto_tambahan' => $foto->forget($slot)->all() ?: null])->save();
        }
    }

    /** BN.3: Favorit (kolom apresiasi), penanda internal Admin/SA. */
    public function setFavorit(bool $favorit, ?string $catatan, User $oleh): void
    {
        $this->update(['apresiasi' => $favorit, 'apresiasi_catatan' => $favorit ? $catatan : null]);

        ActivityLog::record(
            'TOGGLE_EXTRAS_FAVORIT',
            "{$oleh->label()} {$oleh->name} ".($favorit ? 'menandai' : 'menghapus')." @{$this->user?->username} ".($favorit ? 'sebagai' : 'dari').' Favorit',
            $this,
            ['favorit' => $favorit]
        );
    }

    public function generateShareToken(): string
    {
        if (! $this->share_token) {
            $this->share_token = Str::random(32);
            $this->saveQuietly();
        }

        return $this->share_token;
    }
}

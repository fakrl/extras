<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Pemetaan media ke Cloudflare R2 (S3-compatible), dua bucket terpisah.
 *
 * Publik: poster proyek/film, aset landing, foto akun. Boleh URL permanen.
 * Privat: selfie absensi, foto/video extras, bukti transfer, kontrak,
 * invoice, lampiran proyek, slip gaji. Hanya lewat controller setelah
 * otorisasi, atau signed URL berumur pendek. Tidak pernah URL publik.
 *
 * Bila env R2 belum lengkap, jatuh ke disk lokal lama (public/local)
 * supaya dev dan staging tidak pecah sebelum akun R2 aktif.
 */
class MediaDisk
{
    /** Prefix path yang tergolong publik. Sisanya privat. */
    public const PREFIX_PUBLIK = ['posters/', 'landing/', 'profile-photos/'];

    public static function r2PublicConfigured(): bool
    {
        return filled(config('filesystems.r2.public.bucket'))
            && filled(config('filesystems.r2.endpoint'))
            && filled(config('filesystems.r2.key'))
            && filled(config('filesystems.r2.secret'));
    }

    public static function r2PrivateConfigured(): bool
    {
        return filled(config('filesystems.r2.private.bucket'))
            && filled(config('filesystems.r2.endpoint'))
            && filled(config('filesystems.r2.key'))
            && filled(config('filesystems.r2.secret'));
    }

    public static function publicName(): string
    {
        return self::r2PublicConfigured() ? 'r2_public' : 'public';
    }

    public static function privateName(): string
    {
        return self::r2PrivateConfigured() ? 'r2_private' : 'local';
    }

    public static function isPublicPath(string $path): bool
    {
        foreach (self::PREFIX_PUBLIK as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Storage::disk(self::publicName())->url($path);
    }

    /**
     * Signed URL privat berumur pendek. Null bila R2 privat belum aktif,
     * pemanggil wajib jatuh ke respons controller (stream) seperti sekarang.
     */
    public static function privateTemporaryUrl(string $path, int $menit = 10): ?string
    {
        if (! self::r2PrivateConfigured()) {
            return null;
        }

        return Storage::disk('r2_private')->temporaryUrl($path, now()->addMinutes($menit));
    }

    public static function deletePublic(?string $path): void
    {
        if ($path) {
            Storage::disk(self::publicName())->delete($path);
        }
    }

    public static function deletePrivate(?string $path): void
    {
        if ($path) {
            Storage::disk(self::privateName())->delete($path);
        }
    }

    /** Data URI isi berkas privat untuk Dompdf, aman di disk lokal maupun R2. */
    public static function privateDataUri(?string $path): string
    {
        if (! $path) {
            return '';
        }
        $disk = Storage::disk(self::privateName());
        if (! $disk->exists($path)) {
            return '';
        }
        $mime = $disk->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }
}

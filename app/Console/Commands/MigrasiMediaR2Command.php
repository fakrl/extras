<?php

namespace App\Console\Commands;

use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Salin media lama dari disk lokal ke Cloudflare R2.
 *
 * Aman diulang: berkas yang sudah ada di tujuan dengan ukuran dan
 * checksum sama dilewati. Sumber lokal tidak pernah dihapus.
 * Tanpa --execute hanya laporan dry-run, tidak menyalin apa pun.
 */
class MigrasiMediaR2Command extends Command
{
    protected $signature = 'media:migrasi-r2
        {--execute : Benar-benar menyalin, tanpa flag ini hanya dry-run}
        {--disk=semua : publik, privat, atau semua}';

    protected $description = 'Migrasi media lokal ke Cloudflare R2 (dry-run secara default, idempotent, sumber tidak dihapus)';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $pilihan = (string) $this->option('disk');

        if (! in_array($pilihan, ['publik', 'privat', 'semua'], true)) {
            $this->error('Pilihan --disk harus publik, privat, atau semua.');

            return self::FAILURE;
        }

        $rencana = [];
        if ($pilihan !== 'privat') {
            $rencana[] = ['label' => 'publik', 'sumber' => 'public', 'tujuan' => 'r2_public', 'siap' => MediaDisk::r2PublicConfigured()];
        }
        if ($pilihan !== 'publik') {
            $rencana[] = ['label' => 'privat', 'sumber' => 'local', 'tujuan' => 'r2_private', 'siap' => MediaDisk::r2PrivateConfigured()];
        }

        foreach ($rencana as $item) {
            if ($execute && ! $item['siap']) {
                $this->error("Bucket R2 {$item['label']} belum terkonfigurasi di env. Isi R2_* dulu, lalu jalankan dry-run.");

                return self::FAILURE;
            }
        }

        $totalSalin = 0;
        $totalLewati = 0;
        $totalGagal = 0;

        foreach ($rencana as $item) {
            $sumber = Storage::disk($item['sumber']);
            $tujuan = Storage::disk($item['tujuan']);
            $berkas = collect($sumber->allFiles())
                ->reject(fn ($path) => str_ends_with($path, '.gitignore'))
                ->filter(fn ($path) => $item['label'] === 'publik'
                    ? MediaDisk::isPublicPath($path) || $item['sumber'] === 'public'
                    : ! MediaDisk::isPublicPath($path))
                ->values();

            $this->info("Disk {$item['label']}: {$berkas->count()} berkas di sumber {$item['sumber']}.");

            foreach ($berkas as $path) {
                $isi = $sumber->get($path);
                if ($isi === null) {
                    $totalGagal++;
                    $this->warn("Gagal membaca {$path}");

                    continue;
                }
                $checksum = md5($isi);
                $ukuran = strlen($isi);

                if ($tujuan->exists($path)) {
                    $isiTujuan = $tujuan->get($path);
                    if ($isiTujuan !== null && strlen($isiTujuan) === $ukuran && md5($isiTujuan) === $checksum) {
                        $totalLewati++;

                        continue;
                    }
                }

                if (! $execute) {
                    $totalSalin++;
                    $this->line("[dry-run] akan menyalin {$path} ({$ukuran} byte, md5 {$checksum})");

                    continue;
                }

                $tujuan->put($path, $isi);
                $isiTujuan = $tujuan->get($path);
                if ($isiTujuan === null || strlen($isiTujuan) !== $ukuran || md5($isiTujuan) !== $checksum) {
                    $totalGagal++;
                    $this->warn("Verifikasi gagal untuk {$path}");

                    continue;
                }
                $totalSalin++;
            }
        }

        $mode = $execute ? 'Selesai' : 'Dry-run selesai, belum ada yang disalin';
        $this->info("{$mode}. Disalin/akan disalin: {$totalSalin}, dilewati (sudah sama): {$totalLewati}, gagal: {$totalGagal}. Sumber lokal tidak dihapus.");

        return $totalGagal > 0 ? self::FAILURE : self::SUCCESS;
    }
}

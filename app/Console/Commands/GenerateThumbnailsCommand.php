<?php

namespace App\Console\Commands;

use App\Models\ExtrasProfile;
use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateThumbnailsCommand extends Command
{
    protected $signature = 'foto:generate-thumbnails {--force : timpa thumbnail yang sudah ada}';

    protected $description = 'Backfill thumbnail 400px (JPEG q80) untuk foto profil & foto tambahan yang belum punya - sinkron, tanpa queue, tanpa symlink.';

    public function handle(): int
    {
        $dibuat = 0;
        $dilewati = 0;
        $kosong = 0;

        ExtrasProfile::query()
            ->where(fn ($q) => $q->whereNotNull('foto_profil_path')->orWhereNotNull('foto_tambahan'))
            ->chunkById(50, function ($profiles) use (&$dibuat, &$dilewati, &$kosong) {
                foreach ($profiles as $profile) {
                    $paths = array_filter(array_merge(
                        [$profile->foto_profil_path],
                        array_values($profile->foto_tambahan ?? [])
                    ));

                    foreach ($paths as $path) {
                        if (! Storage::disk(MediaDisk::privateName())->exists($path)) {
                            $kosong++;

                            continue;
                        }

                        $thumbPath = ExtrasProfile::thumbPath($path);
                        if (! $this->option('force') && Storage::disk(MediaDisk::privateName())->exists($thumbPath)) {
                            $dilewati++;

                            continue;
                        }

                        Storage::disk(MediaDisk::privateName())->put($thumbPath, ExtrasProfile::buatThumbDariPath($path));
                        $dibuat++;
                    }
                }
            });

        $this->info("{$dibuat} thumbnail dibuat, {$dilewati} dilewati (sudah ada), {$kosong} path tidak ketemu di disk.");

        return self::SUCCESS;
    }
}

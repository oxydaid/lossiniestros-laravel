<?php

namespace App\Console\Commands;

use App\Services\MediaStorageService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:maintain {--dry-run : Only report what would change}')]
#[Description('Delete uploads no record uses (older than a day) and build missing thumbnails')]
class MaintainMedia extends Command
{
    public function handle(MediaStorageService $media): int
    {
        $disk = $media->disk();
        $directory = trim((string) config('media.directory', 'uploads'), '/');
        // Fresh uploads may belong to a form the admin has not saved yet.
        $cutoff = now()->subDay()->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');
        $referenced = $media->referencedText();
        $deleted = 0;
        $thumbnails = 0;

        foreach ($disk->files($directory) as $path) {
            if (! str_contains($referenced, basename($path))) {
                if ($disk->lastModified($path) < $cutoff) {
                    $deleted++;
                    if (! $dryRun) {
                        $disk->delete([$path, $media->thumbnailPath($path)]);
                    }
                }

                continue;
            }

            if (! $disk->exists($media->thumbnailPath($path))) {
                $thumbnails += $dryRun || $media->makeThumbnail($path) ? 1 : 0;
            }
        }

        $originals = array_map(fn (string $p): string => pathinfo($p, PATHINFO_FILENAME), $disk->files($directory));
        foreach ($disk->files("{$directory}/thumbs") as $thumb) {
            if (! in_array(pathinfo($thumb, PATHINFO_FILENAME), $originals, true)) {
                $deleted++;
                if (! $dryRun) {
                    $disk->delete($thumb);
                }
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '')."{$deleted} file tak terpakai dihapus, {$thumbnails} thumbnail dibuat.");

        return self::SUCCESS;
    }
}

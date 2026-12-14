<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('faction:restore
    {file : Path to a backup JSON (Laravel or Vercel export)}
    {--mode=full : full or content-only}
    {--media : Copy Vercel Blob pictures into local storage}
    {--default-text= : Comma-separated content sections that get the built-in text (pictures still from the backup), e.g. brand,hero,footer,seo,story}
    {--force : Skip the confirmation}')]
#[Description('Restore the faction from a backup JSON file')]
class RestoreBackup extends Command
{
    public function handle(BackupService $backups): int
    {
        $path = (string) $this->argument('file');
        $backup = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($backup)) {
            $this->error("File {$path} tidak ditemukan atau bukan JSON.");

            return self::FAILURE;
        }

        $mode = (string) $this->option('mode');
        $defaultText = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('default-text')))));

        try {
            $summary = $backups->summarize($backup);
            $this->table(['Data', 'Jumlah'], collect($summary['counts'])->map(fn (int $count, string $key): array => [$key, $count])->values()->all());
            $this->line("Sumber: {$summary['sourceBrand']} ({$summary['exportedAt']}) · mode {$mode}");

            if (! $this->option('force') && ! $this->confirm('Data saat ini akan ditimpa. Lanjutkan?')) {
                return self::FAILURE;
            }

            $result = $backups->restore($backup, $mode, (bool) $this->option('media'), $defaultText);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restore selesai. '.$result['media']['copied'].' gambar disalin.');
        foreach ($result['media']['failed'] as $url) {
            $this->warn("Gagal mengunduh: {$url}");
        }

        return self::SUCCESS;
    }
}

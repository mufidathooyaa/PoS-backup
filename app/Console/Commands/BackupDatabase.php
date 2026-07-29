<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    /**
     * COMNFR-07: Backup database SQLite ke folder storage/backups/.
     * Jalankan: php artisan db:backup
     */
    protected $signature   = 'db:backup {--keep=7 : Jumlah file backup yang disimpan (default 7)}';
    protected $description = 'Buat backup database SQLite ke storage/backups/';

    public function handle(): int
    {
        $source = database_path('database.sqlite');

        if (! File::exists($source)) {
            $this->error('File database.sqlite tidak ditemukan di: ' . $source);
            return Command::FAILURE;
        }

        $backupDir = storage_path('backups');
        File::ensureDirectoryExists($backupDir);

        $filename   = 'backup-' . now()->format('Y-m-d-His') . '.sqlite';
        $destination = $backupDir . DIRECTORY_SEPARATOR . $filename;

        File::copy($source, $destination);

        $sizeMb = round(File::size($destination) / 1024 / 1024, 2);
        $this->info("✅ Backup berhasil: {$filename} ({$sizeMb} MB)");
        $this->line("   Lokasi: {$destination}");

        // Hapus backup lama melebihi batas --keep
        $this->pruneOldBackups($backupDir, (int) $this->option('keep'));

        return Command::SUCCESS;
    }

    private function pruneOldBackups(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'backup-') && $f->getExtension() === 'sqlite')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        $toDelete = $files->slice($keep);

        foreach ($toDelete as $file) {
            File::delete($file->getPathname());
            $this->line("   🗑️  Backup lama dihapus: {$file->getFilename()}");
        }

        if ($toDelete->isNotEmpty()) {
            $this->line("   Menyimpan {$keep} backup terbaru, menghapus {$toDelete->count()} backup lama.");
        }
    }
}

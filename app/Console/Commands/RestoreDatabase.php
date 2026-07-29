<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestoreDatabase extends Command
{
    /**
     * COMNFR-07: Restore database SQLite dari file backup di storage/backups/.
     * Jalankan: php artisan db:restore
     *       atau: php artisan db:restore --file=backup-2026-07-28-120000.sqlite
     */
    protected $signature   = 'db:restore {--file= : Nama file backup (tanpa path). Kosongkan untuk pilih dari daftar.}';
    protected $description = 'Restore database SQLite dari file backup di storage/backups/';

    public function handle(): int
    {
        $backupDir = storage_path('backups');

        if (! File::isDirectory($backupDir)) {
            $this->error('Folder backup tidak ditemukan: ' . $backupDir);
            return Command::FAILURE;
        }

        $files = collect(File::files($backupDir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'backup-') && $f->getExtension() === 'sqlite')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        if ($files->isEmpty()) {
            $this->error('Tidak ada file backup yang ditemukan di: ' . $backupDir);
            return Command::FAILURE;
        }

        // Tentukan file yang akan di-restore
        if ($this->option('file')) {
            $chosenPath = $backupDir . DIRECTORY_SEPARATOR . $this->option('file');
            if (! File::exists($chosenPath)) {
                $this->error("File backup tidak ditemukan: {$chosenPath}");
                return Command::FAILURE;
            }
        } else {
            // Tampilkan daftar dan minta pilihan
            $this->info('File backup yang tersedia:');
            $choices = $files->map(fn ($f) => $f->getFilename())->toArray();
            $chosen  = $this->choice('Pilih file backup yang akan di-restore:', $choices, 0);
            $chosenPath = $backupDir . DIRECTORY_SEPARATOR . $chosen;
        }

        $destination = database_path('database.sqlite');

        // Konfirmasi sebelum menimpa
        $this->warn('⚠️  Perhatian: Database aktif akan DITIMPA oleh file backup ini.');
        $this->line('   Backup : ' . basename($chosenPath));
        $this->line('   Target : ' . $destination);

        if (! $this->confirm('Lanjutkan restore?', false)) {
            $this->line('Restore dibatalkan.');
            return Command::SUCCESS;
        }

        // Buat safety backup dari database aktif sebelum ditimpa
        if (File::exists($destination)) {
            $safetyName = 'pre-restore-' . now()->format('Y-m-d-His') . '.sqlite';
            $safetyPath = $backupDir . DIRECTORY_SEPARATOR . $safetyName;
            File::copy($destination, $safetyPath);
            $this->line("   💾 Safety backup dibuat: {$safetyName}");
        }

        File::copy($chosenPath, $destination);

        $this->info('✅ Restore berhasil dari: ' . basename($chosenPath));
        $this->line('   Jalankan verifikasi: php artisan db:verify');

        return Command::SUCCESS;
    }
}

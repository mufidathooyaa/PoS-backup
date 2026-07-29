<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyDatabase extends Command
{
    /**
     * COMNFR-07: Verifikasi integritas database setelah restore.
     * Jalankan: php artisan db:verify
     */
    protected $signature   = 'db:verify';
    protected $description = 'Verifikasi record inti database setelah restore (COMNFR-07)';

    public function handle(): int
    {
        $this->info('🔍 Verifikasi integritas database...');
        $this->newLine();

        $checks = [
            ['label' => 'Outlets',          'table' => 'outlets'],
            ['label' => 'Users',            'table' => 'users'],
            ['label' => 'Roles',            'table' => 'roles'],
            ['label' => 'Products',         'table' => 'products'],
            ['label' => 'Transactions',     'table' => 'transactions'],
            ['label' => 'Payments',         'table' => 'payments'],
            ['label' => 'Stock Movements',  'table' => 'stock_movements'],
            ['label' => 'Shifts',           'table' => 'shifts'],
            ['label' => 'Audit Logs',       'table' => 'audit_logs'],
        ];

        $rows   = [];
        $passed = true;

        foreach ($checks as $check) {
            try {
                $count  = DB::table($check['table'])->count();
                $rows[] = [$check['label'], $check['table'], $count, '✅ OK'];
            } catch (\Throwable $e) {
                $rows[] = [$check['label'], $check['table'], '-', '❌ ERROR: ' . $e->getMessage()];
                $passed = false;
            }
        }

        $this->table(['Entitas', 'Tabel', 'Jumlah Record', 'Status'], $rows);
        $this->newLine();

        if ($passed) {
            $this->info('✅ Semua tabel inti berhasil diverifikasi.');
        } else {
            $this->error('❌ Ada tabel yang bermasalah. Periksa log di atas.');
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}

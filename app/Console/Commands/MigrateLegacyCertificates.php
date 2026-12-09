<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Services\LegacyCertificateMigrationService;
use Illuminate\Console\Command;

class MigrateLegacyCertificates extends Command
{
    protected $signature = 'hafez:migrate-legacy-certificates {--execute : Copy verified files and remove their public originals} {--backup-dir= : Separate backup directory containing database.sql and certificates/} {--backup-verified : Confirm the database backup was independently verified}';

    protected $description = 'Inventory legacy certificate PDFs; migrate only with a separately verified backup.';

    public function handle(LegacyCertificateMigrationService $migration): int
    {
        $execute = (bool) $this->option('execute');
        $backup = $this->option('backup-dir');
        if ($execute) {
            if (! $backup || ! $this->option('backup-verified')) {
                $this->error('Execution requires --backup-dir and --backup-verified after independent database backup verification.');

                return self::FAILURE;
            }
            try {
                $migration->verifyBackupDirectory($backup);
            } catch (\Throwable $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }
        $this->info($execute ? 'EXECUTION MODE' : 'DRY RUN: no files or records will be modified');
        $counts = [];
        foreach (Certificate::query()->select('file_path')->distinct()->cursor() as $certificate) {
            $path = (string) $certificate->file_path;
            if ($path === '') {
                $result = ['status' => 'no_stored_pdf', 'detail' => 'Certificate PDF is generated in the browser; no stored file to migrate.'];
            } else {
                try {
                    $result = $migration->migrate($path, $execute, $backup);
                } catch (\Throwable $e) {
                    report($e);
                    $result = ['status' => 'error', 'detail' => 'Unexpected error; inspect server logs.'];
                }
            }
            $counts[$result['status']] = ($counts[$result['status']] ?? 0) + 1;
            $this->line("{$result['status']} | {$path} | {$result['detail']}");
        }
        foreach ($counts as $status => $count) {
            $this->line("{$status}: {$count}");
        }

        return array_intersect(['invalid_path', 'missing', 'conflict', 'error', 'backup_mismatch'], array_keys($counts)) ? self::FAILURE : self::SUCCESS;
    }
}

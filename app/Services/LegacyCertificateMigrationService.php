<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Moves only a verified, separately backed-up certificate; database paths do not change. */
class LegacyCertificateMigrationService
{
    public function verifyBackupDirectory(string $directory): string
    {
        $backup = realpath($directory);
        if ($backup === false || ! is_dir($backup)) {
            throw new RuntimeException('Backup directory does not exist.');
        }
        foreach ([public_path(), Storage::disk('public')->path(''), Storage::disk('local')->path('')] as $root) {
            $root = realpath($root);
            if ($root !== false && $this->within($backup, $root)) {
                throw new RuntimeException('Backup must be outside the web root and both storage disks.');
            }
        }
        $databaseBackup = $backup.DIRECTORY_SEPARATOR.'database.sql';
        if (! is_file($databaseBackup) || is_link($databaseBackup) || ! is_readable($databaseBackup) || filesize($databaseBackup) === 0) {
            throw new RuntimeException('A readable nonempty database.sql backup is required.');
        }

        return $backup;
    }

    /** @return array{status:string,detail:string} */
    public function migrate(string $path, bool $execute = false, ?string $backup = null): array
    {
        if (! preg_match('~\Acertificates/[A-Za-z0-9_-]+\.pdf\z~', $path)) {
            return ['status' => 'invalid_path', 'detail' => 'Path is not a supported certificate PDF.'];
        }
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $source = $public->path($path);
        $destination = $private->path($path);
        if (is_link($source) || is_link($destination) || is_link(dirname($source)) || is_link(dirname($destination))) {
            return ['status' => 'conflict', 'detail' => 'Symbolic links are not migrated.'];
        }
        if (! is_file($source)) {
            return is_file($destination) && is_readable($destination)
                ? ['status' => 'private_only', 'detail' => 'Private file exists; no public source remains.']
                : ['status' => 'missing', 'detail' => 'Neither readable private nor public PDF exists.'];
        }
        $sourceHash = is_readable($source) ? hash_file('sha256', $source) : false;
        if ($sourceHash === false) {
            return ['status' => 'error', 'detail' => 'Public source is unreadable.'];
        }
        if (file_exists($destination) && (! is_file($destination) || ! is_readable($destination) || hash_file('sha256', $destination) !== $sourceHash)) {
            return ['status' => 'conflict', 'detail' => 'Private destination differs; neither file was changed.'];
        }
        if (! $execute) {
            return ['status' => is_file($destination) ? 'matching_copies' : 'would_migrate', 'detail' => 'SHA-256 '.$sourceHash];
        }
        if ($backup === null) {
            throw new RuntimeException('Verified backup is required.');
        }
        $backup = $this->verifyBackupDirectory($backup);
        $backupFile = $backup.DIRECTORY_SEPARATOR.'certificates'.DIRECTORY_SEPARATOR.basename($path);
        $backupReal = realpath($backupFile);
        if ($backupReal === false || ! $this->within($backupReal, $backup) || is_link($backupFile)
            || ! is_file($backupReal) || ! is_readable($backupReal) || hash_file('sha256', $backupReal) !== $sourceHash) {
            return ['status' => 'backup_mismatch', 'detail' => 'The separate PDF backup is missing or differs.'];
        }
        if (! is_file($destination)) {
            if (! $private->makeDirectory('certificates') && ! is_dir(dirname($destination))) {
                return ['status' => 'error', 'detail' => 'Cannot create private directory.'];
            }
            $temp = tempnam(dirname($destination), '.hafez-migrate-');
            if ($temp === false) {
                return ['status' => 'error', 'detail' => 'Cannot create private temporary file.'];
            }
            try {
                if (! $this->copyFile($source, $temp) || ! is_readable($temp) || hash_file('sha256', $temp) !== $sourceHash) {
                    return ['status' => 'error', 'detail' => 'Copy failed verification; public file was retained.'];
                }
                // A hard link publishes the verified file atomically without overwriting a concurrent destination.
                if (! @link($temp, $destination)) {
                    return ['status' => 'conflict', 'detail' => 'Cannot publish without overwriting; public file was retained.'];
                }
            } finally {
                @unlink($temp);
            }
        }
        if (! is_readable($destination) || hash_file('sha256', $destination) !== $sourceHash
            || ! is_readable($source) || hash_file('sha256', $source) !== $sourceHash) {
            return ['status' => 'error', 'detail' => 'Files changed or could not be verified; public file was retained.'];
        }
        if (! $public->delete($path) || is_file($source)) {
            return ['status' => 'error', 'detail' => 'Verified private copy exists, but public source could not be removed.'];
        }

        return ['status' => 'migrated', 'detail' => 'Verified SHA-256 '.$sourceHash];
    }

    protected function copyFile(string $source, string $destination): bool
    {
        return @copy($source, $destination);
    }

    private function within(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (PHP_OS_FAMILY === 'Windows') {
            $path = strtolower($path);
            $root = strtolower($root);
        }

        return $path === $root || str_starts_with($path, $root.'/');
    }
}

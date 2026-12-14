<?php

namespace App\Console\Commands;

use App\Services\SqliteBackupService;
use Illuminate\Console\Command;

class SqliteRestoreVerifyCommand extends Command
{
    protected $signature = 'db:sqlite-restore-verify {backup?} {--dir=} {--target=} {--plain}';

    protected $description = 'Decrypt, restore to a disposable file (or staged target), and verify SQLite backup integrity and foreign keys.';

    public function handle(SqliteBackupService $backupService): int
    {
        $backupPath = $this->argument('backup');

        if (! $backupPath) {
            $backupDir = config('agritech.backup.storage_path', storage_path('app/backups/sqlite'));
            $files = glob($backupDir.DIRECTORY_SEPARATOR.'*.sqlite*') ?: [];
            rsort($files);
            $backupPath = $files[0] ?? null;
        }

        if (! $backupPath) {
            $this->warn('No SQLite backup file found to verify.');

            return self::FAILURE;
        }

        $targetPath = $this->option('target');
        if (is_string($targetPath) && $targetPath !== '') {
            $result = $backupService->restoreToTarget(
                backupFilePath: $backupPath,
                targetDbPath: $targetPath,
                encrypted: ! $this->option('plain')
            );
            $this->info("Staged restore OK -> {$result['target_path']} (integrity={$result['integrity_check']}, fk={$result['foreign_key_violations']}, duration={$result['duration_seconds']}s)");

            return self::SUCCESS;
        }

        $result = $backupService->restoreAndVerify(
            backupFilePath: $backupPath,
            targetRestoreDir: $this->option('dir') ?: null,
            encrypted: ! $this->option('plain')
        );

        $this->info("Restore verify OK (integrity={$result['integrity_check']}, fk={$result['foreign_key_violations']}, duration={$result['duration_seconds']}s)");

        return self::SUCCESS;
    }
}

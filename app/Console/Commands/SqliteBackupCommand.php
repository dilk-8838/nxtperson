<?php

namespace App\Console\Commands;

use App\Services\SqliteBackupService;
use Illuminate\Console\Command;

class SqliteBackupCommand extends Command
{
    protected $signature = 'db:sqlite-backup {--source=} {--dir=} {--no-encrypt} {--replica-disk=}';

    protected $description = 'Create a WAL-safe, integrity-verified, encrypted SQLite backup.';

    public function handle(SqliteBackupService $backupService): int
    {
        $result = $backupService->createBackup(
            sourceDbPath: $this->option('source') ?: null,
            backupDir: $this->option('dir') ?: null,
            encrypt: ! $this->option('no-encrypt'),
            replicaDisk: $this->option('replica-disk') ?: null
        );

        $this->info('SQLite backup created: '.$result['path'].' (SHA-256: '.$result['manifest']['sha256'].')');

        return self::SUCCESS;
    }
}

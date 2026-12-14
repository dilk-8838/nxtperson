<?php

namespace App\Console\Commands;

use App\Services\SqliteBackupService;
use Illuminate\Console\Command;

class SqliteRpoCheckCommand extends Command
{
    protected $signature = 'db:sqlite-rpo-check {--dir=}';

    protected $description = 'Verify that the latest SQLite backup satisfies the configured RPO window.';

    public function handle(SqliteBackupService $backupService): int
    {
        $result = $backupService->checkRpoStatus($this->option('dir') ?: null);

        if ($result['status'] !== 'ok') {
            $this->error("SQLite RPO breach ({$result['reason']}): age={$result['age_hours']}h, limit={$result['rpo_hours']}h");

            return self::FAILURE;
        }

        $this->info("SQLite RPO OK: latest backup age={$result['age_hours']}h (limit={$result['rpo_hours']}h)");

        return self::SUCCESS;
    }
}

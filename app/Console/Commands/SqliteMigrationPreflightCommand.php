<?php

namespace App\Console\Commands;

use App\Services\SqliteMigrationPreflightService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SqliteMigrationPreflightCommand extends Command
{
    protected $signature = 'db:sqlite-migration-preflight
                            {--connection= : Database connection name}
                            {--require-backup : Require verified WAL-safe backup readiness regardless of environment}';

    protected $description = 'Run fail-closed SQLite migration preflight checks (foreign keys, integrity, duplicates, unresolved commits, and backup readiness).';

    public function handle(SqliteMigrationPreflightService $preflight): int
    {
        $connectionName = $this->option('connection');
        $connection = DB::connection(is_string($connectionName) && $connectionName !== '' ? $connectionName : null);
        $requireBackup = (bool) $this->option('require-backup');

        try {
            $preflight->acquireLock($connection);
            try {
                $report = $preflight->runGlobalPreflight($connection, $requireBackup);
            } finally {
                $preflight->releaseLock();
            }

            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Services\SqliteMigrationPreflightService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SqliteMigrationReconcileCommand extends Command
{
    protected $signature = 'db:sqlite-reconcile-migration
                            {migration : Exact migration filename without .php}
                            {--direction=up : Migration direction to reconcile (up or down)}
                            {--token= : Expected operation_token from migration_commit_receipts}
                            {--operator= : Operator identifier recorded in audit columns}
                            {--batch= : Optional explicit batch number for up reconciliation}
                            {--connection= : Database connection name}';

    protected $description = 'Safely reconcile a committed-but-unlogged SQLite migration using its atomic commit receipt.';

    public function handle(SqliteMigrationPreflightService $preflight): int
    {
        $migration = (string) $this->argument('migration');
        $direction = (string) $this->option('direction');
        $token = $this->option('token');
        $operator = $this->option('operator');
        $batch = $this->option('batch');
        $connectionName = $this->option('connection');

        $connection = DB::connection(is_string($connectionName) && $connectionName !== '' ? $connectionName : null);

        try {
            $result = $preflight->reconcile(
                $connection,
                $migration,
                $direction,
                is_string($token) && $token !== '' ? $token : null,
                is_string($operator) && $operator !== '' ? $operator : null,
                is_string($batch) && $batch !== '' ? (int) $batch : null,
            );

            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}

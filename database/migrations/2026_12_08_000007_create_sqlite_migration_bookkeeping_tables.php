<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->unprepared(<<<'SQL'
                CREATE TABLE IF NOT EXISTS migration_commit_receipts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration VARCHAR(255) NOT NULL,
                    direction VARCHAR(10) NOT NULL,
                    checksum VARCHAR(64) NULL,
                    intended_batch INTEGER NULL,
                    operation_token VARCHAR(64) NOT NULL UNIQUE,
                    status VARCHAR(20) NOT NULL,
                    committed_at DATETIME NULL,
                    reconciled_at DATETIME NULL,
                    reconciled_by VARCHAR(120) NULL,
                    notes TEXT NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL
                );
                CREATE INDEX IF NOT EXISTS idx_sqlite_mig_commits_mig_id ON migration_commit_receipts (migration, id);
                CREATE INDEX IF NOT EXISTS idx_sqlite_mig_commits_status ON migration_commit_receipts (status);
            SQL);

            $hasMigrationsTable = $connection->selectOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'migrations'"
            ) !== null;

            if ($hasMigrationsTable) {
                $duplicates = $connection->select(
                    'SELECT migration, COUNT(*) AS cnt FROM migrations GROUP BY migration HAVING cnt > 1'
                );

                if ($duplicates !== []) {
                    $names = implode(', ', array_map(static fn ($row): string => (string) $row->migration, $duplicates));

                    throw new RuntimeException(
                        "Duplicate migration records detected in migrations table: [{$names}]. Resolve duplicates before creating uq_migrations_migration."
                    );
                }

                $connection->statement(
                    'CREATE UNIQUE INDEX IF NOT EXISTS uq_migrations_migration ON migrations (migration)'
                );
            }
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $hasMigrationsTable = $connection->selectOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'migrations'"
            ) !== null;

            if ($hasMigrationsTable) {
                $connection->statement('DROP INDEX IF EXISTS uq_migrations_migration');
            }

            $connection->unprepared('DROP TABLE IF EXISTS migration_commit_receipts;');
        }, $this->getConnection());
    }
};

<?php

namespace App\Services;

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ReflectionClass;
use RuntimeException;
use Throwable;

class SqliteMigrationPreflightService
{
    /** @var resource|null */
    private $lockHandle = null;

    private ?string $lockDbPath = null;

    private bool $batchLockActive = false;

    public function handleMigrationsStarted(MigrationsStarted $event): void
    {
        if ($this->isPretendingOption($event->options)) {
            return;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        $this->releaseLock();
        $this->acquireLock($connection);
        $this->batchLockActive = true;

        try {
            $this->ensureReceiptInfrastructure($connection);
            $this->runGlobalPreflight($connection);
        } catch (Throwable $e) {
            $this->releaseLock();
            throw $e;
        }
    }

    public function handleNoPendingMigrations(NoPendingMigrations $event): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        $this->releaseLock();
        $this->acquireLock($connection);

        try {
            $this->ensureReceiptInfrastructure($connection);
            $this->runGlobalPreflight($connection);
        } finally {
            $this->releaseLock();
        }
    }

    public function handleMigrationStarted(MigrationStarted $event): void
    {
        $connectionName = method_exists($event->migration, 'getConnection')
            ? $event->migration->getConnection()
            : null;
        $connection = DB::connection($connectionName);

        if ($connection->getDriverName() !== 'sqlite' || $connection->pretending()) {
            return;
        }

        if (! $this->batchLockActive) {
            $this->releaseLock();
            $this->acquireLock($connection);
        }

        try {
            $this->ensureReceiptInfrastructure($connection);
            $this->runGlobalPreflight($connection);

            $reflection = new ReflectionClass($event->migration);
            $filePath = $reflection->getFileName();
            $migrationName = is_string($filePath)
                ? pathinfo($filePath, PATHINFO_FILENAME)
                : get_class($event->migration);
            $checksum = (is_string($filePath) && is_file($filePath))
                ? (hash_file('sha256', $filePath) ?: null)
                : null;

            $intendedBatch = null;
            if ($event->method === 'up' && $this->tableExists($connection, 'migrations')) {
                $intendedBatch = ((int) ($connection->table('migrations')->max('batch') ?? 0)) + 1;
            }

            $token = (string) Str::uuid();
            $now = now()->format('Y-m-d H:i:s');

            $connection->table('migration_commit_receipts')->insert([
                'migration' => $migrationName,
                'direction' => $event->method,
                'checksum' => $checksum,
                'intended_batch' => $intendedBatch,
                'operation_token' => $token,
                'status' => 'in_progress',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            SqliteMigrationSafety::beginOperationContext([
                'migration' => $migrationName,
                'direction' => $event->method,
                'checksum' => $checksum,
                'intended_batch' => $intendedBatch,
                'operation_token' => $token,
                'require_receipt' => true,
            ]);
        } catch (Throwable $e) {
            SqliteMigrationSafety::clearOperationContext();
            if (! $this->batchLockActive) {
                $this->releaseLock();
            }
            throw $e;
        }
    }

    public function handleMigrationEnded(MigrationEnded $event): void
    {
        $active = SqliteMigrationSafety::activeOperation();
        SqliteMigrationSafety::clearOperationContext();

        try {
            $connectionName = method_exists($event->migration, 'getConnection')
                ? $event->migration->getConnection()
                : null;
            $connection = DB::connection($connectionName);

            if ($connection->getDriverName() !== 'sqlite' || $connection->pretending() || $active === null) {
                return;
            }

            if (! $this->tableExists($connection, 'migration_commit_receipts')) {
                return;
            }

            $row = $connection->table('migration_commit_receipts')
                ->where('operation_token', $active['operation_token'])
                ->first();

            if ($row !== null && $row->status === 'in_progress') {
                $this->assertSqliteIntegrityHealthy($connection);

                $now = now()->format('Y-m-d H:i:s');
                $connection->table('migration_commit_receipts')
                    ->where('operation_token', $active['operation_token'])
                    ->where('status', 'in_progress')
                    ->update([
                        'status' => 'committed',
                        'committed_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        } finally {
            if (! $this->batchLockActive) {
                $this->releaseLock();
            }
        }
    }

    public function handleMigrationsEnded(MigrationsEnded $event): void
    {
        SqliteMigrationSafety::clearOperationContext();
        $this->releaseLock();
    }

    public function ensureReceiptInfrastructure(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'sqlite' || $connection->pretending()) {
            return;
        }

        if (! $this->tableExists($connection, 'migration_commit_receipts')) {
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
        }

        if ($this->tableExists($connection, 'migrations')) {
            $this->assertNoDuplicateMigrationRecords($connection);
            $connection->statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS uq_migrations_migration ON migrations (migration)'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function runGlobalPreflight(Connection $connection, bool $requireBackupReadiness = false): array
    {
        if ($connection->getDriverName() !== 'sqlite') {
            return ['status' => 'skipped', 'driver' => $connection->getDriverName()];
        }

        if ((int) $connection->scalar('PRAGMA foreign_keys') !== 1) {
            throw new RuntimeException('SQLite migration preflight failed: PRAGMA foreign_keys must be 1.');
        }

        $tempTables = $connection->select(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '__temp__%'"
        );
        if ($tempTables !== []) {
            $names = implode(', ', array_map(static fn ($t): string => (string) $t->name, $tempTables));
            throw new RuntimeException(
                "SQLite migration preflight failed: leftover temporary table(s) detected: [{$names}]. Restore from verified backup before continuing."
            );
        }

        $this->assertSqliteIntegrityHealthy($connection);

        $hasMigrations = $this->tableExists($connection, 'migrations');
        if ($hasMigrations) {
            $this->assertNoDuplicateMigrationRecords($connection);
        }

        $unresolved = [];
        if ($this->tableExists($connection, 'migration_commit_receipts')) {
            $inProgress = $connection->table('migration_commit_receipts')
                ->where('status', 'in_progress')
                ->orderBy('id')
                ->get();

            if ($inProgress->isNotEmpty()) {
                $first = $inProgress->first();
                throw new RuntimeException(
                    "SQLite migration preflight failed: interrupted [{$first->direction}] operation detected for [{$first->migration}] (token: {$first->operation_token}). Do not retry blindly; inspect or restore from verified WAL-safe backup."
                );
            }

            $latestRows = $connection->select(<<<'SQL'
                SELECT c.*
                FROM migration_commit_receipts c
                INNER JOIN (
                    SELECT migration, MAX(id) AS max_id
                    FROM migration_commit_receipts
                    GROUP BY migration
                ) latest ON c.id = latest.max_id
                WHERE c.status = 'committed'
                ORDER BY c.id
            SQL);

            $loggedMigrations = $hasMigrations
                ? array_flip($connection->table('migrations')->pluck('migration')->map(fn ($m): string => (string) $m)->all())
                : [];

            foreach ($latestRows as $row) {
                $mig = (string) $row->migration;
                $isLogged = isset($loggedMigrations[$mig]);

                if ($row->direction === 'up' && ! $isLogged) {
                    $unresolved[] = "{$mig} (up committed, missing from migrations)";
                    throw new RuntimeException(
                        "SQLite migration preflight failed: [{$mig}] committed up() (token: {$row->operation_token}) but is missing from migrations table. Run `php artisan db:sqlite-reconcile-migration {$mig} --direction=up` or restore from backup."
                    );
                }

                if ($row->direction === 'down' && $isLogged) {
                    $unresolved[] = "{$mig} (down committed, still present in migrations)";
                    throw new RuntimeException(
                        "SQLite migration preflight failed: [{$mig}] committed down() (token: {$row->operation_token}) but is still recorded in migrations table. Run `php artisan db:sqlite-reconcile-migration {$mig} --direction=down` or restore from backup."
                    );
                }
            }
        }

        if ($requireBackupReadiness || app()->environment('production')) {
            $this->assertBackupReadiness($connection);
        }

        return [
            'status' => 'ok',
            'database' => $connection->getDatabaseName(),
            'foreign_keys' => 1,
            'integrity_check' => 'ok',
            'foreign_key_violations' => 0,
            'unresolved_operations' => $unresolved,
        ];
    }

    public function assertBackupReadiness(Connection $connection): void
    {
        if (! (bool) config('agritech.backup.enabled', false)) {
            throw new RuntimeException(
                'Backup readiness check failed: AGRITECH_BACKUP_ENABLED must be true for protected production migrations.'
            );
        }

        $backupDir = (string) config('agritech.backup.storage_path', storage_path('app/backups/sqlite'));
        if (! is_dir($backupDir)) {
            throw new RuntimeException(
                "Backup readiness check failed: backup directory [{$backupDir}] does not exist."
            );
        }

        $manifests = glob($backupDir.DIRECTORY_SEPARATOR.'*.manifest.json') ?: [];
        if ($manifests === []) {
            throw new RuntimeException(
                "Backup readiness check failed: no verified SQLite backup manifest found in [{$backupDir}]."
            );
        }

        rsort($manifests);
        $rpoHours = max(1, (int) config('agritech.backup.rpo_hours', 6));
        $cutoff = now()->subHours($rpoHours);

        foreach ($manifests as $manifestPath) {
            $raw = @file_get_contents($manifestPath);
            if ($raw === false) {
                continue;
            }
            $data = json_decode($raw, true);
            if (! is_array($data)) {
                continue;
            }

            $createdAt = isset($data['created_at']) ? Carbon::parse((string) $data['created_at']) : null;
            $backupFile = (string) ($data['backup_file'] ?? '');
            $expectedSha = (string) ($data['sha256'] ?? '');
            $artifactPath = $backupFile !== '' ? $backupDir.DIRECTORY_SEPARATOR.$backupFile : '';

            $isEncrypted = (bool) ($data['encrypted'] ?? false);
            $ciphertextSha = (string) ($data['ciphertext_sha256'] ?? '');
            $hashMatches = $isEncrypted
                ? (
                    is_file($artifactPath)
                    && (int) filesize($artifactPath) > 0
                    && ($ciphertextSha === '' || hash_equals($ciphertextSha, (string) hash_file('sha256', $artifactPath)))
                )
                : ($artifactPath !== '' && is_file($artifactPath) && hash_equals($expectedSha, (string) hash_file('sha256', $artifactPath)));

            if (
                $createdAt !== null
                && $createdAt->greaterThanOrEqualTo($cutoff)
                && ($data['wal_safe'] ?? false) === true
                && ($data['integrity_check'] ?? null) === 'ok'
                && (int) ($data['foreign_key_violations'] ?? -1) === 0
                && $expectedSha !== ''
                && $hashMatches
            ) {
                return;
            }
        }

        throw new RuntimeException(
            "Backup readiness check failed: no fresh (<= {$rpoHours}h), integrity-verified SQLite backup artifact matches its manifest SHA-256 in [{$backupDir}]."
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function reconcile(
        Connection $connection,
        string $migration,
        string $direction,
        ?string $token = null,
        ?string $operator = null,
        ?int $batchOverride = null,
    ): array {
        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException('db:sqlite-reconcile-migration supports sqlite connections only.');
        }

        if (! in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeException("Invalid direction [{$direction}]. Expected 'up' or 'down'.");
        }

        $this->releaseLock();
        $this->acquireLock($connection);

        try {
            if ((int) $connection->scalar('PRAGMA foreign_keys') !== 1) {
                throw new RuntimeException('Reconciliation failed: PRAGMA foreign_keys must be 1.');
            }

            $tempTables = $connection->select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '__temp__%'"
            );
            if ($tempTables !== []) {
                throw new RuntimeException('Reconciliation aborted: leftover __temp__* tables detected.');
            }

            $this->assertSqliteIntegrityHealthy($connection);

            if (! $this->tableExists($connection, 'migration_commit_receipts') || ! $this->tableExists($connection, 'migrations')) {
                throw new RuntimeException('Reconciliation failed: migrations and migration_commit_receipts tables are required.');
            }

            $this->assertNoDuplicateMigrationRecords($connection);

            $inProgress = $connection->table('migration_commit_receipts')
                ->where('migration', $migration)
                ->where('status', 'in_progress')
                ->first();
            if ($inProgress !== null) {
                throw new RuntimeException(
                    "Reconciliation aborted: [{$migration}] has an in_progress operation (token: {$inProgress->operation_token}). Restore from backup instead."
                );
            }

            $latest = $connection->table('migration_commit_receipts')
                ->where('migration', $migration)
                ->orderByDesc('id')
                ->first();

            if ($latest === null) {
                throw new RuntimeException("Reconciliation aborted: no commit receipt found for [{$migration}].");
            }

            if ($latest->status !== 'committed') {
                throw new RuntimeException(
                    "Reconciliation aborted: latest receipt for [{$migration}] has status [{$latest->status}], expected [committed]."
                );
            }

            if ($latest->direction !== $direction) {
                throw new RuntimeException(
                    "Reconciliation aborted: latest receipt for [{$migration}] is for [{$latest->direction}], not [{$direction}]."
                );
            }

            if ($token !== null && ! hash_equals((string) $latest->operation_token, $token)) {
                throw new RuntimeException(
                    "Reconciliation aborted: provided token [{$token}] does not match latest receipt token [{$latest->operation_token}] (stale receipt rejected)."
                );
            }

            $filePath = database_path("migrations/{$migration}.php");
            if (is_file($filePath) && $latest->checksum !== null) {
                $actualChecksum = (string) hash_file('sha256', $filePath);
                if (! hash_equals((string) $latest->checksum, $actualChecksum)) {
                    throw new RuntimeException(
                        "Reconciliation aborted: source checksum mismatch for [{$migration}]. Expected [{$latest->checksum}], got [{$actualChecksum}]."
                    );
                }
            }

            $existsInMigrations = $connection->table('migrations')->where('migration', $migration)->exists();
            if ($direction === 'up' && $existsInMigrations) {
                throw new RuntimeException("Reconciliation aborted: [{$migration}] is already recorded in migrations table.");
            }
            if ($direction === 'down' && ! $existsInMigrations) {
                throw new RuntimeException("Reconciliation aborted: [{$migration}] is not present in migrations table.");
            }

            $pdo = $connection->getPdo();
            $pdo->exec('BEGIN IMMEDIATE');
            $now = now()->format('Y-m-d H:i:s');
            $batch = null;

            try {
                if ($direction === 'up') {
                    $batch = $batchOverride ?? ($latest->intended_batch ? (int) $latest->intended_batch : (((int) ($connection->table('migrations')->max('batch') ?? 0)) + 1));
                    $connection->table('migrations')->insert([
                        'migration' => $migration,
                        'batch' => $batch,
                    ]);
                } else {
                    $connection->table('migrations')->where('migration', $migration)->delete();
                }

                $connection->table('migration_commit_receipts')
                    ->where('id', $latest->id)
                    ->update([
                        'status' => 'reconciled',
                        'reconciled_at' => $now,
                        'reconciled_by' => $operator ?? 'cli',
                        'updated_at' => $now,
                    ]);

                $pdo->exec('COMMIT');
            } catch (Throwable $e) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Best-effort rollback.
                }
                throw $e;
            }

            return [
                'status' => 'reconciled',
                'migration' => $migration,
                'direction' => $direction,
                'batch' => $batch,
                'operation_token' => $latest->operation_token,
            ];
        } finally {
            $this->releaseLock();
        }
    }

    public function acquireLock(Connection $connection): void
    {
        $dbPath = (string) $connection->getDatabaseName();
        $lockPath = storage_path('framework/sqlite-mig-'.sha1($dbPath).'.lock');
        File::ensureDirectoryExists(dirname($lockPath));

        $handle = @fopen($lockPath, 'c+');
        if ($handle === false) {
            throw new RuntimeException("Unable to open migration lock file [{$lockPath}].");
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            @fclose($handle);
            throw new RuntimeException(
                'SQLite migration lock contention: another migration or reconciliation operation is currently in progress.'
            );
        }

        $this->lockHandle = $handle;
        $this->lockDbPath = $dbPath;
    }

    public function releaseLock(): void
    {
        if (is_resource($this->lockHandle)) {
            @flock($this->lockHandle, LOCK_UN);
            @fclose($this->lockHandle);
        }

        $this->lockHandle = null;
        $this->lockDbPath = null;
        $this->batchLockActive = false;
    }

    public function lockFilePathFor(Connection $connection): string
    {
        return storage_path('framework/sqlite-mig-'.sha1((string) $connection->getDatabaseName()).'.lock');
    }

    private function assertSqliteIntegrityHealthy(Connection $connection): void
    {
        $fkViolations = $connection->select('PRAGMA foreign_key_check');
        if ($fkViolations !== []) {
            throw new RuntimeException(
                'SQLite integrity check failed: PRAGMA foreign_key_check returned '.count($fkViolations).' violation(s).'
            );
        }

        $integrityRows = $connection->select('PRAGMA integrity_check');
        if (count($integrityRows) !== 1 || (($integrityRows[0]->integrity_check ?? null) !== 'ok')) {
            throw new RuntimeException('SQLite integrity check failed: PRAGMA integrity_check did not return ok.');
        }
    }

    private function assertNoDuplicateMigrationRecords(Connection $connection): void
    {
        $duplicates = $connection->select(
            'SELECT migration, COUNT(*) AS cnt FROM migrations GROUP BY migration HAVING cnt > 1'
        );
        if ($duplicates !== []) {
            $names = implode(', ', array_map(static fn ($row): string => (string) $row->migration, $duplicates));
            throw new RuntimeException(
                "Duplicate migration records detected in migrations table: [{$names}]."
            );
        }
    }

    private function tableExists(Connection $connection, string $table): bool
    {
        return $connection->selectOne(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
            [$table]
        ) !== null;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function isPretendingOption(array $options): bool
    {
        return (bool) ($options['pretend'] ?? false);
    }
}

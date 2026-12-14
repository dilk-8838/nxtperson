<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SqliteMigrationSafety
{
    private const IDENTIFIER_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    /**
     * @var array{
     *     migration: string,
     *     direction: string,
     *     checksum: string|null,
     *     intended_batch: int|null,
     *     operation_token: string,
     *     require_receipt: bool
     * }|null
     */
    private static ?array $activeOperation = null;

    /**
     * @param  array{
     *     migration: string,
     *     direction: string,
     *     checksum: string|null,
     *     intended_batch: int|null,
     *     operation_token: string,
     *     require_receipt: bool
     * }  $context
     */
    public static function beginOperationContext(array $context): void
    {
        self::$activeOperation = $context;
    }

    public static function clearOperationContext(): void
    {
        self::$activeOperation = null;
    }

    public static function hasActiveOperationContext(): bool
    {
        return self::$activeOperation !== null;
    }

    /**
     * @return array{
     *     migration: string,
     *     direction: string,
     *     checksum: string|null,
     *     intended_batch: int|null,
     *     operation_token: string,
     *     require_receipt: bool
     * }|null
     */
    public static function activeOperation(): ?array
    {
        return self::$activeOperation;
    }

    /**
     * Execute a SQLite schema rebuild atomically with foreign_keys = OFF inside BEGIN IMMEDIATE,
     * verifying preserved schema objects, foreign_key_check, and integrity_check before COMMIT.
     */
    public static function runAtomicRebuild(
        Closure $callback,
        ?string $connectionName = null,
        bool $verifyPreservedObjects = true,
    ): void {
        $connection = DB::connection($connectionName);

        if ($connection->getDriverName() !== 'sqlite') {
            throw new RuntimeException(
                "SqliteMigrationSafety::runAtomicRebuild requires an sqlite connection, got [{$connection->getDriverName()}]."
            );
        }

        if ($connection->pretending()) {
            $callback($connection);

            return;
        }

        $pdo = $connection->getPdo();

        if ($connection->transactionLevel() !== 0 || $pdo->inTransaction()) {
            throw new RuntimeException(
                'SqliteMigrationSafety::runAtomicRebuild cannot run inside an active transaction.'
            );
        }

        if ((int) $connection->scalar('PRAGMA foreign_keys') !== 1) {
            throw new RuntimeException(
                'SqliteMigrationSafety::runAtomicRebuild requires PRAGMA foreign_keys = 1 at entry.'
            );
        }

        $caughtException = null;
        $inLocalTransaction = false;

        try {
            $pdo->exec('PRAGMA foreign_keys = 0');

            if ((int) $connection->scalar('PRAGMA foreign_keys') !== 0) {
                throw new RuntimeException(
                    'Failed to disable PRAGMA foreign_keys prior to BEGIN IMMEDIATE.'
                );
            }

            $pdo->exec('BEGIN IMMEDIATE');
            $inLocalTransaction = true;

            $snapshot = $verifyPreservedObjects
                ? self::captureSchemaSnapshot($connection)
                : null;

            $callback($connection);

            if ((int) $connection->scalar('PRAGMA foreign_keys') !== 0) {
                throw new RuntimeException(
                    'PRAGMA foreign_keys was unexpectedly re-enabled during atomic rebuild.'
                );
            }

            if ($snapshot !== null) {
                self::verifySchemaSnapshot($connection, $snapshot);
            }

            $fkViolations = $connection->select('PRAGMA foreign_key_check');
            if ($fkViolations !== []) {
                throw new RuntimeException(
                    'PRAGMA foreign_key_check failed after schema rebuild with '.count($fkViolations).' violation(s).'
                );
            }

            $integrityRows = $connection->select('PRAGMA integrity_check');
            if (
                count($integrityRows) !== 1
                || (($integrityRows[0]->integrity_check ?? null) !== 'ok')
            ) {
                throw new RuntimeException('PRAGMA integrity_check failed after schema rebuild.');
            }

            self::recordAtomicCommitReceipt($connection);

            $pdo->exec('COMMIT');
            $inLocalTransaction = false;
        } catch (Throwable $e) {
            $caughtException = $e;

            if ($inLocalTransaction) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Best-effort rollback before restoring foreign_keys.
                }
                $inLocalTransaction = false;
            }

            self::markActiveOperationRolledBack($connection);

            throw $e;
        } finally {
            if ($inLocalTransaction) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Best-effort rollback before restoring foreign_keys.
                }
            }

            try {
                $pdo->exec('PRAGMA foreign_keys = 1');

                if ((int) $connection->scalar('PRAGMA foreign_keys') !== 1) {
                    throw new RuntimeException(
                        'Failed to restore PRAGMA foreign_keys = 1 after atomic rebuild.'
                    );
                }
            } catch (Throwable $restoreException) {
                if ($caughtException !== null) {
                    throw new RuntimeException(
                        'Failed to restore PRAGMA foreign_keys = 1 after rollback: '.$restoreException->getMessage(),
                        0,
                        $caughtException
                    );
                }

                throw $restoreException;
            }
        }
    }

    /**
     * Drop a partial index before rebuilding a table and recreate it afterward.
     */
    public static function rebuildWithPartialIndex(
        Connection $connection,
        string $table,
        string $indexName,
        string $createIndexSql,
        Closure $callback,
        bool $createIfMissing = false,
        bool $assumeExistsWhenPretending = false,
    ): void {
        self::assertValidIdentifier($table, 'table');
        self::assertValidIdentifier($indexName, 'index');

        if ($connection->getDriverName() !== 'sqlite') {
            $callback($connection);

            return;
        }

        if ($connection->pretending()) {
            $connection->statement("DROP INDEX IF EXISTS \"{$indexName}\"");

            $callback($connection);

            if ($createIfMissing || $assumeExistsWhenPretending) {
                $connection->statement($createIndexSql);
            }

            return;
        }

        $existing = $connection->selectOne(
            "SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = ? AND name = ?",
            [$table, $indexName]
        );
        $existedBefore = $existing !== null;

        $connection->statement("DROP INDEX IF EXISTS \"{$indexName}\"");

        $callback($connection);

        if ($existedBefore || $createIfMissing) {
            $connection->statement($createIndexSql);
        }
    }

    private static function assertValidIdentifier(string $identifier, string $kind): void
    {
        if (preg_match(self::IDENTIFIER_PATTERN, $identifier) !== 1) {
            throw new InvalidArgumentException("Invalid SQLite {$kind} identifier [{$identifier}].");
        }
    }

    /**
     * @return array{
     *     tables: array<string, true>,
     *     triggers: array<string, array{tbl_name: string, sql: string}>,
     *     partial_indexes: array<string, array<string, string>>,
     *     expression_indexes: array<string, array<string, string>>,
     *     checks: array<string, array<int, string>>
     * }
     */
    private static function captureSchemaSnapshot(Connection $connection): array
    {
        $tableRows = $connection->select(
            "SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
        );

        $tables = [];
        $partialIndexes = [];
        $expressionIndexes = [];
        $checks = [];

        foreach ($tableRows as $tableRow) {
            $tableName = (string) $tableRow->name;
            $tables[$tableName] = true;
            $checks[$tableName] = self::extractCheckClauses((string) ($tableRow->sql ?? ''));

            $indexList = $connection->select("PRAGMA index_list(\"{$tableName}\")");
            foreach ($indexList as $indexInfo) {
                $indexName = (string) $indexInfo->name;
                $indexMaster = $connection->selectOne(
                    "SELECT sql FROM sqlite_master WHERE type = 'index' AND name = ?",
                    [$indexName]
                );

                if ($indexMaster === null || $indexMaster->sql === null) {
                    continue;
                }

                $normalizedSql = self::normalizeSql((string) $indexMaster->sql);

                if ((int) $indexInfo->partial === 1) {
                    $partialIndexes[$tableName][$indexName] = $normalizedSql;
                }

                $columns = $connection->select("PRAGMA index_info(\"{$indexName}\")");
                foreach ($columns as $col) {
                    if ($col->name === null) {
                        $expressionIndexes[$tableName][$indexName] = $normalizedSql;
                        break;
                    }
                }
            }
        }

        $triggerRows = $connection->select(
            "SELECT name, tbl_name, sql FROM sqlite_master WHERE type = 'trigger' AND tbl_name NOT LIKE 'sqlite_%'"
        );

        $triggers = [];
        foreach ($triggerRows as $triggerRow) {
            if ($triggerRow->sql === null) {
                continue;
            }
            $triggers[(string) $triggerRow->name] = [
                'tbl_name' => (string) $triggerRow->tbl_name,
                'sql' => self::normalizeSql((string) $triggerRow->sql),
            ];
        }

        return [
            'tables' => $tables,
            'triggers' => $triggers,
            'partial_indexes' => $partialIndexes,
            'expression_indexes' => $expressionIndexes,
            'checks' => $checks,
        ];
    }

    /**
     * @param  array{
     *     tables: array<string, true>,
     *     triggers: array<string, array{tbl_name: string, sql: string}>,
     *     partial_indexes: array<string, array<string, string>>,
     *     expression_indexes: array<string, array<string, string>>,
     *     checks: array<string, array<int, string>>
     * }  $before
     */
    private static function verifySchemaSnapshot(Connection $connection, array $before): void
    {
        $after = self::captureSchemaSnapshot($connection);

        foreach ($before['triggers'] as $triggerName => $triggerMeta) {
            $tableName = $triggerMeta['tbl_name'];
            if (! isset($after['tables'][$tableName])) {
                continue;
            }

            if (
                ! isset($after['triggers'][$triggerName])
                || $after['triggers'][$triggerName]['tbl_name'] !== $tableName
                || $after['triggers'][$triggerName]['sql'] !== $triggerMeta['sql']
            ) {
                throw new RuntimeException(
                    "Preserved trigger [{$triggerName}] on table [{$tableName}] was lost or altered during rebuild."
                );
            }
        }

        foreach ($before['partial_indexes'] as $tableName => $indexes) {
            if (! isset($after['tables'][$tableName])) {
                continue;
            }

            foreach ($indexes as $indexName => $expectedSql) {
                if (($after['partial_indexes'][$tableName][$indexName] ?? null) !== $expectedSql) {
                    throw new RuntimeException(
                        "Preserved partial index [{$indexName}] on table [{$tableName}] was lost or altered during rebuild."
                    );
                }
            }
        }

        foreach ($before['expression_indexes'] as $tableName => $indexes) {
            if (! isset($after['tables'][$tableName])) {
                continue;
            }

            foreach ($indexes as $indexName => $expectedSql) {
                if (($after['expression_indexes'][$tableName][$indexName] ?? null) !== $expectedSql) {
                    throw new RuntimeException(
                        "Preserved expression index [{$indexName}] on table [{$tableName}] was lost or altered during rebuild."
                    );
                }
            }
        }

        foreach ($before['checks'] as $tableName => $expectedChecks) {
            if (! isset($after['tables'][$tableName])) {
                continue;
            }

            $afterChecks = $after['checks'][$tableName] ?? [];
            foreach ($expectedChecks as $checkSql) {
                if (! in_array($checkSql, $afterChecks, true)) {
                    throw new RuntimeException(
                        "Preserved CHECK constraint [{$checkSql}] on table [{$tableName}] was lost or altered during rebuild."
                    );
                }
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private static function extractCheckClauses(string $createTableSql): array
    {
        if ($createTableSql === '') {
            return [];
        }

        $clauses = [];
        $length = strlen($createTableSql);
        $i = 0;

        while ($i < $length) {
            $ch = $createTableSql[$i];

            if ($ch === "'" || $ch === '"') {
                $i = self::skipQuoted($createTableSql, $i, $ch);

                continue;
            }

            if (
                stripos(substr($createTableSql, $i, 5), 'CHECK') === 0
                && ($i === 0 || ! ctype_alnum($createTableSql[$i - 1]) && $createTableSql[$i - 1] !== '_')
            ) {
                $j = $i + 5;
                while ($j < $length && ctype_space($createTableSql[$j])) {
                    $j++;
                }

                if ($j < $length && $createTableSql[$j] === '(') {
                    $depth = 0;
                    $start = $i;
                    $k = $j;

                    while ($k < $length) {
                        $c = $createTableSql[$k];
                        if ($c === "'" || $c === '"') {
                            $k = self::skipQuoted($createTableSql, $k, $c);

                            continue;
                        }
                        if ($c === '(') {
                            $depth++;
                        } elseif ($c === ')') {
                            $depth--;
                            if ($depth === 0) {
                                $clauses[] = self::normalizeSql(substr($createTableSql, $start, $k - $start + 1));
                                $i = $k + 1;
                                break;
                            }
                        }
                        $k++;
                    }

                    if ($depth === 0) {
                        continue;
                    }
                }
            }

            $i++;
        }

        return $clauses;
    }

    private static function skipQuoted(string $sql, int $start, string $quote): int
    {
        $length = strlen($sql);
        $i = $start + 1;

        while ($i < $length) {
            if ($sql[$i] === $quote) {
                if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                    $i += 2;

                    continue;
                }

                return $i + 1;
            }
            $i++;
        }

        return $length;
    }

    private static function normalizeSql(string $sql): string
    {
        return (string) preg_replace('/\s+/', ' ', trim($sql));
    }

    private static function recordAtomicCommitReceipt(Connection $connection): void
    {
        if (self::$activeOperation === null) {
            return;
        }

        $hasReceiptTable = $connection->selectOne(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'migration_commit_receipts'"
        ) !== null;

        if (! $hasReceiptTable) {
            if (self::$activeOperation['require_receipt']) {
                throw new RuntimeException(
                    'SqliteMigrationSafety::runAtomicRebuild requires migration_commit_receipts table during protected migration execution.'
                );
            }

            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $updated = $connection->table('migration_commit_receipts')
            ->where('operation_token', self::$activeOperation['operation_token'])
            ->update([
                'status' => 'committed',
                'committed_at' => $now,
                'updated_at' => $now,
            ]);

        if ($updated === 0) {
            $connection->table('migration_commit_receipts')->insert([
                'migration' => self::$activeOperation['migration'],
                'direction' => self::$activeOperation['direction'],
                'checksum' => self::$activeOperation['checksum'],
                'intended_batch' => self::$activeOperation['intended_batch'],
                'operation_token' => self::$activeOperation['operation_token'],
                'status' => 'committed',
                'committed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private static function markActiveOperationRolledBack(Connection $connection): void
    {
        if (self::$activeOperation === null) {
            return;
        }

        try {
            $hasReceiptTable = $connection->selectOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'migration_commit_receipts'"
            ) !== null;

            if (! $hasReceiptTable) {
                return;
            }

            $connection->table('migration_commit_receipts')
                ->where('operation_token', self::$activeOperation['operation_token'])
                ->where('status', 'in_progress')
                ->update([
                    'status' => 'rolled_back',
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                ]);
        } catch (Throwable) {
            // Preserve original rollback exception.
        }
    }
}

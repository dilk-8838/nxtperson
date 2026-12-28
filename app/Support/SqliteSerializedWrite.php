<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use ReflectionProperty;
use Throwable;

class SqliteSerializedWrite
{
    /**
     * Tracks connections currently inside a top-level SQLite BEGIN IMMEDIATE transaction.
     *
     * @var array<string, int>
     */
    private static array $immediateDepth = [];

    private static ?ReflectionProperty $transactionsProp = null;

    /**
     * Execute a write transaction using SQLite BEGIN IMMEDIATE when at top level
     * so concurrent connections serialize before reading state.
     */
    public static function run(callable $callback, ?string $connection = null): mixed
    {
        $conn = DB::connection($connection);
        $connName = (string) ($conn->getName() ?? 'default');
        $currentDepth = self::$immediateDepth[$connName] ?? 0;

        if ($conn->getDriverName() === 'sqlite' && $currentDepth === 0 && $conn->transactionLevel() === 0 && ! $conn->getPdo()->inTransaction()) {
            $pdo = $conn->getPdo();
            $manager = app()->bound('db.transactions') ? app('db.transactions') : null;

            // Bounded retry ONLY on initial BEGIN IMMEDIATE lock acquisition (never retry $callback()).
            $attempts = 0;
            while (true) {
                try {
                    $pdo->exec('BEGIN IMMEDIATE');
                    break;
                } catch (Throwable $beginEx) {
                    $attempts++;
                    $msg = strtolower($beginEx->getMessage());
                    $code = (int) $beginEx->getCode();
                    $errorInfoCode = (property_exists($beginEx, 'errorInfo') && is_array($beginEx->errorInfo))
                        ? (int) ($beginEx->errorInfo[1] ?? 0)
                        : 0;
                    $isBusyOrLocked = in_array($code, [5, 6], true)
                        || in_array($errorInfoCode, [5, 6], true)
                        || str_contains($msg, 'locked')
                        || str_contains($msg, 'busy');

                    if ($attempts >= 3 || ! $isBusyOrLocked) {
                        throw $beginEx;
                    }
                    usleep(random_int(15000, 40000));
                }
            }

            self::$immediateDepth[$connName] = 1;
            self::setConnectionTransactionLevel($conn, 1);
            $manager?->begin($connName, 1);

            try {
                $result = $callback();
                $pdo->exec('COMMIT');
                unset(self::$immediateDepth[$connName]);
                self::setConnectionTransactionLevel($conn, 0);
                $manager?->commit($connName, 1, 0);

                return $result;
            } catch (Throwable $e) {
                unset(self::$immediateDepth[$connName]);
                self::setConnectionTransactionLevel($conn, 0);
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Connection may have already rolled back automatically (e.g. SQLITE_BUSY/constraint).
                }
                $manager?->rollback($connName, 0);

                throw $e;
            }
        }

        return $conn->transaction(\Closure::fromCallable($callback));
    }

    private static function setConnectionTransactionLevel(Connection $conn, int $level): void
    {
        if (self::$transactionsProp === null) {
            self::$transactionsProp = new ReflectionProperty(Connection::class, 'transactions');
        }

        self::$transactionsProp->setValue($conn, $level);
    }
}

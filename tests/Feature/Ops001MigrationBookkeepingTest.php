<?php

namespace Tests\Feature;

use App\Services\SqliteBackupService;
use App\Services\SqliteMigrationPreflightService;
use App\Support\SqliteMigrationSafety;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class Ops001MigrationBookkeepingTest extends TestCase
{
    public function test_receipt_infrastructure_initialization_atomic_commit_and_rollback(): void
    {
        $workDir = $this->createWorkDir('init_commit_rollback');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'bookkeeping.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053413_add_idempotency_payload_hash_to_shipments_table');

            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            $migrator->getRepository()->createRepository();

            // Pre-existing migrations table has no migration_commit_receipts yet;
            // running via Migrator must initialize receipt infrastructure before executing 053414.
            $m053414 = database_path('migrations/2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table.php');

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'insert into "__temp__purchase_orders"')) {
                    throw new RuntimeException('Injected fault before commit in 053414.');
                }
            });

            $injectFault = true;
            try {
                $migrator->run([$m053414]);
                $this->fail('Expected RuntimeException on injected fault.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Injected fault before commit', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            // Receipt infrastructure was initialized; failed migration rolled back both schema and receipt to rolled_back.
            $this->assertTrue(Schema::hasTable('migration_commit_receipts'));
            $this->assertNotNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'index' AND name = 'uq_migrations_migration'"));
            $this->assertFalse(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertSame('rolled_back', DB::table('migration_commit_receipts')->orderByDesc('id')->value('status'));

            // Retry cleanly commits both schema and 'committed' receipt, plus logs into migrations.
            $migrator->run([$m053414]);
            $this->assertTrue(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertTrue(DB::table('migrations')->where('migration', '2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table')->exists());
            $receipt = DB::table('migration_commit_receipts')->orderByDesc('id')->first();
            $this->assertSame('committed', $receipt->status);
            $this->assertSame('up', $receipt->direction);
            $this->assertNotEmpty($receipt->checksum);

            // Active operation context without migration_commit_receipts must fail closed (never silently skip).
            DB::statement('DROP TABLE migration_commit_receipts');
            SqliteMigrationSafety::beginOperationContext([
                'migration' => 'synthetic_missing_table',
                'direction' => 'up',
                'checksum' => null,
                'intended_batch' => 1,
                'operation_token' => 'tok-missing-table',
                'require_receipt' => true,
            ]);
            try {
                SqliteMigrationSafety::runAtomicRebuild(function (): void {
                    // no-op
                });
                $this->fail('Expected RuntimeException when migration_commit_receipts is missing under protected context.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('requires migration_commit_receipts', $e->getMessage());
            } finally {
                SqliteMigrationSafety::clearOperationContext();
            }
        } finally {
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_committed_but_unlogged_up_and_down_detection_global_preflight_and_reconciliation(): void
    {
        $workDir = $this->createWorkDir('unlogged_up_down');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'unlogged.sqlite';
        $blockLogInsert = false;
        $blockLogDelete = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053413_add_idempotency_payload_hash_to_shipments_table');

            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            $migrator->getRepository()->createRepository();

            $m053414Name = '2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table';
            $m053414Path = database_path("migrations/{$m053414Name}.php");
            $m18Path = database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');

            DB::beforeExecuting(function (string $query) use (&$blockLogInsert, &$blockLogDelete): void {
                if ($blockLogInsert && str_contains($query, 'insert into "migrations"')) {
                    throw new RuntimeException('Simulated crash between COMMIT and migrations.log().');
                }
                if ($blockLogDelete && str_contains($query, 'delete from "migrations"')) {
                    throw new RuntimeException('Simulated crash between down COMMIT and migrations.delete().');
                }
            });

            // 1. Simulate COMMIT -> migrations.log() crash on up()
            $blockLogInsert = true;
            try {
                $migrator->run([$m053414Path]);
                $this->fail('Expected simulated crash on migrations insert.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Simulated crash between COMMIT', $e->getMessage());
            } finally {
                $blockLogInsert = false;
            }

            $this->assertTrue(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertFalse(DB::table('migrations')->where('migration', $m053414Name)->exists());

            // 2. Global preflight must fail closed even before executing a DIFFERENT migration (m18)
            try {
                $migrator->run([$m18Path]);
                $this->fail('Expected global preflight to block subsequent unrelated migration.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($m053414Name, $e->getMessage());
                $this->assertStringContainsString('db:sqlite-reconcile-migration', $e->getMessage());
            }

            // 3. Global preflight must fail closed even when NO pending migrations are selected (NoPendingMigrations)
            try {
                Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_07_053413_add_idempotency_payload_hash_to_shipments_table.php', '--force' => true]);
                // 053413 isn't in migrations table yet; test NoPendingMigrations directly via empty-pending directory:
                $emptyDir = $workDir.DIRECTORY_SEPARATOR.'empty_migs';
                File::ensureDirectoryExists($emptyDir);
                $migrator->run([$emptyDir]);
                $this->fail('Expected NoPendingMigrations global preflight to fail closed.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($m053414Name, $e->getMessage());
            }

            // 4. Reconcile up() via Artisan command with batch preservation
            $upReceipt = DB::table('migration_commit_receipts')->where('migration', $m053414Name)->orderByDesc('id')->first();
            $exit = Artisan::call('db:sqlite-reconcile-migration', [
                'migration' => $m053414Name,
                '--direction' => 'up',
                '--token' => $upReceipt->operation_token,
                '--operator' => 'qa-op',
            ]);
            $this->assertSame(0, $exit);
            $this->assertSame(1, (int) DB::table('migrations')->where('migration', $m053414Name)->value('batch'));
            $this->assertSame('reconciled', DB::table('migration_commit_receipts')->where('id', $upReceipt->id)->value('status'));

            // 5. Simulate COMMIT -> migrations.delete() crash on down()
            $blockLogDelete = true;
            try {
                $migrator->rollback([database_path('migrations')]);
                $this->fail('Expected simulated crash on migrations delete.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Simulated crash between down COMMIT', $e->getMessage());
            } finally {
                $blockLogDelete = false;
            }

            $this->assertFalse(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertTrue(DB::table('migrations')->where('migration', $m053414Name)->exists());

            // 6. Global preflight rejects subsequent migration due to committed-but-unlogged down()
            try {
                $migrator->run([$m18Path]);
                $this->fail('Expected global preflight to detect unresolved down().');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('committed down()', $e->getMessage());
            }

            // 7. Stale token from up() cycle must be rejected!
            $staleExit = Artisan::call('db:sqlite-reconcile-migration', [
                'migration' => $m053414Name,
                '--direction' => 'down',
                '--token' => $upReceipt->operation_token,
            ]);
            $this->assertSame(1, $staleExit);

            // 8. Reconcile down() with current token succeeds, and repeated up/down/up cycle works cleanly
            $downReceipt = DB::table('migration_commit_receipts')->where('migration', $m053414Name)->orderByDesc('id')->first();
            $downExit = Artisan::call('db:sqlite-reconcile-migration', [
                'migration' => $m053414Name,
                '--direction' => 'down',
                '--token' => $downReceipt->operation_token,
                '--operator' => 'qa-op',
            ]);
            $this->assertSame(0, $downExit);
            $this->assertFalse(DB::table('migrations')->where('migration', $m053414Name)->exists());

            // Second up() + down() + up() cycle
            $migrator->run([$m053414Path]);
            $this->assertTrue(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $migrator->rollback([database_path('migrations')]);
            $this->assertFalse(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $migrator->run([$m053414Path]);
            $this->assertTrue(Schema::hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertGreaterThanOrEqual(4, DB::table('migration_commit_receipts')->where('migration', $m053414Name)->count());
        } finally {
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_checksum_mismatch_duplicate_migrations_concurrency_and_non_helper_interruption(): void
    {
        $workDir = $this->createWorkDir('guards');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'guards.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_052445_add_grn_line_item_id_to_purchase_order_returns_table');

            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            $migrator->getRepository()->createRepository();

            $preflight = app(SqliteMigrationPreflightService::class);
            $preflight->ensureReceiptInfrastructure(DB::connection('sqlite'));

            // 1. UNIQUE(migration) rejects duplicate row
            DB::table('migrations')->insert(['migration' => 'dup_test_mig', 'batch' => 1]);
            try {
                DB::table('migrations')->insert(['migration' => 'dup_test_mig', 'batch' => 2]);
                $this->fail('Expected QueryException from uq_migrations_migration.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('UNIQUE', $e->getMessage());
            }

            // 2. Checksum mismatch rejection during reconciliation
            $m053414Name = '2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table';
            DB::table('migration_commit_receipts')->insert([
                'migration' => $m053414Name,
                'direction' => 'up',
                'checksum' => str_repeat('0', 64),
                'intended_batch' => 2,
                'operation_token' => 'tok-bad-checksum',
                'status' => 'committed',
                'committed_at' => '2026-12-08 10:00:00',
                'created_at' => '2026-12-08 10:00:00',
                'updated_at' => '2026-12-08 10:00:00',
            ]);
            try {
                $preflight->reconcile(DB::connection('sqlite'), $m053414Name, 'up', 'tok-bad-checksum');
                $this->fail('Expected checksum mismatch rejection.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('checksum mismatch', $e->getMessage());
            }
            DB::table('migration_commit_receipts')->where('operation_token', 'tok-bad-checksum')->delete();

            // 3. Non-helper migration (2026_12_07_053413) interruption detection + clean completion
            $m053413Name = '2026_12_07_053413_add_idempotency_payload_hash_to_shipments_table';
            $m053413Path = database_path("migrations/{$m053413Name}.php");

            // Simulate an interrupted non-helper in_progress row
            DB::table('migration_commit_receipts')->insert([
                'migration' => $m053413Name,
                'direction' => 'up',
                'checksum' => hash_file('sha256', $m053413Path),
                'intended_batch' => 2,
                'operation_token' => 'tok-nonhelper-hang',
                'status' => 'in_progress',
                'created_at' => '2026-12-08 10:00:00',
                'updated_at' => '2026-12-08 10:00:00',
            ]);
            try {
                $migrator->run([$m053413Path]);
                $this->fail('Expected global preflight to block interrupted non-helper operation.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('interrupted [up] operation detected', $e->getMessage());
            }
            DB::table('migration_commit_receipts')->where('operation_token', 'tok-nonhelper-hang')->delete();

            // Running 053413 normally via Migrator marks its receipt committed via MigrationEnded
            $migrator->run([$m053413Path]);
            $this->assertSame('committed', DB::table('migration_commit_receipts')->where('migration', $m053413Name)->orderByDesc('id')->value('status'));

            // 4. Concurrency lock contention protection
            $lockPath = $preflight->lockFilePathFor(DB::connection('sqlite'));
            File::ensureDirectoryExists(dirname($lockPath));
            $externalHandle = fopen($lockPath, 'c+');
            $this->assertIsResource($externalHandle);
            $this->assertTrue(flock($externalHandle, LOCK_EX | LOCK_NB));
            try {
                $preflight->acquireLock(DB::connection('sqlite'));
                $this->fail('Expected lock contention exception.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('lock contention', $e->getMessage());
            } finally {
                flock($externalHandle, LOCK_UN);
                fclose($externalHandle);
            }
        } finally {
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_backup_readiness_pretend_mode_and_fresh_42_migration_run(): void
    {
        $workDir = $this->createWorkDir('backup_pretend_fresh');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'fresh.sqlite';
        $backupDir = $workDir.DIRECTORY_SEPARATOR.'backups';
        $prevBackupEnabled = config('agritech.backup.enabled');
        $prevBackupPath = config('agritech.backup.storage_path');

        try {
            $this->bootDisposableSqlite($dbPath);

            // 1. Pretend mode must leave schema and migration_commit_receipts uncreated/unmutated
            Artisan::call('migrate', ['--pretend' => true, '--force' => true]);
            $this->assertFalse(Schema::hasTable('migration_commit_receipts'));
            $this->assertFalse(Schema::hasTable('users'));

            // 2. Fresh 42-migration run via Migrator
            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            if (! $migrator->repositoryExists()) {
                $migrator->getRepository()->createRepository();
            }
            $migrator->run([database_path('migrations')]);

            $totalFiles = count(glob(database_path('migrations/*.php')) ?: []);
            $this->assertSame($totalFiles, DB::table('migrations')->count());
            $this->assertTrue(Schema::hasTable('migration_commit_receipts'));
            $this->assertNotNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'index' AND name = 'uq_migrations_migration'"));

            // 3. Missing backup readiness must fail closed when --require-backup is set
            Config::set('agritech.backup.enabled', false);
            Config::set('agritech.backup.storage_path', $backupDir);
            $failExit = Artisan::call('db:sqlite-migration-preflight', ['--require-backup' => true]);
            $this->assertSame(1, $failExit);

            // 4. Create verified WAL-safe backup -> preflight passes -> test restoreToTarget()
            Config::set('agritech.backup.enabled', true);
            $backupService = app(SqliteBackupService::class);
            $backupResult = $backupService->createBackup($dbPath, $backupDir, true, null);
            $this->assertSame('ok', $backupResult['status']);

            $passExit = Artisan::call('db:sqlite-migration-preflight', ['--require-backup' => true]);
            $this->assertSame(0, $passExit, Artisan::output());

            // Mutate DB and restore from verified backup
            DB::table('users')->insert([
                'name' => 'Corrupted Row',
                'email' => 'corrupt@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'created_at' => '2026-12-09 10:00:00',
                'updated_at' => '2026-12-09 10:00:00',
            ]);
            DB::disconnect('sqlite');

            $restoreResult = $backupService->restoreToTarget($backupResult['path'], $dbPath, true);
            $this->assertSame('ok', $restoreResult['status']);

            $this->bootDisposableSqlite($dbPath);
            $this->assertFalse(DB::table('users')->where('email', 'corrupt@example.test')->exists());
            $this->assertSame($totalFiles, DB::table('migrations')->count());
        } finally {
            Config::set('agritech.backup.enabled', $prevBackupEnabled);
            Config::set('agritech.backup.storage_path', $prevBackupPath);
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_lock_release_after_exceptions_and_tampered_expired_backup_manifest_rejection(): void
    {
        $workDir = $this->createWorkDir('lock_and_manifest');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'lock_manifest.sqlite';
        $backupDir = $workDir.DIRECTORY_SEPARATOR.'backups';
        $prevBackupEnabled = config('agritech.backup.enabled');
        $prevBackupPath = config('agritech.backup.storage_path');

        try {
            $this->bootDisposableSqlite($dbPath);
            $preflight = app(SqliteMigrationPreflightService::class);
            $preflight->ensureReceiptInfrastructure(DB::connection('sqlite'));
            $lockPath = $preflight->lockFilePathFor(DB::connection('sqlite'));

            // 1. Reconcile failure must release advisory lock in finally
            try {
                $preflight->reconcile(DB::connection('sqlite'), 'non_existent_mig', 'up');
                $this->fail('Expected RuntimeException on missing migration receipt.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('migrations and migration_commit_receipts', $e->getMessage());
            }

            $probe1 = fopen($lockPath, 'c+');
            $this->assertIsResource($probe1);
            $this->assertTrue(flock($probe1, LOCK_EX | LOCK_NB), 'Lock must be released after reconcile() exception.');
            flock($probe1, LOCK_UN);
            fclose($probe1);

            // 2. Preflight failure (missing backup) must release advisory lock in finally
            Config::set('agritech.backup.enabled', false);
            Config::set('agritech.backup.storage_path', $backupDir);
            $failExit = Artisan::call('db:sqlite-migration-preflight', ['--require-backup' => true]);
            $this->assertSame(1, $failExit);

            $probe2 = fopen($lockPath, 'c+');
            $this->assertIsResource($probe2);
            $this->assertTrue(flock($probe2, LOCK_EX | LOCK_NB), 'Lock must be released after preflight exception.');
            flock($probe2, LOCK_UN);
            fclose($probe2);

            // 3. Unencrypted backup with tampered SHA-256 must be rejected
            Config::set('agritech.backup.enabled', true);
            $backupService = app(SqliteBackupService::class);
            $unenc = $backupService->createBackup($dbPath, $backupDir, false, null);
            $this->assertSame('ok', $unenc['status']);

            $manifestData = json_decode((string) file_get_contents($unenc['manifest_path']), true);
            $manifestData['sha256'] = str_repeat('a', 64);
            file_put_contents($unenc['manifest_path'], json_encode($manifestData, JSON_PRETTY_PRINT));

            $tamperExit = Artisan::call('db:sqlite-migration-preflight', ['--require-backup' => true]);
            $this->assertSame(1, $tamperExit);

            // 4. Expired manifest (> rpo_hours old) must be rejected even if SHA-256 matches
            $manifestData['sha256'] = hash_file('sha256', $unenc['path']);
            $manifestData['created_at'] = now()->subHours((int) config('agritech.backup.rpo_hours', 6) + 2)->toIso8601String();
            file_put_contents($unenc['manifest_path'], json_encode($manifestData, JSON_PRETTY_PRINT));

            $expiredExit = Artisan::call('db:sqlite-migration-preflight', ['--require-backup' => true]);
            $this->assertSame(1, $expiredExit);
        } finally {
            Config::set('agritech.backup.enabled', $prevBackupEnabled);
            Config::set('agritech.backup.storage_path', $prevBackupPath);
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function createWorkDir(string $suffix): string
    {
        $workDir = storage_path('app/ops001_bookkeeping_'.$suffix.'_'.uniqid());
        File::ensureDirectoryExists($workDir);

        return $workDir;
    }

    protected function bootDisposableSqlite(string $dbPath): void
    {
        touch($dbPath);
        DB::purge('sqlite');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        Config::set('database.connections.sqlite.foreign_key_constraints', true);
        DB::reconnect('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');
    }

    protected function runMigrationsUpTo(string $targetBaseName): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        foreach ($files as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            $migration = require $file;
            $migration->up();
            if ($base === $targetBaseName) {
                return;
            }
        }
        throw new RuntimeException("Unknown migration target: {$targetBaseName}");
    }
}

<?php

namespace Tests\Feature;

use App\Services\SqliteMigrationPreflightService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class Ops001Migration18CommercialPaymentsNullableTest extends TestCase
{
    public function test_migration_09_up_and_down_preserve_sec06_fixtures_and_partial_index(): void
    {
        $workDir = storage_path('app/ops001_m09_sec06_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m09_sec06.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_03_000008_create_inventory_ledger_tables');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedSec06PaymentFixtures($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, false);

            $beforePos = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeInvoices = DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            $migration09 = require database_path('migrations/2026_12_03_000009_create_finance_disputes_and_outbox_tables.php');
            $migration09->up();

            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforePos, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());

            $afterUpInvoices = DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCount(count($beforeInvoices), $afterUpInvoices);
            foreach ($beforeInvoices as $i => $row) {
                $this->assertSame($row, array_diff_key($afterUpInvoices[$i], array_flip(['goods_receipt_note_id', 'document_type'])));
                $this->assertNull($afterUpInvoices[$i]['goods_receipt_note_id']);
                $this->assertSame('commercial_invoice', $afterUpInvoices[$i]['document_type']);
            }

            $afterUpPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCount(count($beforePayments), $afterUpPayments);
            foreach ($beforePayments as $i => $row) {
                $this->assertSame($row, array_diff_key($afterUpPayments[$i], array_flip(['parent_payment_id', 'transaction_type', 'is_advance'])));
                $this->assertNull($afterUpPayments[$i]['parent_payment_id']);
                $this->assertSame('payment', $afterUpPayments[$i]['transaction_type']);
                $this->assertSame(0, (int) $afterUpPayments[$i]['is_advance']);
            }
            $this->assertSqliteHealthy();
            $this->assertSec06Enforcement($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, 'M09-UP');

            // Remove post-up test rows before down() and verify down() preserves remaining rows & partial index
            DB::table('commercial_payments')->where('payment_number', 'like', 'PAY-SEC06-M09-UP-%')->delete();

            $beforeDownInvoices = DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeDownPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            $migration09->down();

            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforePos, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeInvoices, DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSqliteHealthy();
            $this->assertSec06Enforcement($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, 'M09-DOWN');
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_09_pretend_mode_emits_drop_and_recreate_without_mutating_schema_or_data(): void
    {
        $workDir = storage_path('app/ops001_m09_pretend_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m09_pretend.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_03_000008_create_inventory_ledger_tables');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedSec06PaymentFixtures($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, false);

            $beforeObjects = DB::select("SELECT type, name, tbl_name, sql FROM sqlite_master WHERE type IN ('table','index','trigger') ORDER BY type, name");
            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            $migration09 = require database_path('migrations/2026_12_03_000009_create_finance_disputes_and_outbox_tables.php');

            $upQueries = collect(DB::pretend(fn () => $migration09->up()))->pluck('query')->all();
            $downQueries = collect(DB::pretend(fn () => $migration09->down()))->pluck('query')->all();

            foreach ([$upQueries, $downQueries] as $queries) {
                $joined = implode("\n", $queries);
                $this->assertStringContainsString('DROP INDEX IF EXISTS "unique_active_payment_ref"', $joined);
                $this->assertStringContainsString('CREATE UNIQUE INDEX IF NOT EXISTS unique_active_payment_ref ON commercial_payments (transaction_reference)', $joined);
                $this->assertStringContainsString("WHERE transaction_reference IS NOT NULL AND transaction_reference != '' AND status != 'rejected'", $joined);
            }

            // Schema and data remain completely unchanged after pretend
            $afterObjects = DB::select("SELECT type, name, tbl_name, sql FROM sqlite_master WHERE type IN ('table','index','trigger') ORDER BY type, name");
            $this->assertEquals($beforeObjects, $afterObjects);
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertFalse(DB::getSchemaBuilder()->hasTable('payment_allocations'));
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_bookkeeping_failure_boundary_between_commit_and_migrations_log(): void
    {
        $workDir = storage_path('app/ops001_bookkeeping_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'bookkeeping.sqlite';
        $injectBookkeepingFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            $migrator = app('migrator');
            $repository = $migrator->getRepository();
            if (! $repository->repositoryExists()) {
                $repository->createRepository();
            }

            $m18Name = '2026_12_07_164000_make_commercial_payments_invoice_id_nullable';
            $m18Path = database_path("migrations/{$m18Name}.php");

            // Simulate failure after schema COMMIT when Migrator logs into migrations table
            DB::beforeExecuting(function (string $query) use (&$injectBookkeepingFault): void {
                if ($injectBookkeepingFault && str_contains($query, 'insert into "migrations"')) {
                    throw new RuntimeException('Simulated bookkeeping write failure after schema COMMIT.');
                }
            });

            $injectBookkeepingFault = true;
            try {
                $migrator->runPending([$m18Path]);
                $this->fail('Expected RuntimeException during migrations repository log.');
            } catch (RuntimeException $e) {
                $this->assertSame('Simulated bookkeeping write failure after schema COMMIT.', $e->getMessage());
            } finally {
                $injectBookkeepingFault = false;
            }

            // Schema WAS committed (invoice_id is nullable), yet migrations table has NO record for M18
            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))->firstWhere('name', 'invoice_id');
            $this->assertSame(0, (int) $invoiceIdCol->notnull);
            $this->assertFalse(DB::table('migrations')->where('migration', $m18Name)->exists());
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();

            // Verify valid atomic commit receipt exists
            $receipt = DB::table('migration_commit_receipts')
                ->where('migration', $m18Name)
                ->orderByDesc('id')
                ->first();
            $this->assertNotNull($receipt);
            $this->assertSame('committed', $receipt->status);
            $this->assertSame('up', $receipt->direction);
            $this->assertNotEmpty($receipt->checksum);
            $this->assertNotEmpty($receipt->operation_token);

            $beforeRetryPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeRetryMigrationsCount = DB::table('migrations')->count();

            // Blind retry must fail closed with reconciliation guidance and must not mutate schema/rows/records
            try {
                $migrator->runPending([$m18Path]);
                $this->fail('Expected fail-closed preflight RuntimeException on blind retry.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($m18Name, $e->getMessage());
                $this->assertStringContainsString('db:sqlite-reconcile-migration', $e->getMessage());
            }

            $this->assertSame($beforeRetryPayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeRetryMigrationsCount, DB::table('migrations')->count());
            $this->assertFalse(DB::table('migrations')->where('migration', $m18Name)->exists());

            // Authorized reconciliation command restores the migration record & marks receipt reconciled
            $reconcileExit = Artisan::call('db:sqlite-reconcile-migration', [
                'migration' => $m18Name,
                '--direction' => 'up',
                '--token' => $receipt->operation_token,
                '--operator' => 'm18-boundary-test',
            ]);
            $this->assertSame(0, $reconcileExit);
            $this->assertTrue(DB::table('migrations')->where('migration', $m18Name)->exists());
            $this->assertSame(1, (int) DB::table('migrations')->where('migration', $m18Name)->value('batch'));
            $this->assertSame(1, DB::table('migrations')->where('migration', $m18Name)->count());

            $reconciledReceipt = DB::table('migration_commit_receipts')->where('id', $receipt->id)->first();
            $this->assertSame('reconciled', $reconciledReceipt->status);
            $this->assertNotEmpty($reconciledReceipt->reconciled_at);
            $this->assertSame('m18-boundary-test', $reconciledReceipt->reconciled_by);

            // Repeated reconciliation must fail closed and cannot create duplicate records
            $repeatExit = Artisan::call('db:sqlite-reconcile-migration', [
                'migration' => $m18Name,
                '--direction' => 'up',
                '--token' => $receipt->operation_token,
            ]);
            $this->assertSame(1, $repeatExit);
            $this->assertSame(1, DB::table('migrations')->where('migration', $m18Name)->count());
            $this->assertSqliteHealthy();
        } finally {
            $injectBookkeepingFault = false;
            app(SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_18_up_preserves_data_enforces_schema_allows_advance_payments_and_preserves_partial_unique_index(): void
    {
        $workDir = storage_path('app/ops001_m18_up_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m18_up.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedPaymentsAndAllocations($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2);
            $this->seedSec06PaymentFixtures($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, false);

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            // Run Migration 18
            $migration18 = require database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');
            $migration18->up();

            // A. Schema verification
            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))
                ->firstWhere('name', 'invoice_id');
            $this->assertNotNull($invoiceIdCol);
            $this->assertSame(0, (int) $invoiceIdCol->notnull, 'commercial_payments.invoice_id should be nullable.');

            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));

            $paymentFkTables = collect(DB::select("PRAGMA foreign_key_list('commercial_payments')"))->pluck('table')->all();
            $this->assertContains('invoices', $paymentFkTables);
            $this->assertContains('purchase_orders', $paymentFkTables);

            $allocFkTables = collect(DB::select("PRAGMA foreign_key_list('payment_allocations')"))->pluck('table')->all();
            $this->assertContains('commercial_payments', $allocFkTables);
            $this->assertContains('invoices', $allocFkTables);
            $this->assertSqliteHealthy();

            // B. Data preservation
            $afterPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $afterAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertSame($beforePayments, $afterPayments);
            $this->assertSame($beforeAllocations, $afterAllocations);

            // C. Advance payments (invoice_id = NULL)
            $advanceId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-ADV-100',
                'transaction_type' => 'advance',
                'is_advance' => true,
                'invoice_id' => null,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '1500.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-ADV-100',
                'payment_date' => '2026-12-07',
                'status' => 'pending_verification',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->assertDatabaseHas('commercial_payments', ['id' => $advanceId, 'invoice_id' => null, 'transaction_reference' => 'UTR-ADV-100']);

            // Existing invoice-linked payments remain unchanged
            $linkedAfter = DB::table('commercial_payments')->whereNotNull('invoice_id')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertSame($beforePayments, $linkedAfter);

            // D. Partial unique index enforcement
            // Duplicate active reference must fail
            try {
                DB::table('commercial_payments')->insert([
                    'payment_number' => 'PAY-DUP-1',
                    'transaction_type' => 'payment',
                    'is_advance' => false,
                    'invoice_id' => $invoiceId1,
                    'purchase_order_id' => $poId,
                    'payer_user_id' => $buyerId,
                    'recipient_user_id' => $sellerId,
                    'amount' => '100.00',
                    'payment_method' => 'bank_transfer_neft',
                    'transaction_reference' => 'UTR-VERIFIED-1',
                    'payment_date' => '2026-12-07',
                    'status' => 'pending_verification',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Expected QueryException for duplicate active transaction_reference.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
            }

            // Permitted references under predicate: rejected status, NULL, and empty string ''
            DB::table('commercial_payments')->insert([
                [
                    'payment_number' => 'PAY-PERM-REJ',
                    'transaction_type' => 'payment',
                    'is_advance' => false,
                    'invoice_id' => $invoiceId1,
                    'purchase_order_id' => $poId,
                    'payer_user_id' => $buyerId,
                    'recipient_user_id' => $sellerId,
                    'amount' => '100.00',
                    'payment_method' => 'bank_transfer_neft',
                    'transaction_reference' => 'UTR-VERIFIED-1',
                    'payment_date' => '2026-12-07',
                    'status' => 'rejected',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'payment_number' => 'PAY-PERM-REJ-REUSE',
                    'transaction_type' => 'payment',
                    'is_advance' => false,
                    'invoice_id' => $invoiceId2,
                    'purchase_order_id' => $poId,
                    'payer_user_id' => $buyerId,
                    'recipient_user_id' => $sellerId,
                    'amount' => '100.00',
                    'payment_method' => 'bank_transfer_neft',
                    'transaction_reference' => 'UTR-REJECTED-1',
                    'payment_date' => '2026-12-07',
                    'status' => 'verified',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'payment_number' => 'PAY-PERM-NULL-2',
                    'transaction_type' => 'payment',
                    'is_advance' => false,
                    'invoice_id' => null,
                    'purchase_order_id' => $poId,
                    'payer_user_id' => $buyerId,
                    'recipient_user_id' => $sellerId,
                    'amount' => '50.00',
                    'payment_method' => 'offline_cash',
                    'transaction_reference' => null,
                    'payment_date' => '2026-12-07',
                    'status' => 'verified',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'payment_number' => 'PAY-PERM-EMPTY-2',
                    'transaction_type' => 'payment',
                    'is_advance' => false,
                    'invoice_id' => null,
                    'purchase_order_id' => $poId,
                    'payer_user_id' => $buyerId,
                    'recipient_user_id' => $sellerId,
                    'amount' => '50.00',
                    'payment_method' => 'offline_cash',
                    'transaction_reference' => '',
                    'payment_date' => '2026-12-07',
                    'status' => 'verified',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $this->assertSame(17, DB::table('commercial_payments')->count());
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_18_down_restores_not_null_when_no_null_rows_exist(): void
    {
        $workDir = storage_path('app/ops001_m18_down_clean_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m18_down_clean.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedPaymentsAndAllocations($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2);
            $this->seedSec06PaymentFixtures($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, false);

            $migration18 = require database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');
            $migration18->up();

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            $migration18->down();

            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))
                ->firstWhere('name', 'invoice_id');
            $this->assertNotNull($invoiceIdCol);
            $this->assertSame(1, (int) $invoiceIdCol->notnull, 'commercial_payments.invoice_id should be restored to NOT NULL.');
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSqliteHealthy();

            $afterPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $afterAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertSame($beforePayments, $afterPayments);
            $this->assertSame($beforeAllocations, $afterAllocations);

            $this->assertSec06Enforcement($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, 'M18-DOWN');
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_18_down_aborts_when_advance_payment_exists_without_changing_data_or_schema(): void
    {
        $workDir = storage_path('app/ops001_m18_down_guard_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m18_down_guard.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedPaymentsAndAllocations($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2);

            $migration18 = require database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');
            $migration18->up();

            DB::table('commercial_payments')->insert([
                'payment_number' => 'PAY-ADV-BLOCK-DOWN',
                'transaction_type' => 'advance',
                'is_advance' => true,
                'invoice_id' => null,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '750.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-ADV-GUARD',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            try {
                $migration18->down();
                $this->fail('Expected RuntimeException when rolling back with invoice_id = NULL rows.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('invoice_id = NULL', $e->getMessage());
            }

            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))
                ->firstWhere('name', 'invoice_id');
            $this->assertNotNull($invoiceIdCol);
            $this->assertSame(0, (int) $invoiceIdCol->notnull);

            $afterPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $afterAllocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertSame($beforePayments, $afterPayments);
            $this->assertSame($beforeAllocations, $afterAllocations);
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_18_rolls_back_atomically_on_fault_before_index_restoration_and_allows_clean_retry(): void
    {
        $workDir = storage_path('app/ops001_m18_fault_idx_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m18_fault_idx.sqlite';
        $injectFault = true;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedPaymentsAndAllocations($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2);
            $this->seedSec06PaymentFixtures($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2, false);

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if (
                    $injectFault
                    && str_contains($query, 'CREATE UNIQUE INDEX')
                    && str_contains($query, 'unique_active_payment_ref')
                ) {
                    throw new RuntimeException('Injected fault before index restoration.');
                }
            });

            $migration18 = require database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');

            try {
                $migration18->up();
                $this->fail('Expected injected fault before index restoration.');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault before index restoration.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))->firstWhere('name', 'invoice_id');
            $this->assertSame(1, (int) $invoiceIdCol->notnull);
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();

            // Clean retry succeeds
            $migration18->up();
            $invoiceIdColAfter = collect(DB::select("PRAGMA table_info('commercial_payments')"))->firstWhere('name', 'invoice_id');
            $this->assertSame(0, (int) $invoiceIdColAfter->notnull);
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSqliteHealthy();
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_18_rolls_back_atomically_on_precommit_integrity_fault_and_orphan_fk_violation(): void
    {
        $workDir = storage_path('app/ops001_m18_fault_chk_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m18_fault_chk.sqlite';
        $injectFault = true;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table');

            [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2] = $this->seedTradeAndInvoices();
            $this->seedPaymentsAndAllocations($buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2);

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && trim($query) === 'PRAGMA integrity_check') {
                    throw new RuntimeException('Injected pre-commit integrity_check fault.');
                }
            });

            $migration18 = require database_path('migrations/2026_12_07_164000_make_commercial_payments_invoice_id_nullable.php');

            try {
                $migration18->up();
                $this->fail('Expected injected integrity_check fault.');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected pre-commit integrity_check fault.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $invoiceIdCol = collect(DB::select("PRAGMA table_info('commercial_payments')"))->firstWhere('name', 'invoice_id');
            $this->assertSame(1, (int) $invoiceIdCol->notnull);
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));

            // Now introduce a real pre-existing orphan FK and verify PRAGMA foreign_key_check aborts commit
            DB::statement('PRAGMA foreign_keys = OFF');
            DB::table('commercial_payments')->insert([
                'payment_number' => 'PAY-ORPHAN-FK',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => 99999999,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '10.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::statement('PRAGMA foreign_keys = ON');

            try {
                $migration18->up();
                $this->fail('Expected PRAGMA foreign_key_check failure for orphan FK.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('PRAGMA foreign_key_check failed', $e->getMessage());
            }

            $invoiceIdColOrphan = collect(DB::select("PRAGMA table_info('commercial_payments')"))->firstWhere('name', 'invoice_id');
            $this->assertSame(1, (int) $invoiceIdColOrphan->notnull);
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function bootDisposableSqlite(string $dbPath): void
    {
        touch($dbPath);
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(realpath($dbPath), realpath((string) DB::connection()->getDatabaseName()));
        $this->assertNotSame(realpath(database_path('database.sqlite')), realpath($dbPath));
        $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
    }

    protected function getPartialIndexSql(string $indexName): string
    {
        $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = ?", [$indexName]);
        $this->assertNotNull($row, "Missing index [{$indexName}].");

        return (string) $row->sql;
    }

    protected function assertSqliteHealthy(): void
    {
        $this->assertEmpty(DB::select('PRAGMA foreign_key_check'));
        $integrity = DB::select('PRAGMA integrity_check');
        $this->assertCount(1, $integrity);
        $this->assertSame('ok', $integrity[0]->integrity_check ?? null);
    }

    protected function assertZeroTempTables(): void
    {
        $temps = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '__temp__%'");
        $this->assertEmpty($temps, 'Found leftover __temp__* tables.');
    }

    protected function seedSec06PaymentFixtures(int $buyerId, int $sellerId, int $poId, int $invoiceId1, int $invoiceId2, bool $includePhase09Columns = true): void
    {
        $rows = [
            [
                'payment_number' => 'PAY-SEC06-SHARED-REJ',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-SHARED',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => '2026-12-07 11:00:00',
                'updated_at' => '2026-12-07 11:00:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-SHARED-VER',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-SHARED',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 11:01:00',
                'updated_at' => '2026-12-07 11:01:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-MULTIREJ-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId2,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '110.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-MULTIREJ',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => '2026-12-07 11:02:00',
                'updated_at' => '2026-12-07 11:02:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-MULTIREJ-2',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId2,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '110.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-MULTIREJ',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => '2026-12-07 11:03:00',
                'updated_at' => '2026-12-07 11:03:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-EMPTY-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => '',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 11:04:00',
                'updated_at' => '2026-12-07 11:04:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-EMPTY-2',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId2,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => '',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 11:05:00',
                'updated_at' => '2026-12-07 11:05:00',
            ],
            [
                'payment_number' => 'PAY-SEC06-NULL-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 11:06:00',
                'updated_at' => '2026-12-07 11:06:00',
            ],
        ];

        if (! $includePhase09Columns) {
            $rows = array_map(function (array $row): array {
                unset($row['transaction_type'], $row['is_advance']);

                return $row;
            }, $rows);
        }

        DB::table('commercial_payments')->insert($rows);
    }

    protected function assertSec06Enforcement(int $buyerId, int $sellerId, int $poId, int $invoiceId1, int $invoiceId2, string $tag): void
    {
        $hasPhase09 = DB::getSchemaBuilder()->hasColumn('commercial_payments', 'transaction_type');

        $dupRow = [
            'payment_number' => "PAY-SEC06-{$tag}-DUP",
            'invoice_id' => $invoiceId1,
            'purchase_order_id' => $poId,
            'payer_user_id' => $buyerId,
            'recipient_user_id' => $sellerId,
            'amount' => '100.00',
            'payment_method' => 'bank_transfer_neft',
            'transaction_reference' => 'UTR-SEC06-SHARED',
            'payment_date' => '2026-12-07',
            'status' => 'pending_verification',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($hasPhase09) {
            $dupRow['transaction_type'] = 'payment';
            $dupRow['is_advance'] = false;
        }

        try {
            DB::table('commercial_payments')->insert($dupRow);
            $this->fail('Expected QueryException for duplicate active transaction_reference.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }

        // Legitimate resubmission of a rejected reference is accepted
        $resubRow = [
            'payment_number' => "PAY-SEC06-{$tag}-RESUB",
            'invoice_id' => $invoiceId2,
            'purchase_order_id' => $poId,
            'payer_user_id' => $buyerId,
            'recipient_user_id' => $sellerId,
            'amount' => '110.00',
            'payment_method' => 'bank_transfer_neft',
            'transaction_reference' => 'UTR-SEC06-MULTIREJ',
            'payment_date' => '2026-12-07',
            'status' => 'pending_verification',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($hasPhase09) {
            $resubRow['transaction_type'] = 'payment';
            $resubRow['is_advance'] = false;
        }

        DB::table('commercial_payments')->insert($resubRow);

        //Clean up resubmission so repeated calls with same tag/ref remain idempotent
        DB::table('commercial_payments')->where('payment_number', "PAY-SEC06-{$tag}-RESUB")->delete();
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
                break;
            }
        }
    }

    /**
     * @return array{int, int, int, int, int}
     */
    protected function seedTradeAndInvoices(): array
    {
        $buyerId = DB::table('users')->insertGetId([
            'name' => 'Buyer M18',
            'email' => 'buyer.m18.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'buyer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Seller M18',
            'email' => 'seller.m18.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'supplier',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $poId = DB::table('purchase_orders')->insertGetId([
            'po_number' => 'PO-M18-'.uniqid(),
            'buyer_id' => $buyerId,
            'seller_user_id' => $sellerId,
            'seller_type' => 'supplier',
            'item_type' => 'input_product',
            'item_description' => 'Seed',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 1000,
            'total_amount' => 1000,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $invoiceId1 = DB::table('invoices')->insertGetId([
            'invoice_number' => 'INV-M18-1-'.uniqid(),
            'purchase_order_id' => $poId,
            'buyer_id' => $buyerId,
            'seller_user_id' => $sellerId,
            'item_description' => 'Seed',
            'quantity' => 5,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 500,
            'total_amount' => 500,
            'status' => 'issued',
            'issue_date' => '2026-12-07',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $invoiceId2 = DB::table('invoices')->insertGetId([
            'invoice_number' => 'INV-M18-2-'.uniqid(),
            'purchase_order_id' => $poId,
            'buyer_id' => $buyerId,
            'seller_user_id' => $sellerId,
            'item_description' => 'Seed',
            'quantity' => 5,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 500,
            'total_amount' => 500,
            'status' => 'issued',
            'issue_date' => '2026-12-07',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$buyerId, $sellerId, $poId, $invoiceId1, $invoiceId2];
    }

    protected function seedPaymentsAndAllocations(int $buyerId, int $sellerId, int $poId, int $invoiceId1, int $invoiceId2): void
    {
        $p1 = DB::table('commercial_payments')->insertGetId([
            'payment_number' => 'PAY-M18-1',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoiceId1,
            'purchase_order_id' => $poId,
            'payer_user_id' => $buyerId,
            'recipient_user_id' => $sellerId,
            'amount' => '300.00',
            'payment_method' => 'bank_transfer_neft',
            'transaction_reference' => 'UTR-VERIFIED-1',
            'payment_date' => '2026-12-07',
            'status' => 'verified',
            'created_at' => '2026-12-07 10:00:00',
            'updated_at' => '2026-12-07 10:00:00',
        ]);
        $p2 = DB::table('commercial_payments')->insertGetId([
            'payment_number' => 'PAY-M18-2',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoiceId2,
            'purchase_order_id' => $poId,
            'payer_user_id' => $buyerId,
            'recipient_user_id' => $sellerId,
            'amount' => '200.00',
            'payment_method' => 'upi_reference',
            'transaction_reference' => 'UTR-PENDING-1',
            'payment_date' => '2026-12-07',
            'status' => 'pending_verification',
            'created_at' => '2026-12-07 10:05:00',
            'updated_at' => '2026-12-07 10:05:00',
        ]);
        DB::table('commercial_payments')->insert([
            [
                'payment_number' => 'PAY-M18-3',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '150.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-REJECTED-1',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => '2026-12-07 10:10:00',
                'updated_at' => '2026-12-07 10:10:00',
            ],
            [
                'payment_number' => 'PAY-M18-4',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId1,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 10:15:00',
                'updated_at' => '2026-12-07 10:15:00',
            ],
            [
                'payment_number' => 'PAY-M18-5',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId2,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => '',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => '2026-12-07 10:20:00',
                'updated_at' => '2026-12-07 10:20:00',
            ],
        ]);

        DB::table('payment_allocations')->insert([
            [
                'commercial_payment_id' => $p1,
                'invoice_id' => $invoiceId1,
                'allocated_amount_paise' => 30000,
                'notes' => 'Allocation 1',
                'created_at' => '2026-12-07 10:01:00',
                'updated_at' => '2026-12-07 10:01:00',
            ],
            [
                'commercial_payment_id' => $p2,
                'invoice_id' => $invoiceId2,
                'allocated_amount_paise' => 20000,
                'notes' => 'Allocation 2',
                'created_at' => '2026-12-07 10:06:00',
                'updated_at' => '2026-12-07 10:06:00',
            ],
        ]);
    }
}

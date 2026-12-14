<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class Ops001AdditionalPendingMigrationsSafetyTest extends TestCase
{
    public function test_migration_052445_po_returns_up_down_fault_rollback_and_retry(): void
    {
        $workDir = storage_path('app/ops001_052445_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m052445.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_051440_add_idempotency_key_to_shipments_table');

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            $buyerOrgId = DB::table('buyer_organizations')->insertGetId([
                'name' => 'Org 052445',
                'slug' => 'org-052445-'.uniqid(),
                'buyer_type' => 'processor',
                'contact_email' => 'org052445@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
                'verification_status' => 'approved',
                'created_at' => '2026-12-07 09:00:00',
                'updated_at' => '2026-12-07 09:00:00',
            ]);
            $whId = DB::table('warehouses')->insertGetId([
                'name' => 'WH-052445',
                'code' => 'WH-'.uniqid(),
                'owner_buyer_org_id' => $buyerOrgId,
                'operator_buyer_org_id' => $buyerOrgId,
                'district' => 'Anand',
                'state' => 'Gujarat',
                'address' => 'Anand',
                'status' => 'active',
                'created_at' => '2026-12-07 09:00:00',
                'updated_at' => '2026-12-07 09:00:00',
            ]);
            $shipId = DB::table('shipments')->insertGetId([
                'shipment_number' => 'SHP-052445-'.uniqid(),
                'purchase_order_id' => $poId,
                'transporter_name' => 'Fast Freight',
                'vehicle_number' => 'GJ01AB1234',
                'driver_name' => 'Raju',
                'driver_phone' => '9876500000',
                'status' => 'delivered',
                'created_at' => '2026-12-07 09:00:00',
                'updated_at' => '2026-12-07 09:00:00',
            ]);
            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-052445-'.uniqid(),
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'status' => 'finalized',
                'created_by' => $buyerId,
                'created_at' => '2026-12-07 09:00:00',
                'updated_at' => '2026-12-07 09:00:00',
            ]);
            DB::table('purchase_order_returns')->insert([
                'return_number' => 'RET-052445-1',
                'idempotency_key' => 'ret-idem-052445-1',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'goods_receipt_note_id' => $grnId,
                'warehouse_id' => $whId,
                'item_description' => 'Damaged bags',
                'custody_owner_type' => 'buyer',
                'custody_owner_id' => $buyerId,
                'returned_quantity' => 10.0,
                'status' => 'authorized',
                'return_reason' => 'Damaged bags',
                'requested_by' => $buyerId,
                'created_at' => '2026-12-07 10:00:00',
                'updated_at' => '2026-12-07 10:00:00',
            ]);

            $beforeReturns = DB::table('purchase_order_returns')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'insert into "__temp__purchase_order_returns"')) {
                    throw new RuntimeException('Injected fault during 052445 rebuild.');
                }
            });

            $migration = require database_path('migrations/2026_12_07_052445_add_grn_line_item_id_to_purchase_order_returns_table.php');

            $injectFault = true;
            try {
                $migration->up();
                $this->fail('Expected injected fault during 052445 up().');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault during 052445 rebuild.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertSame($beforeReturns, DB::table('purchase_order_returns')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('purchase_order_returns', 'grn_line_item_id'));
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));

            // Clean retry succeeds
            $migration->up();

            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('purchase_order_returns', 'grn_line_item_id'));
            $afterReturns = DB::table('purchase_order_returns')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCommonColumnsMatch($beforeReturns, $afterReturns, ['grn_line_item_id']);
            $this->assertNull($afterReturns[0]['grn_line_item_id']);

            $fk = collect(DB::select("PRAGMA foreign_key_list('purchase_order_returns')"))->firstWhere('from', 'grn_line_item_id');
            $this->assertNotNull($fk);
            $this->assertSame('RESTRICT', strtoupper((string) $fk->on_delete));
            $this->assertSqliteHealthy();

            // Safe down()
            $migration->down();
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('purchase_order_returns', 'grn_line_item_id'));
            $this->assertSame($beforeReturns, DB::table('purchase_order_returns')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSqliteHealthy();
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_053414_purchase_orders_up_down_fault_rollback_and_child_fk_safety(): void
    {
        $workDir = storage_path('app/ops001_053414_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m053414.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_053413_add_idempotency_payload_hash_to_shipments_table');

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            // Seed child invoice referencing purchase_orders to prove PRAGMA foreign_keys=0 handling protects child rows
            DB::table('invoices')->insert([
                'invoice_number' => 'INV-053414-1',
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
                'created_at' => '2026-12-07 10:00:00',
                'updated_at' => '2026-12-07 10:00:00',
            ]);

            $beforePos = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeInvoices = DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'insert into "__temp__purchase_orders"')) {
                    throw new RuntimeException('Injected fault during 053414 rebuild.');
                }
            });

            $migration = require database_path('migrations/2026_12_07_053414_add_dispatch_warehouse_id_to_purchase_orders_table.php');

            $injectFault = true;
            try {
                $migration->up();
                $this->fail('Expected injected fault during 053414 up().');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault during 053414 rebuild.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertSame($beforePos, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeInvoices, DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));

            // Clean retry succeeds
            $migration->up();

            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $afterPos = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCommonColumnsMatch($beforePos, $afterPos, ['dispatch_warehouse_id']);
            $this->assertNull($afterPos[0]['dispatch_warehouse_id']);
            $this->assertSame($beforeInvoices, DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());

            $fk = collect(DB::select("PRAGMA foreign_key_list('purchase_orders')"))->firstWhere('from', 'dispatch_warehouse_id');
            $this->assertNotNull($fk);
            $this->assertSame('SET NULL', strtoupper((string) $fk->on_delete));
            $this->assertSqliteHealthy();

            // Safe down()
            $migration->down();
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('purchase_orders', 'dispatch_warehouse_id'));
            $this->assertSame($beforePos, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSqliteHealthy();
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_000004_advisories_and_soil_tests_atomic_multi_table_rollback_and_migrator_retry(): void
    {
        $workDir = storage_path('app/ops001_000004_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m000004.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000003_add_coalesce_unique_index_to_inventory_lot_balances');

            $farmerId = DB::table('users')->insertGetId([
                'name' => 'Farmer 000004',
                'email' => 'farmer.000004.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'farmer',
                'created_at' => '2026-12-07 09:00:00',
                'updated_at' => '2026-12-07 09:00:00',
            ]);

            DB::table('advisories')->insert([
                'ticket_number' => 'ADV-000004-1',
                'crop_slug' => 'wheat',
                'farmer_name' => 'Ramesh Patel',
                'farmer_phone' => '9876543210',
                'farmer_district' => 'Anand',
                'issue_description' => 'Leaf rust',
                'ai_diagnosis_title' => 'Rust',
                'ai_diagnosis_description' => 'Fungal rust',
                'ai_recommended_solution' => 'Spray',
                'status' => 'ai_analyzed',
                'created_at' => '2026-12-07 10:00:00',
                'updated_at' => '2026-12-07 10:00:00',
            ]);
            DB::table('soil_test_requests')->insert([
                'request_number' => 'SOIL-000004-1',
                'farmer_id' => $farmerId,
                'farmer_name' => 'Suresh Patel',
                'phone' => '9876543211',
                'farm_name' => 'Patel Farm',
                'district' => 'Anand',
                'preferred_date' => '2026-12-10',
                'status' => 'submitted',
                'created_at' => '2026-12-07 10:05:00',
                'updated_at' => '2026-12-07 10:05:00',
            ]);

            $beforeAdvisories = DB::table('advisories')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeSoil = DB::table('soil_test_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            $migrator = app('migrator');
            $repository = $migrator->getRepository();
            if (! $repository->repositoryExists()) {
                $repository->createRepository();
            }

            $mName = '2026_12_08_000004_add_officer_and_org_scoping_to_advisories_and_soil_tests';
            $mPath = database_path("migrations/{$mName}.php");

            // Inject fault on the SECOND table (soil_test_requests) after advisories rebuild ran
            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'insert into "__temp__soil_test_requests"')) {
                    throw new RuntimeException('Injected fault during 000004 soil_test_requests rebuild.');
                }
            });

            $injectFault = true;
            try {
                $migrator->runPending([$mPath]);
                $this->fail('Expected injected fault during 000004.');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault during 000004 soil_test_requests rebuild.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            // Earlier advisories rebuild rolled back atomically, no migration record written
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('advisories', 'farmer_id'));
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('soil_test_requests', 'assigned_officer_id'));
            $this->assertSame($beforeAdvisories, DB::table('advisories')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeSoil, DB::table('soil_test_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertFalse(DB::table('migrations')->where('migration', $mName)->exists());
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));

            // Clean retry via Migrator succeeds and logs migration
            $migrator->runPending([$mPath]);

            $this->assertTrue(DB::table('migrations')->where('migration', $mName)->exists());
            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('advisories', 'farmer_id'));
            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('soil_test_requests', 'assigned_officer_id'));

            $afterAdvisories = DB::table('advisories')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $afterSoil = DB::table('soil_test_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCommonColumnsMatch($beforeAdvisories, $afterAdvisories, ['farmer_id', 'assigned_officer_id', 'organization_type', 'organization_id']);
            $this->assertCommonColumnsMatch($beforeSoil, $afterSoil, ['assigned_officer_id', 'organization_type', 'organization_id']);
            $this->assertSqliteHealthy();

            // Safe down()
            $migration = require $mPath;
            $migration->down();
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('advisories', 'farmer_id'));
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('soil_test_requests', 'assigned_officer_id'));
            $this->assertSame($beforeAdvisories, DB::table('advisories')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeSoil, DB::table('soil_test_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSqliteHealthy();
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

    /**
     * @param  array<int, array<string, mixed>>  $before
     * @param  array<int, array<string, mixed>>  $after
     * @param  array<int, string>  $addedCols
     */
    protected function assertCommonColumnsMatch(array $before, array $after, array $addedCols): void
    {
        $this->assertCount(count($before), $after);
        foreach ($before as $i => $row) {
            $afterFiltered = array_diff_key($after[$i], array_flip($addedCols));
            $this->assertSame($row, $afterFiltered);
        }
    }

    protected function assertZeroTempTables(): void
    {
        $temps = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '__temp__%'");
        $this->assertEmpty($temps, 'Found leftover __temp__* tables.');
    }

    protected function assertSqliteHealthy(): void
    {
        $this->assertEmpty(DB::select('PRAGMA foreign_key_check'));
        $integrity = DB::select('PRAGMA integrity_check');
        $this->assertCount(1, $integrity);
        $this->assertSame('ok', $integrity[0]->integrity_check ?? null);
    }

    /**
     * @return array{int, int, int}
     */
    protected function seedBuyerSellerAndPo(): array
    {
        $buyerId = DB::table('users')->insertGetId([
            'name' => 'Buyer AddMig',
            'email' => 'buyer.add.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'buyer',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Seller AddMig',
            'email' => 'seller.add.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'supplier',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
        $poId = DB::table('purchase_orders')->insertGetId([
            'po_number' => 'PO-ADD-'.uniqid(),
            'buyer_id' => $buyerId,
            'seller_user_id' => $sellerId,
            'seller_type' => 'supplier',
            'item_type' => 'input_product',
            'item_description' => 'Seed',
            'quantity' => 5,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 500,
            'total_amount' => 500,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);

        return [$buyerId, $sellerId, $poId];
    }
}

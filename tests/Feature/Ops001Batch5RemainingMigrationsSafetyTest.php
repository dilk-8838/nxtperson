<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class Ops001Batch5RemainingMigrationsSafetyTest extends TestCase
{
    public function test_migration_2026_12_03_000005_atomic_rebuild_fault_rollback_retry_and_down(): void
    {
        $workDir = $this->createWorkDir('000005');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m000005.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_03_000004_create_warehouse_facilities_and_compartments_tables');

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            $beforePo = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'insert into "__temp__purchase_orders"')) {
                    throw new RuntimeException('Injected fault during 000005 purchase_orders rebuild.');
                }
            });

            $migrationFile = database_path('migrations/2026_12_03_000005_create_batch2_procurement_and_specs_tables.php');
            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            if (! $migrator->repositoryExists()) {
                $migrator->getRepository()->createRepository();
            }

            $injectFault = true;
            try {
                $migrator->run([$migrationFile]);
                $this->fail('Expected RuntimeException on injected fault during 000005.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Injected fault during 000005', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertFalse(Schema::hasTable('commodity_quality_specs'));
            $this->assertFalse(Schema::hasTable('purchase_order_items'));
            $this->assertFalse(Schema::hasColumn('purchase_orders', 'quality_spec_id'));
            $this->assertSame($beforePo, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertFalse(DB::table('migrations')->where('migration', '2026_12_03_000005_create_batch2_procurement_and_specs_tables')->exists());
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
            $this->assertSame(1, (int) (DB::selectOne('PRAGMA foreign_keys')->foreign_keys ?? 0));

            $migrator->run([$migrationFile]);

            $this->assertTrue(Schema::hasTable('commodity_quality_specs'));
            $this->assertTrue(Schema::hasTable('purchase_order_items'));
            $this->assertTrue(Schema::hasColumn('purchase_orders', 'quality_spec_id'));
            $this->assertTrue(DB::table('migrations')->where('migration', '2026_12_03_000005_create_batch2_procurement_and_specs_tables')->exists());

            $afterPo = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCommonColumnsMatch($beforePo, $afterPo, [
                'buyer_organization_id',
                'warehouse_id',
                'quality_spec_id',
                'quality_spec_snapshot',
                'conversion_rules_snapshot',
                'advance_percentage',
                'dispatched_quantity',
                'seller_accepted_at',
                'seller_rejected_at',
                'seller_rejection_reason',
                'expires_at',
                'reminder_sent_at',
            ]);
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();

            $migration = require $migrationFile;
            $migration->down();

            $this->assertFalse(Schema::hasTable('commodity_quality_specs'));
            $this->assertFalse(Schema::hasTable('purchase_order_items'));
            $this->assertFalse(Schema::hasColumn('purchase_orders', 'quality_spec_id'));
            $this->assertSame($beforePo, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_2026_12_07_180000_grn_trigger_swap_fault_rollback_retry_and_down(): void
    {
        $workDir = $this->createWorkDir('180000');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m180000.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes');

            $beforeTriggers = $this->triggerMap(['trg_prevent_finalized_grn_update', 'trg_grn_items_update_guard']);
            $this->assertCount(2, $beforeTriggers);
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_superseded_grn_update'"));

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'CREATE TRIGGER trg_grn_items_update_guard')) {
                    throw new RuntimeException('Injected fault mid-trigger-swap in 180000.');
                }
            });

            $migration = require database_path('migrations/2026_12_07_180000_update_grn_immutability_triggers_for_supersession.php');

            $injectFault = true;
            try {
                $migration->up();
                $this->fail('Expected RuntimeException on injected fault in 180000.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Injected fault mid-trigger-swap in 180000', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertSame($beforeTriggers, $this->triggerMap(['trg_prevent_finalized_grn_update', 'trg_grn_items_update_guard']));
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_superseded_grn_update'"));
            $this->assertSqliteHealthy();

            $migration->up();
            $this->assertNotNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_superseded_grn_update'"));

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            $whId = $this->seedWarehouse($buyerId);
            $shipId = $this->seedShipment($poId);
            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-180000-1',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'status' => 'finalized',
                'commercial_status' => 'pending',
                'grn_hash' => 'hash-1',
                'finalized_at' => '2026-12-07 10:00:00',
                'created_by' => $buyerId,
                'created_at' => '2026-12-07 10:00:00',
                'updated_at' => '2026-12-07 10:00:00',
            ]);

            // Updating finalized GRN to superseded without grn_supersessions row must abort.
            try {
                DB::table('goods_receipt_notes')->where('id', $grnId)->update(['status' => 'superseded']);
                $this->fail('Expected trigger abort when superseding finalized GRN without grn_supersessions row.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('Integrity Error', $e->getMessage());
            }

            // Inserting grn_supersessions allows finalized -> superseded transition, then blocks further updates.
            $replacementGrnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-180000-2',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'is_initial' => 0,
                'status' => 'finalized',
                'commercial_status' => 'pending',
                'grn_hash' => 'hash-2',
                'finalized_at' => '2026-12-07 11:00:00',
                'created_by' => $buyerId,
                'created_at' => '2026-12-07 11:00:00',
                'updated_at' => '2026-12-07 11:00:00',
            ]);
            DB::table('grn_supersessions')->insert([
                'supersession_number' => 'SUP-180000-1',
                'original_grn_id' => $grnId,
                'replacement_grn_id' => $replacementGrnId,
                'reason' => 'Batch 5 trigger verification',
                'authorized_by' => $buyerId,
                'effective_at' => '2026-12-07 11:05:00',
                'created_at' => '2026-12-07 11:05:00',
                'updated_at' => '2026-12-07 11:05:00',
            ]);
            DB::table('goods_receipt_notes')->where('id', $grnId)->update(['status' => 'superseded']);

            try {
                DB::table('goods_receipt_notes')->where('id', $grnId)->update(['status' => 'finalized']);
                $this->fail('Expected trigger abort when updating superseded GRN.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('Superseded Goods Receipt Notes are permanently immutable', $e->getMessage());
            }

            $migration->down();
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_superseded_grn_update'"));
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_2026_12_08_000001_tracking_tokens_fault_rollback_retry_and_down(): void
    {
        $workDir = $this->createWorkDir('080001');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m080001.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_180000_update_grn_immutability_triggers_for_supersession');

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'trg_tracking_token_revocations_no_update')) {
                    throw new RuntimeException('Injected fault after epoch seed insert in 080001.');
                }
            });

            $migration = require database_path('migrations/2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables.php');

            $injectFault = true;
            try {
                $migration->up();
                $this->fail('Expected RuntimeException on injected fault in 080001.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Injected fault after epoch seed insert', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertFalse(Schema::hasTable('tracking_token_revocations'));
            $this->assertFalse(Schema::hasTable('system_security_epochs'));
            $this->assertFalse(Schema::hasColumn('advisories', 'tracking_token_generation'));
            $this->assertFalse(Schema::hasColumn('soil_test_requests', 'tracking_token_generation'));
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();

            $migration->up();

            $this->assertTrue(Schema::hasTable('tracking_token_revocations'));
            $this->assertTrue(Schema::hasTable('system_security_epochs'));
            $this->assertTrue(Schema::hasColumn('advisories', 'tracking_token_generation'));
            $this->assertTrue(Schema::hasColumn('soil_test_requests', 'tracking_token_generation'));
            $this->assertSame(1, DB::table('system_security_epochs')->where('epoch_key', 'tracking_token')->count());

            $revId = DB::table('tracking_token_revocations')->insertGetId([
                'scope' => 'advisory',
                'resource_key' => 'ADV-001',
                'token_generation' => 1,
                'reason' => 'Revoked test',
                'revoked_at' => '2026-12-08 10:00:00',
                'created_at' => '2026-12-08 10:00:00',
            ]);

            try {
                DB::table('tracking_token_revocations')->where('id', $revId)->update(['reason' => 'Tampered']);
                $this->fail('Expected append-only trigger abort on UPDATE tracking_token_revocations.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table('tracking_token_revocations')->where('id', $revId)->delete();
                $this->fail('Expected append-only trigger abort on DELETE tracking_token_revocations.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('cannot be deleted', $e->getMessage());
            }

            // Under Phase 00-C rollback protection, down() rejects while tracking_token_revocations has data
            try {
                $migration->down();
                $this->fail('Expected 080001 down() to block on tracking_token_revocations.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('tracking_token_revocations', $e->getMessage());
            }
            $this->assertTrue(Schema::hasTable('tracking_token_revocations'));
            $this->assertSame(1, DB::table('tracking_token_revocations')->where('id', $revId)->count());
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_2026_12_08_000006_reservation_verifications_fault_rollback_retry_and_down(): void
    {
        $workDir = $this->createWorkDir('080006');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m080006.sqlite';
        $injectFault = false;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000005_add_unique_rating_reports_index');

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            $lotId = DB::table('produce_lots')->insertGetId([
                'lot_number' => 'LOT-B5-001',
                'farmer_id' => $sellerId,
                'crop_slug' => 'wheat',
                'variety' => 'Lokwan',
                'quantity' => 500,
                'unit' => 'kg',
                'quantity_in_kg' => 500,
                'available_quantity_kg' => 400,
                'reserved_quantity_kg' => 100,
                'district' => 'Anand',
                'pincode' => '388001',
                'harvest_date' => '2026-12-01',
                'status' => 'inventory_available',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            $resId = DB::table('produce_reservations')->insertGetId([
                'reservation_number' => 'RES-B5-001',
                'produce_lot_id' => $lotId,
                'buyer_id' => $buyerId,
                'quantity_kg' => 100,
                'price_per_kg' => 30,
                'total_price' => 3000,
                'status' => 'confirmed',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            $evidenceId = DB::table('delivery_evidences')->insertGetId([
                'transaction_type' => 'App\\Models\\ProduceReservation',
                'transaction_id' => $resId,
                'uploaded_by' => $sellerId,
                'evidence_category' => 'delivery_proof',
                'storage_disk' => 'local',
                'storage_path' => 'delivery-evidence/b5-proof.jpg',
                'original_filename' => 'b5-proof.jpg',
                'mime_type' => 'image/jpeg',
                'file_size' => 1024,
                'created_at' => '2026-12-08 09:30:00',
                'updated_at' => '2026-12-08 09:30:00',
            ]);

            $beforeRes = DB::table('produce_reservations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, 'trg_reservation_verifications_no_delete')) {
                    throw new RuntimeException('Injected fault on final trigger in 080006.');
                }
            });

            $migration = require database_path('migrations/2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php');

            $injectFault = true;
            try {
                $migration->up();
                $this->fail('Expected RuntimeException on injected fault in 080006.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Injected fault on final trigger in 080006', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertFalse(Schema::hasTable('produce_reservation_verifications'));
            $this->assertFalse(Schema::hasColumn('produce_reservations', 'accepted_quantity_kg'));
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_delivery_evidences_no_update'"));
            $this->assertSame($beforeRes, DB::table('produce_reservations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();

            $migration->up();

            $this->assertTrue(Schema::hasTable('produce_reservation_verifications'));
            $this->assertTrue(Schema::hasColumn('produce_reservations', 'accepted_quantity_kg'));
            $afterRes = DB::table('produce_reservations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCommonColumnsMatch($beforeRes, $afterRes, [
                'accepted_quantity_kg',
                'rejected_quantity_kg',
                'quarantined_quantity_kg',
                'fulfilled_at',
            ]);

            $verId = DB::table('produce_reservation_verifications')->insertGetId([
                'produce_reservation_id' => $resId,
                'delivery_evidence_id' => $evidenceId,
                'submitted_by' => $sellerId,
                'verified_by' => $buyerId,
                'idempotency_key' => 'res-ver-1',
                'accepted_quantity_kg' => 95,
                'rejected_quantity_kg' => 5,
                'quarantined_quantity_kg' => 0,
                'verification_outcome' => 'partial',
                'verified_at' => '2026-12-08 10:00:00',
                'created_at' => '2026-12-08 10:00:00',
            ]);

            try {
                DB::table('delivery_evidences')->where('id', $evidenceId)->update(['storage_path' => 'tamper.jpg']);
                $this->fail('Expected append-only trigger abort on UPDATE delivery_evidences.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }

            try {
                DB::table('produce_reservation_verifications')->where('id', $verId)->delete();
                $this->fail('Expected append-only trigger abort on DELETE produce_reservation_verifications.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('cannot be deleted', $e->getMessage());
            }

            // Under Phase 00-C rollback protection, down() rejects while produce_reservation_verifications has data
            try {
                $migration->down();
                $this->fail('Expected 080006 down() to block on produce_reservation_verifications.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('produce_reservation_verifications', $e->getMessage());
            }
            $this->assertTrue(Schema::hasTable('produce_reservation_verifications'));
            $this->assertSame(1, DB::table('produce_reservation_verifications')->where('id', $verId)->count());
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_2026_12_03_000004_and_000007_multi_table_check_and_trigger_fault_rollback_and_retry(): void
    {
        $workDir = $this->createWorkDir('0004_0007');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m0004_0007.sqlite';
        $faultPattern = null;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_03_000003_create_logistics_organizations_and_members_tables');

            DB::beforeExecuting(function (string $query) use (&$faultPattern): void {
                if ($faultPattern !== null && str_contains($query, $faultPattern)) {
                    throw new RuntimeException('Injected multi-table fault: '.$faultPattern);
                }
            });

            $m4 = require database_path('migrations/2026_12_03_000004_create_warehouse_facilities_and_compartments_tables.php');
            $faultPattern = 'trg_verify_compartment_same_warehouse_update';
            try {
                $m4->up();
                $this->fail('Expected RuntimeException on 000004 fault.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('trg_verify_compartment_same_warehouse_update', $e->getMessage());
            } finally {
                $faultPattern = null;
            }

            $this->assertFalse(Schema::hasTable('warehouses'));
            $this->assertFalse(Schema::hasTable('warehouse_compartments'));
            $this->assertFalse(Schema::hasTable('warehouse_staff_memberships'));
            $this->assertSqliteHealthy();

            $m4->up();
            $this->assertTrue(Schema::hasTable('warehouses'));
            $this->assertTrue(Schema::hasTable('warehouse_compartments'));
            $this->assertTrue(Schema::hasTable('warehouse_staff_memberships'));

            $buyerId = DB::table('users')->insertGetId([
                'name' => 'Buyer 0004',
                'email' => 'buyer.0004@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'created_at' => '2026-12-03 09:00:00',
                'updated_at' => '2026-12-03 09:00:00',
            ]);
            $buyerOrgId = DB::table('buyer_organizations')->insertGetId([
                'name' => 'Org 0004',
                'slug' => 'org-0004',
                'buyer_type' => 'processor',
                'contact_email' => 'org0004@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
                'verification_status' => 'approved',
                'created_at' => '2026-12-03 09:00:00',
                'updated_at' => '2026-12-03 09:00:00',
            ]);
            try {
                DB::table('warehouses')->insert([
                    'name' => 'Bad WH',
                    'code' => 'BAD-WH',
                    'owner_buyer_org_id' => null,
                    'operator_buyer_org_id' => $buyerOrgId,
                    'district' => 'Anand',
                    'state' => 'Gujarat',
                    'address' => 'Anand',
                    'status' => 'active',
                    'created_at' => '2026-12-03 09:00:00',
                    'updated_at' => '2026-12-03 09:00:00',
                ]);
                $this->fail('Expected CHECK constraint failure for chk_warehouse_owner_exclusive.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('CHECK', $e->getMessage());
            }

            (require database_path('migrations/2026_12_03_000005_create_batch2_procurement_and_specs_tables.php'))->up();
            (require database_path('migrations/2026_12_03_000006_create_shipments_tables.php'))->up();

            $m7 = require database_path('migrations/2026_12_03_000007_create_universal_grn_and_qa_tables.php');
            $faultPattern = 'trg_prevent_finalized_grn_update';
            try {
                $m7->up();
                $this->fail('Expected RuntimeException on 000007 fault.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('trg_prevent_finalized_grn_update', $e->getMessage());
            } finally {
                $faultPattern = null;
            }

            $this->assertFalse(Schema::hasTable('goods_receipt_notes'));
            $this->assertFalse(Schema::hasTable('grn_line_items'));
            $this->assertFalse(Schema::hasTable('grn_supersessions'));
            $this->assertSqliteHealthy();

            $m7->up();
            $this->assertTrue(Schema::hasTable('goods_receipt_notes'));
            $this->assertTrue(Schema::hasTable('grn_line_items'));
            $this->assertTrue(Schema::hasTable('grn_supersessions'));
            $this->assertNotNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'index' AND name = 'uq_initial_grn_per_context'"));
            $this->assertNotNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_finalized_grn_update'"));
            $this->assertSqliteHealthy();

            // Verify deferred down() coverage for 000007 and 000004
            $m7->down();
            $this->assertFalse(Schema::hasTable('goods_receipt_notes'));
            $this->assertFalse(Schema::hasTable('grn_line_items'));
            $this->assertFalse(Schema::hasTable('grn_supersessions'));
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'index' AND name = 'uq_initial_grn_per_context'"));
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_prevent_finalized_grn_update'"));
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();

            (require database_path('migrations/2026_12_03_000006_create_shipments_tables.php'))->down();
            (require database_path('migrations/2026_12_03_000005_create_batch2_procurement_and_specs_tables.php'))->down();
            $m4->down();
            $this->assertFalse(Schema::hasTable('warehouse_staff_memberships'));
            $this->assertFalse(Schema::hasTable('warehouse_compartments'));
            $this->assertFalse(Schema::hasTable('warehouses'));
            $this->assertNull(DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'trigger' AND name = 'trg_verify_compartment_same_warehouse_update'"));
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_2026_12_08_000006_down_preserves_unrelated_triggers_indexes_and_checks(): void
    {
        $workDir = $this->createWorkDir('080006_down_preserve');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m080006_preserve.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables');

            [$buyerId, $sellerId] = $this->seedBuyerSellerAndPo();
            $lotId = DB::table('produce_lots')->insertGetId([
                'lot_number' => 'LOT-PRES-001',
                'farmer_id' => $sellerId,
                'crop_slug' => 'wheat',
                'variety' => 'Lokwan',
                'quantity' => 500,
                'unit' => 'kg',
                'quantity_in_kg' => 500,
                'available_quantity_kg' => 400,
                'reserved_quantity_kg' => 100,
                'district' => 'Anand',
                'pincode' => '388001',
                'harvest_date' => '2026-12-01',
                'status' => 'inventory_available',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            DB::table('produce_reservations')->insert([
                'reservation_number' => 'RES-PRES-001',
                'produce_lot_id' => $lotId,
                'buyer_id' => $buyerId,
                'quantity_kg' => 100,
                'price_per_kg' => 30,
                'total_price' => 3000,
                'status' => 'confirmed',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);

            $beforeRes = DB::table('produce_reservations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeTriggers = $this->triggerMap([
                'trg_prevent_ledger_update',
                'trg_prevent_finalized_grn_update',
                'trg_tracking_token_revocations_no_update',
            ]);
            $this->assertCount(3, $beforeTriggers);

            $partialPaySqlBefore = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'unique_active_payment_ref'")->sql ?? null;
            $partialGrnSqlBefore = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'uq_initial_grn_per_context'")->sql ?? null;
            $exprIdxSqlBefore = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'uq_lot_balance_dim_coalesce'")->sql ?? null;
            $warehousesSqlBefore = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'warehouses'")->sql ?? null;
            $this->assertNotNull($partialPaySqlBefore);
            $this->assertNotNull($partialGrnSqlBefore);
            $this->assertNotNull($exprIdxSqlBefore);
            $this->assertStringContainsString('chk_warehouse_owner_exclusive', (string) $warehousesSqlBefore);

            $m080006 = require database_path('migrations/2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php');
            $m080006->down();

            $this->assertSame($beforeTriggers, $this->triggerMap([
                'trg_prevent_ledger_update',
                'trg_prevent_finalized_grn_update',
                'trg_tracking_token_revocations_no_update',
            ]));
            $this->assertSame($partialPaySqlBefore, DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'unique_active_payment_ref'")->sql ?? null);
            $this->assertSame($partialGrnSqlBefore, DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'uq_initial_grn_per_context'")->sql ?? null);
            $this->assertSame($exprIdxSqlBefore, DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = 'uq_lot_balance_dim_coalesce'")->sql ?? null);
            $this->assertSame($warehousesSqlBefore, DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'warehouses'")->sql ?? null);

            $afterRes = DB::table('produce_reservations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertCount(1, $afterRes);
            $this->assertSame(
                array_diff_key($beforeRes[0], array_flip(['accepted_quantity_kg', 'rejected_quantity_kg', 'quarantined_quantity_kg', 'fulfilled_at'])),
                $afterRes[0]
            );
            $this->assertZeroTempTables();
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_adjacent_five_migrations_rollback_guards_protect_operational_data_and_allow_unused_down(): void
    {
        $workDir = $this->createWorkDir('adjacent_down_guards');
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'adjacent_guards.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables');

            [$buyerId, $sellerId, $poId] = $this->seedBuyerSellerAndPo();
            $whId = $this->seedWarehouse($buyerId);
            $shipId = $this->seedShipment($poId);

            // 1. 080006: populated produce_reservation_verifications or non-default produce_reservations blocks down()
            $lotId = DB::table('produce_lots')->insertGetId([
                'lot_number' => 'LOT-ADJ-001',
                'farmer_id' => $sellerId,
                'crop_slug' => 'wheat',
                'variety' => 'Lokwan',
                'quantity' => 500,
                'unit' => 'kg',
                'quantity_in_kg' => 500,
                'available_quantity_kg' => 400,
                'reserved_quantity_kg' => 100,
                'district' => 'Anand',
                'pincode' => '388001',
                'harvest_date' => '2026-12-01',
                'status' => 'inventory_available',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            $resId = DB::table('produce_reservations')->insertGetId([
                'reservation_number' => 'RES-ADJ-001',
                'produce_lot_id' => $lotId,
                'buyer_id' => $buyerId,
                'quantity_kg' => 100,
                'price_per_kg' => 30,
                'total_price' => 3000,
                'status' => 'confirmed',
                'accepted_quantity_kg' => 50,
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            $m080006 = require database_path('migrations/2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables.php');
            try {
                $m080006->down();
                $this->fail('Expected 080006 down() to block on non-default accepted_quantity_kg.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('produce_reservations', $e->getMessage());
            }
            // Reset to default 0/0/0/null -> 080006 down() succeeds
            DB::table('produce_reservations')->where('id', $resId)->update(['accepted_quantity_kg' => 0]);
            $m080006->down();
            $this->assertFalse(Schema::hasTable('produce_reservation_verifications'));
            $this->assertDatabaseHas('produce_reservations', ['id' => $resId]);

            // 2. 080001: operational epoch advancement blocks down(), untouched initial epoch allows down()
            $m080001 = require database_path('migrations/2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables.php');
            DB::table('system_security_epochs')->where('epoch_key', 'tracking_token')->update(['epoch_version' => 2]);
            try {
                $m080001->down();
                $this->fail('Expected 080001 down() to block on epoch_version = 2.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('system_security_epochs', $e->getMessage());
            }
            DB::table('system_security_epochs')->where('epoch_key', 'tracking_token')->update(['epoch_version' => 1]);
            $m080001->down();
            $this->assertFalse(Schema::hasTable('system_security_epochs'));

            // 3. 000009: non-default commercial_payment (is_advance=1) blocks down(); default payment allows down()
            $m000009 = require database_path('migrations/2026_12_03_000009_create_finance_disputes_and_outbox_tables.php');
            $advPayId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-ADJ-ADV',
                'transaction_type' => 'advance',
                'is_advance' => 1,
                'invoice_id' => null,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'offline_cash',
                'payment_date' => '2026-12-08',
                'status' => 'verified',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            try {
                $m000009->down();
                $this->fail('Expected 000009 down() to block on advance commercial_payment.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('commercial_payments', $e->getMessage());
            }
            DB::table('commercial_payments')->where('id', $advPayId)->delete();
            $m000009->down();
            $this->assertFalse(Schema::hasTable('outbox_events'));

            // 4. 000008: inventory_lot_balances row blocks down(); empty allows down()
            $m000008 = require database_path('migrations/2026_12_03_000008_create_inventory_ledger_tables.php');
            $compId = DB::table('warehouse_compartments')->insertGetId([
                'warehouse_id' => $whId,
                'code' => 'COMP-ADJ-1',
                'name' => 'Bin 1',
                'type' => 'bin',
                'status' => 'active',
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            $balId = DB::table('inventory_lot_balances')->insertGetId([
                'warehouse_id' => $whId,
                'compartment_id' => $compId,
                'produce_lot_id' => $lotId,
                'commodity_name' => 'Wheat',
                'canonical_unit' => 'kg',
                'custody_owner_type' => 'buyer',
                'custody_owner_id' => $buyerId,
                'balance_micro_units' => 1000000,
                'is_quarantined' => false,
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            try {
                $m000008->down();
                $this->fail('Expected 000008 down() to block on inventory_lot_balances.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('inventory_lot_balances', $e->getMessage());
            }
            DB::table('inventory_lot_balances')->where('id', $balId)->delete();
            $m000008->down();
            $this->assertFalse(Schema::hasTable('inventory_ledger_entries'));

            // 5. 000007: goods_receipt_notes row blocks down(); empty allows down()
            $m000007 = require database_path('migrations/2026_12_03_000007_create_universal_grn_and_qa_tables.php');
            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-ADJ-1',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'status' => 'draft',
                'created_by' => $buyerId,
                'created_at' => '2026-12-08 09:00:00',
                'updated_at' => '2026-12-08 09:00:00',
            ]);
            try {
                $m000007->down();
                $this->fail('Expected 000007 down() to block on goods_receipt_notes.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('goods_receipt_notes', $e->getMessage());
            }
            DB::table('goods_receipt_notes')->where('id', $grnId)->delete();
            $m000007->down();
            $this->assertFalse(Schema::hasTable('goods_receipt_notes'));
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function createWorkDir(string $suffix): string
    {
        $workDir = storage_path('app/ops001_batch5_'.$suffix.'_'.uniqid());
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

    /**
     * @param  array<int, string>  $names
     * @return array<string, string>
     */
    protected function triggerMap(array $names): array
    {
        $placeholders = implode(', ', array_fill(0, count($names), '?'));
        $rows = DB::select(
            "SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND name IN ({$placeholders}) ORDER BY name",
            $names
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row->name] = (string) $row->sql;
        }

        return $map;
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
            'name' => 'Buyer Batch5',
            'email' => 'buyer.b5.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'buyer',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Seller Batch5',
            'email' => 'seller.b5.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => 'supplier',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
        $poId = DB::table('purchase_orders')->insertGetId([
            'po_number' => 'PO-B5-'.uniqid(),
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

    protected function seedWarehouse(int $buyerId): int
    {
        $buyerOrgId = DB::table('buyer_organizations')->insertGetId([
            'name' => 'Org B5',
            'slug' => 'org-b5-'.uniqid(),
            'buyer_type' => 'processor',
            'contact_email' => 'orgb5@example.test',
            'contact_phone' => '9876543210',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => 'approved',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);

        return DB::table('warehouses')->insertGetId([
            'name' => 'WH-B5',
            'code' => 'WH-B5-'.uniqid(),
            'owner_buyer_org_id' => $buyerOrgId,
            'operator_buyer_org_id' => $buyerOrgId,
            'district' => 'Anand',
            'state' => 'Gujarat',
            'address' => 'Anand',
            'status' => 'active',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
    }

    protected function seedShipment(int $poId): int
    {
        return DB::table('shipments')->insertGetId([
            'shipment_number' => 'SHP-B5-'.uniqid(),
            'purchase_order_id' => $poId,
            'transporter_name' => 'Fast Freight',
            'vehicle_number' => 'GJ01AB1234',
            'driver_name' => 'Raju',
            'driver_phone' => '9876500000',
            'status' => 'delivered',
            'created_at' => '2026-12-07 09:00:00',
            'updated_at' => '2026-12-07 09:00:00',
        ]);
    }
}

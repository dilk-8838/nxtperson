<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\Crop;
use App\Models\FpoGateEntry;
use App\Models\FpoInventoryPosting;
use App\Models\FpoMember;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoOperationalException;
use App\Models\FpoOrganization;
use App\Models\FpoQualityApproval;
use App\Models\FpoQualityTest;
use App\Models\FpoSample;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\LogisticsOrganization;
use App\Models\ProcurementRequirement;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Support\SqliteSerializedWrite;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Rem003ASqliteDurabilityAndConcurrencyTest extends TestCase
{
    private function createDisposableFileDb(string $prefix, string $journalMode = 'WAL', string $synchronous = 'FULL'): array
    {
        $base = storage_path("framework/testing/{$prefix}_".Str::random(8));
        $dbPath = $base.'.sqlite';
        $barrierDir = $base.'_barrier';
        @mkdir(dirname($dbPath), 0777, true);
        @mkdir($barrierDir, 0777, true);
        touch($dbPath);

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        Config::set('database.connections.sqlite.journal_mode', $journalMode);
        Config::set('database.connections.sqlite.synchronous', $synchronous);
        Config::set('database.connections.sqlite.busy_timeout', 5000);
        Config::set('database.connections.sqlite.foreign_key_constraints', true);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);

        return [$dbPath, $barrierDir];
    }

    private function cleanupDisposableFileDb(string $dbPath, string $barrierDir): void
    {
        DB::disconnect('sqlite');
        foreach ([$dbPath, $dbPath.'-wal', $dbPath.'-shm'] as $f) {
            @unlink($f);
        }
        if (is_dir($barrierDir)) {
            foreach (glob($barrierDir.DIRECTORY_SEPARATOR.'*') ?: [] as $item) {
                @unlink($item);
            }
            @rmdir($barrierDir);
        }
    }

    /**
     * Spawn N independent PHP worker processes synchronized via barrier files.
     *
     * @param  array<int, array{scenario: string, payload: array<string, mixed>}>  $specs
     * @return array<int, array<string, mixed>>
     */
    private function runConcurrentWorkers(string $dbPath, string $barrierDir, array $specs): array
    {
        $workerScript = base_path('tests/Support/rem003a_worker.php');
        $procs = [];
        $pipesMap = [];

        foreach ($specs as $idx => $spec) {
            $workerId = (string) ($idx + 1);
            $cmd = [
                PHP_BINARY,
                $workerScript,
                $dbPath,
                $barrierDir,
                $workerId,
                $spec['scenario'],
                json_encode($spec['payload'], JSON_THROW_ON_ERROR),
            ];
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open($cmd, $descriptors, $pipes, base_path());
            $this->assertIsResource($proc, "Failed to spawn worker {$workerId}");
            fclose($pipes[0]);
            $procs[$workerId] = $proc;
            $pipesMap[$workerId] = $pipes;
        }

        // Wait for all workers to reach ready state
        $deadline = microtime(true) + 15.0;
        foreach (array_keys($procs) as $workerId) {
            $readyFile = $barrierDir.DIRECTORY_SEPARATOR."ready_{$workerId}";
            while (! is_file($readyFile)) {
                if (microtime(true) > $deadline) {
                    foreach ($procs as $p) {
                        @proc_terminate($p);
                        @proc_close($p);
                    }
                    $this->fail("Worker {$workerId} failed to reach barrier.");
                }
                usleep(5000);
            }
        }

        // Release all workers simultaneously
        file_put_contents($barrierDir.DIRECTORY_SEPARATOR.'go', '1');

        $results = [];
        foreach ($procs as $workerId => $proc) {
            $stdout = stream_get_contents($pipesMap[$workerId][1]);
            $stderr = stream_get_contents($pipesMap[$workerId][2]);
            fclose($pipesMap[$workerId][1]);
            fclose($pipesMap[$workerId][2]);
            $exitCode = proc_close($proc);

            $decoded = json_decode(trim((string) $stdout), true);
            $this->assertSame(0, $exitCode, "Worker {$workerId} exited with {$exitCode}: {$stderr}");
            $this->assertIsArray($decoded, "Worker {$workerId} invalid JSON: {$stdout} | STDERR: {$stderr}");
            $results[] = $decoded;
        }

        // Clean barrier files for reuse if needed
        foreach (glob($barrierDir.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            @unlink($f);
        }

        return $results;
    }

    private function assertDisposableDbHealthy(string $dbPath): void
    {
        $pdo = new \PDO('sqlite:'.$dbPath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = 1');
        $integrity = (string) $pdo->query('PRAGMA integrity_check')->fetchColumn();
        $fkViolations = $pdo->query('PRAGMA foreign_key_check')->fetchAll(\PDO::FETCH_ASSOC);
        $pdo = null;

        $this->assertSame('ok', strtolower($integrity));
        $this->assertCount(0, $fkViolations);
    }

    public function test_effective_runtime_pragmas_nesting_and_crash_recovery(): void
    {
        [$dbPath, $barrierDir] = $this->createDisposableFileDb('rem003a_pragmas');

        try {
            $conn = DB::connection('sqlite');
            $this->assertSame('wal', strtolower((string) $conn->scalar('PRAGMA journal_mode')));
            $this->assertSame(2, (int) $conn->scalar('PRAGMA synchronous')); // 2 = FULL
            $this->assertSame(5000, (int) $conn->scalar('PRAGMA busy_timeout'));
            $this->assertSame(1, (int) $conn->scalar('PRAGMA foreign_keys'));

            // 1. Top-level SqliteSerializedWrite::run() fires DB::afterCommit and isolates subsequent rollbacks
            $conn->statement('CREATE TABLE tx_probe (id INTEGER PRIMARY KEY, note TEXT)');
            $conn->statement('CREATE TABLE tx_child (id INTEGER PRIMARY KEY, probe_id INTEGER NOT NULL REFERENCES tx_probe(id) ON DELETE RESTRICT)');
            $topLevelEvents = [];
            SqliteSerializedWrite::run(function () use ($conn, &$topLevelEvents): void {
                $this->assertSame(1, (int) $conn->scalar('PRAGMA foreign_keys'));
                $this->assertSame(1, $conn->transactionLevel());
                $conn->table('tx_probe')->insert(['id' => 10, 'note' => 'top-commit']);
                DB::afterCommit(function () use (&$topLevelEvents): void {
                    $topLevelEvents[] = 'top-committed';
                });
                DB::afterRollBack(function () use (&$topLevelEvents): void {
                    $topLevelEvents[] = 'top-should-not-rollback';
                });
            });
            $this->assertSame(['top-committed'], $topLevelEvents);
            $this->assertSame(0, $conn->transactionLevel());

            // Subsequent rollback must NOT trigger stale afterRollBack on previously committed record
            try {
                SqliteSerializedWrite::run(function () use ($conn): void {
                    $conn->table('tx_probe')->insert(['id' => 11, 'note' => 'aborted']);
                    throw new \RuntimeException('Subsequent abort');
                });
                $this->fail('Expected exception');
            } catch (\RuntimeException $e) {
                $this->assertSame('Subsequent abort', $e->getMessage());
            }
            $this->assertSame(['top-committed'], $topLevelEvents);

            // 2. Outer SqliteSerializedWrite::run() -> inner DB::transaction() (both savepoint commit and rollback)
            $nestedEvents = [];
            SqliteSerializedWrite::run(function () use ($conn, &$nestedEvents): void {
                $conn->table('tx_probe')->insert(['id' => 12, 'note' => 'outer-l1']);
                $conn->transaction(function () use ($conn, &$nestedEvents): void {
                    $conn->table('tx_probe')->insert(['id' => 13, 'note' => 'inner-l2-commit']);
                    DB::afterCommit(function () use (&$nestedEvents): void {
                        $nestedEvents[] = 'inner-l2-committed';
                    });
                });
                // afterCommit from inner DB::transaction() must NOT have fired before outer commit!
                $this->assertSame([], $nestedEvents);

                try {
                    $conn->transaction(function () use ($conn, &$nestedEvents): void {
                        $conn->table('tx_probe')->insert(['id' => 14, 'note' => 'inner-l2-rollback']);
                        DB::afterCommit(function () use (&$nestedEvents): void {
                            $nestedEvents[] = 'inner-l2-rolled-back-should-not-fire';
                        });
                        throw new \RuntimeException('Inner savepoint abort');
                    });
                } catch (\RuntimeException) {
                }
            });
            $this->assertSame(['inner-l2-committed'], $nestedEvents);
            $this->assertTrue($conn->table('tx_probe')->where('id', 12)->exists());
            $this->assertTrue($conn->table('tx_probe')->where('id', 13)->exists());
            $this->assertFalse($conn->table('tx_probe')->where('id', 14)->exists());

            // 3. 3-level nesting: SqliteSerializedWrite -> SqliteSerializedWrite -> SqliteSerializedWrite
            $threeLevelEvents = [];
            SqliteSerializedWrite::run(function () use ($conn, &$threeLevelEvents): void {
                $conn->table('tx_probe')->insert(['id' => 15, 'note' => 'l1']);
                try {
                    SqliteSerializedWrite::run(function () use ($conn, &$threeLevelEvents): void {
                        $conn->table('tx_probe')->insert(['id' => 16, 'note' => 'l2-abort']);
                        SqliteSerializedWrite::run(function () use ($conn, &$threeLevelEvents): void {
                            $conn->table('tx_probe')->insert(['id' => 17, 'note' => 'l3-inside-l2']);
                            DB::afterCommit(function () use (&$threeLevelEvents): void {
                                $threeLevelEvents[] = 'l3-should-not-fire';
                            });
                        });
                        throw new \RuntimeException('L2 abort');
                    });
                } catch (\RuntimeException) {
                }
            });
            $this->assertSame([], $threeLevelEvents);
            $this->assertTrue($conn->table('tx_probe')->where('id', 15)->exists());
            $this->assertFalse($conn->table('tx_probe')->where('id', 16)->exists());
            $this->assertFalse($conn->table('tx_probe')->where('id', 17)->exists());

            // 4. FK enforcement stays active inside SqliteSerializedWrite and rolls back on violation
            $this->assertSame(1, (int) $conn->scalar('PRAGMA foreign_keys'));
            try {
                SqliteSerializedWrite::run(function () use ($conn): void {
                    $conn->table('tx_probe')->insert(['id' => 18, 'note' => 'before-fk-err']);
                    $conn->table('tx_child')->insert(['id' => 1, 'probe_id' => 999999]);
                });
                $this->fail('Expected FK constraint failure');
            } catch (\Throwable) {
            }
            $this->assertFalse($conn->table('tx_probe')->where('id', 18)->exists());

            // 5. Outer DB::transaction() -> inner SqliteSerializedWrite rollback discards inner & afterCommit
            $afterCommit = [];
            try {
                $conn->transaction(function () use ($conn, &$afterCommit): void {
                    SqliteSerializedWrite::run(function () use ($conn, &$afterCommit): void {
                        $conn->table('tx_probe')->insert(['id' => 1, 'note' => 'inner-ok']);
                        DB::afterCommit(function () use (&$afterCommit): void {
                            $afterCommit[] = 'should-not-fire';
                        });
                    });
                    throw new \RuntimeException('Outer abort');
                });
                $this->fail('Expected outer exception');
            } catch (\RuntimeException $e) {
                $this->assertSame('Outer abort', $e->getMessage());
            }

            $this->assertSame([], $afterCommit);

            // Verify via independent PDO connection that uncommitted rows are absent
            $indepPdo = new \PDO('sqlite:'.$dbPath);
            $this->assertSame(0, (int) $indepPdo->query('SELECT COUNT(*) FROM tx_probe WHERE id IN (1, 11, 14, 16, 17, 18)')->fetchColumn());

            // Simulate unexpected worker termination holding BEGIN IMMEDIATE without COMMIT
            $indepPdo->exec('BEGIN IMMEDIATE');
            $indepPdo->exec("INSERT INTO tx_probe (id, note) VALUES (2, 'uncommitted-crash')");
            // Close PDO abruptly without COMMIT -> SQLite rolls back automatically
            $indepPdo = null;

            // Subsequent Laravel write recovers cleanly and commits
            SqliteSerializedWrite::run(function () use ($conn): void {
                $conn->table('tx_probe')->insert(['id' => 3, 'note' => 'recovered']);
            });
            $this->assertSame('recovered', $conn->table('tx_probe')->where('id', 3)->value('note'));
            $this->assertSame(1, (int) $conn->scalar('PRAGMA foreign_keys'));

            $this->assertDisposableDbHealthy($dbPath);
        } finally {
            $this->cleanupDisposableFileDb($dbPath, $barrierDir);
        }
    }

    public function test_multi_process_business_concurrency_scenarios_a_through_h(): void
    {
        [$dbPath, $barrierDir] = $this->createDisposableFileDb('rem003a_mp');

        try {
            $crop = Crop::firstOrCreate(['slug' => 'cotton'], [
                'en_name' => 'Cotton', 'hi_name' => 'Kapas', 'gu_name' => 'Kapas',
                'botanical_name' => 'Gossypium', 'category' => 'fiber', 'season' => 'Kharif', 'mandi_price' => '7000',
                'optimal_temp' => '25-35C', 'is_active' => true,
            ]);
            $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
            $buyer1 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
            $buyer2 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

            // A. Competing Produce Reservations (100 kg lot, two 80 kg requests)
            $lot = ProduceLot::create([
                'lot_number' => 'LOT-MP-01',
                'farmer_id' => $farmer->id,
                'crop_slug' => $crop->slug,
                'variety' => 'Shankar-6',
                'quantity' => 100,
                'unit' => 'kg',
                'quantity_in_kg' => 100,
                'confirmed_quantity_kg' => 100,
                'available_quantity_kg' => 100,
                'reserved_quantity_kg' => 0,
                'buyer_sale_price_per_kg' => 60,
                'district' => 'Rajkot',
                'pincode' => '360001',
                'harvest_date' => now()->subDays(2)->toDateString(),
                'status' => 'approved',
            ]);

            $resA = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'reserve', 'payload' => ['lot_id' => $lot->id, 'user_id' => $buyer1->id, 'qty' => 80]],
                ['scenario' => 'reserve', 'payload' => ['lot_id' => $lot->id, 'user_id' => $buyer2->id, 'qty' => 80]],
            ]);
            $okA = array_values(array_filter($resA, fn ($r) => $r['ok']));
            $failA = array_values(array_filter($resA, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $okA, 'Exactly 1 competing reservation should succeed: '.json_encode($resA));
            $this->assertCount(1, $failA);
            $this->assertStringContainsString('ValidationException', (string) ($failA[0]['error_class'] ?? ''));
            $lot->refresh();
            $this->assertEquals(20.0, (float) $lot->available_quantity_kg);
            $this->assertEquals(80.0, (float) $lot->reserved_quantity_kg);
            $this->assertSame(1, ProduceReservation::where('produce_lot_id', $lot->id)->count());

            // B. Duplicate Shipment Dispatch (same idempotency_key)
            $logistics = LogisticsOrganization::create([
                'name' => 'MP Logistics', 'slug' => 'mp-log-'.Str::random(4),
                'registration_number' => 'LOG-MP-1', 'contact_email' => 'mplog@example.com',
                'contact_phone' => '9800001401', 'operating_address' => 'Rajkot',
                'district' => 'Rajkot', 'state' => 'Gujarat',
                'status' => LogisticsOrganization::STATUS_ACTIVE,
                'verification_status' => LogisticsOrganization::VERIFICATION_VERIFIED,
            ]);
            $wh = Warehouse::create([
                'name' => 'MP WH', 'code' => 'WH-MP-1',
                'owner_logistics_org_id' => $logistics->id, 'operator_logistics_org_id' => $logistics->id,
                'district' => 'Rajkot', 'state' => 'Gujarat', 'address' => 'Yard 1',
                'total_capacity_kg' => 10000, 'status' => 'active',
            ]);
            $comp = WarehouseCompartment::create([
                'warehouse_id' => $wh->id, 'name' => 'Bay 1', 'code' => 'BAY-1',
                'type' => 'bin', 'capacity_kg' => 5000, 'status' => 'active', 'is_quarantine_zone' => false,
            ]);
            InventoryLotBalance::create([
                'warehouse_id' => $wh->id, 'compartment_id' => $comp->id, 'produce_lot_id' => $lot->id,
                'commodity_name' => 'Cotton', 'assigned_grade' => 'A', 'canonical_unit' => 'kg',
                'custody_owner_type' => 'user', 'custody_owner_id' => $farmer->id,
                'balance_micro_units' => 200 * InventoryLedgerEntry::MICRO_UNIT_SCALE, 'is_quarantined' => false,
            ]);
            $po = PurchaseOrder::create([
                'po_number' => 'PO-MP-01', 'buyer_id' => $buyer1->id, 'seller_user_id' => $farmer->id,
                'seller_type' => 'farmer', 'dispatch_warehouse_id' => $wh->id,
                'item_type' => 'produce', 'item_description' => 'Cotton', 'quantity' => 100, 'unit' => 'kg',
                'unit_price' => 50, 'subtotal' => 5000, 'total_amount' => 5000,
                'delivery_address' => 'Buyer Hub', 'delivery_district' => 'Rajkot',
                'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
            ]);
            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id, 'item_type' => 'produce', 'produce_lot_id' => $lot->id,
                'item_description' => 'Cotton', 'ordered_quantity' => 100, 'unit' => 'kg',
                'canonical_weight_kg' => 100, 'unit_price' => 50, 'line_total' => 5000,
            ]);
            $shpPayload = [
                'po_id' => $po->id, 'user_id' => $farmer->id,
                'data' => [
                    'logistics_organization_id' => $logistics->id, 'origin_warehouse_id' => $wh->id,
                    'source_compartment_id' => $comp->id, 'transporter_name' => 'Fast',
                    'vehicle_number' => 'GJ-03-MP-1', 'driver_name' => 'Driver', 'driver_phone' => '9800001402',
                    'idempotency_key' => 'MP-SHP-IDEM-1',
                ],
                'items' => [['purchase_order_item_id' => $poItem->id, 'dispatched_quantity' => 100]],
            ];
            $resB = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'shipment', 'payload' => $shpPayload],
                ['scenario' => 'shipment', 'payload' => $shpPayload],
            ]);
            $this->assertCount(2, array_filter($resB, fn ($r) => $r['ok']), 'Idempotent duplicate dispatch should succeed cleanly: '.json_encode($resB));
            $this->assertSame(1, Shipment::where('purchase_order_id', $po->id)->count());
            $bal = InventoryLotBalance::where('compartment_id', $comp->id)->where('produce_lot_id', $lot->id)->firstOrFail();
            $this->assertSame(100 * InventoryLedgerEntry::MICRO_UNIT_SCALE, (int) $bal->balance_micro_units);

            // C. Concurrent RFQ Creation against same ProcurementRequirement
            $supplierOwner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
            $suppOrg = SupplierOrganization::create([
                'name' => 'MP Supp', 'slug' => 'mp-supp-1', 'category' => 'seeds',
                'authorized_representative_name' => $supplierOwner->name, 'contact_email' => $supplierOwner->email,
                'contact_phone' => '9800001403', 'operating_address' => 'Rajkot',
                'district' => 'Rajkot', 'state' => 'Gujarat', 'verification_status' => SupplierOrganization::STATUS_APPROVED,
            ]);
            SupplierMember::create([
                'supplier_organization_id' => $suppOrg->id, 'user_id' => $supplierOwner->id,
                'role_in_org' => 'owner', 'status' => 'active',
            ]);
            $buyerOrg = BuyerOrganization::create([
                'name' => 'MP Buyer Org', 'slug' => 'mp-buyer-1', 'buyer_type' => 'exporter',
                'contact_email' => $buyer1->email, 'contact_phone' => '9800001404',
                'operating_address' => 'Rajkot', 'district' => 'Rajkot', 'state' => 'Gujarat',
                'status' => BuyerOrganization::STATUS_ACTIVE, 'verification_status' => BuyerOrganization::VERIFICATION_VERIFIED,
            ]);
            BuyerMember::create([
                'buyer_organization_id' => $buyerOrg->id, 'user_id' => $buyer1->id,
                'role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE,
            ]);
            $procReq = ProcurementRequirement::create([
                'requirement_number' => 'REQ-MP-01', 'buyer_id' => $buyer1->id, 'buyer_organization_id' => $buyerOrg->id,
                'type' => 'produce', 'title' => 'Cotton Req', 'item_name' => 'Cotton',
                'target_quantity' => 100, 'unit' => 'kg', 'delivery_district' => 'Rajkot',
                'desired_delivery_date' => now()->addDays(5)->toDateString(),
                'status' => ProcurementRequirement::STATUS_OPEN,
            ]);
            $resC = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'rfq', 'payload' => ['user_id' => $buyer1->id, 'req_id' => $procReq->id, 'worker_tag' => 'W1', 'seller_token' => 'supplier:'.$suppOrg->id]],
                ['scenario' => 'rfq', 'payload' => ['user_id' => $buyer1->id, 'req_id' => $procReq->id, 'worker_tag' => 'W2', 'seller_token' => 'supplier:'.$suppOrg->id]],
            ]);
            $this->assertCount(1, array_filter($resC, fn ($r) => $r['ok']), 'Exactly 1 RFQ should consume STATUS_OPEN requirement: '.json_encode($resC));
            $failC = array_values(array_filter($resC, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $failC);
            $this->assertStringContainsString('ValidationException', (string) ($failC[0]['error_class'] ?? ''));
            $this->assertSame(1, Rfq::where('procurement_requirement_id', $procReq->id)->count());

            // D & E. FPO Approval + Inventory Posting + Reversal + Re-posting
            $fpo1 = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
            $fpo2 = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
            $fpoOrg = FpoOrganization::create([
                'name' => 'MP FPO', 'slug' => 'mp-fpo-1', 'organization_type' => 'FPC',
                'registration_number' => 'FPO-MP-1', 'registered_address' => 'Rajkot Yard',
                'district' => 'Rajkot', 'state' => 'Gujarat',
                'authorized_representative_name' => $fpo1->name, 'contact_email' => $fpo1->email,
                'contact_phone' => '9800001405', 'verification_status' => FpoOrganization::STATUS_APPROVED,
            ]);
            FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpo1->id, 'role_in_fpo' => 'admin', 'status' => 'active']);
            FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpo2->id, 'role_in_fpo' => 'ceo', 'status' => 'active']);
            $entry = FpoGateEntry::create([
                'entry_number' => 'GE-MP-01', 'fpo_organization_id' => $fpoOrg->id,
                'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE, 'delivering_party_type' => 'farmer',
                'delivering_party_name' => 'Farmer MP', 'farmer_user_id' => $farmer->id,
                'crop_name' => 'Cotton', 'declared_quantity' => 500, 'declared_unit' => 'kg',
                'entry_date_time' => now(), 'status' => FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL,
                'created_by' => $fpo1->id,
            ]);
            $sample = FpoSample::create([
                'sample_number' => 'SMP-MP-1', 'fpo_gate_entry_id' => $entry->id, 'crop_name' => 'Cotton',
                'sample_date_time' => now(), 'collected_by' => $fpo1->id, 'collector_name' => $fpo1->name,
                'sampling_method' => 'manual', 'sample_quantity' => 1, 'sample_unit' => 'kg',
                'destination' => 'Lab', 'status' => FpoSample::STATUS_COLLECTED,
            ]);
            FpoQualityTest::create([
                'test_number' => 'QT-MP-1', 'fpo_sample_id' => $sample->id, 'test_type' => 'moisture',
                'parameter_name' => 'Moisture', 'measured_value' => 8.0, 'unit' => '%', 'outcome' => 'pass',
                'tested_by' => $fpo1->id, 'tester_name' => $fpo1->name, 'tested_at' => now(), 'is_superseded' => false,
            ]);

            $resD = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'fpo_approve', 'payload' => ['user_id' => $fpo2->id, 'entry_id' => $entry->id]],
                ['scenario' => 'fpo_approve', 'payload' => ['user_id' => $fpo2->id, 'entry_id' => $entry->id]],
            ]);
            $this->assertCount(1, array_filter($resD, fn ($r) => $r['ok']), 'Exactly 1 FPO approval should succeed: '.json_encode($resD));
            $this->assertSame(1, FpoQualityApproval::where('fpo_gate_entry_id', $entry->id)->count());

            // Concurrent Inventory Posting
            $resE1 = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'fpo_post', 'payload' => ['user_id' => $fpo2->id, 'entry_id' => $entry->id]],
                ['scenario' => 'fpo_post', 'payload' => ['user_id' => $fpo2->id, 'entry_id' => $entry->id]],
            ]);
            // A worker that arrives late is told "already posted" instead of being refused, so count the postings themselves.
            $this->assertNotEmpty(array_filter($resE1, fn ($r) => $r['ok']), json_encode($resE1));
            $posting = FpoInventoryPosting::where('fpo_gate_entry_id', $entry->id)->sole();

            // Concurrent Inventory Reversal
            $resE2 = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'fpo_reverse', 'payload' => ['user_id' => $fpo1->id, 'entry_id' => $entry->id, 'posting_id' => $posting->id]],
                ['scenario' => 'fpo_reverse', 'payload' => ['user_id' => $fpo1->id, 'entry_id' => $entry->id, 'posting_id' => $posting->id]],
            ]);
            $this->assertCount(1, array_filter($resE2, fn ($r) => $r['ok']), 'Exactly 1 inventory reversal should succeed: '.json_encode($resE2));
            $failE2 = array_values(array_filter($resE2, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $failE2);
            $this->assertStringContainsString('ValidationException', (string) ($failE2[0]['error_class'] ?? ''));

            // F. Concurrent FPO Exception Resolution (two independent approvers)
            $fpo3 = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
            FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpo3->id, 'role_in_fpo' => 'ceo', 'status' => 'active']);
            $exc = FpoOperationalException::create([
                'exception_number' => 'EXC-MP-01', 'fpo_organization_id' => $fpoOrg->id,
                'fpo_gate_entry_id' => $entry->id, 'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
                'severity' => FpoOperationalException::SEVERITY_MEDIUM, 'title' => 'MP Exception',
                'description' => 'Concurrent resolve test', 'status' => FpoOperationalException::STATUS_OPEN,
                'created_by' => $fpo1->id,
            ]);
            $resF = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'fpo_exception_resolve', 'payload' => ['user_id' => $fpo2->id, 'exception_id' => $exc->id]],
                ['scenario' => 'fpo_exception_resolve', 'payload' => ['user_id' => $fpo3->id, 'exception_id' => $exc->id]],
            ]);
            $this->assertCount(1, array_filter($resF, fn ($r) => $r['ok']), 'Exactly 1 independent exception resolution should succeed: '.json_encode($resF));
            $failF = array_values(array_filter($resF, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $failF);
            $this->assertStringContainsString('ValidationException', (string) ($failF[0]['error_class'] ?? ''));
            $this->assertSame(1, FpoOperationAuditLog::where('entity_type', 'exception')->where('entity_id', $exc->id)->where('action', 'resolved')->count());

            // G. Concurrent GRN Finalization (two workers)
            $whMgr = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
            WarehouseStaffMembership::create([
                'warehouse_id' => $wh->id, 'user_id' => $whMgr->id,
                'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active',
            ]);
            $shipment = Shipment::where('purchase_order_id', $po->id)->firstOrFail();
            $shpItem = ShipmentItem::where('shipment_id', $shipment->id)->firstOrFail();
            $grn = GoodsReceiptNote::create([
                'grn_number' => 'GRN-MP-01', 'purchase_order_id' => $po->id, 'shipment_id' => $shipment->id,
                'warehouse_id' => $wh->id, 'destination_compartment_id' => $comp->id,
                'created_by' => $whMgr->id, 'received_by' => $farmer->id, 'received_at' => now(),
                'status' => GoodsReceiptNote::STATUS_DRAFT, 'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING,
                'is_initial' => true,
            ]);
            GrnLineItem::create([
                'goods_receipt_note_id' => $grn->id, 'purchase_order_item_id' => $poItem->id,
                'shipment_item_id' => $shpItem->id, 'item_description' => 'Cotton',
                'received_quantity' => 100, 'accepted_quantity' => 90,
                'rejected_quantity' => 10, 'quarantined_quantity' => 0, 'unit' => 'kg',
            ]);
            $grnSvc = app(\App\Services\GrnService::class);
            $grnSvc->recordWeightment($grn, $whMgr, [
                'weighbridge_id' => 'WB-MP-01',
                'gross_weight_kg' => 110,
                'tare_weight_kg' => 10,
            ]);
            $grnSvc->recordSampleAndQualityTest($grn, $whMgr, [
                'moisture_percent' => 9.5,
                'assigned_grade' => 'A',
                'outcome' => 'pass',
            ]);
            $resG = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'grn_finalize', 'payload' => ['user_id' => $whMgr->id, 'grn_id' => $grn->id]],
                ['scenario' => 'grn_finalize', 'payload' => ['user_id' => $whMgr->id, 'grn_id' => $grn->id]],
            ]);
            $this->assertCount(1, array_filter($resG, fn ($r) => $r['ok']), 'Exactly 1 GRN finalization should succeed: '.json_encode($resG));
            $failG = array_values(array_filter($resG, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $failG);
            $this->assertStringContainsString('ValidationException', (string) ($failG[0]['error_class'] ?? ''));
            $this->assertSame(GoodsReceiptNote::STATUS_FINALIZED, $grn->fresh()->status);

            // G2. Concurrent GRN Commercial Decision (two workers)
            $resG2 = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'grn_commercial_decision', 'payload' => ['user_id' => $buyer1->id, 'grn_id' => $grn->id]],
                ['scenario' => 'grn_commercial_decision', 'payload' => ['user_id' => $buyer1->id, 'grn_id' => $grn->id]],
            ]);
            $this->assertCount(1, array_filter($resG2, fn ($r) => $r['ok']), 'Exactly 1 commercial decision should succeed: '.json_encode($resG2));
            $failG2 = array_values(array_filter($resG2, fn ($r) => ! $r['ok']));
            $this->assertCount(1, $failG2);
            $this->assertStringContainsString('ValidationException', (string) ($failG2[0]['error_class'] ?? ''));
            $this->assertSame(GoodsReceiptNote::COMMERCIAL_ACCEPTED, $grn->fresh()->commercial_status);

            // H. Membership Revocation vs Competing Protected Operation
            $fpo2Member = FpoMember::where('fpo_organization_id', $fpoOrg->id)->where('user_id', $fpo2->id)->firstOrFail();
            $exc2 = FpoOperationalException::create([
                'exception_number' => 'EXC-MP-02', 'fpo_organization_id' => $fpoOrg->id,
                'fpo_gate_entry_id' => $entry->id, 'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
                'severity' => FpoOperationalException::SEVERITY_LOW, 'title' => 'Revocation Race',
                'description' => 'Competing revocation vs resolve', 'status' => FpoOperationalException::STATUS_OPEN,
                'created_by' => $fpo1->id,
            ]);
            $resH = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                ['scenario' => 'membership_revoke', 'payload' => ['actor_id' => $fpo1->id, 'member_id' => $fpo2Member->id]],
                ['scenario' => 'fpo_exception_resolve', 'payload' => ['user_id' => $fpo2->id, 'exception_id' => $exc2->id]],
            ]);
            $this->assertTrue($resH[0]['ok'], 'Revocation must commit cleanly: '.json_encode($resH));
            $this->assertSame(FpoMember::STATUS_INACTIVE, $fpo2Member->fresh()->status);
            if (! $resH[1]['ok']) {
                $this->assertStringNotContainsString('PDOException', (string) ($resH[1]['error_class'] ?? ''));
            } else {
                $this->assertSame(FpoOperationalException::STATUS_RESOLVED, $exc2->fresh()->status);
            }

            // Subsequent protected write after revocation MUST be denied (403)
            $exc3 = FpoOperationalException::create([
                'exception_number' => 'EXC-MP-03', 'fpo_organization_id' => $fpoOrg->id,
                'fpo_gate_entry_id' => $entry->id, 'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
                'severity' => FpoOperationalException::SEVERITY_LOW, 'title' => 'Post Revocation',
                'description' => 'Must fail', 'status' => FpoOperationalException::STATUS_OPEN,
                'created_by' => $fpo1->id,
            ]);
            $this->actingAs($fpo2)->post(route('fpo.exceptions.resolve', $exc3->id), [
                'resolution_action' => 'Post revoke', 'resolution_reason' => 'Must be denied',
            ])->assertStatus(403);

            $this->assertDisposableDbHealthy($dbPath);
        } finally {
            $this->cleanupDisposableFileDb($dbPath, $barrierDir);
        }
    }

    public function test_disposable_sqlite_benchmark_wal_vs_delete_mode(): void
    {
        $report = [];
        foreach (['DELETE' => 'FULL', 'WAL' => 'FULL'] as $jm => $sync) {
            [$dbPath, $barrierDir] = $this->createDisposableFileDb('rem003a_bench_'.strtolower($jm), $jm, $sync);
            try {
                $conn = DB::connection('sqlite');
                $conn->statement('CREATE TABLE bench_counters (id INTEGER PRIMARY KEY, val INTEGER NOT NULL)');
                $conn->statement('INSERT INTO bench_counters (id, val) VALUES (1, 0)');
                $conn->statement('CREATE TABLE bench_events (id INTEGER PRIMARY KEY AUTOINCREMENT, worker TEXT NOT NULL, seq INTEGER NOT NULL)');

                $res = $this->runConcurrentWorkers($dbPath, $barrierDir, [
                    ['scenario' => 'bench_write', 'payload' => ['journal_mode' => $jm, 'synchronous' => $sync, 'iterations' => 10, 'worker_tag' => 'W1']],
                    ['scenario' => 'bench_write', 'payload' => ['journal_mode' => $jm, 'synchronous' => $sync, 'iterations' => 10, 'worker_tag' => 'W2']],
                ]);

                $allLat = array_merge($res[0]['result']['latencies_ms'], $res[1]['result']['latencies_ms']);
                sort($allLat);
                $p50 = $allLat[(int) floor(count($allLat) * 0.50)];
                $p95 = $allLat[(int) floor(count($allLat) * 0.95)];
                $walBytes = is_file($dbPath.'-wal') ? (int) filesize($dbPath.'-wal') : 0;

                $this->assertSame(20, (int) $conn->table('bench_counters')->where('id', 1)->value('val'));
                $this->assertSame(20, (int) $conn->table('bench_events')->count());
                $this->assertSame(strtolower($jm), $res[0]['result']['journal_mode']);
                $this->assertSame(strtolower($jm), $res[1]['result']['journal_mode']);
                $this->assertSame(0, $res[0]['result']['err_count'] + $res[1]['result']['err_count']);
                $this->assertDisposableDbHealthy($dbPath);

                $report[$jm] = [
                    'p50_ms' => $p50,
                    'p95_ms' => $p95,
                    'wal_bytes' => $walBytes,
                    'ok' => $res[0]['result']['ok_count'] + $res[1]['result']['ok_count'],
                ];
            } finally {
                $this->cleanupDisposableFileDb($dbPath, $barrierDir);
            }
        }

        fwrite(STDOUT, "\nREM-003A BENCHMARK: ".json_encode($report)."\n");
    }

    public function test_grn_supersession_at_root_transaction_level(): void
    {
        [$dbPath, $barrierDir] = $this->createDisposableFileDb('rem003a_sup_root');

        try {
            $this->assertSame(0, DB::connection('sqlite')->transactionLevel());

            $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
            $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
            $whMgr1 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
            $whMgr2 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

            $logistics = LogisticsOrganization::create([
                'name' => 'Sup Logistics', 'slug' => 'sup-log-'.Str::random(4),
                'registration_number' => 'LOG-SUP-1', 'contact_email' => 'suplog@example.com',
                'contact_phone' => '9800001501', 'operating_address' => 'Rajkot',
                'district' => 'Rajkot', 'state' => 'Gujarat',
                'status' => LogisticsOrganization::STATUS_ACTIVE,
                'verification_status' => LogisticsOrganization::VERIFICATION_VERIFIED,
            ]);
            $wh = Warehouse::create([
                'name' => 'Sup WH', 'code' => 'WH-SUP-1',
                'owner_logistics_org_id' => $logistics->id, 'operator_logistics_org_id' => $logistics->id,
                'district' => 'Rajkot', 'state' => 'Gujarat', 'address' => 'Yard 1',
                'total_capacity_kg' => 10000, 'status' => 'active',
            ]);
            $comp = WarehouseCompartment::create([
                'warehouse_id' => $wh->id, 'name' => 'Bay 1', 'code' => 'BAY-SUP-1',
                'type' => 'bin', 'capacity_kg' => 5000, 'status' => 'active', 'is_quarantine_zone' => false,
            ]);
            $po = PurchaseOrder::create([
                'po_number' => 'PO-SUP-01', 'buyer_id' => $buyer->id, 'seller_user_id' => $farmer->id,
                'seller_type' => 'farmer', 'dispatch_warehouse_id' => $wh->id,
                'item_type' => 'produce', 'item_description' => 'Cotton', 'quantity' => 100, 'unit' => 'kg',
                'unit_price' => 50, 'subtotal' => 5000, 'total_amount' => 5000,
                'delivery_address' => 'Buyer Hub', 'delivery_district' => 'Rajkot',
                'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
            ]);
            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id, 'item_type' => 'produce',
                'item_description' => 'Cotton', 'ordered_quantity' => 100, 'unit' => 'kg',
                'canonical_weight_kg' => 100, 'unit_price' => 50, 'line_total' => 5000,
            ]);
            $shipment = Shipment::create([
                'shipment_number' => 'SHP-SUP-01', 'purchase_order_id' => $po->id,
                'logistics_organization_id' => $logistics->id, 'origin_warehouse_id' => $wh->id,
                'transporter_name' => 'Fast', 'vehicle_number' => 'GJ-03-SUP-1',
                'driver_name' => 'Driver', 'driver_phone' => '9800001502',
                'status' => Shipment::STATUS_ARRIVED_AT_GATE,
            ]);
            $shpItem = ShipmentItem::create([
                'shipment_id' => $shipment->id, 'purchase_order_item_id' => $poItem->id,
                'item_description' => 'Cotton', 'dispatched_quantity' => 100, 'unit' => 'kg',
                'canonical_weight_kg' => 100,
            ]);

            $grnSvc = app(\App\Services\GrnService::class);
            $ledgerSvc = app(\App\Services\InventoryLedgerService::class);

            $original = GoodsReceiptNote::create([
                'grn_number' => 'GRN-SUP-ORIG', 'purchase_order_id' => $po->id, 'shipment_id' => $shipment->id,
                'warehouse_id' => $wh->id, 'created_by' => $whMgr1->id, 'status' => GoodsReceiptNote::STATUS_DRAFT,
                'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING, 'is_initial' => true,
            ]);
            GrnLineItem::create([
                'goods_receipt_note_id' => $original->id, 'purchase_order_item_id' => $poItem->id,
                'shipment_item_id' => $shpItem->id, 'item_description' => 'Cotton',
                'received_quantity' => 100, 'accepted_quantity' => 90,
                'rejected_quantity' => 10, 'quarantined_quantity' => 0, 'unit' => 'kg',
            ]);
            $grnSvc->recordWeightment($original, $whMgr1, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 110, 'tare_weight_kg' => 10]);
            $grnSvc->recordSampleAndQualityTest($original, $whMgr1, ['moisture_percent' => 9.5, 'assigned_grade' => 'A', 'outcome' => 'pass']);
            $original = $grnSvc->finalizePhysicalGrn($original, $whMgr1, 'Orig finalize');
            $ledgerSvc->postGrnStock($original, $comp, null, $whMgr1, 'sup-post-1');

            $replacement = GoodsReceiptNote::create([
                'grn_number' => 'GRN-SUP-REPL', 'purchase_order_id' => $po->id, 'shipment_id' => $shipment->id,
                'warehouse_id' => $wh->id, 'created_by' => $whMgr2->id, 'status' => GoodsReceiptNote::STATUS_DRAFT,
                'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING, 'is_initial' => false,
            ]);
            GrnLineItem::create([
                'goods_receipt_note_id' => $replacement->id, 'purchase_order_item_id' => $poItem->id,
                'shipment_item_id' => $shpItem->id, 'item_description' => 'Cotton',
                'received_quantity' => 100, 'accepted_quantity' => 95,
                'rejected_quantity' => 5, 'quarantined_quantity' => 0, 'unit' => 'kg',
            ]);
            $grnSvc->recordWeightment($replacement, $whMgr2, ['weighbridge_id' => 'WB-2', 'gross_weight_kg' => 110, 'tare_weight_kg' => 10]);
            $grnSvc->recordSampleAndQualityTest($replacement, $whMgr2, ['moisture_percent' => 9.0, 'assigned_grade' => 'A', 'outcome' => 'pass']);
            $replacement = $grnSvc->finalizePhysicalGrn($replacement, $whMgr2, 'Repl finalize');

            // Execute supersedeGrn() at root transactionLevel() === 0 (calls nested reverseGrnStock())
            $this->assertSame(0, DB::connection('sqlite')->transactionLevel());
            $sup = $grnSvc->supersedeGrn($original, $replacement, $whMgr1, $whMgr2, 'Root level supersession');

            $this->assertSame(0, DB::connection('sqlite')->transactionLevel());
            $this->assertSame(GoodsReceiptNote::STATUS_SUPERSEDED, $original->fresh()->status);
            $this->assertSame($replacement->id, $sup->replacement_grn_id);
            $this->assertGreaterThanOrEqual(
                1,
                InventoryLedgerEntry::where('reference_type', 'grn_supersession_reversal')
                    ->where('reference_id', $original->id)
                    ->count()
            );
            $this->assertDisposableDbHealthy($dbPath);
        } finally {
            $this->cleanupDisposableFileDb($dbPath, $barrierDir);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\FpoCollectiveListing;
use App\Models\FpoFarmerMembership;
use App\Models\FpoGateEntry;
use App\Models\FpoInventoryPosting;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\FpoQualityApproval;
use App\Models\InventoryLotBalance;
use App\Models\InventoryLedgerEntry;
use App\Models\LogisticsOrganization;
use App\Models\ProcurementRequirement;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\InventoryLedgerService;
use App\Services\ShipmentService;
use App\Support\SqliteSerializedWrite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Rem002VVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_aud005_allows_multi_farmer_lots_for_approved_fpo_collective_aggregation(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Collective FPO',
            'slug' => 'collective-fpo-'.Str::random(5),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-COL-01',
            'registered_address' => 'Rajkot Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => $fpoAdmin->email,
            'contact_phone' => '9800001301',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoAdmin->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN,
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        $farmerA = User::factory()->create(['role' => 'farmer']);
        $farmerB = User::factory()->create(['role' => 'farmer']);
        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $farmerA->id,
            'member_code' => 'COL-A-1',
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);
        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $farmerB->id,
            'member_code' => 'COL-B-1',
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);

        $lotA = ProduceLot::create([
            'lot_number' => 'LOT-COLA-'.Str::random(5),
            'farmer_id' => $farmerA->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 100,
            'unit' => 'kg',
            'quantity_in_kg' => 100,
            'available_quantity_kg' => 100,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'approved',
        ]);
        $lotB = ProduceLot::create([
            'lot_number' => 'LOT-COLB-'.Str::random(5),
            'farmer_id' => $farmerB->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 100,
            'unit' => 'kg',
            'quantity_in_kg' => 100,
            'available_quantity_kg' => 100,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'approved',
        ]);

        $collective = FpoCollectiveListing::create([
            'listing_number' => 'COL-LIST-'.Str::random(5),
            'fpo_organization_id' => $fpoOrg->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'title' => 'Collective Cotton Lot',
            'total_aggregated_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'asking_price_per_kg' => 60,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'status' => FpoCollectiveListing::STATUS_PUBLISHED,
            'created_by' => $fpoAdmin->id,
        ]);

        $res = $this->actingAs($fpoAdmin)->post(route('fpo.gate-entries.store'), [
            'gate_point' => 'Main Gate',
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'vehicle_number' => 'GJ-03-COL-11',
            'delivering_party_type' => 'transporter',
            'delivering_party_name' => 'FPO Collective Truck',
            'fpo_collective_listing_id' => $collective->id,
            'crop_name' => 'Cotton',
            'declared_quantity' => 200,
            'declared_unit' => 'kg',
            'items' => [
                [
                    'produce_lot_id' => $lotA->id,
                    'crop_name' => 'Cotton',
                    'declared_quantity' => 100,
                    'declared_unit' => 'kg',
                ],
                [
                    'produce_lot_id' => $lotB->id,
                    'crop_name' => 'Cotton',
                    'declared_quantity' => 100,
                    'declared_unit' => 'kg',
                ],
            ],
        ]);

        $res->assertSessionHasNoErrors();
        $this->assertDatabaseHas('fpo_gate_entries', [
            'fpo_organization_id' => $fpoOrg->id,
            'fpo_collective_listing_id' => $collective->id,
        ]);
    }

    public function test_business_level_sqlite_concurrency_idempotency_and_nesting_directions(): void
    {
        // 1. Both nesting directions on disposable file-backed SQLite
        $tempPath = storage_path('framework/testing/rem002v_nesting_'.Str::random(8).'.sqlite');
        @mkdir(dirname($tempPath), 0777, true);
        touch($tempPath);

        try {
            Config::set('database.connections.rem002v_sqlite', [
                'driver' => 'sqlite',
                'database' => $tempPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            DB::purge('rem002v_sqlite');
            $conn = DB::connection('rem002v_sqlite');
            $conn->statement('CREATE TABLE ledger_sim (id INTEGER PRIMARY KEY, balance INTEGER NOT NULL)');
            $conn->statement('INSERT INTO ledger_sim (id, balance) VALUES (1, 100)');

            // Direction A: Outer DB::transaction() -> Inner SqliteSerializedWrite::run()
            $afterCommitFired = [];
            $conn->transaction(function () use ($conn, &$afterCommitFired): void {
                $conn->table('ledger_sim')->where('id', 1)->update(['balance' => 80]);
                try {
                    SqliteSerializedWrite::run(function () use ($conn, &$afterCommitFired): void {
                        $conn->table('ledger_sim')->where('id', 1)->update(['balance' => 0]);
                        DB::afterCommit(function () use (&$afterCommitFired): void {
                            $afterCommitFired[] = 'inner-failed';
                        });
                        throw new \RuntimeException('Inner abort');
                    }, 'rem002v_sqlite');
                } catch (\RuntimeException) {
                    // Caught inner exception
                }
                DB::afterCommit(function () use (&$afterCommitFired): void {
                    $afterCommitFired[] = 'outer-committed';
                });
            });

            $this->assertSame(80, (int) $conn->table('ledger_sim')->where('id', 1)->value('balance'));
            $this->assertSame(['outer-committed'], $afterCommitFired);

            // Direction B: Outer SqliteSerializedWrite::run() -> Inner SqliteSerializedWrite::run()
            $afterCommitDirB = [];
            SqliteSerializedWrite::run(function () use ($conn, &$afterCommitDirB): void {
                $conn->table('ledger_sim')->where('id', 1)->update(['balance' => 60]);
                SqliteSerializedWrite::run(function () use ($conn, &$afterCommitDirB): void {
                    $conn->table('ledger_sim')->where('id', 1)->update(['balance' => 50]);
                    DB::afterCommit(function () use (&$afterCommitDirB): void {
                        $afterCommitDirB[] = 'nested-committed';
                    });
                }, 'rem002v_sqlite');
            }, 'rem002v_sqlite');

            $this->assertSame(50, (int) $conn->table('ledger_sim')->where('id', 1)->value('balance'));
            $this->assertSame(['nested-committed'], $afterCommitDirB);
            $this->assertFalse($conn->getPdo()->inTransaction());
        } finally {
            DB::disconnect('rem002v_sqlite');
            @unlink($tempPath);
        }

        // 2. Duplicate shipment dispatch idempotency & no duplicate ledger/balance underflow
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'farmer']);
        $logistics = LogisticsOrganization::create([
            'name' => 'Fast Logistics',
            'slug' => 'fast-log-'.Str::random(5),
            'registration_number' => 'LOG-001',
            'contact_email' => 'log@example.com',
            'contact_phone' => '9800001302',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => LogisticsOrganization::STATUS_ACTIVE,
            'verification_status' => LogisticsOrganization::VERIFICATION_VERIFIED,
        ]);
        $warehouse = Warehouse::create([
            'name' => 'Main WH',
            'code' => 'WH-'.Str::random(4),
            'owner_logistics_org_id' => $logistics->id,
            'operator_logistics_org_id' => $logistics->id,
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'address' => 'Yard 1',
            'total_capacity_kg' => 10000,
            'status' => 'active',
        ]);
        $compartment = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Bay A',
            'code' => 'BAY-A',
            'type' => 'bin',
            'capacity_kg' => 5000,
            'status' => 'active',
            'is_quarantine_zone' => false,
        ]);
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-SHP-'.Str::random(5),
            'farmer_id' => $seller->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'approved',
        ]);

        // Seed 200 kg in warehouse compartment
        InventoryLotBalance::create([
            'account_type' => InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE,
            'warehouse_id' => $warehouse->id,
            'compartment_id' => $compartment->id,
            'produce_lot_id' => $lot->id,
            'commodity_name' => 'Cotton',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'user',
            'custody_owner_id' => $seller->id,
            'balance_micro_units' => 200 * InventoryLedgerEntry::MICRO_UNIT_SCALE,
            'is_quarantined' => false,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-SHP-'.Str::random(5),
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'dispatch_warehouse_id' => $warehouse->id,
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Buyer Hub',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'Cotton',
            'ordered_quantity' => 100,
            'unit' => 'kg',
            'canonical_weight_kg' => 100,
            'unit_price' => 50,
            'line_total' => 5000,
        ]);

        $svc = app(ShipmentService::class);
        $payload = [
            'logistics_organization_id' => $logistics->id,
            'origin_warehouse_id' => $warehouse->id,
            'source_compartment_id' => $compartment->id,
            'transporter_name' => 'Fast Transport',
            'vehicle_number' => 'GJ-03-SHP-1',
            'driver_name' => 'Driver',
            'driver_phone' => '9800001303',
            'idempotency_key' => 'SHP-IDEM-001',
        ];
        $items = [
            ['purchase_order_item_id' => $poItem->id, 'dispatched_quantity' => 100],
        ];

        $s1 = $svc->createAndDispatch($po, $seller, $payload, $items);
        $s2 = $svc->createAndDispatch($po, $seller, $payload, $items);

        $this->assertSame($s1->id, $s2->id);
        $this->assertSame(1, Shipment::where('purchase_order_id', $po->id)->count());
        $bal = InventoryLotBalance::where('compartment_id', $compartment->id)
            ->where('produce_lot_id', $lot->id)
            ->firstOrFail();
        $this->assertSame(100 * InventoryLedgerEntry::MICRO_UNIT_SCALE, (int) $bal->balance_micro_units);
        $this->assertGreaterThanOrEqual(0, (int) $bal->balance_micro_units);
    }

    public function test_preview_admin_authentication_full_8_case_matrix(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'matrix.admin@nxtperson.test',
            'password' => Hash::make('MatrixRealPass#2026'),
        ]);

        // 1. Production with demo disabled -> preview key & demo password blocked; real password succeeds
        Config::set('app.env', 'production');
        Config::set('app.demo_mode', false);
        Config::set('app.demo_admin_enabled', false);
        Config::set('app.preview_admin_key', 'secret-key-123');
        Config::set('app.admin_preview_password', 'PreviewPass#1');

        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'wrong',
            'admin_key' => 'secret-key-123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'PreviewPass#1',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // 2. Production with demo accidentally enabled -> still blocked
        Config::set('app.demo_mode', true);
        Config::set('app.demo_admin_enabled', true);
        $this->post(route('demo.switch-role'), ['role' => 'admin'])->assertStatus(403);
        $this->post(route('demo.admin-unlock'), ['admin_key' => 'secret-key-123'])->assertStatus(403);
        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'wrong',
            'admin_key' => 'secret-key-123',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();

        // 7. Standard admin authentication succeeds in production
        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'MatrixRealPass#2026',
        ])->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($admin);

        // 8. Logout invalidates session & clears preview_admin_authorized
        session(['preview_admin_authorized' => true, 'demo_role' => 'admin']);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse(session()->has('preview_admin_authorized'));

        // 3. Non-production with demo disabled -> preview key blocked; demo.switch-role blocked
        Config::set('app.env', 'local');
        Config::set('app.demo_mode', false);
        Config::set('app.demo_admin_enabled', false);
        $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'wrong',
            'admin_key' => 'secret-key-123',
        ])->assertRedirect();
        $this->assertGuest();
        $this->post(route('demo.switch-role'), ['role' => 'admin'])->assertStatus(403);

        // 4, 5, 6. Non-production with demo enabled: missing & invalid key blocked; valid key unlocks
        Config::set('app.demo_mode', true);
        Config::set('app.preview_admin_key', null);
        $this->post(route('demo.admin-unlock'), ['admin_key' => 'any'])->assertSessionHasErrors('admin_key');
        $this->post(route('demo.switch-role'), ['role' => 'admin'])->assertStatus(403);

        Config::set('app.preview_admin_key', 'valid-preview-key');
        $invalidRes = $this->from(route('login'))->post(route('demo.admin-unlock'), ['admin_key' => 'invalid-key']);
        $invalidRes->assertStatus(302)->assertSessionHasErrors('admin_key');
        $this->assertFalse(session()->has('preview_admin_authorized'));

        $this->post(route('demo.admin-unlock'), ['admin_key' => 'valid-preview-key'])->assertSessionHasNoErrors();
        $this->assertTrue(session('preview_admin_authorized'));
    }
}

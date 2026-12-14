<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch5InventoryLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_double_entry_ledger_posting_idempotency_comingling_and_reconciliation(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $whStaff = User::factory()->create();

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Ledger Corp',
            'contact_email' => 'ops@ledger.in',
            'contact_phone' => '9876511122',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyerAdmin);

        $warehouse = Warehouse::create([
            'code' => 'WH-LDG-1',
            'name' => 'Ledger Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whStaff->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active']);

        $binA1 = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'BIN-A1', 'name' => 'Bin A1', 'type' => 'bin']);
        $binB2 = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'BIN-B2', 'name' => 'Bin B2', 'type' => 'bin']);
        $quarantineZone = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'QZ-01', 'name' => 'Quarantine', 'type' => 'zone', 'is_quarantine_zone' => true]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-LDG-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Sharbati',
            'quantity' => 1000,
            'unit' => 'kg',
            'quantity_in_kg' => 1000,
            'available_quantity_kg' => 1000,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyerAdmin, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Sharbati',
            'ordered_quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 30,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Logistics',
            'vehicle_number' => 'GJ-01-AA-0001',
            'driver_name' => 'Driver',
            'driver_phone' => '9876500000',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 500,
        ]]);

        $grnService = app(GrnService::class);
        $grn = $grnService->createDraftForShipment($shipment, $whStaff, [[
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Sharbati',
            'received_quantity' => 500,
            'accepted_quantity' => 400,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 100,
            'unit' => 'kg',
            'assigned_grade' => 'Grade A',
        ]]);
        $grnService->recordWeightment($grn, $whStaff, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 1500, 'tare_weight_kg' => 1000]);
        $grnService->recordSampleAndQualityTest($grn, $whStaff, ['moisture_percent' => 11.8, 'assigned_grade' => 'Grade A', 'outcome' => 'passed']);
        $grn = $grnService->finalizePhysicalGrn($grn, $whStaff);

        $ledger = app(InventoryLedgerService::class);
        $ledger->postGrnStock($grn, $binA1, $quarantineZone, $whStaff, 'idem-grn-1');

        // Idempotency: re-posting with same key is a no-op
        $ledger->postGrnStock($grn->fresh(), $binA1, $quarantineZone, $whStaff, 'idem-grn-1');

        $binA1Balance = InventoryLotBalance::where('compartment_id', $binA1->id)->firstOrFail();
        $qzBalance = InventoryLotBalance::where('compartment_id', $quarantineZone->id)->firstOrFail();
        $this->assertEquals(400.0, $binA1Balance->balanceDecimal());
        $this->assertEquals(100.0, $qzBalance->balanceDecimal());
        $this->assertTrue($qzBalance->is_quarantined);

        // Non-empty compartment cannot be deactivated
        try {
            $ledger->deactivateCompartment($binA1);
            $this->fail('Expected ValidationException on deactivating non-empty compartment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('compartment', $e->errors());
        }

        // Transfer 400 kg from Bin A1 to Bin B2 -> Bin A1 becomes empty and can be deactivated
        $ledger->transferBetweenCompartments($binA1, $binB2, $lot->id, 'Wheat Sharbati', 'Grade A', 'kg', 'buyer_org', $buyerOrg->id, 400.0, $whStaff);
        $this->assertEquals(0.0, $binA1Balance->fresh()->balanceDecimal());
        $this->assertEquals(400.0, InventoryLotBalance::where('compartment_id', $binB2->id)->firstOrFail()->balanceDecimal());
        $ledger->deactivateCompartment($binA1);
        $this->assertSame(WarehouseCompartment::STATUS_DEACTIVATED, $binA1->fresh()->status);

        // Incompatible co-mingling into Bin B2 rejected
        try {
            $ledger->transferBetweenCompartments($quarantineZone, $binB2, $lot->id, 'Cotton', 'Grade B', 'kg', 'buyer_org', $buyerOrg->id, 10.0, $whStaff);
            $this->fail('Expected co-mingling rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('to_compartment_id', $e->errors());
        }

        // Reconciliation fixes cache drift
        DB::table('inventory_lot_balances')->where('compartment_id', $binB2->id)->update(['balance_micro_units' => 999]);
        $this->artisan('inventory:reconcile')->assertExitCode(0);
        $this->assertEquals(400.0, InventoryLotBalance::where('compartment_id', $binB2->id)->firstOrFail()->balanceDecimal());

        // Append-only trigger blocks ledger DELETE
        $entry = InventoryLedgerEntry::firstOrFail();
        $this->expectException(QueryException::class);
        DB::table('inventory_ledger_entries')->where('id', $entry->id)->delete();
    }
}

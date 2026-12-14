<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\UnitConversionTransaction;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseBInventoryOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function seedWarehouseWithStock(): array
    {
        $operator = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $farmer = User::factory()->create(['role' => 'farmer']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Phase B Agro Buyer',
            'registration_number' => 'REG-PHB-01',
            'contact_email' => 'phb@buyer.test',
            'contact_phone' => '9876543211',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-PHB-01',
            'name' => 'Rajkot Central Silo',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Plot 12, GIDC Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => 'active',
        ]);

        $storage = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BAY-A1',
            'name' => 'Storage Bay A1',
            'type' => 'bin',
            'is_quarantine_zone' => false,
            'status' => WarehouseCompartment::STATUS_ACTIVE,
        ]);

        $quarantine = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'QUAR-Q1',
            'name' => 'Quarantine Zone Q1',
            'type' => 'zone',
            'is_quarantine_zone' => true,
            'status' => WarehouseCompartment::STATUS_ACTIVE,
        ]);

        Crop::create([
            'en_name' => 'Wheat',
            'hi_name' => 'गेहूं',
            'gu_name' => 'ઘઉં',
            'slug' => 'wheat',
            'category' => 'Cereals',
            'season' => 'Rabi',
            'optimal_temp' => '15-25°C',
        ]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-PHB-001',
            'farmer_id' => $farmer->id,
            'crop_slug' => 'wheat',
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-PHB-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 15000,
            'tax_amount' => 0,
            'total_amount' => 15000,
            'delivery_address' => 'Rajkot Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-PHB-001',
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Patel Roadlines',
            'vehicle_number' => 'GJ-03-BT-1122',
            'driver_name' => 'Mahesh',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
            'dispatched_at' => now()->subDay(),
            'arrived_at' => now(),
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-PHB-001',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $operator->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);

        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'unit' => 'kg',
            'dispatched_quantity' => 500,
            'received_quantity' => 500,
            'accepted_quantity' => 400,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 100,
            'assigned_grade' => 'A',
            'posted_to_ledger' => false,
        ]);

        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
            'finalized_by' => $operator->id,
        ]);

        $ledger = app(InventoryLedgerService::class);
        $ledger->postGrnStock($grn, $storage, $quarantine, $operator, 'grn-phb-init');

        return compact('operator', 'buyer', 'farmer', 'warehouse', 'storage', 'quarantine', 'lot', 'po', 'grn', 'ledger');
    }

    public function test_quarantine_release_dispatch_shrinkage_and_idempotency(): void
    {
        $ctx = $this->seedWarehouseWithStock();
        /** @var InventoryLedgerService $ledger */
        $ledger = $ctx['ledger'];
        $storage = $ctx['storage'];
        $quarantine = $ctx['quarantine'];
        $lot = $ctx['lot'];
        $operator = $ctx['operator'];
        $buyer = $ctx['buyer'];

        // 1. Quarantine stock cannot be dispatched directly
        try {
            $ledger->dispatchOutbound($quarantine, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 10, $operator, 'disp-quar-fail');
            $this->fail('Expected ValidationException when dispatching from quarantine.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('compartment_id', $e->errors());
        }

        // 2. Release 60 kg from quarantine to storage (and replay idempotently)
        $ledger->releaseFromQuarantine($quarantine, $storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 60, $operator, 'rel-q-60');
        $ledger->releaseFromQuarantine($quarantine, $storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 60, $operator, 'rel-q-60');

        $quarBal = InventoryLotBalance::where('compartment_id', $quarantine->id)->first();
        $storBal = InventoryLotBalance::where('compartment_id', $storage->id)->first();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(40), $quarBal->balance_micro_units);
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(460), $storBal->balance_micro_units);

        // 3. Record 10 kg shrinkage from storage
        $ledger->recordShrinkage($storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 10, $operator, 'shrink-10', 'Moisture loss');
        $storBal->refresh();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(450), $storBal->balance_micro_units);

        // 4. Outbound dispatch 200 kg (cannot exceed 450)
        $ledger->dispatchOutbound($storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 200, $operator, 'disp-200', $ctx['po']->id);
        $storBal->refresh();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(250), $storBal->balance_micro_units);

        // Over-dispatch rejected
        try {
            $ledger->dispatchOutbound($storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 300, $operator, 'disp-300-fail');
            $this->fail('Expected ValidationException on over-dispatch.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
    }

    public function test_immutable_ledger_reversal_and_unit_conversion_with_reconciliation(): void
    {
        $ctx = $this->seedWarehouseWithStock();
        /** @var InventoryLedgerService $ledger */
        $ledger = $ctx['ledger'];
        $storage = $ctx['storage'];
        $lot = $ctx['lot'];
        $operator = $ctx['operator'];
        $buyer = $ctx['buyer'];

        // Record shrinkage of 50 kg and then reverse it cleanly
        $ledger->recordShrinkage($storage, $lot->id, 'Lokwan Wheat', 'A', 'kg', 'user', $buyer->id, 50, $operator, 'shrink-rev-test', 'Misweighed');
        $shrinkEntry = InventoryLedgerEntry::where('idempotency_key', 'shrink-rev-test:credit')->firstOrFail();

        $storBal = InventoryLotBalance::where('compartment_id', $storage->id)->first();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(350), $storBal->balance_micro_units);

        $ledger->reverseTransaction($shrinkEntry->transaction_number, $operator, 'Correcting weighment error', 'rev-shrink-1');
        $storBal->refresh();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(400), $storBal->balance_micro_units);

        // Second reversal of same transaction must fail
        try {
            $ledger->reverseTransaction($shrinkEntry->transaction_number, $operator, 'Duplicate reversal', 'rev-shrink-2');
            $this->fail('Expected ValidationException on duplicate reversal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('transaction_number', $e->errors());
        }

        // Unit conversion: convert 100 kg -> 1 quintal (idempotent)
        $conversion = $ledger->postUnitConversion(
            $storage,
            $lot->id,
            'Lokwan Wheat',
            'A',
            'kg',
            'quintal',
            'user',
            $buyer->id,
            100,
            1,
            $operator,
            'conv-kg-qtl-1'
        );
        $replay = $ledger->postUnitConversion(
            $storage,
            $lot->id,
            'Lokwan Wheat',
            'A',
            'kg',
            'quintal',
            'user',
            $buyer->id,
            100,
            1,
            $operator,
            'conv-kg-qtl-1'
        );

        $this->assertEquals($conversion->id, $replay->id);
        $this->assertEquals(1, UnitConversionTransaction::count());

        $kgBal = InventoryLotBalance::where('compartment_id', $storage->id)->where('canonical_unit', 'kg')->first();
        $qtlBal = InventoryLotBalance::where('compartment_id', $storage->id)->where('canonical_unit', 'quintal')->first();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(300), $kgBal->balance_micro_units);
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(1), $qtlBal->balance_micro_units);

        // Commercial vs physical reconciliation detects difference (commercial 500 kg vs physical kg 300+100=400 kg)
        $diffs = $ledger->reconcileCommercialVsPhysical();
        $this->assertNotEmpty($diffs);
        $this->assertEquals($lot->id, $diffs[0]['produce_lot_id']);

        $this->artisan('inventory:reconcile')->assertSuccessful();
    }
}

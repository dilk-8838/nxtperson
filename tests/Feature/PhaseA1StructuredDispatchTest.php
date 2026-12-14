<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseA1StructuredDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function createWarehouseDispatchContext(): array
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-a1', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $otherBuyer = User::factory()->create(['role' => 'buyer', 'district' => 'Surat']);

        $orgSvc = app(OrganizationMembershipService::class);
        $buyerOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'A1 Buyer Org',
            'contact_email' => 'a1@buyer.in',
            'contact_phone' => '9876500001',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $otherOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'Other Org',
            'contact_email' => 'other@org.in',
            'contact_phone' => '9876500002',
            'operating_address' => 'Surat',
            'district' => 'Surat',
        ], $otherBuyer);

        $wh = Warehouse::create([
            'code' => 'WH-A1-1',
            'name' => 'A1 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $comp1 = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'BIN-1', 'name' => 'Bin 1', 'type' => 'bin', 'is_quarantine_zone' => false]);

        $otherWh = Warehouse::create([
            'code' => 'WH-A1-2',
            'name' => 'Other Hub',
            'owner_buyer_org_id' => $otherOrg->id,
            'operator_buyer_org_id' => $otherOrg->id,
            'address' => 'Surat',
            'district' => 'Surat',
        ]);
        $otherComp = WarehouseCompartment::create(['warehouse_id' => $otherWh->id, 'code' => 'BIN-X', 'name' => 'Other Bin', 'type' => 'bin', 'is_quarantine_zone' => false]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-A1-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(3)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $poSvc = app(PurchaseOrderLifecycleService::class);
        $po = $poSvc->createDirectOrder($buyer, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 30,
        ]]);
        $poSvc->acceptOrder($po, $farmer);

        $balance = InventoryLotBalance::create([
            'warehouse_id' => $wh->id,
            'compartment_id' => $comp1->id,
            'produce_lot_id' => $lot->id,
            'commodity_name' => 'Lokwan Wheat',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $buyerOrg->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(200),
            'is_quarantined' => false,
        ]);

        return compact('farmer', 'buyer', 'otherBuyer', 'buyerOrg', 'wh', 'comp1', 'otherWh', 'otherComp', 'lot', 'po', 'balance');
    }

    public function test_structured_warehouse_dispatch_rejects_missing_compartment_wrong_warehouse_unauthorized_and_rolls_back_on_insufficient_stock(): void
    {
        $ctx = $this->createWarehouseDispatchContext();
        $poItem = $ctx['po']->items()->firstOrFail();
        $shipmentSvc = app(ShipmentService::class);

        // 1. Missing source_compartment_id when warehouse holds stock -> rejected
        try {
            $shipmentSvc->createAndDispatch($ctx['po']->fresh(), $ctx['farmer'], [
                'transporter_name' => 'Freight A',
                'vehicle_number' => 'GJ-01-AA-1111',
                'driver_name' => 'Driver',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected ValidationException when source_compartment_id is missing for stored warehouse inventory.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('source_compartment_id', $e->errors());
        }
        $this->assertSame(0, Shipment::count());
        $this->assertSame(PurchaseOrder::STATUS_CONFIRMED, $ctx['po']->fresh()->status);

        // 2. Compartment from another warehouse -> rejected
        try {
            $shipmentSvc->createAndDispatch($ctx['po']->fresh(), $ctx['farmer'], [
                'transporter_name' => 'Freight A',
                'vehicle_number' => 'GJ-01-AA-1111',
                'driver_name' => 'Driver',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'source_compartment_id' => $ctx['otherComp']->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected ValidationException for compartment in another warehouse.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('source_compartment_id', $e->errors());
        }

        // 3. Unauthorized actor dispatching from compartment -> rejected
        try {
            $shipmentSvc->createAndDispatch($ctx['po']->fresh(), $ctx['otherBuyer'], [
                'transporter_name' => 'Freight A',
                'vehicle_number' => 'GJ-01-AA-1111',
                'driver_name' => 'Driver',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'source_compartment_id' => $ctx['comp1']->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected AuthorizationException for unauthorized actor.');
        } catch (AuthorizationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // 4. Insufficient physical stock -> rolls back shipment & PO status
        $ctx['balance']->update(['balance_micro_units' => InventoryLedgerEntry::toMicroUnits(20)]);
        try {
            $shipmentSvc->createAndDispatch($ctx['po']->fresh(), $ctx['farmer'], [
                'transporter_name' => 'Freight A',
                'vehicle_number' => 'GJ-01-AA-1111',
                'driver_name' => 'Driver',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'source_compartment_id' => $ctx['comp1']->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected ValidationException when physical balance is insufficient.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->assertSame(0, Shipment::count());
        $this->assertSame(PurchaseOrder::STATUS_CONFIRMED, $ctx['po']->fresh()->status);
        $this->assertEquals(0.0, (float) $poItem->fresh()->dispatched_quantity);
    }

    public function test_structured_dispatch_ui_and_idempotency_prevent_duplicate_deduction_and_preserve_bilateral(): void
    {
        $ctx = $this->createWarehouseDispatchContext();
        $poItem = $ctx['po']->items()->firstOrFail();

        // UI renders source_compartment_id selector & idempotency_key
        $this->actingAs($ctx['farmer'])
            ->get(route('orders.show', $ctx['po']->id))
            ->assertOk()
            ->assertSee('source_compartment_id')
            ->assertSee('idempotency_key');

        // Duplicate HTTP dispatch requests with same idempotency_key deduct stock exactly once
        $payload = [
            'idempotency_key' => 'a1-shp-idem-001',
            'source_compartment_id' => $ctx['comp1']->id,
            'transporter_name' => 'Kisan Freight',
            'vehicle_number' => 'GJ-03-ZZ-9001',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'items' => [[
                'purchase_order_item_id' => $poItem->id,
                'assigned_grade' => 'A',
                'dispatched_quantity' => 80,
            ]],
        ];

        $this->actingAs($ctx['farmer'])->post(route('orders.shipments.store', $ctx['po']->id), $payload)->assertRedirect();
        $this->actingAs($ctx['farmer'])->post(route('orders.shipments.store', $ctx['po']->id), $payload)->assertRedirect();

        $this->assertSame(1, Shipment::where('purchase_order_id', $ctx['po']->id)->count());
        $this->assertEquals(80.0, (float) $poItem->fresh()->dispatched_quantity);
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(120), $ctx['balance']->fresh()->balance_micro_units);
        $this->assertSame(2, InventoryLedgerEntry::where('reference_type', 'outbound_dispatch')->count()); // 1 debit + 1 credit pair

        // Historical bilateral PO without warehouse works normally without inventing physical ledger entries
        $bilateral = PurchaseOrder::create([
            'po_number' => 'PO-BIL-A1',
            'buyer_id' => $ctx['buyer']->id,
            'seller_user_id' => $ctx['farmer']->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Direct Wheat',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 25,
            'subtotal' => 2500,
            'total_amount' => 2500,
            'delivery_address' => 'Direct Market',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->actingAs($ctx['farmer'])
            ->post(route('orders.status', $bilateral->id), ['status' => PurchaseOrder::STATUS_PROCESSING])
            ->assertRedirect();
        $this->assertSame(PurchaseOrder::STATUS_PROCESSING, $bilateral->fresh()->status);
    }
}

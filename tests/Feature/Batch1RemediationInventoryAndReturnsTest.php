<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\CommercialPayment;
use App\Models\Crop;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\Invoice;
use App\Models\ProduceLot;
use App\Models\PurchaseOrderReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\FinancialReconciliationService;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ReturnLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch1RemediationInventoryAndReturnsTest extends TestCase
{
    use RefreshDatabase;

    private function createEnterpriseContext(): array
    {
        $crop = Crop::create([
            'en_name' => 'Wheat',
            'hi_name' => 'गेहूं',
            'gu_name' => 'ઘઉં',
            'slug' => 'wheat',
            'category' => 'Cereals',
            'season' => 'Rabi',
            'optimal_temp' => '15-25°C',
        ]);

        $ownerAdmin = User::factory()->create(['role' => 'buyer']);
        $viewerMember = User::factory()->create(['role' => 'buyer']);
        $whManager = User::factory()->create();
        $receivingClerk = User::factory()->create();
        $qaAnalyst = User::factory()->create();
        $farmer = User::factory()->create(['role' => 'farmer']);

        $orgSvc = app(OrganizationMembershipService::class);
        $buyerOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'Remediation Agro Corp',
            'contact_email' => 'ops@remed.test',
            'contact_phone' => '9876501111',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $ownerAdmin);

        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $viewerMember->id,
            'role_in_org' => BuyerMember::ROLE_STAFF,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-REM-01',
            'name' => 'Sanand Central Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC Sanand',
            'district' => 'Ahmedabad',
        ]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whManager->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $receivingClerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $qaAnalyst->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => 'active']);

        $storageA = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'BIN-A1', 'name' => 'Storage A1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $storageB = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'BIN-B1', 'name' => 'Storage B1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $quarantine = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'QUAR-1', 'name' => 'Quarantine Q1', 'type' => 'zone', 'is_quarantine_zone' => true]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-REM-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(3)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        return compact('crop', 'ownerAdmin', 'viewerMember', 'whManager', 'receivingClerk', 'qaAnalyst', 'farmer', 'buyerOrg', 'warehouse', 'storageA', 'storageB', 'quarantine', 'lot');
    }

    public function test_null_grade_comingling_blocked_and_transfer_requires_operational_auth_and_idempotency(): void
    {
        $ctx = $this->createEnterpriseContext();
        $ledger = app(InventoryLedgerService::class);
        $wh = $ctx['warehouse'];

        // Seed storageA with grade=null (ungraded) and storageB with grade='A'
        InventoryLotBalance::create([
            'warehouse_id' => $wh->id,
            'compartment_id' => $ctx['storageA']->id,
            'produce_lot_id' => $ctx['lot']->id,
            'commodity_name' => 'Lokwan Wheat',
            'assigned_grade' => null,
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $ctx['buyerOrg']->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(200),
            'is_quarantined' => false,
        ]);
        $balA = InventoryLotBalance::where('compartment_id', $ctx['storageA']->id)->firstOrFail();

        InventoryLotBalance::create([
            'warehouse_id' => $wh->id,
            'compartment_id' => $ctx['storageB']->id,
            'produce_lot_id' => $ctx['lot']->id,
            'commodity_name' => 'Lokwan Wheat',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $ctx['buyerOrg']->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(100),
            'is_quarantined' => false,
        ]);

        // SQL NULL comparison fix: ungraded (null) cannot mix into grade 'A' bin!
        try {
            $ledger->transferBetweenCompartments(
                $ctx['storageA'],
                $ctx['storageB'],
                $ctx['lot']->id,
                'Lokwan Wheat',
                null,
                'kg',
                'buyer_org',
                $ctx['buyerOrg']->id,
                50,
                $ctx['whManager'],
                'Mixing null grade into A',
                'xfer-null-mix-1'
            );
            $this->fail('Expected ValidationException when mixing null grade into grade A compartment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('to_compartment_id', $e->errors());
        }

        // Empty destination bin succeeds, and transferStock rejects viewer (403)
        $storageC = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'BIN-C1', 'name' => 'Storage C1', 'type' => 'bin', 'is_quarantine_zone' => false]);

        $this->actingAs($ctx['viewerMember'])
            ->post(route('enterprise.warehouses.transfer', $wh->id), [
                'balance_id' => $balA->id,
                'to_compartment_id' => $storageC->id,
                'quantity' => 50,
                'idempotency_key' => 'ui-xfer-001',
            ])
            ->assertStatus(403);

        // Warehouse manager succeeds once and replay with same idempotency_key does NOT double-transfer
        $this->actingAs($ctx['whManager'])
            ->post(route('enterprise.warehouses.transfer', $wh->id), [
                'balance_id' => $balA->id,
                'to_compartment_id' => $storageC->id,
                'quantity' => 50,
                'idempotency_key' => 'ui-xfer-001',
            ])
            ->assertRedirect();

        $this->actingAs($ctx['whManager'])
            ->post(route('enterprise.warehouses.transfer', $wh->id), [
                'balance_id' => $balA->id,
                'to_compartment_id' => $storageC->id,
                'quantity' => 50,
                'idempotency_key' => 'ui-xfer-001',
            ])
            ->assertRedirect();

        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(150), $balA->fresh()->balance_micro_units);
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(50), InventoryLotBalance::where('compartment_id', $storageC->id)->firstOrFail()->balance_micro_units);
    }

    public function test_shipment_partial_dispatch_updates_outbound_physical_ledger_and_commercial_consistency(): void
    {
        $ctx = $this->createEnterpriseContext();
        $poLifecycle = app(PurchaseOrderLifecycleService::class);
        $shipmentSvc = app(ShipmentService::class);

        $po = $poLifecycle->createDirectOrder($ctx['ownerAdmin'], [
            'buyer_organization_id' => $ctx['buyerOrg']->id,
            'seller_user_id' => $ctx['farmer']->id,
            'warehouse_id' => $ctx['warehouse']->id,
            'delivery_address' => 'Destination Market',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'Lokwan Wheat',
            'ordered_quantity' => 300,
            'unit' => 'kg',
            'unit_price' => 35,
        ]]);
        $poLifecycle->acceptOrder($po, $ctx['farmer']);

        // Lot now has available=200, reserved=300
        $ctx['lot']->refresh();
        $this->assertEquals(200.0, (float) $ctx['lot']->available_quantity_kg);
        $this->assertEquals(300.0, (float) $ctx['lot']->reserved_quantity_kg);

        // Seed physical stock in warehouse storageA (400 kg)
        InventoryLotBalance::create([
            'warehouse_id' => $ctx['warehouse']->id,
            'compartment_id' => $ctx['storageA']->id,
            'produce_lot_id' => $ctx['lot']->id,
            'commodity_name' => 'Lokwan Wheat',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $ctx['buyerOrg']->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(400),
            'is_quarantined' => false,
        ]);

        // Partial outbound dispatch of 120 kg referencing storageA
        $poItem = $po->items()->firstOrFail();
        $shipmentSvc->createAndDispatch($po->fresh(), $ctx['farmer'], [
            'transporter_name' => 'Patel Freight',
            'vehicle_number' => 'GJ-01-XY-7788',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'source_compartment_id' => $ctx['storageA']->id,
            'assigned_grade' => 'A',
            'dispatched_quantity' => 120,
        ]]);

        // Physical balance decremented by 120 -> 280 kg, and commercial reserved moved 120 -> 180 reserved, 120 sold!
        $bal = InventoryLotBalance::where('compartment_id', $ctx['storageA']->id)->firstOrFail();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(280), $bal->balance_micro_units);

        $ctx['lot']->refresh();
        $this->assertEquals(180.0, (float) $ctx['lot']->reserved_quantity_kg);
        $this->assertEquals(120.0, (float) $ctx['lot']->sold_quantity_kg);
        $this->assertEquals(120.0, (float) $poItem->fresh()->dispatched_quantity);
    }

    public function test_physical_return_lifecycle_quarantines_inspects_releases_and_separates_refunds(): void
    {
        $ctx = $this->createEnterpriseContext();
        $poLifecycle = app(PurchaseOrderLifecycleService::class);
        $returnSvc = app(ReturnLifecycleService::class);

        $po = $poLifecycle->createDirectOrder($ctx['ownerAdmin'], [
            'buyer_organization_id' => $ctx['buyerOrg']->id,
            'seller_user_id' => $ctx['farmer']->id,
            'warehouse_id' => $ctx['warehouse']->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'Lokwan Wheat',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 30,
        ]]);
        $poLifecycle->acceptOrder($po, $ctx['farmer']);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $ctx['farmer'], [
            'transporter_name' => 'Gujarat Cargo',
            'vehicle_number' => 'GJ-01-TR-2020',
            'driver_name' => 'Mahesh',
            'driver_phone' => '9876540000',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 200,
        ]]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-RET-01',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $ctx['warehouse']->id,
            'created_by' => $ctx['receivingClerk']->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);
        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'Lokwan Wheat',
            'unit' => 'kg',
            'received_quantity' => 200,
            'accepted_quantity' => 200,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'assigned_grade' => 'A',
        ]);
        $grn->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now(), 'finalized_by' => $ctx['whManager']->id]);

        // Even if a compensating commercial refund is issued, NO physical return or ledger entry occurs automatically!
        $inv = Invoice::create([
            'invoice_number' => 'INV-RET-01',
            'purchase_order_id' => $po->id,
            'buyer_id' => $ctx['ownerAdmin']->id,
            'seller_user_id' => $ctx['farmer']->id,
            'seller_type' => 'farmer',
            'item_description' => 'Lokwan Wheat',
            'quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 6000,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 6000,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
        ]);
        $pay = CommercialPayment::create([
            'payment_number' => 'PAY-RET-01',
            'invoice_id' => $inv->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $ctx['ownerAdmin']->id,
            'recipient_user_id' => $ctx['farmer']->id,
            'amount' => 6000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-RET-1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $ctx['farmer']->id,
            'verified_at' => now(),
        ]);
        app(FinancialReconciliationService::class)->recordCompensatingRefundOrReversal($pay, $ctx['farmer'], 'refund', 300000, 'Quality issue refund');
        $this->assertEquals(0, PurchaseOrderReturn::count());
        $this->assertEquals(0, InventoryLotBalance::count());

        // Step 1: Authorize 100 kg return via HTTP endpoint
        $this->actingAs($ctx['ownerAdmin'])
            ->post(route('orders.returns.store', $po->id), [
                'goods_receipt_note_id' => $grn->id,
                'returned_quantity' => 100,
                'return_reason' => 'Damaged sacks returned from buyer depot',
                'idempotency_key' => 'ret-auth-1',
            ])
            ->assertRedirect();

        $ret = PurchaseOrderReturn::firstOrFail();
        $this->assertSame(PurchaseOrderReturn::STATUS_AUTHORIZED, $ret->status);
        $this->assertEquals(300.0, (float) $ctx['lot']->fresh()->available_quantity_kg); // still 300 kg commercially!

        // Step 2: Receive into Quarantine Zone (buyer cannot receive physically -> 403)
        $this->actingAs($ctx['viewerMember'])
            ->post(route('returns.receive', $ret->id), [
                'quarantine_compartment_id' => $ctx['quarantine']->id,
                'idempotency_key' => 'ret-rec-1',
            ])
            ->assertStatus(403);

        $this->actingAs($ctx['receivingClerk'])
            ->post(route('returns.receive', $ret->id), [
                'quarantine_compartment_id' => $ctx['quarantine']->id,
                'idempotency_key' => 'ret-rec-1',
            ])
            ->assertRedirect();

        $quarBal = InventoryLotBalance::where('compartment_id', $ctx['quarantine']->id)->firstOrFail();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(100), $quarBal->balance_micro_units);

        // Cannot post release BEFORE QA inspection!
        try {
            $returnSvc->releaseToStorageOrReject($ret->fresh(), $ctx['storageA'], null, $ctx['whManager'], 'rel-premature');
            $this->fail('Expected ValidationException when releasing uninspected return.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }

        // Step 3: QA Inspect -> 80 kg accepted, 20 kg rejected
        $this->actingAs($ctx['qaAnalyst'])
            ->post(route('returns.inspect', $ret->id), [
                'accepted_quantity' => 80,
                'rejected_quantity' => 20,
                'inspection_notes' => '80 kg salvageable, 20 kg spoiled',
            ])
            ->assertRedirect();

        // Step 4: Manager releases accepted 80 kg to storageA and disposes 20 kg
        $this->actingAs($ctx['whManager'])
            ->post(route('returns.release', $ret->id), [
                'storage_compartment_id' => $ctx['storageA']->id,
                'idempotency_key' => 'ret-rel-1',
            ])
            ->assertRedirect();

        $ret->refresh();
        $this->assertSame(PurchaseOrderReturn::STATUS_RELEASED_TO_STORAGE, $ret->status);
        $this->assertTrue($ret->posted_to_ledger);

        // Physical balances: Quarantine = 0, StorageA = 80 kg
        $this->assertEquals(0, $quarBal->fresh()->balance_micro_units);
        $storBal = InventoryLotBalance::where('compartment_id', $ctx['storageA']->id)->firstOrFail();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(80), $storBal->balance_micro_units);
        $this->assertEquals('buyer_org', $storBal->custody_owner_type);

        // Commercial lot available restored ONLY for accepted 80 kg (300 + 80 = 380 kg)
        $this->assertEquals(380.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
    }
}

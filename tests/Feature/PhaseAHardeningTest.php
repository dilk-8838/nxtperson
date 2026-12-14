<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\FpoGateExit;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ReturnLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseAHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function buildContext(bool $withStock = true, bool $setDispatchWarehouse = false): array
    {
        $crop = Crop::create([
            'en_name' => 'Groundnut',
            'hi_name' => 'मूंगफली',
            'gu_name' => 'મગફળી',
            'slug' => 'groundnut-'.uniqid(),
            'category' => 'Oilseeds',
            'season' => 'Kharif',
            'optimal_temp' => '25-35°C',
        ]);

        $seller = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $orgSvc = app(OrganizationMembershipService::class);
        $buyerOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'Hardening Buyer Org '.uniqid(),
            'contact_email' => 'hardening-'.uniqid().'@buyer.in',
            'contact_phone' => '98765'.random_int(10000, 99999),
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $wh = Warehouse::create([
            'code' => 'WH-H-'.uniqid(),
            'name' => 'Hardening Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $storageComp = WarehouseCompartment::create([
            'warehouse_id' => $wh->id,
            'code' => 'BIN-S1',
            'name' => 'Storage Bin 1',
            'type' => 'bin',
            'is_quarantine_zone' => false,
        ]);

        $quarantineComp = WarehouseCompartment::create([
            'warehouse_id' => $wh->id,
            'code' => 'QUAR-1',
            'name' => 'Quarantine Bay 1',
            'type' => 'bin',
            'is_quarantine_zone' => true,
        ]);

        $rejectedComp = WarehouseCompartment::create([
            'warehouse_id' => $wh->id,
            'code' => 'REJ-1',
            'name' => 'Rejected Bay 1',
            'type' => 'bin',
            'is_quarantine_zone' => true,
        ]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-H-'.uniqid(),
            'farmer_id' => $seller->id,
            'crop_slug' => $crop->slug,
            'variety' => 'G-20',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $poData = [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $seller->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ];
        if ($setDispatchWarehouse) {
            $poData['dispatch_warehouse_id'] = $wh->id;
        }

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, $poData, [[
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'G-20 Groundnut',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 80,
        ]]);

        $po->update([
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'seller_accepted_at' => now(),
        ]);

        if ($withStock) {
            InventoryLotBalance::create([
                'warehouse_id' => $wh->id,
                'compartment_id' => $storageComp->id,
                'produce_lot_id' => $lot->id,
                'commodity_name' => 'G-20 Groundnut',
                'assigned_grade' => 'A',
                'canonical_unit' => 'kg',
                'custody_owner_type' => 'buyer_org',
                'custody_owner_id' => $buyerOrg->id,
                'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(200),
                'is_quarantined' => false,
            ]);
        }

        return compact('crop', 'seller', 'buyer', 'buyerOrg', 'wh', 'storageComp', 'quarantineComp', 'rejectedComp', 'lot', 'po');
    }

    public function test_h1_shipment_idempotency_rejects_cross_order_and_payload_mismatch_and_recovers_after_failed_attempt(): void
    {
        $ctx = $this->buildContext(withStock: true, setDispatchWarehouse: true);
        $po = $ctx['po'];
        $poItem = $po->items()->firstOrFail();
        $buyer = $ctx['buyer'];
        $comp = $ctx['storageComp'];
        $shipmentSvc = app(ShipmentService::class);

        $key = 'h1-idem-key-001';

        // 1. Failed first attempt (exceeding available stock 500 > 200) must leave zero partial records
        try {
            $shipmentSvc->createAndDispatch($po->fresh(), $buyer, [
                'idempotency_key' => $key,
                'source_compartment_id' => $comp->id,
                'transporter_name' => 'AgriTrans',
                'vehicle_number' => 'GJ-01-HH-1001',
                'driver_name' => 'Ramesh',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'dispatched_quantity' => 500,
            ]]);
            $this->fail('Expected ValidationException when dispatching above ordered/available quantity.');
        } catch (ValidationException) {
            // Expected rollback
        }

        $this->assertSame(0, Shipment::where('idempotency_key', $key)->count());

        // 2. Valid retry with the SAME idempotency_key succeeds
        $validPayload = [
            'idempotency_key' => $key,
            'source_compartment_id' => $comp->id,
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-1001',
            'driver_name' => 'Ramesh',
            'driver_phone' => '9876543210',
        ];
        $validItems = [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]];

        $first = $shipmentSvc->createAndDispatch($po->fresh(), $buyer, $validPayload, $validItems);
        $retry = $shipmentSvc->createAndDispatch($po->fresh(), $buyer, $validPayload, $validItems);

        $this->assertSame($first->id, $retry->id);
        $this->assertSame(1, Shipment::where('idempotency_key', $key)->count());

        // 3. Same PO + same key + DIFFERENT payload quantity must be rejected
        $this->expectException(ValidationException::class);
        $shipmentSvc->createAndDispatch($po->fresh(), $buyer, $validPayload, [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 50,
        ]]);
    }

    public function test_h1_shipment_idempotency_rejects_reuse_across_different_purchase_orders(): void
    {
        $ctx1 = $this->buildContext(withStock: true, setDispatchWarehouse: true);
        $ctx2 = $this->buildContext(withStock: true, setDispatchWarehouse: true);
        $shipmentSvc = app(ShipmentService::class);
        $key = 'h1-cross-po-key';

        $shipmentSvc->createAndDispatch($ctx1['po']->fresh(), $ctx1['buyer'], [
            'idempotency_key' => $key,
            'source_compartment_id' => $ctx1['storageComp']->id,
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-1002',
            'driver_name' => 'Suresh',
            'driver_phone' => '9876543211',
        ], [[
            'purchase_order_item_id' => $ctx1['po']->items()->firstOrFail()->id,
            'dispatched_quantity' => 50,
        ]]);

        $this->expectException(ValidationException::class);
        $shipmentSvc->createAndDispatch($ctx2['po']->fresh(), $ctx2['buyer'], [
            'idempotency_key' => $key,
            'source_compartment_id' => $ctx2['storageComp']->id,
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-1002',
            'driver_name' => 'Suresh',
            'driver_phone' => '9876543211',
        ], [[
            'purchase_order_item_id' => $ctx2['po']->items()->firstOrFail()->id,
            'dispatched_quantity' => 50,
        ]]);
    }

    public function test_h2_explicit_origin_warehouse_with_zero_balance_cannot_bypass_compartment_or_ledger(): void
    {
        // PO explicitly declares dispatch_warehouse_id, and origin warehouse has ZERO stock balance
        $ctx = $this->buildContext(withStock: false, setDispatchWarehouse: true);
        $po = $ctx['po'];
        $poItem = $po->items()->firstOrFail();
        $buyer = $ctx['buyer'];
        $comp = $ctx['storageComp'];
        $shipmentSvc = app(ShipmentService::class);

        // 1. Omitting source_compartment_id must fail even though origin warehouse balance is 0
        try {
            $shipmentSvc->createAndDispatch($po->fresh(), $buyer, [
                'transporter_name' => 'AgriTrans',
                'vehicle_number' => 'GJ-01-HH-2001',
                'driver_name' => 'Mahesh',
                'driver_phone' => '9876543212',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'dispatched_quantity' => 100,
            ]]);
            $this->fail('Expected ValidationException when dispatch_warehouse_id is set and source_compartment_id is omitted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('source_compartment_id', $e->errors());
        }

        // 2. Supplying source_compartment_id with zero balance must fail on insufficient ledger inventory
        $this->expectException(ValidationException::class);
        $shipmentSvc->createAndDispatch($po->fresh(), $buyer, [
            'source_compartment_id' => $comp->id,
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-2001',
            'driver_name' => 'Mahesh',
            'driver_phone' => '9876543212',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]]);
    }

    public function test_h2_destination_receiving_warehouse_workflow_remains_compatible(): void
    {
        // PO has only destination warehouse_id (no dispatch_warehouse_id) and zero pre-GRN balance
        $ctx = $this->buildContext(withStock: false, setDispatchWarehouse: false);
        $po = $ctx['po'];
        $poItem = $po->items()->firstOrFail();

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $ctx['seller'], [
            'transporter_name' => 'Farm Carrier',
            'vehicle_number' => 'GJ-03-HH-3001',
            'driver_name' => 'Kiran',
            'driver_phone' => '9876543213',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]]);

        $this->assertSame(Shipment::STATUS_DISPATCHED, $shipment->status);
    }

    public function test_h3_dock_rejected_grn_quantity_is_not_returnable_and_multiline_null_returns_do_not_cross_contaminate(): void
    {
        $ctx = $this->buildContext(withStock: false, setDispatchWarehouse: false);
        $buyer = $ctx['buyer'];
        $wh = $ctx['wh'];
        $lot = $ctx['lot'];

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'buyer_organization_id' => $ctx['buyerOrg']->id,
            'seller_user_id' => $ctx['seller']->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [
            [
                'item_type' => 'produce',
                'produce_lot_id' => $lot->id,
                'item_description' => 'Grade A Lot',
                'ordered_quantity' => 100,
                'unit' => 'kg',
                'unit_price' => 80,
            ],
            [
                'item_type' => 'produce',
                'produce_lot_id' => $lot->id,
                'item_description' => 'Grade B Lot',
                'ordered_quantity' => 100,
                'unit' => 'kg',
                'unit_price' => 70,
            ],
        ]);
        $po->update(['status' => PurchaseOrder::STATUS_CONFIRMED]);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $ctx['seller'], [
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-4001',
            'driver_name' => 'Naresh',
            'driver_phone' => '9876543214',
        ], [
            ['purchase_order_item_id' => $po->items[0]->id, 'dispatched_quantity' => 100],
            ['purchase_order_item_id' => $po->items[1]->id, 'dispatched_quantity' => 100],
        ]);
        app(ShipmentService::class)->markArrivedAtGate($shipment, $buyer);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-H3-01',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $wh->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'is_superseded' => false,
            'created_by' => $buyer->id,
        ]);

        // Line 1: received 100 = 70 accepted + 10 quarantined + 20 dock-rejected (max returnable = 80)
        $line1 = GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'purchase_order_item_id' => $po->items[0]->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Grade A Lot',
            'received_quantity' => 100,
            'accepted_quantity' => 70,
            'rejected_quantity' => 20,
            'quarantined_quantity' => 10,
            'unit' => 'kg',
        ]);

        // Line 2: received 100 = 100 accepted
        $line2 = GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'purchase_order_item_id' => $po->items[1]->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Grade B Lot',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]);

        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
        ]);

        $returnSvc = app(ReturnLifecycleService::class);

        // 1. Returning 85 on Line 1 (which includes dock-rejected stock) must be rejected
        try {
            $returnSvc->authorizeReturn($po, $grn, $buyer, [
                'grn_line_item_id' => $line1->id,
                'returned_quantity' => 85,
                'return_reason' => 'Quality issue',
            ], 'auth-h3-1');
            $this->fail('Expected ValidationException when returning dock-rejected quantity.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('returned_quantity', $e->errors());
        }

        // 2. Simulate legacy NULL-line return of 60 on this multi-line GRN
        PurchaseOrderReturn::create([
            'return_number' => 'RET-LEGACY-01',
            'idempotency_key' => 'legacy-h3-01',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'goods_receipt_note_id' => $grn->id,
            'grn_line_item_id' => null,
            'produce_lot_id' => $lot->id,
            'warehouse_id' => $wh->id,
            'item_description' => 'Legacy unattributed',
            'unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $ctx['buyerOrg']->id,
            'returned_quantity' => 60,
            'return_reason' => 'Legacy unattributed return',
            'requested_by' => $buyer->id,
            'status' => PurchaseOrderReturn::STATUS_AUTHORIZED,
            'authorized_by' => $buyer->id,
            'authorized_at' => now(),
        ]);

        // Line 2 (100 accepted) must NOT be blocked by the 60 legacy NULL-line return
        $retLine2 = $returnSvc->authorizeReturn($po, $grn, $buyer, [
            'grn_line_item_id' => $line2->id,
            'returned_quantity' => 100,
            'return_reason' => 'Damaged in transit',
        ], 'auth-h3-2');
        $this->assertSame(100.0, (float) $retLine2->returned_quantity);

        // Total GRN eligible = 80 + 100 = 180; already returned = 60 + 100 = 160; remaining GRN pool = 20.
        // Attempting 30 on Line 1 exceeds remaining GRN pool (160 + 30 > 180) and must be rejected.
        $this->expectException(ValidationException::class);
        $returnSvc->authorizeReturn($po, $grn, $buyer, [
            'grn_line_item_id' => $line1->id,
            'returned_quantity' => 30,
            'return_reason' => 'Exceeds total GRN cap',
        ], 'auth-h3-3');
    }

    public function test_h4_return_idempotency_rejects_mismatched_keys_and_repeated_inspection(): void
    {
        $ctx = $this->buildContext(withStock: false, setDispatchWarehouse: false);
        $buyer = $ctx['buyer'];
        $po = $ctx['po'];
        $poItem = $po->items()->firstOrFail();

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $ctx['seller'], [
            'transporter_name' => 'AgriTrans',
            'vehicle_number' => 'GJ-01-HH-5001',
            'driver_name' => 'Vikram',
            'driver_phone' => '9876543215',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 200,
        ]]);
        app(ShipmentService::class)->markArrivedAtGate($shipment, $buyer);

        $grnSvc = app(GrnService::class);
        $grn = $grnSvc->createDraftForShipment($shipment->fresh(), $buyer, [[
            'shipment_item_id' => $shipment->items->first()->id,
            'purchase_order_item_id' => $poItem->id,
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'G-20 Groundnut',
            'received_quantity' => 200,
            'accepted_quantity' => 200,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnSvc->recordWeightment($grn, $buyer, ['weighbridge_id' => 'WB-H4', 'gross_weight_kg' => 210, 'tare_weight_kg' => 10]);
        $grnSvc->recordSampleAndQualityTest($grn, $buyer, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn, $buyer);

        $returnSvc = app(ReturnLifecycleService::class);
        $ret = $returnSvc->authorizeReturn($po, $grn, $buyer, [
            'grn_line_item_id' => $grn->lineItems()->firstOrFail()->id,
            'returned_quantity' => 50,
            'return_reason' => 'Moisture spot',
        ], 'auth-h4-1');

        // 1. Receipt with key-1 is idempotent; receipt with DIFFERENT key-2 is rejected
        $received = $returnSvc->recordPhysicalReceipt($ret, $ctx['quarantineComp'], $buyer, 'rcpt-key-1');
        $sameRetry = $returnSvc->recordPhysicalReceipt($received, $ctx['quarantineComp'], $buyer, 'rcpt-key-1');
        $this->assertSame($received->id, $sameRetry->id);

        try {
            $returnSvc->recordPhysicalReceipt($received, $ctx['quarantineComp'], $buyer, 'rcpt-key-DIFFERENT');
            $this->fail('Expected ValidationException on mismatched receipt idempotency key.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }

        // 2. Inspection succeeds once, repeated inspection is rejected
        $inspected = $returnSvc->inspectReturn($received, $buyer, [
            'accepted_quantity' => 40,
            'rejected_quantity' => 10,
            'inspection_notes' => '40 kg salvageable',
        ]);

        try {
            $returnSvc->inspectReturn($inspected, $buyer, [
                'accepted_quantity' => 50,
                'rejected_quantity' => 0,
            ]);
            $this->fail('Expected ValidationException on repeated inspectReturn.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }

        // 3. Release with key-1 is idempotent; release with DIFFERENT key-2 after posted_to_ledger is rejected
        $releaseManager = User::factory()->create(['role' => 'admin']);
        $released = $returnSvc->releaseToStorageOrReject(
            $inspected,
            $ctx['storageComp'],
            $ctx['rejectedComp'],
            $releaseManager,
            'rel-key-1'
        );
        $this->assertTrue((bool) $released->posted_to_ledger);

        $sameRelease = $returnSvc->releaseToStorageOrReject(
            $released,
            $ctx['storageComp'],
            $ctx['rejectedComp'],
            $releaseManager,
            'rel-key-1'
        );
        $this->assertSame($released->id, $sameRelease->id);

        $this->expectException(ValidationException::class);
        $returnSvc->releaseToStorageOrReject(
            $released,
            $ctx['storageComp'],
            $ctx['rejectedComp'],
            $releaseManager,
            'rel-key-DIFFERENT'
        );
    }

    public function test_h5_structured_po_cannot_be_marked_delivered_on_partial_dispatch_or_pending_shipment_grn(): void
    {
        $ctx = $this->buildContext(withStock: false, setDispatchWarehouse: false);
        $po = $ctx['po'];
        $poItem = $po->items()->firstOrFail();
        $buyer = $ctx['buyer'];
        $seller = $ctx['seller'];
        $shipmentSvc = app(ShipmentService::class);
        $grnSvc = app(GrnService::class);

        // Dispatch partial Shipment 1 (100 of 200 kg), arrive and finalize GRN
        $s1 = $shipmentSvc->createAndDispatch($po->fresh(), $seller, [
            'transporter_name' => 'Carrier 1',
            'vehicle_number' => 'GJ-01-HH-6001',
            'driver_name' => 'Driver 1',
            'driver_phone' => '9876543216',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]]);
        $shipmentSvc->markArrivedAtGate($s1, $buyer);
        $grn1 = $grnSvc->createDraftForShipment($s1->fresh(), $buyer, [[
            'shipment_item_id' => $s1->items->first()->id,
            'purchase_order_item_id' => $poItem->id,
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'G-20 Groundnut',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnSvc->recordWeightment($grn1, $buyer, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 105, 'tare_weight_kg' => 5]);
        $grnSvc->recordSampleAndQualityTest($grn1, $buyer, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn1, $buyer);

        // 1. Partial dispatch (100/200) CANNOT transition PO to DELIVERED
        $this->actingAs($buyer)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_DELIVERED])
            ->assertSessionHasErrors(['status']);
        $this->assertSame(PurchaseOrder::STATUS_DISPATCHED, $po->fresh()->status);

        // 2. Dispatch remaining Shipment 2 (100 kg) — still in transit (no arrival/GRN yet)
        $s2 = $shipmentSvc->createAndDispatch($po->fresh(), $seller, [
            'transporter_name' => 'Carrier 2',
            'vehicle_number' => 'GJ-01-HH-6002',
            'driver_name' => 'Driver 2',
            'driver_phone' => '9876543217',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]]);

        $this->actingAs($buyer)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_DELIVERED])
            ->assertSessionHasErrors(['status']);
        $this->assertSame(PurchaseOrder::STATUS_DISPATCHED, $po->fresh()->status);

        // 3. Mark Shipment 2 arrived & finalize GRN 2 -> full 200 kg covered -> DELIVERED succeeds!
        $shipmentSvc->markArrivedAtGate($s2, $buyer);
        $grn2 = $grnSvc->createDraftForShipment($s2->fresh(), $buyer, [[
            'shipment_item_id' => $s2->items->first()->id,
            'purchase_order_item_id' => $poItem->id,
            'produce_lot_id' => $ctx['lot']->id,
            'item_description' => 'G-20 Groundnut',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnSvc->recordWeightment($grn2, $buyer, ['weighbridge_id' => 'WB-2', 'gross_weight_kg' => 105, 'tare_weight_kg' => 5]);
        $grnSvc->recordSampleAndQualityTest($grn2, $buyer, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn2, $buyer);

        $this->actingAs($buyer)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_DELIVERED])
            ->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrder::STATUS_DELIVERED, $po->fresh()->status);
    }

    public function test_h5_fpo_gate_exit_handover_also_blocks_partial_dispatch_delivery(): void
    {
        $fpoUser = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $orgSvc = app(OrganizationMembershipService::class);
        $fpoOrg = FpoOrganization::create([
            'name' => 'H5 FPO Org',
            'slug' => 'h5-fpo-org',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-H5-001',
            'incorporation_year' => 2022,
            'registered_address' => 'Rajkot Mandi Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'fpo@h5.in',
            'contact_phone' => '9876543210',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoUser->id,
            'role_in_fpo' => 'admin',
            'is_primary' => true,
        ]);
        $buyerOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'H5 Buyer Org',
            'contact_email' => 'h5@buyer.in',
            'contact_phone' => '9876540001',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $wh = Warehouse::create([
            'code' => 'WH-H5-1',
            'name' => 'H5 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $crop = Crop::create([
            'en_name' => 'Wheat',
            'hi_name' => 'गेहूं',
            'gu_name' => 'ઘઉં',
            'slug' => 'wheat-h5',
            'category' => 'Cereals',
            'season' => 'Rabi',
            'optimal_temp' => '15-25°C',
        ]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-H5-01',
            'farmer_id' => $fpoUser->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 300,
            'unit' => 'kg',
            'quantity_in_kg' => 300,
            'available_quantity_kg' => 300,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $fpoUser->id,
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpoOrg->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 50,
        ]]);
        $po->update(['status' => PurchaseOrder::STATUS_CONFIRMED]);
        $poItem = $po->items()->firstOrFail();

        $s1 = app(ShipmentService::class)->createAndDispatch($po->fresh(), $fpoUser, [
            'transporter_name' => 'FPO Carrier',
            'vehicle_number' => 'GJ-03-H5-1001',
            'driver_name' => 'Harish',
            'driver_phone' => '9876543218',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 100,
        ]]);
        app(ShipmentService::class)->markArrivedAtGate($s1, $buyer);

        $grnSvc = app(GrnService::class);
        $grn1 = $grnSvc->createDraftForShipment($s1->fresh(), $buyer, [[
            'shipment_item_id' => $s1->items->first()->id,
            'purchase_order_item_id' => $poItem->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnSvc->recordWeightment($grn1, $buyer, ['weighbridge_id' => 'WB-H5', 'gross_weight_kg' => 105, 'tare_weight_kg' => 5]);
        $grnSvc->recordSampleAndQualityTest($grn1, $buyer, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn1, $buyer);

        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.store'), [
            'movement_type' => FpoGateExit::MOVEMENT_ORDER_DISPATCH,
            'purchase_order_id' => $po->id,
            'vehicle_number' => 'GJ-03-H5-1001',
            'dispatched_quantity' => 100,
            'unit' => 'kg',
        ])->assertSessionHasNoErrors();

        $exit = FpoGateExit::where('purchase_order_id', $po->id)->firstOrFail();
        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-exit', $exit->id))
            ->assertSessionHasNoErrors();

        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-handover', $exit->id))
            ->assertSessionHasErrors(['purchase_order_id']);
        $this->assertSame(PurchaseOrder::STATUS_DISPATCHED, $po->fresh()->status);
    }
}

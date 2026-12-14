<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\Crop;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\PurchaseOrderReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ReturnLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseA5ReturnLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function createMultiLineGrnContext(): array
    {
        $crop1 = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-a5', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $crop2 = Crop::create(['en_name' => 'Gram', 'hi_name' => 'चना', 'gu_name' => 'ચણા', 'slug' => 'gram-a5', 'category' => 'Pulses', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $ownerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $staffViewer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $qa = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $whMgr = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'A5 Buyer Org',
            'contact_email' => 'a5@buyer.in',
            'contact_phone' => '9876543299',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $ownerAdmin);

        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $staffViewer->id,
            'role_in_org' => BuyerMember::ROLE_STAFF,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $wh = Warehouse::create([
            'code' => 'WH-A5',
            'name' => 'A5 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $storage = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'STR-1', 'name' => 'Storage 1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $quarantine = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'QUA-1', 'name' => 'Quarantine 1', 'type' => 'zone', 'is_quarantine_zone' => true]);

        WarehouseStaffMembership::create(['warehouse_id' => $wh->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);
        WarehouseStaffMembership::create(['warehouse_id' => $wh->id, 'user_id' => $qa->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);
        WarehouseStaffMembership::create(['warehouse_id' => $wh->id, 'user_id' => $whMgr->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $lot1 = ProduceLot::create([
            'lot_number' => 'LOT-A5-1',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop1->slug,
            'variety' => 'Lokwan',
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
        $lot2 = ProduceLot::create([
            'lot_number' => 'LOT-A5-2',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop2->slug,
            'variety' => 'Desi Chana',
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

        $poSvc = app(PurchaseOrderLifecycleService::class);
        $po = $poSvc->createDirectOrder($ownerAdmin, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [
            [
                'produce_lot_id' => $lot1->id,
                'item_description' => 'Lokwan Wheat',
                'ordered_quantity' => 100,
                'unit' => 'kg',
                'unit_price' => 30,
            ],
            [
                'produce_lot_id' => $lot2->id,
                'item_description' => 'Desi Chana',
                'ordered_quantity' => 2,
                'unit' => 'quintal',
                'unit_price' => 5000,
            ],
        ]);
        $poSvc->acceptOrder($po, $farmer);

        $items = $po->items()->orderBy('id')->get();
        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Freight A5',
            'vehicle_number' => 'GJ-03-A5-01',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
        ], [
            ['purchase_order_item_id' => $items[0]->id, 'dispatched_quantity' => 100],
            ['purchase_order_item_id' => $items[1]->id, 'dispatched_quantity' => 2],
        ]);
        app(ShipmentService::class)->markArrivedAtGate($shipment, $clerk);

        $grnSvc = app(GrnService::class);
        $grn = $grnSvc->createDraftForShipment($shipment->fresh(), $clerk, [
            [
                'shipment_item_id' => $shipment->items[0]->id,
                'purchase_order_item_id' => $items[0]->id,
                'produce_lot_id' => $lot1->id,
                'item_description' => 'Lokwan Wheat',
                'received_quantity' => 100,
                'accepted_quantity' => 100,
                'rejected_quantity' => 0,
                'quarantined_quantity' => 0,
                'unit' => 'kg',
                'assigned_grade' => 'A',
            ],
            [
                'shipment_item_id' => $shipment->items[1]->id,
                'purchase_order_item_id' => $items[1]->id,
                'produce_lot_id' => $lot2->id,
                'item_description' => 'Desi Chana',
                'received_quantity' => 2,
                'accepted_quantity' => 2,
                'rejected_quantity' => 0,
                'quarantined_quantity' => 0,
                'unit' => 'quintal',
                'assigned_grade' => 'B',
            ],
        ]);
        $grnSvc->recordWeightment($grn, $clerk, ['weighbridge_id' => 'WB-A5', 'gross_weight_kg' => 320, 'tare_weight_kg' => 20]);
        $grnSvc->recordSampleAndQualityTest($grn, $qa, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn, $whMgr);

        $grnLines = GrnLineItem::where('goods_receipt_note_id', $grn->id)->orderBy('id')->get();

        return compact('farmer', 'ownerAdmin', 'staffViewer', 'clerk', 'qa', 'whMgr', 'buyerOrg', 'wh', 'storage', 'quarantine', 'lot1', 'lot2', 'po', 'shipment', 'grn', 'grnLines');
    }

    public function test_multiline_grn_return_accounting_permissions_and_state_transition_guards(): void
    {
        $ctx = $this->createMultiLineGrnContext();
        $retSvc = app(ReturnLifecycleService::class);

        // Passive buyer org staff cannot authorize returns (403)
        $this->actingAs($ctx['staffViewer'])
            ->post(route('orders.returns.store', $ctx['po']->id), [
                'goods_receipt_note_id' => $ctx['grn']->id,
                'grn_line_item_id' => $ctx['grnLines'][1]->id,
                'returned_quantity' => 1,
                'return_reason' => 'Unauthorized',
                'idempotency_key' => 'a5-unauth',
            ])
            ->assertStatus(403);

        // Multi-line GRN without grn_line_item_id is rejected
        $this->actingAs($ctx['ownerAdmin'])
            ->post(route('orders.returns.store', $ctx['po']->id), [
                'goods_receipt_note_id' => $ctx['grn']->id,
                'returned_quantity' => 1,
                'return_reason' => 'Missing line selection',
                'idempotency_key' => 'a5-missing-line',
            ])
            ->assertSessionHasErrors(['grn_line_item_id']);

        // Partial return on line 2 (Desi Chana, 1 quintal = 100 kg, lot2, grade B)
        $this->actingAs($ctx['ownerAdmin'])
            ->post(route('orders.returns.store', $ctx['po']->id), [
                'goods_receipt_note_id' => $ctx['grn']->id,
                'grn_line_item_id' => $ctx['grnLines'][1]->id,
                'returned_quantity' => 1,
                'return_reason' => 'Partial return on line 2',
                'idempotency_key' => 'a5-ret-line2-1',
            ])
            ->assertRedirect();

        $ret = PurchaseOrderReturn::where('idempotency_key', 'a5-ret-line2-1')->firstOrFail();
        $this->assertSame($ctx['lot2']->id, $ret->produce_lot_id);
        $this->assertSame('quintal', $ret->unit);
        $this->assertSame('B', $ret->assigned_grade);

        // Repeated authorization with same idempotency_key returns existing without creating duplicate
        $dup = $retSvc->authorizeReturn($ctx['po'], $ctx['grn'], $ctx['ownerAdmin'], [
            'grn_line_item_id' => $ctx['grnLines'][1]->id,
            'returned_quantity' => 1,
            'return_reason' => 'Partial return on line 2',
        ], 'a5-ret-line2-1');
        $this->assertSame($ret->id, $dup->id);
        $this->assertSame(1, PurchaseOrderReturn::count());

        // Exceeding remaining quantity on line 2 (only 1 quintal left; requesting 1.5 quintals) -> rejected!
        $this->actingAs($ctx['ownerAdmin'])
            ->post(route('orders.returns.store', $ctx['po']->id), [
                'goods_receipt_note_id' => $ctx['grn']->id,
                'grn_line_item_id' => $ctx['grnLines'][1]->id,
                'returned_quantity' => 1.5,
                'return_reason' => 'Over limit',
                'idempotency_key' => 'a5-ret-line2-over',
            ])
            ->assertSessionHasErrors(['returned_quantity']);

        // Inspection before physical receipt -> rejected
        try {
            $retSvc->inspectReturn($ret, $ctx['qa'], ['accepted_quantity' => 1, 'rejected_quantity' => 0]);
            $this->fail('Expected ValidationException when inspecting unreceived return.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('return', $e->errors());
        }

        // Physical receipt into quarantine + duplicate receipt idempotency
        $retSvc->recordPhysicalReceipt($ret, $ctx['quarantine'], $ctx['clerk'], 'a5-rec-1');
        $retSvc->recordPhysicalReceipt($ret->fresh(), $ctx['quarantine'], $ctx['clerk'], 'a5-rec-1');
        $this->assertSame(2, InventoryLedgerEntry::where('reference_type', 'return_receipt')->count());

        // Quarantined stock cannot be dispatched outbound
        try {
            app(InventoryLedgerService::class)->dispatchOutbound(
                $ctx['quarantine'],
                $ctx['lot2']->id,
                'Desi Chana',
                'B',
                'quintal',
                'buyer_org',
                $ctx['buyerOrg']->id,
                0.5,
                $ctx['whMgr'],
                'a5-disp-quar-fail'
            );
            $this->fail('Expected ValidationException when dispatching quarantined stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('compartment_id', $e->errors());
        }

        // QA inspect: 0.4 quintal accepted, 0.6 quintal rejected
        $retSvc->inspectReturn($ret->fresh(), $ctx['qa'], ['accepted_quantity' => 0.4, 'rejected_quantity' => 0.6]);

        // Assigning rejected goods into normal active storage compartment MUST fail
        try {
            $retSvc->releaseToStorageOrReject($ret->fresh(), $ctx['storage'], $ctx['storage'], $ctx['whMgr'], 'a5-rel-bad-rej');
            $this->fail('Expected ValidationException when assigning rejected goods to normal storage compartment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('rejected_compartment_id', $e->errors());
        }

        // Valid release (0.4 quintal -> storage, 0.6 quintal -> rejected disposal) + repeated release idempotency
        $retSvc->releaseToStorageOrReject($ret->fresh(), $ctx['storage'], null, $ctx['whMgr'], 'a5-rel-ok');
        $retSvc->releaseToStorageOrReject($ret->fresh(), $ctx['storage'], null, $ctx['whMgr'], 'a5-rel-ok');

        $this->assertSame(2, InventoryLedgerEntry::where('reference_type', 'quarantine_release')->count());
        $this->assertSame(2, InventoryLedgerEntry::where('reference_type', 'return_rejection')->count());

        // 0.4 quintal = 40 kg added back to lot2 commercial availability (was 500 - 0 reserved/sold -> +40 = 540 or baseline + 40)
        $storBal = InventoryLotBalance::where('compartment_id', $ctx['storage']->id)->firstOrFail();
        $this->assertEquals(InventoryLedgerEntry::toMicroUnits(0.4), $storBal->balance_micro_units);
        $this->assertSame('quintal', $storBal->canonical_unit);
    }
}

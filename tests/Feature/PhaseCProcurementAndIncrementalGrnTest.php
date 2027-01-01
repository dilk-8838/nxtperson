<?php

namespace Tests\Feature;

use App\Models\GoodsReceiptNote;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseCProcurementAndIncrementalGrnTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotation_accept_creates_pending_confirmation_po_requiring_explicit_seller_acceptance(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-PHC-001',
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'Lokwan Wheat 1000 kg',
            'quantity' => 1000,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'delivery_address' => 'Rajkot Yard',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QUO-PHC-001',
            'rfq_id' => $rfq->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'quoted_quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 40,
            'additional_charges' => 0,
            'tax_amount' => 0,
            'total_amount' => 40000,
            'estimated_delivery_date' => now()->addDays(7)->toDateString(),
            'valid_until' => now()->addDays(5)->toDateString(),
            'status' => Quotation::STATUS_PENDING,
        ]);

        $this->actingAs($buyer)
            ->post(route('quotations.accept', $quotation->id))
            ->assertRedirect();

        $po = PurchaseOrder::where('quotation_id', $quotation->id)->firstOrFail();
        $this->assertEquals(PurchaseOrder::STATUS_PENDING_CONFIRMATION, $po->status);
        $this->assertNotNull($po->expires_at);

        // Seller accepts explicitly
        $this->actingAs($farmer)
            ->post(route('orders.accept', $po->id))
            ->assertRedirect();

        $po->refresh();
        $this->assertEquals(PurchaseOrder::STATUS_CONFIRMED, $po->status);
    }

    /**
     * Quotations from companies crashed on acceptance because the organization classes were not imported.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('quotingOrganizations')]
    public function test_quotation_from_an_organization_can_be_accepted_only_while_it_is_approved(string $type): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => $type, 'status' => 'active']);
        $contact = [
            'name' => 'Quoting Org', 'slug' => 'quoting-org', 'authorized_representative_name' => $seller->name,
            'contact_email' => $seller->email, 'contact_phone' => '9876500222', 'district' => 'Rajkot', 'state' => 'Gujarat',
            'pincode' => '360001', 'verification_status' => 'approved',
        ];
        $org = $type === 'supplier'
            ? \App\Models\SupplierOrganization::create($contact + ['category' => 'seeds', 'operating_address' => 'Rajkot'])
            : \App\Models\FpoOrganization::create($contact + ['organization_type' => 'FPC', 'registration_number' => 'REG-1', 'registered_address' => 'Rajkot']);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-ORG-1', 'buyer_id' => $buyer->id, 'item_type' => 'produce', 'title' => 'Wheat', 'quantity' => 100,
            'unit' => 'kg', 'delivery_district' => 'Rajkot', 'target_delivery_date' => now()->addDays(10)->toDateString(), 'status' => Rfq::STATUS_OPEN,
        ]);
        $quotation = Quotation::create([
            'quotation_number' => 'QUO-ORG-1', 'rfq_id' => $rfq->id, 'seller_user_id' => $seller->id, 'seller_type' => $type,
            $type.'_organization_id' => $org->id, 'quoted_quantity' => 100, 'unit' => 'kg', 'unit_price' => 40, 'total_amount' => 4000,
            'estimated_delivery_date' => now()->addDays(7)->toDateString(), 'valid_until' => now()->addDays(5)->toDateString(), 'status' => Quotation::STATUS_PENDING,
        ]);

        $org->update(['verification_status' => 'suspended']);
        $this->actingAs($buyer)->post(route('quotations.accept', $quotation->id))->assertSessionHasErrors('quotation');
        $this->assertSame(0, PurchaseOrder::count());

        $org->update(['verification_status' => 'approved']);
        $this->actingAs($buyer)->post(route('quotations.accept', $quotation->id))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($org->id, (int) PurchaseOrder::sole()->{$type.'_organization_id'});
    }

    public static function quotingOrganizations(): array
    {
        return ['supplier' => ['supplier'], 'fpo' => ['fpo']];
    }

    public function test_one_grn_per_shipment_with_incremental_receipt_events_and_idempotency(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $farmer = User::factory()->create(['role' => 'farmer']);
        $whStaff = User::factory()->create();

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Phase C Buyer Org',
            'contact_email' => 'phc@buyer.test',
            'contact_phone' => '9876500111',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-PHC-01',
            'name' => 'Phase C Silo',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC Rajkot',
            'district' => 'Rajkot',
        ]);

        WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $whStaff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => 'active',
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'GIDC Rajkot',
            'delivery_district' => 'Rajkot',
        ], [[
            'item_description' => 'Groundnut Bold',
            'ordered_quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 80,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh('items'), $farmer, [
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Saurashtra Freight',
            'vehicle_number' => 'GJ-03-AX-9090',
            'driver_name' => 'Kishore',
            'driver_phone' => '9898989898',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 1000,
        ]]);
        app(ShipmentService::class)->markArrivedAtGate($shipment, $whStaff, []);

        $grnService = app(GrnService::class);

        // Create initial draft GRN (with 0 initial line items, using incremental receipts)
        $grn1 = $grnService->createDraftForShipment($shipment, $whStaff, []);
        // Calling createDraftForShipment again returns the same draft GRN (1 GRN per shipment)
        $grn2 = $grnService->createDraftForShipment($shipment, $whStaff, []);
        $this->assertEquals($grn1->id, $grn2->id);
        $this->assertEquals(1, GoodsReceiptNote::where('shipment_id', $shipment->id)->count());

        $shipmentItem = $shipment->items()->firstOrFail();

        // Incremental receipt 1: 400 kg (350 accepted, 50 quarantined) + idempotent replay
        $ev1 = $grnService->recordIncrementalReceipt($grn1, $whStaff, $shipmentItem->id, [
            'received_quantity' => 400,
            'accepted_quantity' => 350,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 50,
            'assigned_grade' => 'A',
            'notes' => 'Batch 1 unloaded',
        ], 'inc-rcpt-1');

        $ev1Replay = $grnService->recordIncrementalReceipt($grn1, $whStaff, $shipmentItem->id, [
            'received_quantity' => 400,
            'accepted_quantity' => 350,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 50,
        ], 'inc-rcpt-1');

        $this->assertEquals($ev1->id, $ev1Replay->id);

        // Incremental receipt 2: 600 kg (550 accepted, 50 rejected) -> cumulative 1000 kg
        $grnService->recordIncrementalReceipt($grn1, $whStaff, $shipmentItem->id, [
            'received_quantity' => 600,
            'accepted_quantity' => 550,
            'rejected_quantity' => 50,
            'quarantined_quantity' => 0,
            'notes' => 'Batch 2 unloaded',
        ], 'inc-rcpt-2');

        $lineItem = $grn1->fresh('lineItems')->lineItems->first();
        $this->assertEquals(1000.0, (float) $lineItem->received_quantity);
        $this->assertEquals(900.0, (float) $lineItem->accepted_quantity);
        $this->assertEquals(50.0, (float) $lineItem->rejected_quantity);
        $this->assertEquals(50.0, (float) $lineItem->quarantined_quantity);

        // Over-receipt beyond 1000 kg dispatched must be rejected
        try {
            $grnService->recordIncrementalReceipt($grn1, $whStaff, $shipmentItem->id, [
                'received_quantity' => 10,
                'accepted_quantity' => 10,
                'rejected_quantity' => 0,
                'quarantined_quantity' => 0,
            ], 'inc-rcpt-over');
            $this->fail('Expected ValidationException on over-receipt.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('received_quantity', $e->errors());
        }
    }
}

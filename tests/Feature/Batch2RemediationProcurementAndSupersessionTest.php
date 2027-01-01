<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\GoodsReceiptNote;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch2RemediationProcurementAndSupersessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_reservation_requires_explicit_seller_po_confirmation(): void
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-B2R-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 75,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $this->actingAs($buyer)
            ->post(route('buyer.lot.reserve', $lot->id), ['quantity_kg' => 100])
            ->assertRedirect();

        $po = PurchaseOrder::where('produce_lot_id', $lot->id)->firstOrFail();
        $this->assertSame(PurchaseOrder::STATUS_PENDING_CONFIRMATION, $po->status);
        $this->assertNotNull($po->expires_at);

        // Seller cannot bypass orders.accept via generic orders.status
        $this->actingAs($farmer)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_CONFIRMED])
            ->assertSessionHasErrors('status');

        // Explicit seller acceptance transitions to confirmed
        $this->actingAs($farmer)
            ->post(route('orders.accept', $po->id))
            ->assertRedirect();

        $this->assertSame(PurchaseOrder::STATUS_CONFIRMED, $po->fresh()->status);
    }

    public function test_enterprise_po_blocks_manual_dispatch_and_delivery_bypass_and_allows_http_grn_supersession_and_evidence(): void
    {
        Storage::fake('local');

        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $buyerAdmin = User::factory()->create(['role' => 'buyer', 'status' => 'active', 'email' => 'buyer.admin@test.in']);
        $whManager = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $weighClerk = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $qaAnalyst = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Batch2 Test Hub',
            'contact_email' => 'b2@hub.in',
            'contact_phone' => '9876543200',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyerAdmin);

        $warehouse = Warehouse::create([
            'code' => 'WH-B2R-01',
            'name' => 'Sanand Depot',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand GIDC',
            'district' => 'Ahmedabad',
        ]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whManager->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $weighClerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WEIGHBRIDGE_CLERK, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $qaAnalyst->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => 'active']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-B2R-WHT',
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
            'harvest_date' => now()->subDay()->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyerAdmin, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand GIDC',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'ordered_quantity' => 300,
            'unit' => 'kg',
            'unit_price' => 30,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        // Seller cannot jump confirmed -> processing -> ready_for_dispatch -> dispatched without a Shipment!
        $this->actingAs($farmer)->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_PROCESSING])->assertRedirect();
        $this->actingAs($farmer)->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_READY_FOR_DISPATCH])->assertRedirect();
        $this->actingAs($farmer)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_DISPATCHED])
            ->assertSessionHasErrors('status');

        // Dispatch genuine shipment
        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Gati',
            'vehicle_number' => 'GJ-01-AA-5566',
            'driver_name' => 'Babu',
            'driver_phone' => '9988776655',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 300,
        ]]);

        // Upload & stream shipment evidence (outsider blocked)
        $file = UploadedFile::fake()->image('lr_slip.jpg');
        $this->actingAs($outsider)
            ->post(route('shipments.evidence.store', $shipment->id), ['delivery_evidence' => $file])
            ->assertStatus(403);

        $this->actingAs($farmer)
            ->post(route('shipments.evidence.store', $shipment->id), ['delivery_evidence' => $file])
            ->assertRedirect();
        $this->assertNotNull($shipment->fresh()->delivery_evidence_path);

        // Cannot manually mark delivered BEFORE arrival + finalized GRN!
        $this->actingAs($buyerAdmin)
            ->post(route('orders.status', $po->id), ['status' => PurchaseOrder::STATUS_DELIVERED])
            ->assertSessionHasErrors('status');

        app(ShipmentService::class)->markArrivedAtGate($shipment->fresh(), $whManager);

        $grnService = app(GrnService::class);
        $grn1 = $grnService->createDraftForShipment($shipment->fresh(), $whManager, [[
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'received_quantity' => 300,
            'accepted_quantity' => 280,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 20,
            'unit' => 'kg',
        ]]);
        $grnService->recordWeightment($grn1, $weighClerk, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 800, 'tare_weight_kg' => 500]);
        $grnService->recordSampleAndQualityTest($grn1, $qaAnalyst, ['moisture_percent' => 11.2, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grn1 = $grnService->finalizePhysicalGrn($grn1, $whManager);

        // Create finalized replacement GRN2 and execute HTTP supersession (requires dual authorizers)
        $grn2 = GoodsReceiptNote::create([
            'grn_number' => 'GRN-SUP-002',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'is_initial' => false,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'created_by' => $whManager->id,
        ]);
        $grn2->lineItems()->create([
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'received_quantity' => 300,
            'accepted_quantity' => 295,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 5,
            'unit' => 'kg',
        ]);
        $grnService->recordWeightment($grn2, $weighClerk, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 800, 'tare_weight_kg' => 500]);
        $grnService->recordSampleAndQualityTest($grn2, $qaAnalyst, ['moisture_percent' => 11.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grn2 = $grnService->finalizePhysicalGrn($grn2, $whManager);

        // Outsider cannot supersede -> 403
        $this->actingAs($outsider)
            ->post(route('grns.supersede', $grn1->id), [
                'replacement_grn_id' => $grn2->id,
                'secondary_authorizer_email' => $buyerAdmin->email,
                'reason' => 'Unauthorized',
            ])
            ->assertStatus(403);

        // Retired single-step supersede endpoint is blocked even for authorized manager (Decision #1)
        $this->actingAs($whManager)
            ->post(route('grns.supersede', $grn1->id), [
                'replacement_grn_id' => $grn2->id,
                'secondary_authorizer_email' => $buyerAdmin->email,
                'reason' => 'Legacy single-step attempt',
            ])
            ->assertSessionHasErrors('supersession');

        // Step 1: Warehouse manager requests two-step supersession
        $this->actingAs($whManager)
            ->post(route('grns.supersession-requests.store', $grn1->id), [
                'replacement_grn_id' => $grn2->id,
                'reason' => 'Revised QA arbitration sample passed 15 kg extra.',
            ])
            ->assertRedirect(route('grns.show', $grn1->id));

        $supReq = \App\Models\GrnSupersessionRequest::where('original_grn_id', $grn1->id)->firstOrFail();

        // Step 2 & 3: Independent authenticated buyer admin approves and executes atomically
        $this->actingAs($buyerAdmin)
            ->post(route('grn-supersession-requests.approve', $supReq->id), [
                'decision_notes' => 'Independently verified QA arbitration sample.',
            ])
            ->assertRedirect(route('grns.show', $grn2->id));

        $this->assertSame($grn2->id, $grnService->resolveActiveGrnForShipment($shipment->fresh())?->id);
    }
}

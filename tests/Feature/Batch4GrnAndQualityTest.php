<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\Crop;
use App\Models\GoodsReceiptNote;
use App\Models\ProduceLot;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch4GrnAndQualityTest extends TestCase
{
    use RefreshDatabase;

    public function test_universal_grn_lifecycle_immutability_triggers_and_supersession(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $procOfficer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $receivingClerk = User::factory()->create();
        $weighClerk = User::factory()->create();
        $qaAnalyst = User::factory()->create();
        $whManager = User::factory()->create();

        $orgService = app(OrganizationMembershipService::class);
        $buyerOrg = $orgService->createBuyerOrganizationWithOwner([
            'name' => 'Agro Millers',
            'contact_email' => 'ops@millers.in',
            'contact_phone' => '9876512345',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyerAdmin);

        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $procOfficer->id,
            'role_in_org' => BuyerMember::ROLE_PROCUREMENT_OFFICER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $warehouse = Warehouse::create([
            'code' => 'WH-GRN-1',
            'name' => 'Sanand Silo',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $receivingClerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $weighClerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WEIGHBRIDGE_CLERK, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $qaAnalyst->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => 'active']);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whManager->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-GRN-01',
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
            'delivery_address' => 'Sanand Silo',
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
            'transporter_name' => 'Patel Transport',
            'vehicle_number' => 'GJ-01-XY-1111',
            'driver_name' => 'Karan',
            'driver_phone' => '9876598765',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 500,
        ]]);

        // 1. Receiving clerk creates GRN draft
        $this->actingAs($receivingClerk)->post(route('shipments.grns.store', $shipment->id), [
            'line_items' => [[
                'shipment_item_id' => $shipment->items()->first()->id,
                'purchase_order_item_id' => $po->items()->first()->id,
                'produce_lot_id' => $lot->id,
                'item_description' => 'Wheat Sharbati',
                'received_quantity' => 500,
                'accepted_quantity' => 450,
                'rejected_quantity' => 0,
                'quarantined_quantity' => 50,
                'unit' => 'kg',
            ]],
        ])->assertRedirect();

        $grn1 = GoodsReceiptNote::firstOrFail();

        // 2. Weighbridge clerk records weightment (clerk cannot finalize)
        $this->actingAs($weighClerk)->post(route('grns.weightments.store', $grn1->id), [
            'weighbridge_id' => 'WB-SANAND-01',
            'certificate_number' => 'CERT-882',
            'gross_weight_kg' => 1500,
            'tare_weight_kg' => 1000,
        ])->assertRedirect();
        $this->actingAs($weighClerk)->post(route('grns.finalize', $grn1->id))->assertStatus(403);

        // 3. QA analyst records sample & test
        $this->actingAs($qaAnalyst)->post(route('grns.quality-tests.store', $grn1->id), [
            'seal_number' => 'SEAL-101',
            'moisture_percent' => 11.8,
            'foreign_matter_percent' => 0.8,
            'damaged_percent' => 1.0,
            'assigned_grade' => 'Grade A',
            'outcome' => 'passed',
        ])->assertRedirect();

        // 4. Warehouse manager finalizes physical GRN
        $this->actingAs($whManager)->post(route('grns.finalize', $grn1->id))->assertRedirect();
        $grn1->refresh();
        $this->assertTrue($grn1->isFinalized());
        $this->assertStringStartsWith('v1:sha256:', $grn1->grn_hash);

        // 5. Buyer procurement officer records commercial acceptance
        $this->actingAs($procOfficer)->post(route('grns.commercial-decision', $grn1->id), [
            'decision' => 'accept',
        ])->assertRedirect();
        $this->assertSame(GoodsReceiptNote::COMMERCIAL_ACCEPTED, $grn1->fresh()->commercial_status);

        // 6. Immutability trigger blocks modifying finalized GRN line item
        try {
            DB::table('grn_line_items')->where('goods_receipt_note_id', $grn1->id)->update(['accepted_quantity' => 499]);
            $this->fail('Expected SQLite trigger to block finalized line item mutation.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('cannot be modified', strtolower($e->getMessage()));
        }

        // 7. Create replacement GRN2 in same context, finalize, and supersede with dual authorization
        $grn2 = GoodsReceiptNote::create([
            'grn_number' => 'GRN-REV-002',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'is_initial' => false,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'created_by' => $whManager->id,
        ]);
        $grnService = app(GrnService::class);
        $grn2->lineItems()->create([
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Sharbati',
            'received_quantity' => 500,
            'accepted_quantity' => 480,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 20,
            'unit' => 'kg',
        ]);
        $grnService->recordWeightment($grn2, $weighClerk, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 1500, 'tare_weight_kg' => 1000]);
        $grnService->recordSampleAndQualityTest($grn2, $qaAnalyst, ['moisture_percent' => 11.5, 'assigned_grade' => 'Grade A', 'outcome' => 'passed']);
        $grn2 = $grnService->finalizePhysicalGrn($grn2, $whManager);

        $sup = $grnService->supersedeGrn($grn1, $grn2, $whManager, $buyerAdmin, 'Arbitration re-grading adjusted quarantine.');
        $this->assertSame($grn2->id, $grnService->resolveActiveGrnForShipment($shipment)?->id);

        // 8. Cycle attempt G2 -> G1 rejected
        try {
            $grnService->supersedeGrn($grn2, $grn1, $whManager, $buyerAdmin, 'Invalid cycle');
            $this->fail('Expected CircularGrnSupersession ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('supersession', $e->errors());
        }

        // 9. Append-only trigger blocks supersession delete
        $this->expectException(QueryException::class);
        DB::table('grn_supersessions')->where('id', $sup->id)->delete();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\ProduceLot;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch3ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_partial_shipments_and_over_dispatch_prevention(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyerUser = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $whStaff = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $orgService = app(OrganizationMembershipService::class);
        $buyerOrg = $orgService->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Logistics Hub',
            'contact_email' => 'ops@hub.in',
            'contact_phone' => '9876509999',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyerUser);

        $warehouse = Warehouse::create([
            'code' => 'WH-SHP-1',
            'name' => 'Receiving Hub 1',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $whStaff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-SHP-01',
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
            'harvest_date' => now()->subDays(3)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $lifecycle = app(PurchaseOrderLifecycleService::class);
        $po = $lifecycle->createDirectOrder($buyerUser, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Lot',
            'ordered_quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 30,
        ]]);

        $lifecycle->acceptOrder($po, $farmer);
        $poItem = $po->items()->firstOrFail();

        // Dispatch partial shipment 1 (300 kg)
        $shipmentService = app(ShipmentService::class);
        $shp1 = $shipmentService->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Saurashtra Freight',
            'vehicle_number' => 'GJ-03-AB-1234',
            'driver_name' => 'Ramesh Bhai',
            'driver_phone' => '9876500111',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 300,
        ]]);

        $this->assertSame(Shipment::STATUS_DISPATCHED, $shp1->status);
        $this->assertEquals(300.0, (float) $poItem->fresh()->dispatched_quantity);

        // Attempt to over-dispatch 250 kg (only 200 kg remaining) -> rejected
        try {
            $shipmentService->createAndDispatch($po->fresh(), $farmer, [
                'transporter_name' => 'Saurashtra Freight',
                'vehicle_number' => 'GJ-03-AB-9999',
                'driver_name' => 'Mahesh Bhai',
                'driver_phone' => '9876500222',
            ], [[
                'purchase_order_item_id' => $poItem->id,
                'dispatched_quantity' => 250,
            ]]);
            $this->fail('Expected over-dispatch ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        // Dispatch remaining 200 kg
        $shp2 = $shipmentService->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Saurashtra Freight',
            'vehicle_number' => 'GJ-03-AB-5678',
            'driver_name' => 'Mahesh Bhai',
            'driver_phone' => '9876500222',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'dispatched_quantity' => 200,
        ]]);

        $this->assertEquals(500.0, (float) $poItem->fresh()->dispatched_quantity);

        // Warehouse receiving clerk marks shipment 1 arrived at gate
        $this->actingAs($whStaff)->post(route('shipments.arrive', $shp1->id))->assertRedirect();
        $this->assertSame(Shipment::STATUS_ARRIVED_AT_GATE, $shp1->fresh()->status);
    }
}

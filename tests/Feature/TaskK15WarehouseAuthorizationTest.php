<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Policies\GoodsReceiptNotePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK15WarehouseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_associated_warehouses_excludes_inactive_warehouses(): void
    {
        $ownerOrg = BuyerOrganization::create([
            'name' => 'WH Owner Org',
            'slug' => 'wh-owner-'.Str::lower(Str::random(6)),
            'registration_number' => 'REG-WH-'.Str::upper(Str::random(6)),
            'gst_number' => '24CCC'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'wh-owner@example.test',
            'contact_phone' => '9876500003',
            'operating_address' => 'Anand Test Road',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
        $user = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $activeWh = Warehouse::create([
            'code' => 'WH-ACT-'.Str::upper(Str::random(4)),
            'name' => 'Active Warehouse',
            'address' => 'Test Industrial Area',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'status' => 'active',
            'owner_buyer_org_id' => $ownerOrg->id,
            'operator_buyer_org_id' => $ownerOrg->id,
        ]);
        $suspendedWh = Warehouse::create([
            'code' => 'WH-SUS-'.Str::upper(Str::random(4)),
            'name' => 'Suspended Warehouse',
            'address' => 'Test Industrial Area 2',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'status' => 'suspended',
            'owner_buyer_org_id' => $ownerOrg->id,
            'operator_buyer_org_id' => $ownerOrg->id,
        ]);

        WarehouseStaffMembership::create([
            'warehouse_id' => $activeWh->id,
            'user_id' => $user->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);
        WarehouseStaffMembership::create([
            'warehouse_id' => $suspendedWh->id,
            'user_id' => $user->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        $ids = $user->associatedWarehouses()->pluck('warehouses.id')->all();
        $this->assertContains($activeWh->id, $ids);
        $this->assertNotContains($suspendedWh->id, $ids);
    }

    public function test_grn_creator_cannot_finalize_their_own_grn(): void
    {
        $ownerOrg = BuyerOrganization::create([
            'name' => 'GRN Buyer Org',
            'slug' => 'grn-buyer-'.Str::lower(Str::random(6)),
            'registration_number' => 'REG-GRN-'.Str::upper(Str::random(6)),
            'gst_number' => '24DDD'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'grn-buyer@example.test',
            'contact_phone' => '9876500004',
            'operating_address' => 'Anand Test Road',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $managerA = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $managerB = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $wh = Warehouse::create([
            'code' => 'WH-SOD-'.Str::upper(Str::random(4)),
            'name' => 'SoD Warehouse',
            'address' => 'SoD Test Road',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'status' => 'active',
            'owner_buyer_org_id' => $ownerOrg->id,
            'operator_buyer_org_id' => $ownerOrg->id,
        ]);

        WarehouseStaffMembership::create([
            'warehouse_id' => $wh->id,
            'user_id' => $managerA->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);
        WarehouseStaffMembership::create([
            'warehouse_id' => $wh->id,
            'user_id' => $managerB->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $ownerOrg->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'SoD Test Commodity',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 10,
            'subtotal' => 1000,
            'total_amount' => 1000,
            'delivery_address' => 'Anand',
            'delivery_district' => 'Anand',
            'status' => 'confirmed',
        ]);
        $shipment = Shipment::create([
            'shipment_number' => 'SHP-'.Str::upper(Str::random(6)),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $wh->id,
            'transporter_name' => 'Test Logistics',
            'vehicle_number' => 'GJ-23-AB-1234',
            'driver_name' => 'Test Driver',
            'driver_phone' => '9876500099',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);
        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-'.Str::upper(Str::random(6)),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $wh->id,
            'created_by' => $managerA->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);

        $policy = new GoodsReceiptNotePolicy;
        $this->assertFalse($policy->finalizePhysical($managerA, $grn));
        $this->assertTrue($policy->finalizePhysical($managerB, $grn));
    }
}

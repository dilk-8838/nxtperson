<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\LogisticsOrganization;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch5RemediationUiAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_roles_include_receiving_clerk_and_inventory_controller_and_exclude_gate_clerk(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $staff = User::factory()->create(['email' => 'inv.ctrl@warehouse.in']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'UI Whse Corp',
            'contact_email' => 'uiwh@corp.in',
            'contact_phone' => '9876543999',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $owner);

        $warehouse = Warehouse::create([
            'code' => 'WH-B5-01',
            'name' => 'Batch5 Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC Rajkot',
            'district' => 'Rajkot',
        ]);

        $resp = $this->actingAs($owner)->get(route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'team']));
        $resp->assertOk()
            ->assertDontSee('gate_clerk', false)
            ->assertSee('value="receiving_clerk"', false)
            ->assertSee('value="inventory_controller"', false);

        // Assign inventory_controller role via form route -> succeeds
        $this->actingAs($owner)
            ->post(route('enterprise.staff.store', $warehouse->id), [
                'email' => $staff->email,
                'role_in_facility' => WarehouseStaffMembership::ROLE_INVENTORY_CONTROLLER,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('warehouse_staff_memberships', [
            'warehouse_id' => $warehouse->id,
            'user_id' => $staff->id,
            'role_in_facility' => 'inventory_controller',
        ]);

        // Assigning removed invalid role 'gate_clerk' fails validation
        $this->actingAs($owner)
            ->post(route('enterprise.staff.store', $warehouse->id), [
                'email' => $staff->email,
                'role_in_facility' => 'gate_clerk',
            ])
            ->assertSessionHasErrors('role_in_facility');
    }

    public function test_grn_show_role_visibility_shipment_evidence_dispute_ui_admin_orgs_and_mobile_nav(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $buyerAdmin = User::factory()->create(['role' => 'buyer']);
        $procOfficer = User::factory()->create(['role' => 'buyer']);
        $farmer = User::factory()->create(['role' => 'farmer']);
        $weighClerk = User::factory()->create();

        $orgSvc = app(OrganizationMembershipService::class);
        $buyerOrg = $orgSvc->createBuyerOrganizationWithOwner([
            'name' => 'Gov Buyer Corp',
            'contact_email' => 'gov@buyer.in',
            'contact_phone' => '9876548881',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyerAdmin);

        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $procOfficer->id,
            'role_in_org' => BuyerMember::ROLE_PROCUREMENT_OFFICER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $logisticsOrg = $orgSvc->createLogisticsOrganizationWithOwner([
            'name' => 'Gov 3PL Co',
            'contact_email' => 'gov@3pl.in',
            'contact_phone' => '9876548882',
            'operating_address' => 'Kutch',
            'district' => 'Kutch',
        ], $farmer);

        $warehouse = Warehouse::create([
            'code' => 'WH-B5-02',
            'name' => 'Role Gate Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $weighClerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WEIGHBRIDGE_CLERK, 'status' => 'active']);
        WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'BIN-1', 'name' => 'Main', 'type' => 'bin']);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyerAdmin, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'item_description' => 'Sesame Seeds',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 110,
        ]]);

        // Pending confirmation PO detail shows Accept & Reject forms, mobile drawer links, no literal <x-icon, no payment_status select
        $this->actingAs($farmer)
            ->get(route('orders.show', $po->id))
            ->assertOk()
            ->assertSee(route('orders.accept', $po->id), false)
            ->assertSee(route('orders.reject', $po->id), false)
            ->assertSee(route('orders.disputes.store', $po->id), false)
            ->assertDontSee('name="payment_status"', false)
            ->assertDontSee('&lt;x-icon', false)
            ->assertSee('Enterprise Portal')
            ->assertSee('Disputes &amp; Mediation', false);

        app(PurchaseOrderLifecycleService::class)->acceptOrder($po->fresh(), $farmer);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Road Cargo',
            'vehicle_number' => 'GJ-03-RR-1010',
            'driver_name' => 'Harish',
            'driver_phone' => '9876543210',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 200,
        ]]);

        // Shipment show renders Upload Shipment Evidence form and submits file cleanly
        $this->actingAs($farmer)
            ->get(route('shipments.show', $shipment->id))
            ->assertOk()
            ->assertSee('Upload Shipment Evidence');

        $this->actingAs($farmer)
            ->post(route('shipments.evidence.store', $shipment->id), [
                'delivery_evidence' => UploadedFile::fake()->image('pod.png'),
            ])
            ->assertRedirect(route('shipments.show', $shipment->id));

        // Open dispute from order-detail category -> succeeds
        $this->actingAs($buyerAdmin)
            ->post(route('orders.disputes.store', $po->id), [
                'category' => 'quantity_shortage',
                'notes' => 'Dispatch weighment deficit noted.',
            ])
            ->assertRedirect();

        // Draft GRN shows ONLY weighment form to weighbridge_clerk, and hides QA / Finalize / Unloading forms
        $grn = app(GrnService::class)->createDraftForShipment($shipment, $buyerAdmin, [[
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'item_description' => 'Sesame Seeds',
            'received_quantity' => 200,
            'accepted_quantity' => 200,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);

        $this->actingAs($weighClerk)
            ->get(route('grns.show', $grn->id))
            ->assertOk()
            ->assertSee('Record Weighbridge Weightment')
            ->assertDontSee('Record QA Sample &amp; Lab Test', false)
            ->assertDontSee('Finalize &amp; Lock GRN', false);

        // Buyer cannot see weighbridge weightment form on draft GRN
        $this->actingAs($procOfficer)
            ->get(route('grns.show', $grn->id))
            ->assertOk()
            ->assertDontSee('Record Weighbridge Weightment');

        // Admin Enterprise Oversight shows Buyer Org & 3PL approval forms + Admin link in nav/mobile drawer
        $this->actingAs($admin)
            ->get(route('admin.enterprise.index'))
            ->assertOk()
            ->assertSee('Review Buyer Org')
            ->assertSee('Review 3PL Org')
            ->assertSee('Admin Enterprise Operations');

        $this->actingAs($admin)
            ->post(route('admin.enterprise.buyer-orgs.review', $buyerOrg->id), [
                'status' => BuyerOrganization::STATUS_ACTIVE,
                'verification_status' => 'verified',
            ])
            ->assertRedirect(route('admin.enterprise.index'));

        $this->actingAs($admin)
            ->post(route('admin.enterprise.logistics-orgs.review', $logisticsOrg->id), [
                'status' => LogisticsOrganization::STATUS_ACTIVE,
                'verification_status' => 'verified',
            ])
            ->assertRedirect(route('admin.enterprise.index'));

        $this->assertSame('verified', $buyerOrg->fresh()->verification_status);
        $this->assertSame('verified', $logisticsOrg->fresh()->verification_status);
    }
}

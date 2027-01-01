<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnSupersessionRequest;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\RfqInvitation;
use App\Models\Shipment;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\GrnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskK16BCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_org_recovery_and_admin_enterprise_ui_expose_recovery_mode_and_compromised_owner_fields(): void
    {
        $publicHtml = $this->get(route('org.recovery.request'))->assertOk()->getContent();
        $this->assertStringContainsString('name="recovery_mode"', $publicHtml);
        $this->assertStringContainsString('name="compromised_owner_email"', $publicHtml);
        $this->assertStringContainsString('Additional Owner Access', $publicHtml);
        $this->assertStringContainsString('Confirmed Compromised-Owner Recovery', $publicHtml);

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $adminHtml = $this->actingAs($admin)->get(route('admin.enterprise.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Owner Recovery Requests', $adminHtml);
    }

    public function test_grn_supersession_blocks_duplicate_pending_replacement_and_deactivated_requester(): void
    {
        $org = BuyerOrganization::create([
            'name' => 'K16B GRN Org',
            'slug' => 'k16b-grn-'.Str::lower(Str::random(6)),
            'registration_number' => 'REG-B-'.Str::upper(Str::random(6)),
            'gst_number' => '24KBB'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'k16b-grn@example.test',
            'contact_phone' => '9876500111',
            'operating_address' => 'Anand Rd',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $mgrA = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $mgrB = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $wh = Warehouse::create([
            'code' => 'WH-KB-'.Str::upper(Str::random(4)),
            'name' => 'KB WH',
            'address' => 'Anand WH Rd',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'status' => 'active',
            'owner_buyer_org_id' => $org->id,
            'operator_buyer_org_id' => $org->id,
        ]);

        $memA = WarehouseStaffMembership::create([
            'warehouse_id' => $wh->id,
            'user_id' => $mgrA->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);
        WarehouseStaffMembership::create([
            'warehouse_id' => $wh->id,
            'user_id' => $mgrB->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-KB-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $org->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Groundnut',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Anand',
            'delivery_district' => 'Anand',
            'status' => 'confirmed',
        ]);
        $ship1 = Shipment::create([
            'shipment_number' => 'SHP-KB1-'.Str::upper(Str::random(4)),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $wh->id,
            'transporter_name' => 'T1',
            'vehicle_number' => 'GJ-23-AA-0001',
            'driver_name' => 'D1',
            'driver_phone' => '9876500112',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);
        $ship2 = Shipment::create([
            'shipment_number' => 'SHP-KB2-'.Str::upper(Str::random(4)),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $wh->id,
            'transporter_name' => 'T2',
            'vehicle_number' => 'GJ-23-AA-0002',
            'driver_name' => 'D2',
            'driver_phone' => '9876500113',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $orig1 = GoodsReceiptNote::create(['grn_number' => 'GRN-K1', 'purchase_order_id' => $po->id, 'shipment_id' => $ship1->id, 'warehouse_id' => $wh->id, 'created_by' => $seller->id, 'is_initial' => true, 'status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_by' => $mgrA->id, 'finalized_at' => now()]);
        $orig2 = GoodsReceiptNote::create(['grn_number' => 'GRN-K2', 'purchase_order_id' => $po->id, 'shipment_id' => $ship2->id, 'warehouse_id' => $wh->id, 'created_by' => $seller->id, 'is_initial' => true, 'status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_by' => $mgrA->id, 'finalized_at' => now()]);
        $repl = GoodsReceiptNote::create(['grn_number' => 'GRN-KR', 'purchase_order_id' => $po->id, 'shipment_id' => $ship1->id, 'warehouse_id' => $wh->id, 'created_by' => $seller->id, 'is_initial' => false, 'status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_by' => $mgrB->id, 'finalized_at' => now()]);

        $svc = app(GrnService::class);
        $req1 = $svc->requestSupersession($orig1, $repl, $mgrA, 'First request');

        // Duplicate pending replacement_grn_id must throw ValidationException cleanly (not 500 QueryException)
        $dupCaught = false;
        try {
            $svc->requestSupersession($orig2, $repl, $mgrA, 'Conflicting replacement');
        } catch (ValidationException $e) {
            $dupCaught = isset($e->errors()['replacement_grn_id']);
        }
        $this->assertTrue($dupCaught);

        // Deactivate requester's warehouse membership -> approval must fail!
        $memA->update(['status' => WarehouseStaffMembership::STATUS_INACTIVE]);
        $offboardCaught = false;
        try {
            $svc->approveSupersessionRequest($req1, $mgrB, 'Try approve');
        } catch (ValidationException $e) {
            $offboardCaught = true;
        }
        $this->assertTrue($offboardCaught);
        $this->assertSame(GrnSupersessionRequest::STATUS_PENDING, $req1->fresh()->status);
    }

    public function test_multi_org_supplier_on_private_rfq_uses_invited_org_and_rejects_uninvited_org(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $multiUser = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $orgUninvited = SupplierOrganization::create([
            'name' => 'Org A Uninvited',
            'slug' => 'org-a-'.Str::lower(Str::random(5)),
            'authorized_representative_name' => 'Rep A',
            'operating_address' => 'Anand A',
            'contact_email' => 'orga@example.test',
            'contact_phone' => '9876500201',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $orgInvited = SupplierOrganization::create([
            'name' => 'Org B Invited',
            'slug' => 'org-b-'.Str::lower(Str::random(5)),
            'authorized_representative_name' => 'Rep B',
            'operating_address' => 'Anand B',
            'contact_email' => 'orgb@example.test',
            'contact_phone' => '9876500202',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create(['supplier_organization_id' => $orgUninvited->id, 'user_id' => $multiUser->id, 'role_in_org' => 'owner', 'status' => SupplierMember::STATUS_ACTIVE]);
        SupplierMember::create(['supplier_organization_id' => $orgInvited->id, 'user_id' => $multiUser->id, 'role_in_org' => 'owner', 'status' => SupplierMember::STATUS_ACTIVE]);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-MO-'.Str::upper(Str::random(5)),
            'buyer_id' => $buyer->id,
            'item_type' => 'supplier_product',
            'title' => 'Private Multi-Org Tender',
            'quantity' => 50,
            'unit' => 'kg',
            'delivery_district' => 'Anand',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
            'bidding_mode' => Rfq::BIDDING_PRIVATE,
        ]);
        RfqInvitation::create([
            'rfq_id' => $rfq->id,
            'recipient_type' => 'supplier',
            'supplier_organization_id' => $orgInvited->id,
            'status' => 'pending',
        ]);

        // Uninvited org selection must be rejected
        $this->actingAs($multiUser)->post(route('quotations.store', $rfq), [
            'organization_id' => $orgUninvited->id,
            'quoted_quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 25,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasErrors('organization_id');

        // Invited org succeeds and marks invitation quoted
        $this->actingAs($multiUser)->post(route('quotations.store', $rfq), [
            'organization_id' => $orgInvited->id,
            'quoted_quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 25,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quotations', [
            'rfq_id' => $rfq->id,
            'supplier_organization_id' => $orgInvited->id,
        ]);
        $this->assertDatabaseHas('rfq_invitations', [
            'rfq_id' => $rfq->id,
            'supplier_organization_id' => $orgInvited->id,
            'status' => 'quoted',
        ]);
    }
}

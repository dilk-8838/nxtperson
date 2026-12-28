<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\CommercialPayment;
use App\Models\Crop;
use App\Models\Dispute;
use App\Models\FpoGateEntry;
use App\Models\FpoGateEntryItem;
use App\Models\FpoInventoryPosting;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\FpoQualityTest;
use App\Models\FpoSample;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\Invoice;
use App\Models\LogisticsOrganization;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\SoilTestRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Policies\CommercialPaymentPolicy;
use App\Policies\DisputePolicy;
use App\Policies\InvoicePolicy;
use App\Services\Advisory\CropAdvisoryEngineInterface;
use App\Services\Advisory\UnavailableCropAdvisoryEngine;
use App\Services\Grading\ProduceGradingServiceInterface;
use App\Services\Grading\UnavailableProduceGradingProvider;
use App\Services\InventoryLedgerService;
use App\Services\Mandi\MandiPriceServiceInterface;
use App\Services\Mandi\UnavailableMandiPriceProvider;
use App\Services\OffboardingAuditService;
use App\Services\Pricing\ProducePricingServiceInterface;
use App\Services\Pricing\UnavailableProducePricingProvider;
use App\Services\ShipmentService;
use App\Services\TrackingTokenService;
use App\Services\Weather\UnavailableWeatherProvider;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Rem001SecurityAndProductionProvidersTest extends TestCase
{
    use RefreshDatabase;

    public function test_aud_001_authenticated_users_without_org_do_not_auto_enroll_into_default_supplier_or_fpo_orgs(): void
    {
        $supplier = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->actingAs($supplier)->get(route('supplier.dashboard'))->assertForbidden();
        $this->assertDatabaseMissing('supplier_organizations', ['slug' => 'agritech-inputs-gujarat']);

        $fpo = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $this->actingAs($fpo)->get(route('fpo.dashboard'))->assertForbidden();
        $this->assertDatabaseMissing('fpo_organizations', ['slug' => 'saurashtra-kisan-producer-co']);
    }

    public function test_aud_001_farmer_demo_fallback_is_blocked_when_demo_mode_disabled(): void
    {
        config(['app.demo_mode' => false]);

        $this->get(route('farmer.dashboard'))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'suresh.patel@demo.nxtperson.farm']);
    }

    public function test_aud_005_post_grn_stock_rejects_cross_warehouse_quarantine_compartment_idor(): void
    {
        $opOrg = BuyerOrganization::create([
            'name' => 'Op Buyer',
            'slug' => 'op-buyer-wh',
            'contact_email' => 'op@example.com',
            'contact_phone' => '9876543200',
            'operating_address' => '100 Market Road',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => 'active',
        ]);
        $warehouseA = Warehouse::create([
            'name' => 'Warehouse A',
            'code' => 'WH-A-01',
            'address' => 'Plot 1, GIDC',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'owner_buyer_org_id' => $opOrg->id,
            'operator_buyer_org_id' => $opOrg->id,
            'status' => 'active',
        ]);
        $warehouseB = Warehouse::create([
            'name' => 'Warehouse B',
            'code' => 'WH-B-01',
            'address' => 'Plot 2, GIDC',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'owner_buyer_org_id' => $opOrg->id,
            'operator_buyer_org_id' => $opOrg->id,
            'status' => 'active',
        ]);

        $storageCompA = WarehouseCompartment::create([
            'warehouse_id' => $warehouseA->id,
            'name' => 'Bay A1',
            'code' => 'BAY-A1',
            'type' => WarehouseCompartment::TYPE_ZONE,
            'is_quarantine_zone' => false,
            'status' => 'active',
        ]);
        $quarantineCompB = WarehouseCompartment::create([
            'warehouse_id' => $warehouseB->id,
            'name' => 'Quarantine B1',
            'code' => 'QUA-B1',
            'type' => WarehouseCompartment::TYPE_ZONE,
            'is_quarantine_zone' => true,
            'status' => 'active',
        ]);

        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-REM001-1',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Plot 1, GIDC, Rajkot',
            'delivery_district' => 'Rajkot',
            'delivery_state' => 'Gujarat',
            'delivery_pincode' => '360001',
            'status' => 'confirmed',
            'warehouse_id' => $warehouseA->id,
        ]);

        $shipment = \App\Models\Shipment::create([
            'shipment_number' => 'SHP-REM001-1',
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouseA->id,
            'transporter_name' => 'Test Transport',
            'vehicle_number' => 'GJ03AB1234',
            'driver_name' => 'Ramesh',
            'driver_phone' => '9876500000',
            'dispatched_at' => now(),
            'status' => \App\Models\Shipment::STATUS_DISPATCHED,
            'dispatch_authorized_by' => $seller->id,
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-REM001-1',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouseA->id,
            'created_by' => $buyer->id,
            'received_by' => $buyer->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);

        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'item_description' => 'Cotton',
            'received_quantity' => 100,
            'accepted_quantity' => 80,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 20,
            'unit' => 'kg',
            'assigned_grade' => 'A',
            'posted_to_ledger' => false,
        ]);

        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_by' => $buyer->id,
            'finalized_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(InventoryLedgerService::class)->postGrnStock(
            $grn,
            $storageCompA,
            $quarantineCompB,
            $buyer,
            'rem001-grn-idor'
        );
    }

    public function test_aud_005_fpo_cross_org_reversal_and_retest_and_gate_exit_idors_are_blocked(): void
    {
        $fpoUser1 = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg1 = FpoOrganization::create([
            'name' => 'FPO One',
            'slug' => 'fpo-one-rem001',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-REM-001',
            'registered_address' => 'Station Road, Gondal',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360311',
            'authorized_representative_name' => 'Rep 1',
            'contact_email' => 'fpo1@example.com',
            'contact_phone' => '9876543211',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg1->id,
            'user_id' => $fpoUser1->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        $fpoOrg2 = FpoOrganization::create([
            'name' => 'FPO Two',
            'slug' => 'fpo-two-rem001',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-REM-002',
            'registered_address' => 'APMC Yard, Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'authorized_representative_name' => 'Rep 2',
            'contact_email' => 'fpo2@example.com',
            'contact_phone' => '9876543212',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        $entry1 = FpoGateEntry::create([
            'entry_number' => 'GE-REM-1',
            'fpo_organization_id' => $fpoOrg1->id,
            'entry_date_time' => now(),
            'gate_point' => 'Main Gate',
            'entry_type' => 'farmer_delivery',
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Farmer 1',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'status' => FpoGateEntry::STATUS_TESTING_IN_PROGRESS,
            'created_by' => $fpoUser1->id,
        ]);

        $entry2 = FpoGateEntry::create([
            'entry_number' => 'GE-REM-2',
            'fpo_organization_id' => $fpoOrg2->id,
            'entry_date_time' => now(),
            'gate_point' => 'Main Gate',
            'entry_type' => 'farmer_delivery',
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Farmer 2',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'status' => FpoGateEntry::STATUS_APPROVED,
            'created_by' => $fpoUser1->id,
        ]);

        $foreignPosting = FpoInventoryPosting::create([
            'posting_number' => 'PST-REM-2',
            'fpo_organization_id' => $fpoOrg2->id,
            'fpo_gate_entry_id' => $entry2->id,
            'crop_name' => 'Cotton',
            'posted_quantity_kg' => 100,
            'status' => FpoInventoryPosting::STATUS_POSTED,
            'posted_by' => $fpoUser1->id,
            'posted_at' => now(),
            'idempotency_key' => 'rem001-pst-2',
        ]);

        $this->actingAs($fpoUser1)
            ->post(route('fpo.inventory.reversal', ['entry' => $entry1->id, 'posting' => $foreignPosting->id]), [
                'reversal_reason' => 'Cross-org attempt',
            ])
            ->assertNotFound();

        // Cross-entry fpo_gate_entry_item_id IDOR on fpo.samples.store is rejected
        $foreignItem = FpoGateEntryItem::create([
            'fpo_gate_entry_id' => $entry2->id,
            'item_number' => 'ITEM-REM-1',
            'crop_name' => 'Cotton',
            'declared_quantity' => 50,
            'declared_unit' => 'kg',
            'status' => FpoGateEntryItem::STATUS_PENDING,
        ]);
        $this->actingAs($fpoUser1)
            ->post(route('fpo.samples.store', ['entry' => $entry1->id]), [
                'fpo_gate_entry_item_id' => $foreignItem->id,
                'sampling_method' => 'probe',
                'sample_quantity' => 1,
                'sample_unit' => 'kg',
                'destination' => 'lab',
            ])
            ->assertSessionHasErrors('fpo_gate_entry_item_id');

        $sample1 = FpoSample::create([
            'sample_number' => 'SMP-REM-1',
            'fpo_gate_entry_id' => $entry1->id,
            'crop_name' => 'Cotton',
            'sample_date_time' => now(),
            'collected_by' => $fpoUser1->id,
            'collector_name' => 'QA 1',
            'sampling_method' => 'probe',
            'sample_quantity' => 1,
            'sample_unit' => 'kg',
            'destination' => 'lab',
            'status' => FpoSample::STATUS_COLLECTED,
        ]);

        $sample2 = FpoSample::create([
            'sample_number' => 'SMP-REM-2',
            'fpo_gate_entry_id' => $entry2->id,
            'crop_name' => 'Cotton',
            'sample_date_time' => now(),
            'collected_by' => $fpoUser1->id,
            'collector_name' => 'QA 2',
            'sampling_method' => 'probe',
            'sample_quantity' => 1,
            'sample_unit' => 'kg',
            'destination' => 'lab',
            'status' => FpoSample::STATUS_COLLECTED,
        ]);

        $foreignTest = FpoQualityTest::create([
            'test_number' => 'QT-REM-2',
            'fpo_sample_id' => $sample2->id,
            'test_type' => 'moisture',
            'parameter_name' => 'Moisture',
            'measured_value' => 10,
            'unit' => '%',
            'outcome' => 'pass',
            'tested_by' => $fpoUser1->id,
            'tester_name' => 'Lab Tech',
            'tested_at' => now(),
            'is_superseded' => false,
        ]);

        $this->actingAs($fpoUser1)
            ->post(route('fpo.tests.store', ['entry' => $entry1->id, 'sample' => $sample1->id]), [
                'test_type' => 'moisture',
                'parameter_name' => 'Moisture',
                'measured_value' => 9,
                'unit' => '%',
                'outcome' => 'pass',
                'retest_of_id' => $foreignTest->id,
            ])
            ->assertSessionHasErrors('retest_of_id');

        $this->assertFalse((bool) $foreignTest->fresh()->is_superseded);

        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $foreignPo = PurchaseOrder::create([
            'po_number' => 'PO-FOREIGN-FPO',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $fpoUser1->id,
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpoOrg2->id,
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 40,
            'subtotal' => 2000,
            'total_amount' => 2000,
            'delivery_address' => 'APMC Yard, Anand',
            'delivery_district' => 'Anand',
            'delivery_state' => 'Gujarat',
            'delivery_pincode' => '388001',
            'status' => 'processing',
        ]);

        $this->actingAs($fpoUser1)
            ->post(route('fpo.gate-exits.store'), [
                'movement_type' => 'transfer',
                'purchase_order_id' => $foreignPo->id,
                'dispatched_quantity' => 10,
                'unit' => 'kg',
            ])
            ->assertForbidden();
    }

    public function test_aud_010_suspended_org_and_user_suspension_purge_sessions_and_block_enquiries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $supplierUser = User::factory()->create([
            'role' => 'supplier',
            'status' => 'active',
            'remember_token' => 'secret-remember-token',
        ]);

        $supplierOrg = SupplierOrganization::create([
            'name' => 'Suspended Supplier',
            'slug' => 'suspended-supplier-rem001',
            'category' => 'seeds',
            'operating_address' => 'GIDC Phase 2, Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'authorized_representative_name' => 'Sup Rep 1',
            'contact_email' => 'sup1@example.com',
            'contact_phone' => '9876543221',
            'verification_status' => SupplierOrganization::STATUS_SUSPENDED,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $supplierOrg->id,
            'user_id' => $supplierUser->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_ACTIVE,
        ]);

        $this->assertFalse($supplierOrg->hasMember($supplierUser));

        $suspendedFpo = FpoOrganization::create([
            'name' => 'Suspended FPO',
            'slug' => 'suspended-fpo-rem001',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-SUSP-FPO',
            'registered_address' => 'Road S',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Rep S',
            'contact_email' => 'fposusp@example.com',
            'contact_phone' => '9876543299',
            'verification_status' => FpoOrganization::STATUS_SUSPENDED,
        ]);
        $fpoStaff = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        FpoMember::create([
            'fpo_organization_id' => $suspendedFpo->id,
            'user_id' => $fpoStaff->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);
        $this->assertFalse($suspendedFpo->hasStaffMember($fpoStaff));
        $this->assertFalse(app(\App\Policies\FpoGateEntryPolicy::class)->create($fpoStaff));

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'sess-rem001-test',
                'user_id' => $supplierUser->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode('test'),
                'last_activity' => time(),
            ]);
        }

        $this->actingAs($admin)
            ->post(route('admin.users.status', $supplierUser->id), [
                'status' => 'suspended',
                'rejection_reason' => 'Compliance hold',
            ])
            ->assertRedirect();

        $this->assertNull($supplierUser->fresh()->remember_token);
        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', ['user_id' => $supplierUser->id]);
        }

        $approvedOrg = SupplierOrganization::create([
            'name' => 'Approved Supplier',
            'slug' => 'approved-supplier-rem001',
            'category' => 'seeds',
            'operating_address' => 'GIDC Phase 3, Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'authorized_representative_name' => 'Sup Rep 2',
            'contact_email' => 'sup2@example.com',
            'contact_phone' => '9876543222',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        $this->actingAs($supplierUser->fresh())
            ->post(route('suppliers.enquiries.store', $approvedOrg->slug), [
                'subject' => 'Bulk seeds',
                'message' => 'Requesting quotation for 100 bags.',
            ])
            ->assertForbidden();
    }

    public function test_aud_014_shipment_rejects_inactive_logistics_and_foreign_warehouse_injection(): void
    {
        $buyerOrg1 = BuyerOrganization::create([
            'name' => 'Buyer 1',
            'slug' => 'buyer-1-rem',
            'authorized_representative_name' => 'Buyer Rep 1',
            'contact_email' => 'buyer1@example.com',
            'contact_phone' => '9876543231',
            'operating_address' => '101 Trade Park',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => 'active',
        ]);
        $buyerOrg2 = BuyerOrganization::create([
            'name' => 'Buyer 2',
            'slug' => 'buyer-2-rem',
            'authorized_representative_name' => 'Buyer Rep 2',
            'contact_email' => 'buyer2@example.com',
            'contact_phone' => '9876543232',
            'operating_address' => '102 Trade Park',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => 'active',
        ]);
        $buyer1 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        BuyerMember::create([
            'buyer_organization_id' => $buyerOrg1->id,
            'user_id' => $buyer1->id,
            'role_in_org' => 'admin',
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $foreignWarehouse = Warehouse::create([
            'name' => 'Foreign WH',
            'code' => 'FWH-REM-1',
            'address' => 'Plot 9, GIDC',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'status' => 'active',
            'owner_buyer_org_id' => $buyerOrg2->id,
            'operator_buyer_org_id' => $buyerOrg2->id,
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-SHIP-REM-1',
            'buyer_id' => $buyer1->id,
            'buyer_organization_id' => $buyerOrg1->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Groundnut',
            'quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 3000,
            'total_amount' => 3000,
            'delivery_address' => 'Trade Park, Rajkot',
            'delivery_district' => 'Rajkot',
            'delivery_state' => 'Gujarat',
            'delivery_pincode' => '360001',
            'status' => 'confirmed',
        ]);

        $this->expectException(ValidationException::class);
        app(ShipmentService::class)->createAndDispatch($po, $seller, [
            'warehouse_id' => $foreignWarehouse->id,
            'transporter_name' => 'Test Transport',
            'vehicle_number' => 'GJ03AB1234',
            'driver_name' => 'Ramesh',
            'driver_phone' => '9876500000',
        ], [
            ['purchase_order_item_id' => null, 'dispatched_quantity' => 10, 'unit' => 'kg'],
        ]);
    }

    public function test_aud_015_advisory_soil_and_offboarding_org_scoping(): void
    {
        config(['app.demo_mode' => false]);
        Crop::create(['slug' => 'cotton', 'en_name' => 'Cotton', 'hi_name' => 'Cotton', 'gu_name' => 'કપાસ', 'category' => 'fibre', 'season' => 'Kharif', 'optimal_temp' => '25-35°C', 'is_active' => true]);

        $this->post(route('advisory.store'), [
            'crop_slug' => 'cotton',
            'issue_description' => 'Leaves turning yellow in plot 2.',
        ])->assertSessionHasErrors(['farmer_name', 'farmer_phone']);

        $this->post(route('soil.book'), [
            'farmer_name' => 'Guest Farmer',
            'phone' => '9999988888',
            'farm_name' => 'Guest Farm',
            'district' => 'Rajkot',
            'area_acres' => 5,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('login'));

        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'phone' => '9111122222']);
        $soilReq = SoilTestRequest::create([
            'request_number' => 'SOIL-REM-001',
            'farmer_id' => $farmer->id,
            'farmer_name' => $farmer->name,
            'phone' => $farmer->phone,
            'farm_name' => 'Test Farm',
            'district' => 'Rajkot',
            'area_acres' => 5,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDay()->toDateString(),
            'status' => SoilTestRequest::STATUS_REPORT_AVAILABLE,
            'tracking_token_generation' => 1,
        ]);

        $showSignedUrl = app(TrackingTokenService::class)->issueSignedUrl('soil.show', ['soilTestRequest' => $soilReq->id], 1, now()->addDay());
        $response = $this->get($showSignedUrl)->assertOk();
        $reportUrl = $response->viewData('reportSignedUrl');
        $this->assertNotNull($reportUrl);
        $this->get($reportUrl)->assertOk();

        // Offboarding audit service should only reassign advisories belonging to the offboarding org
        $officer = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $replacement = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $orgA = FpoOrganization::create([
            'name' => 'FPO A',
            'slug' => 'fpo-a-off',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-OFF-A',
            'registered_address' => 'Road A',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Rep A',
            'contact_email' => 'fpoa@example.com',
            'contact_phone' => '9876543241',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        $orgB = FpoOrganization::create([
            'name' => 'FPO B',
            'slug' => 'fpo-b-off',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-OFF-B',
            'registered_address' => 'Road B',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Rep B',
            'contact_email' => 'fpob@example.com',
            'contact_phone' => '9876543242',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        $memberA = FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $officer->id, 'role_in_fpo' => 'manager', 'status' => FpoMember::STATUS_INACTIVE]);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $replacement->id, 'role_in_fpo' => 'admin', 'status' => FpoMember::STATUS_ACTIVE]);

        $advOrgA = Advisory::create([
            'ticket_number' => 'ADV-ORGA-1',
            'crop_slug' => 'cotton',
            'farmer_name' => 'F1',
            'farmer_phone' => '9000000001',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Issue A',
            'ai_diagnosis_title' => 'Pending Review',
            'ai_diagnosis_description' => 'Pending',
            'ai_recommended_solution' => 'Pending',
            'ai_confidence' => 'N/A',
            'status' => 'escalated',
            'assigned_officer_id' => $officer->id,
            'organization_type' => 'fpo_organization',
            'organization_id' => $orgA->id,
        ]);
        $advOrgB = Advisory::create([
            'ticket_number' => 'ADV-ORGB-1',
            'crop_slug' => 'cotton',
            'farmer_name' => 'F2',
            'farmer_phone' => '9000000002',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Issue B',
            'ai_diagnosis_title' => 'Pending Review',
            'ai_diagnosis_description' => 'Pending',
            'ai_recommended_solution' => 'Pending',
            'ai_confidence' => 'N/A',
            'status' => 'escalated',
            'assigned_officer_id' => $officer->id,
            'organization_type' => 'fpo_organization',
            'organization_id' => $orgB->id,
        ]);

        app(OffboardingAuditService::class)->recordMembershipTransition(
            $replacement,
            $officer->id,
            'fpo_member',
            $memberA->id,
            'fpo_organization',
            $orgA->id,
            'active',
            'inactive',
            'manager',
            'manager',
            'Offboarded'
        );

        $this->assertSame($replacement->id, $advOrgA->fresh()->assigned_officer_id);
        $this->assertSame($officer->id, $advOrgB->fresh()->assigned_officer_id);
    }

    public function test_aud_002_011_024_policies_and_token_generation_cache_key_work_correctly(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO Policy',
            'slug' => 'fpo-pol-1',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-POL-1',
            'registered_address' => 'Road Pol',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Rep Pol',
            'contact_email' => 'fpopol@example.com',
            'contact_phone' => '9876543243',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $seller->id, 'role_in_fpo' => 'staff', 'status' => FpoMember::STATUS_ACTIVE]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-POL-1',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpoOrg->id,
            'item_type' => 'produce',
            'item_description' => 'Cumin',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 1000,
            'total_amount' => 1000,
            'delivery_address' => 'Road Pol, Rajkot',
            'delivery_district' => 'Rajkot',
            'delivery_state' => 'Gujarat',
            'delivery_pincode' => '360001',
            'status' => 'confirmed',
        ]);

        $dispute = Dispute::create([
            'dispute_number' => 'DSP-REM-1',
            'purchase_order_id' => $po->id,
            'raised_by' => $buyer->id,
            'category' => 'quality',
            'title' => 'Quality issue',
            'status' => 'open',
            'description' => 'Quality issue',
            'sla_due_at' => now()->addHours(72),
        ]);
        $this->assertTrue($dispute->raiser->is($buyer));
        $this->assertFalse(app(DisputePolicy::class)->resolve($buyer, $dispute));

        $invoice = Invoice::create([
            'invoice_number' => 'INV-REM-1',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'fpo_organization_id' => $fpoOrg->id,
            'item_description' => 'Cumin',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'issued',
        ]);
        $this->assertFalse(app(InvoicePolicy::class)->update($seller, $invoice));

        $payment = CommercialPayment::create([
            'payment_number' => 'CPAY-REM-1',
            'payment_reference' => 'PAY-REM-1',
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $seller->id,
            'amount' => 1000,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING_VERIFICATION,
        ]);
        // Staff member (non-leadership) on FPO org cannot verify even if recipient_user_id matches
        $this->assertFalse(app(CommercialPaymentPolicy::class)->verify($seller, $payment));
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'status' => FpoMember::STATUS_ACTIVE]);
        $this->assertTrue(app(CommercialPaymentPolicy::class)->verify($fpoAdmin, $payment));

        // Token revocation generation 1 must reject gen 1 and not lock out generation 2
        $svc = app(TrackingTokenService::class);
        $svc->revoke('soil', '999', 1, $buyer, 'Rotated');
        $gen1Url = $svc->issueSignedUrl('soil.show', ['soilTestRequest' => 999], 1, now()->addDay());
        $this->assertFalse($svc->isValidRequest(\Illuminate\Http\Request::create($gen1Url), 'soil', '999', 1));
        $gen2Url = $svc->issueSignedUrl('soil.show', ['soilTestRequest' => 999], 2, now()->addDay());
        $req = \Illuminate\Http\Request::create($gen2Url);
        $this->assertTrue($svc->isValidRequest($req, 'soil', '999', 2));
    }

    public function test_production_mode_disables_all_five_sample_providers_without_fabricated_data(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        app()->register(\App\Providers\AppServiceProvider::class, true);

        $this->assertInstanceOf(UnavailableWeatherProvider::class, app(WeatherServiceInterface::class));
        $this->assertInstanceOf(UnavailableCropAdvisoryEngine::class, app(CropAdvisoryEngineInterface::class));
        $this->assertInstanceOf(UnavailableMandiPriceProvider::class, app(MandiPriceServiceInterface::class));
        $this->assertInstanceOf(UnavailableProduceGradingProvider::class, app(ProduceGradingServiceInterface::class));
        $this->assertInstanceOf(UnavailableProducePricingProvider::class, app(ProducePricingServiceInterface::class));

        // Home, Farmer Services, Weather & Mandi pages render cleanly without 500 or fabricated data
        $this->get(route('home'))->assertOk();
        $this->get(route('services.agriculture.farmer'))->assertOk()->assertSee('Live Weather Telemetry Unavailable');
        $this->get(route('weather.index'))->assertOk()->assertSee('Live Weather Telemetry Unavailable');
        $this->get(route('mandi.index'))->assertOk();

        $crop = Crop::create(['slug' => 'cotton', 'en_name' => 'Cotton', 'hi_name' => 'Cotton', 'gu_name' => 'કપાસ', 'category' => 'fibre', 'season' => 'Kharif', 'optimal_temp' => '25-35°C', 'is_active' => true]);

        // Advisory in production queues for agronomist without AI title/confidence
        $this->withSession(['_token' => 'test-csrf'])->post(route('advisory.store'), [
            '_token' => 'test-csrf',
            'crop_slug' => 'cotton',
            'farmer_name' => 'Kiran Patel',
            'farmer_phone' => '9898989898',
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Leaf curling observed across plot.',
        ])->assertRedirect();
        $adv = Advisory::latest('id')->firstOrFail();
        $this->assertSame('Pending Agronomist Review (AI Unavailable)', $adv->ai_diagnosis_title);
        $this->assertSame('pending_agronomist', $adv->status);
        $this->assertFalse((bool) $adv->is_demonstration);

        // Produce lot in production skips fake grading & pricing
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $this->actingAs($farmer)->withSession(['_token' => 'test-csrf'])->post(route('farmer.sell.store'), [
            '_token' => 'test-csrf',
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'expected_price_per_kg' => 70,
            'harvest_date' => now()->toDateString(),
            'district' => 'Rajkot',
            'pincode' => '360001',
            'farming_method' => 'conventional',
            'description' => 'Clean cotton lot',
            'images' => [\Illuminate\Http\UploadedFile::fake()->image('lot.jpg')],
        ])->assertRedirect();

        $lot = ProduceLot::latest('id')->firstOrFail();
        $this->assertNull($lot->approved_grade);
        $this->assertSame(ProduceLot::STATUS_SUBMITTED, $lot->status);
        $this->assertDatabaseCount('produce_grading_assessments', 0);

        $this->actingAs($farmer)
            ->get(route('farmer.lots.show', $lot->id))
            ->assertOk()
            ->assertSee('Indicative Benchmark Pricing Unavailable');
    }
}

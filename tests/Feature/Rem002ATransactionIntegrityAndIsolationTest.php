<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\Crop;
use App\Models\FpoFarmerMembership;
use App\Models\FpoGateEntry;
use App\Models\FpoInventoryPosting;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\FpoQualityApproval;
use App\Models\FpoQualityTest;
use App\Models\FpoSample;
use App\Models\LogisticsOrganization;
use App\Models\ProcurementRequirement;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\QualityApprovalRequestedNotification;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Rem002ATransactionIntegrityAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_mode' => false]);
    }

    public function test_aud_034_shipment_enforces_verified_and_active_logistics_org_via_http_and_service(): void
    {
        $buyerOrg = BuyerOrganization::create([
            'name' => 'Buyer Org 34',
            'slug' => 'buyer-org-34',
            'authorized_representative_name' => 'Rep',
            'contact_email' => 'buyer34@example.com',
            'contact_phone' => '9876543001',
            'operating_address' => 'Trade Park',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => 'active',
        ]);
        $warehouse = Warehouse::create([
            'name' => 'WH 34',
            'code' => 'WH-34',
            'address' => 'Plot 34',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'status' => 'active',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-AUD034-1',
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'warehouse_id' => $warehouse->id,
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Plot 34',
            'delivery_district' => 'Rajkot',
            'delivery_state' => 'Gujarat',
            'delivery_pincode' => '360001',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $pendingLog = LogisticsOrganization::create([
            'name' => 'Pending Logistics',
            'slug' => 'pending-log-34',
            'contact_email' => 'log1@example.com',
            'contact_phone' => '9876543002',
            'operating_address' => 'Log Park',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => LogisticsOrganization::STATUS_ACTIVE,
            'verification_status' => LogisticsOrganization::VERIFICATION_PENDING,
        ]);

        $suspendedLog = LogisticsOrganization::create([
            'name' => 'Suspended Logistics',
            'slug' => 'susp-log-34',
            'contact_email' => 'log2@example.com',
            'contact_phone' => '9876543003',
            'operating_address' => 'Log Park 2',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => LogisticsOrganization::STATUS_SUSPENDED,
            'verification_status' => LogisticsOrganization::VERIFICATION_VERIFIED,
        ]);

        $verifiedLog = LogisticsOrganization::create([
            'name' => 'Verified Logistics',
            'slug' => 'ver-log-34',
            'contact_email' => 'log3@example.com',
            'contact_phone' => '9876543004',
            'operating_address' => 'Log Park 3',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => LogisticsOrganization::STATUS_ACTIVE,
            'verification_status' => LogisticsOrganization::VERIFICATION_VERIFIED,
        ]);

        $basePayload = [
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Gujarat Carriers',
            'vehicle_number' => 'GJ03AB1234',
            'driver_name' => 'Karan',
            'driver_phone' => '9876500001',
            'items' => [
                ['dispatched_quantity' => 25, 'unit' => 'kg'],
            ],
        ];

        // Pending & suspended logistics organizations are rejected via HTTP with zero partial rows
        $this->actingAs($seller)
            ->post(route('orders.shipments.store', $po->id), array_merge($basePayload, ['logistics_organization_id' => $pendingLog->id]))
            ->assertSessionHasErrors('logistics_organization_id');
        $this->assertDatabaseCount('shipments', 0);

        $this->actingAs($seller)
            ->post(route('orders.shipments.store', $po->id), array_merge($basePayload, ['logistics_organization_id' => $suspendedLog->id]))
            ->assertSessionHasErrors('logistics_organization_id');
        $this->assertDatabaseCount('shipments', 0);

        // Verified & active logistics organization succeeds cleanly via HTTP
        $this->actingAs($seller)
            ->post(route('orders.shipments.store', $po->id), array_merge($basePayload, [
                'logistics_organization_id' => $verifiedLog->id,
                'idempotency_key' => 'rem002a-ship-ok',
            ]))
            ->assertRedirect();
        $this->assertDatabaseHas('shipments', [
            'purchase_order_id' => $po->id,
            'logistics_organization_id' => $verifiedLog->id,
        ]);

        // Direct service rejection leaves no partial shipment
        $this->expectException(ValidationException::class);
        app(ShipmentService::class)->createAndDispatch($po->fresh(), $seller, array_merge($basePayload, [
            'logistics_organization_id' => $suspendedLog->id,
        ]), $basePayload['items']);
    }

    public function test_aud_035_rfq_store_protects_foreign_and_non_open_procurement_requirements(): void
    {
        $buyer1 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $buyer2 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $nonBuyer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $foreignReq = ProcurementRequirement::create([
            'requirement_number' => 'REQ-REM2A-1',
            'buyer_id' => $buyer2->id,
            'type' => 'produce',
            'title' => 'Buyer 2 Cotton',
            'item_name' => 'Cotton',
            'target_quantity' => 500,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'desired_delivery_date' => now()->addDays(5)->toDateString(),
            'status' => ProcurementRequirement::STATUS_OPEN,
        ]);

        $closedReq = ProcurementRequirement::create([
            'requirement_number' => 'REQ-REM2A-2',
            'buyer_id' => $buyer1->id,
            'type' => 'produce',
            'title' => 'Closed Req',
            'item_name' => 'Cotton',
            'target_quantity' => 200,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'desired_delivery_date' => now()->addDays(5)->toDateString(),
            'status' => ProcurementRequirement::STATUS_CLOSED,
        ]);

        $ownOpenReq = ProcurementRequirement::create([
            'requirement_number' => 'REQ-REM2A-3',
            'buyer_id' => $buyer1->id,
            'type' => 'produce',
            'title' => 'Buyer 1 Open Req',
            'item_name' => 'Cotton',
            'target_quantity' => 300,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'desired_delivery_date' => now()->addDays(5)->toDateString(),
            'status' => ProcurementRequirement::STATUS_OPEN,
        ]);

        $payload = [
            'title' => 'Test RFQ',
            'item_type' => 'produce',
            'quantity' => 100,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'target_delivery_date' => now()->addDays(4)->toDateString(),
        ];

        // Non-buyer cannot create RFQs
        $this->actingAs($nonBuyer)->post(route('rfqs.store'), $payload)->assertForbidden();

        // Buyer 1 cannot open RFQ create form with Buyer 2's requirement
        $this->actingAs($buyer1)
            ->get(route('rfqs.create', ['requirement_id' => $foreignReq->id]))
            ->assertForbidden();

        // Buyer 1 cannot attach or mutate Buyer 2's requirement
        $this->actingAs($buyer1)
            ->post(route('rfqs.store'), array_merge($payload, ['procurement_requirement_id' => $foreignReq->id]))
            ->assertForbidden();
        $this->assertSame(ProcurementRequirement::STATUS_OPEN, $foreignReq->fresh()->status);
        $this->assertDatabaseCount('rfqs', 0);

        // Malformed invited_sellers rolls back both RFQ and requirement status
        $this->actingAs($buyer1)
            ->post(route('rfqs.store'), array_merge($payload, [
                'procurement_requirement_id' => $ownOpenReq->id,
                'invited_sellers' => ['malformed_target'],
            ]))
            ->assertSessionHasErrors('invited_sellers');
        $this->assertSame(ProcurementRequirement::STATUS_OPEN, $ownOpenReq->fresh()->status);
        $this->assertDatabaseCount('rfqs', 0);

        // Buyer 1 cannot convert a closed requirement
        $this->actingAs($buyer1)
            ->post(route('rfqs.store'), array_merge($payload, ['procurement_requirement_id' => $closedReq->id]))
            ->assertSessionHasErrors('procurement_requirement_id');
        $this->assertSame(ProcurementRequirement::STATUS_CLOSED, $closedReq->fresh()->status);
        $this->assertDatabaseCount('rfqs', 0);

        // Positive: Buyer 1 converts own open requirement atomically
        $this->actingAs($buyer1)
            ->post(route('rfqs.store'), array_merge($payload, ['procurement_requirement_id' => $ownOpenReq->id, 'bidding_mode' => 'open']))
            ->assertRedirect();
        $this->assertSame(ProcurementRequirement::STATUS_RFQ_CREATED, $ownOpenReq->fresh()->status);
        $this->assertDatabaseHas('rfqs', [
            'buyer_id' => $buyer1->id,
            'procurement_requirement_id' => $ownOpenReq->id,
        ]);
    }

    public function test_aud_005_fpo_gate_entry_validates_farmer_and_item_produce_lots_atomically(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO Gate 005',
            'slug' => 'fpo-gate-005',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-G005',
            'registered_address' => 'Station Road',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Admin',
            'contact_email' => 'fpog005@example.com',
            'contact_phone' => '9876543100',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoAdmin->id,
            'role_in_fpo' => 'admin',
            'status' => FpoMember::STATUS_ACTIVE,
        ]);

        $memberFarmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $inactiveFarmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $outsiderFarmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $memberFarmer->id,
            'member_code' => 'MEM-001',
            'status' => 'active',
            'joined_at' => now()->toDateString(),
        ]);
        FpoFarmerMembership::create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $inactiveFarmer->id,
            'member_code' => 'MEM-002',
            'status' => 'inactive',
            'joined_at' => now()->toDateString(),
        ]);

        $crop = Crop::create([
            'slug' => 'groundnut-005',
            'en_name' => 'Groundnut',
            'hi_name' => 'Groundnut',
            'gu_name' => 'મગફળી',
            'category' => 'Oilseeds',
            'season' => 'Kharif',
            'optimal_temp' => '25-32°C',
            'is_active' => true,
        ]);

        $memberLot = ProduceLot::create([
            'lot_number' => 'LOT-M-005',
            'farmer_id' => $memberFarmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GG-20',
            'quantity' => 500,
            'quantity_in_kg' => 500,
            'available_quantity' => 500,
            'unit' => 'kg',
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->toDateString(),
            'farming_method' => 'conventional',
            'status' => ProduceLot::STATUS_SUBMITTED,
        ]);
        $outsiderLot = ProduceLot::create([
            'lot_number' => 'LOT-O-005',
            'farmer_id' => $outsiderFarmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GG-20',
            'quantity' => 500,
            'quantity_in_kg' => 500,
            'available_quantity' => 500,
            'unit' => 'kg',
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->toDateString(),
            'farming_method' => 'conventional',
            'status' => ProduceLot::STATUS_SUBMITTED,
        ]);

        $basePayload = [
            'gate_point' => 'Gate 1',
            'entry_type' => 'walk_in',
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => $memberFarmer->name,
            'crop_name' => 'Groundnut',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
        ];

        // Outsider & inactive farmer_user_id rejected
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.store'), array_merge($basePayload, ['farmer_user_id' => $outsiderFarmer->id]))
            ->assertSessionHasErrors('farmer_user_id');
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.store'), array_merge($basePayload, ['farmer_user_id' => $inactiveFarmer->id]))
            ->assertSessionHasErrors('farmer_user_id');

        // Mixed valid & invalid item produce_lot_id rolls back completely (zero gate entry & zero items)
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.store'), array_merge($basePayload, [
                'farmer_user_id' => $memberFarmer->id,
                'items' => [
                    ['crop_name' => 'Groundnut', 'declared_quantity' => 50, 'declared_unit' => 'kg', 'produce_lot_id' => $memberLot->id],
                    ['crop_name' => 'Groundnut', 'declared_quantity' => 50, 'declared_unit' => 'kg', 'produce_lot_id' => $outsiderLot->id],
                ],
            ]))
            ->assertSessionHasErrors('items.1.produce_lot_id');
        $this->assertDatabaseCount('fpo_gate_entries', 0);
        $this->assertDatabaseCount('fpo_gate_entry_items', 0);

        // Authorized active member farmer + matching member produce lots succeed
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.store'), array_merge($basePayload, [
                'farmer_user_id' => $memberFarmer->id,
                'source_produce_lot_id' => $memberLot->id,
                'items' => [
                    ['crop_name' => 'Groundnut', 'declared_quantity' => 100, 'declared_unit' => 'kg', 'produce_lot_id' => $memberLot->id],
                ],
            ]))
            ->assertRedirect();
        $this->assertDatabaseCount('fpo_gate_entries', 1);
        $this->assertDatabaseCount('fpo_gate_entry_items', 1);
    }

    public function test_aud_036_fpo_quality_testing_enforces_state_transitions_and_active_approver_notifications(): void
    {
        Notification::fake();

        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $qaOfficer = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $inactiveManager = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $ordinaryStaff = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO QA 036',
            'slug' => 'fpo-qa-036',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-QA036',
            'registered_address' => 'Road 36',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Admin',
            'contact_email' => 'fpo36@example.com',
            'contact_phone' => '9876543136',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'status' => FpoMember::STATUS_ACTIVE]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $qaOfficer->id, 'role_in_fpo' => 'qa_officer', 'status' => FpoMember::STATUS_ACTIVE]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $inactiveManager->id, 'role_in_fpo' => 'manager', 'status' => FpoMember::STATUS_INACTIVE]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $ordinaryStaff->id, 'role_in_fpo' => 'staff', 'status' => FpoMember::STATUS_ACTIVE]);

        $entry = FpoGateEntry::create([
            'entry_number' => 'GE-QA-036',
            'fpo_organization_id' => $fpoOrg->id,
            'entry_date_time' => now(),
            'gate_point' => 'Main Gate',
            'entry_type' => 'walk_in',
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Farmer 36',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'status' => FpoGateEntry::STATUS_WEIGHED,
            'created_by' => $fpoAdmin->id,
        ]);

        // Collect sample transitions weighed -> testing_in_progress
        $this->actingAs($qaOfficer)
            ->post(route('fpo.samples.store', $entry->id), [
                'sampling_method' => 'probe',
                'sample_quantity' => 1,
                'sample_unit' => 'kg',
                'destination' => 'lab',
            ])
            ->assertRedirect();
        $this->assertSame(FpoGateEntry::STATUS_TESTING_IN_PROGRESS, $entry->fresh()->status);

        $sample = FpoSample::where('fpo_gate_entry_id', $entry->id)->firstOrFail();

        // Record test & retest; duplicate supersession of already-superseded test is blocked
        $this->actingAs($qaOfficer)
            ->post(route('fpo.tests.store', ['entry' => $entry->id, 'sample' => $sample->id]), [
                'test_type' => 'moisture',
                'parameter_name' => 'Moisture',
                'measured_value' => 11,
                'unit' => '%',
                'outcome' => 'pass',
            ])
            ->assertRedirect();
        $test1 = FpoQualityTest::where('fpo_sample_id', $sample->id)->firstOrFail();

        $this->actingAs($qaOfficer)
            ->post(route('fpo.tests.store', ['entry' => $entry->id, 'sample' => $sample->id]), [
                'test_type' => 'moisture',
                'parameter_name' => 'Moisture',
                'measured_value' => 10,
                'unit' => '%',
                'outcome' => 'pass',
                'retest_of_id' => $test1->id,
            ])
            ->assertRedirect();
        $this->assertTrue((bool) $test1->fresh()->is_superseded);

        $this->actingAs($qaOfficer)
            ->post(route('fpo.tests.store', ['entry' => $entry->id, 'sample' => $sample->id]), [
                'test_type' => 'moisture',
                'parameter_name' => 'Moisture',
                'measured_value' => 9.5,
                'unit' => '%',
                'outcome' => 'pass',
                'retest_of_id' => $test1->id,
            ])
            ->assertSessionHasErrors('retest_of_id');

        // Submit for approval: notifies active authorized approvers only (not inactive manager or staff)
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.submit-approval', $entry->id))
            ->assertRedirect();
        $this->assertSame(FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL, $entry->fresh()->status);

        Notification::assertSentTo($fpoAdmin, QualityApprovalRequestedNotification::class);
        Notification::assertNotSentTo($inactiveManager, QualityApprovalRequestedNotification::class);
        Notification::assertNotSentTo($ordinaryStaff, QualityApprovalRequestedNotification::class);

        // Duplicate submission, sample collection, or test recording in quality_pending_approval is rejected
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.gate-entries.submit-approval', $entry->id))
            ->assertSessionHasErrors('status');
        $this->actingAs($qaOfficer)
            ->post(route('fpo.samples.store', $entry->id), [
                'sampling_method' => 'probe',
                'sample_quantity' => 1,
                'sample_unit' => 'kg',
                'destination' => 'lab',
            ])
            ->assertSessionHasErrors('entry');
        $this->actingAs($qaOfficer)
            ->post(route('fpo.tests.store', ['entry' => $entry->id, 'sample' => $sample->id]), [
                'test_type' => 'moisture',
                'parameter_name' => 'Moisture',
                'measured_value' => 9.0,
                'unit' => '%',
                'outcome' => 'pass',
            ])
            ->assertSessionHasErrors('entry');
    }

    public function test_aud_037_fpo_inventory_posting_supports_reversal_and_reposting_cycles_with_cycle_idempotency(): void
    {
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $qaOfficer = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'FPO Inv 037',
            'slug' => 'fpo-inv-037',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-I037',
            'registered_address' => 'Road 37',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Admin',
            'contact_email' => 'fpo37@example.com',
            'contact_phone' => '9876543137',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'status' => FpoMember::STATUS_ACTIVE]);

        $crop = Crop::create([
            'slug' => 'cumin-037',
            'en_name' => 'Cumin',
            'hi_name' => 'Cumin',
            'gu_name' => 'જીરું',
            'category' => 'Spices',
            'season' => 'Rabi',
            'optimal_temp' => '20-30°C',
            'is_active' => true,
        ]);
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-037',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GC-4',
            'quantity' => 0,
            'quantity_in_kg' => 0,
            'available_quantity' => 0,
            'unit' => 'kg',
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->toDateString(),
            'farming_method' => 'conventional',
            'status' => ProduceLot::STATUS_SUBMITTED,
        ]);

        $entry = FpoGateEntry::create([
            'entry_number' => 'GE-INV-037',
            'fpo_organization_id' => $fpoOrg->id,
            'entry_date_time' => now(),
            'gate_point' => 'Main Gate',
            'entry_type' => 'walk_in',
            'delivering_party_type' => 'farmer',
            'farmer_user_id' => $farmer->id,
            'delivering_party_name' => $farmer->name,
            'source_produce_lot_id' => $lot->id,
            'crop_name' => 'Cumin',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'status' => FpoGateEntry::STATUS_APPROVED,
            'created_by' => $qaOfficer->id,
        ]);
        FpoQualityApproval::create([
            'approval_number' => 'APR-037',
            'fpo_gate_entry_id' => $entry->id,
            'decision' => FpoQualityApproval::DECISION_APPROVED,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'unit' => 'kg',
            'approver_id' => $fpoAdmin->id,
            'approver_name' => $fpoAdmin->name,
            'approver_role' => 'admin',
            'decision_at' => now(),
        ]);

        // Unauthorized farmer cannot post
        $this->actingAs($farmer)->post(route('fpo.inventory.post', $entry->id))->assertForbidden();

        // Cycle 1: initial posting (+100 kg)
        $this->actingAs($fpoAdmin)->post(route('fpo.inventory.post', $entry->id))->assertRedirect();
        $this->assertEquals(100.0, (float) $lot->fresh()->available_quantity_kg);
        $posting1 = FpoInventoryPosting::where('fpo_gate_entry_id', $entry->id)->latest('id')->firstOrFail();
        $this->assertSame("POST-GE-{$entry->id}", $posting1->idempotency_key);

        // Duplicate post in cycle 1 is idempotent (no double stock)
        $this->actingAs($fpoAdmin)->post(route('fpo.inventory.post', $entry->id))->assertRedirect();
        $this->assertEquals(100.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertDatabaseCount('fpo_inventory_postings', 1);

        // Reversal (-100 kg -> 0 kg)
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.inventory.reversal', ['entry' => $entry->id, 'posting' => $posting1->id]), [
                'reversal_reason' => 'Re-weigh correction',
            ])
            ->assertRedirect();
        $this->assertEquals(0.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertSame(FpoInventoryPosting::STATUS_REVERSED, $posting1->fresh()->status);
        $this->assertSame(FpoGateEntry::STATUS_APPROVED, $entry->fresh()->status);

        // Duplicate reversal is blocked
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.inventory.reversal', ['entry' => $entry->id, 'posting' => $posting1->id]), [
                'reversal_reason' => 'Duplicate attempt',
            ])
            ->assertSessionHasErrors('reversal');
        $this->assertEquals(0.0, (float) $lot->fresh()->available_quantity_kg);

        // Cycle 2: legitimate re-posting after reversal (+100 kg) with deterministic cycle key
        $this->actingAs($fpoAdmin)->post(route('fpo.inventory.post', $entry->id))->assertRedirect();
        $this->assertEquals(100.0, (float) $lot->fresh()->available_quantity_kg);
        $posting2 = FpoInventoryPosting::where('fpo_gate_entry_id', $entry->id)->latest('id')->firstOrFail();
        $this->assertSame("POST-GE-{$entry->id}-C2", $posting2->idempotency_key);
        $this->assertSame(FpoInventoryPosting::STATUS_POSTED, $posting2->status);
        $this->assertDatabaseCount('fpo_inventory_postings', 2);

        // Duplicate re-post in cycle 2 is idempotent
        $this->actingAs($fpoAdmin)->post(route('fpo.inventory.post', $entry->id))->assertRedirect();
        $this->assertEquals(100.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertDatabaseCount('fpo_inventory_postings', 2);

        // Reversal is blocked if posted stock has already been reserved/consumed (prevents phantom stock)
        $lot->update(['available_quantity_kg' => 40.0]);
        $this->actingAs($fpoAdmin)
            ->post(route('fpo.inventory.reversal', ['entry' => $entry->id, 'posting' => $posting2->id]), [
                'reversal_reason' => 'Attempt after partial reservation',
            ])
            ->assertSessionHasErrors('reversal');
        $this->assertEquals(40.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertSame(FpoInventoryPosting::STATUS_POSTED, $posting2->fresh()->status);
        $this->assertSame(FpoGateEntry::STATUS_INVENTORY_POSTED, $entry->fresh()->status);
    }
}

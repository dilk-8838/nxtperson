<?php

namespace Tests\Feature;

use App\Models\BuyerProfile;
use App\Models\Crop;
use App\Models\Dispute;
use App\Models\FpoCollectiveListing;
use App\Models\FpoGateEntry;
use App\Models\FpoMember;
use App\Models\FpoOperationalException;
use App\Models\FpoOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLotBalance;
use App\Models\Invoice;
use App\Models\OutboxEvent;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\SoilTestRequest;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use App\Services\OutboxService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use App\Services\TrackingTokenService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BatchBHighSeverityRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth006_and_ship001_fpo_role_granularity_and_cross_tenant_isolation(): void
    {
        $fpoAdminA = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoStaffA = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoQaA = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoAdminB = User::factory()->create(['role' => 'fpo', 'district' => 'Surat']);
        $unassignedFpo = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);

        $orgA = FpoOrganization::create([
            'name' => 'Org A FPO',
            'slug' => 'org-a-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-A-'.rand(100, 999),
            'registered_address' => 'APMC Yard, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoAdminA->name,
            'contact_email' => 'orga@fpo.in',
            'contact_phone' => '9876500001',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        $orgB = FpoOrganization::create([
            'name' => 'Org B FPO',
            'slug' => 'org-b-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-B-'.rand(100, 999),
            'registered_address' => 'APMC Yard, Surat',
            'district' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395001',
            'authorized_representative_name' => $fpoAdminB->name,
            'contact_email' => 'orgb@fpo.in',
            'contact_phone' => '9876500002',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $fpoAdminA->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $fpoStaffA->id, 'role_in_fpo' => 'staff', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $fpoQaA->id, 'role_in_fpo' => 'qa_officer', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $orgB->id, 'user_id' => $fpoAdminB->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        $entryA = FpoGateEntry::create([
            'entry_number' => 'GE-A-'.rand(1000, 9999),
            'fpo_organization_id' => $orgA->id,
            'delivering_party_name' => 'Kisan Bhai',
            'crop_name' => 'Cotton',
            'declared_quantity' => 500,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'created_by' => $fpoAdminA->id,
            'status' => FpoGateEntry::STATUS_ENTERED,
        ]);

        $exceptionA = FpoOperationalException::create([
            'exception_number' => 'EXC-A-'.rand(1000, 9999),
            'fpo_organization_id' => $orgA->id,
            'fpo_gate_entry_id' => $entryA->id,
            'exception_type' => FpoOperationalException::TYPE_WEIGHT_DISCREPANCY,
            'severity' => FpoOperationalException::SEVERITY_MEDIUM,
            'title' => 'Weight variance',
            'description' => 'Check weighbridge',
            'status' => FpoOperationalException::STATUS_OPEN,
            'created_by' => $fpoAdminA->id,
        ]);

        // 1. Unassigned FPO user MUST NOT auto-provision into an org (403)
        $this->actingAs($unassignedFpo)->get(route('fpo.gate-entries.index'))->assertStatus(403);
        $this->actingAs($unassignedFpo)->get(route('fpo.gate-exits.index'))->assertStatus(403);
        $this->actingAs($unassignedFpo)->get(route('fpo.exceptions.index'))->assertStatus(403);

        // 2. AUTH-006: Read-only staff can view, but cannot record weightment or collect sample
        $this->actingAs($fpoStaffA)->get(route('fpo.gate-entries.show', $entryA->id))->assertOk();
        $this->actingAs($fpoStaffA)->post(route('fpo.weightments.store', $entryA->id), [
            'gross_weight' => 520,
            'tare_weight' => 20,
            'unit' => 'kg',
            'operator_name' => 'Staff',
            'measurement_method' => 'manual',
        ])->assertStatus(403);

        // 3. AUTH-006: qa_officer cannot record weightment or authorize gate exit
        $this->actingAs($fpoQaA)->post(route('fpo.weightments.store', $entryA->id), [
            'gross_weight' => 520,
            'tare_weight' => 20,
            'unit' => 'kg',
            'operator_name' => 'QA',
            'measurement_method' => 'manual',
        ])->assertStatus(403);
        $this->actingAs($fpoQaA)->post(route('fpo.gate-exits.store'), [
            'movement_type' => 'empty_exit',
            'dispatched_quantity' => 0,
            'unit' => 'kg',
        ])->assertStatus(403);

        // 4. SHIP-001: Cross-tenant Org B admin cannot log/resolve Org A exceptions or exit Org A's gate entry
        $this->actingAs($fpoAdminB)->post(route('fpo.exceptions.store'), [
            'fpo_gate_entry_id' => $entryA->id,
            'exception_type' => 'quality_failure',
            'severity' => 'low',
            'title' => 'Cross-tenant',
            'description' => 'IDOR attempt',
        ])->assertStatus(403);

        $this->actingAs($fpoAdminB)->post(route('fpo.exceptions.resolve', $exceptionA->id), [
            'resolution_action' => 'Override',
            'resolution_reason' => 'Cross-tenant resolve',
        ])->assertStatus(403);

        $this->actingAs($fpoAdminB)->post(route('fpo.gate-exits.store'), [
            'movement_type' => 'transfer',
            'fpo_gate_entry_id' => $entryA->id,
            'dispatched_quantity' => 10,
            'unit' => 'kg',
        ])->assertStatus(403);
    }

    public function test_ship002_and_ui002_warehouse_enforcement_and_fpo_collective_detail_renders(): void
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton-b1', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'SHIP002 Buyer Org',
            'contact_email' => 'ship002@buyer.in',
            'contact_phone' => '9876500010',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $destWh = Warehouse::create([
            'code' => 'WH-DEST-'.rand(100, 999),
            'name' => 'Dest Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $otherWh = Warehouse::create([
            'code' => 'WH-OTH-'.rand(100, 999),
            'name' => 'Other Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Surat',
            'district' => 'Surat',
        ]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-B1-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 200,
            'unit' => 'kg',
            'quantity_in_kg' => 200,
            'confirmed_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 60,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'buyer_organization_id' => $buyerOrg->id,
            'warehouse_id' => $destWh->id,
            'dispatch_warehouse_id' => $destWh->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Shankar-6 Cotton',
            'ordered_quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 60,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipmentService = app(ShipmentService::class);

        // SHIP-002: Seller cannot override destination warehouse_id
        try {
            $shipmentService->createAndDispatch($po->fresh(), $farmer, [
                'warehouse_id' => $otherWh->id,
                'transporter_name' => 'Cargo',
                'vehicle_number' => 'GJ-01-XX-0001',
                'driver_name' => 'Raju',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $po->items()->first()->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected ValidationException when overriding destination warehouse_id.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('warehouse_id', $e->errors());
        }

        // SHIP-002: Seller cannot override dispatch_warehouse_id via source_warehouse_id
        try {
            $shipmentService->createAndDispatch($po->fresh(), $farmer, [
                'source_warehouse_id' => $otherWh->id,
                'transporter_name' => 'Cargo',
                'vehicle_number' => 'GJ-01-XX-0001',
                'driver_name' => 'Raju',
                'driver_phone' => '9876543210',
            ], [[
                'purchase_order_item_id' => $po->items()->first()->id,
                'dispatched_quantity' => 50,
            ]]);
            $this->fail('Expected ValidationException when overriding dispatch_warehouse_id.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('source_warehouse_id', $e->errors());
        }

        // UI-002: fpo-collective-detail renders cleanly with produceLot aggregation
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'UI002 FPO',
            'slug' => 'ui002-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-UI-'.rand(100, 999),
            'registered_address' => 'APMC Yard, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => 'ui002@fpo.in',
            'contact_phone' => '9876500099',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        $listing = FpoCollectiveListing::create([
            'listing_number' => 'COL-UI002-'.rand(100, 999),
            'title' => 'Shankar-6 Cotton Collective',
            'fpo_organization_id' => $fpoOrg->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'total_aggregated_quantity_kg' => 100,
            'available_quantity_kg' => 100,
            'listing_price_per_kg' => 62,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'status' => FpoCollectiveListing::STATUS_PUBLISHED,
        ]);
        $listing->memberAggregations()->create([
            'fpo_organization_id' => $fpoOrg->id,
            'farmer_user_id' => $farmer->id,
            'produce_lot_id' => $lot->id,
            'committed_quantity_kg' => 100,
            'status' => 'pooled',
        ]);

        $this->actingAs($fpoAdmin)
            ->get(route('fpo.collective.show', $listing->id))
            ->assertOk()
            ->assertSee($lot->lot_number);
    }

    public function test_inv004_inv005_and_grn002_mass_conservation_partial_cap_and_per_line_accepted_delivery(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-b2', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'B2 Buyer Org',
            'contact_email' => 'b2@buyer.in',
            'contact_phone' => '9876500020',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-B2-'.rand(100, 999),
            'name' => 'B2 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $storage = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'S-B2', 'name' => 'Storage B2', 'type' => 'bin', 'is_quarantine_zone' => false]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        // INV-004: Mass-inflating unit conversion (1 kg -> 100 kg) MUST be blocked
        $ledger = app(InventoryLedgerService::class);
        $ledger->recordReturnIntake(
            WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-B2', 'name' => 'Q B2', 'type' => 'zone', 'is_quarantine_zone' => true]),
            null,
            'Wheat',
            'A',
            'kg',
            'user',
            $buyer->id,
            100,
            $clerk,
            9001,
            'b2-seed-q'
        );
        // Seed storage directly via transfer? No, post via return or GRN; let's test postUnitConversion validation directly
        try {
            $ledger->postUnitConversion($storage, null, 'Wheat', 'A', 'kg', 'kg', 'user', $buyer->id, 1, 100, $buyer, 'inv004-inflate');
            $this->fail('Expected ValidationException on mass-inflating conversion.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('destination_quantity', $e->errors());
        }

        // INV-005: FPO partial approval split exceeding measured weight MUST be blocked
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'INV005 FPO',
            'slug' => 'inv005-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-INV5-'.rand(100, 999),
            'registered_address' => 'APMC Yard, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => 'inv005@fpo.in',
            'contact_phone' => '9876500021',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        $entry = FpoGateEntry::create([
            'entry_number' => 'GE-INV5-'.rand(1000, 9999),
            'fpo_organization_id' => $fpoOrg->id,
            'delivering_party_name' => 'Kisan',
            'crop_name' => 'Wheat',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'created_by' => $fpoAdmin->id,
            'status' => FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL,
        ]);

        $this->actingAs($fpoAdmin)->post(route('fpo.approvals.store', $entry->id), [
            'decision' => 'partially_accepted',
            'assigned_grade' => 'Grade A',
            'accepted_quantity' => 80,
            'rejected_quantity' => 30,
            'quarantined_quantity' => 10,
        ])->assertSessionHasErrors('accepted_quantity');

        // GRN-002: 2-line PO where Line 1 over-receipt masks Line 2 shortage & 100% rejected line
        $lot1 = ProduceLot::create([
            'lot_number' => 'LOT-GRN2-1',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 30,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $poSvc = app(PurchaseOrderLifecycleService::class);
        $po = $poSvc->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'buyer_organization_id' => $buyerOrg->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [
            ['produce_lot_id' => $lot1->id, 'item_description' => 'Line 1 Wheat', 'ordered_quantity' => 100, 'unit' => 'kg', 'unit_price' => 30],
            ['produce_lot_id' => $lot1->id, 'item_description' => 'Line 2 Wheat', 'ordered_quantity' => 1, 'unit' => 'quintal', 'unit_price' => 3000],
        ]);
        $poSvc->acceptOrder($po, $farmer);
        $items = $po->items()->orderBy('id')->get();

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-G2-0001',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
        ], [
            ['purchase_order_item_id' => $items[0]->id, 'dispatched_quantity' => 100],
            ['purchase_order_item_id' => $items[1]->id, 'dispatched_quantity' => 1],
        ]);
        app(ShipmentService::class)->markArrivedAtGate($shipment, $clerk);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-B2-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $clerk->id,
            'received_by' => $clerk->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);
        // Line 1: 150 received & accepted (over-receipt); Line 2: 1 quintal received, 0 accepted (100% rejected!)
        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'purchase_order_item_id' => $items[0]->id,
            'produce_lot_id' => $lot1->id,
            'item_description' => 'Line 1 Wheat',
            'received_quantity' => 150,
            'accepted_quantity' => 150,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]);
        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'purchase_order_item_id' => $items[1]->id,
            'produce_lot_id' => $lot1->id,
            'item_description' => 'Line 2 Wheat',
            'received_quantity' => 1,
            'accepted_quantity' => 0,
            'rejected_quantity' => 1,
            'quarantined_quantity' => 0,
            'unit' => 'quintal',
        ]);
        $grn->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now()]);

        try {
            $poSvc->assertEligibleForFullDelivery($po->fresh());
            $this->fail('Expected ValidationException when Line 2 has 0 accepted quantity.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }

    public function test_db001_new001_and_new003_outbox_recovery_persistent_token_revocation_and_restrict_fks(): void
    {
        // 1. DB-001: Outbox stale 'processing' recovery
        $staleEvent = OutboxEvent::create([
            'event_type' => 'UnknownTestEvent',
            'aggregate_type' => 'test',
            'aggregate_id' => 1,
            'payload' => ['ok' => true],
            'status' => 'processing',
            'locked_at' => now()->subMinutes(10),
            'available_at' => now()->subMinutes(10),
        ]);
        $freshEvent = OutboxEvent::create([
            'event_type' => 'UnknownTestEvent',
            'aggregate_type' => 'test',
            'aggregate_id' => 2,
            'payload' => ['ok' => true],
            'status' => 'processing',
            'locked_at' => now()->subSeconds(10),
            'available_at' => now()->subSeconds(10),
        ]);

        $stats = app(OutboxService::class)->processPending(10);
        $this->assertSame(1, $stats['dispatched']);
        $this->assertSame('dispatched', $staleEvent->fresh()->status);
        $this->assertSame('processing', $freshEvent->fresh()->status);

        // 2. NEW-001: Persistent tracking token revocation survives cache:clear & epoch rotation
        $admin = User::factory()->create(['role' => 'admin', 'district' => 'Gandhinagar']);
        $submit = $this->post(route('soil.book'), [
            'farmer_name' => 'Token Farmer',
            'phone' => '9898000222',
            'farm_name' => 'Token Farm',
            'district' => 'Rajkot',
            'area_acres' => 2.5,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDays(2)->toDateString(),
        ]);
        $signedUrl = $submit->headers->get('Location');
        $soil = SoilTestRequest::where('phone', '9898000222')->firstOrFail();

        $this->get($signedUrl)->assertOk();

        $tokenSvc = app(TrackingTokenService::class);
        $tokenSvc->revoke('soil', (string) $soil->id, 1, $admin, 'Compromised link');
        Artisan::call('cache:clear');
        $this->get($signedUrl)->assertStatus(403);

        // Epoch rotation invalidates even unrevoked earlier-epoch URLs
        $submit2 = $this->post(route('soil.book'), [
            'farmer_name' => 'Epoch Farmer',
            'phone' => '9898000333',
            'farm_name' => 'Epoch Farm',
            'district' => 'Rajkot',
            'area_acres' => 2.5,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDays(2)->toDateString(),
        ]);
        $signedUrl2 = $submit2->headers->get('Location');
        $this->get($signedUrl2)->assertOk();
        $tokenSvc->rotateEpoch($admin, 'Post-restore rotation');
        $this->get($signedUrl2)->assertStatus(403);

        // 3. NEW-003: Legacy ON DELETE CASCADE replaced with ON DELETE RESTRICT
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-NEW3-'.rand(1000, 9999),
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Wheat',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 300,
            'total_amount' => 300,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $invoice = Invoice::create([
            'invoice_number' => 'INV-NEW3-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'item_description' => 'Wheat',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 30,
            'subtotal' => 300,
            'total_amount' => 300,
            'subtotal_paise' => 30000,
            'tax_paise' => 0,
            'total_paise' => 30000,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'status' => Invoice::STATUS_ISSUED,
        ]);
        Dispute::create([
            'dispute_number' => 'DSP-NEW3-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'raised_by' => $buyer->id,
            'category' => 'quality_mismatch',
            'description' => 'Test dispute',
            'sla_due_at' => now()->addDays(3),
            'status' => Dispute::STATUS_OPEN,
        ]);

        try {
            DB::table('users')->where('id', $buyer->id)->delete();
            $this->fail('Expected QueryException (ON DELETE RESTRICT) when deleting buyer with invoice.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
        }

        try {
            DB::table('purchase_orders')->where('id', $po->id)->delete();
            $this->fail('Expected QueryException (ON DELETE RESTRICT) when deleting PO with invoice/dispute.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
        }

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }
}

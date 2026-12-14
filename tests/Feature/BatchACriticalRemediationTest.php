<?php

namespace Tests\Feature;

use App\Models\BuyerProfile;
use App\Models\Crop;
use App\Models\FpoOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\Invoice;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\FinancialReconciliationService;
use App\Services\GrnService;
use App\Services\InventoryLedgerService;
use App\Services\OrganizationMembershipService;
use App\Services\ProduceInventoryService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ReturnLifecycleService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatchACriticalRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ui001_registration_view_has_fpo_operating_address_disables_hidden_fields_and_persists_all_four_roles_with_kyc(): void
    {
        Storage::fake('local');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('id="operating_address_fpo"', false)
            ->assertSee('el.disabled = !isActive', false);

        // 1. Farmer registration
        $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Ramesh Farmer',
            'email' => 'ramesh.farmer@test.in',
            'phone' => '9811100001',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Rajkot',
            'farm_name' => 'Patel Krishi Farm',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'ramesh.farmer@test.in', 'role' => 'farmer']);
        $this->post(route('logout'));

        // 2. Supplier registration + KYC persistence
        $supFile = UploadedFile::fake()->create('sup_kyc.pdf', 100, 'application/pdf');
        $this->post(route('register.submit'), [
            'role' => 'supplier',
            'name' => 'Kiran Supplier',
            'email' => 'kiran.sup@test.in',
            'phone' => '9811100002',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Anand',
            'business_name' => 'Anand Agri Inputs',
            'business_category' => 'seeds',
            'operating_address' => 'GIDC Anand',
            'verification_document' => $supFile,
        ])->assertRedirect();
        $sup = SupplierOrganization::where('contact_email', 'kiran.sup@test.in')->firstOrFail();
        $this->assertNotNull($sup->document_path);
        Storage::disk('local')->assertExists($sup->document_path);
        $this->post(route('logout'));

        // 3. Buyer registration + KYC persistence
        $buyFile = UploadedFile::fake()->create('buyer_kyc.pdf', 100, 'application/pdf');
        $this->post(route('register.submit'), [
            'role' => 'buyer',
            'name' => 'Meera Buyer',
            'email' => 'meera.buy@test.in',
            'phone' => '9811100003',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Ahmedabad',
            'company_name' => 'Gujarat Agro Mills',
            'operating_address' => 'Sanand Road',
            'verification_document' => $buyFile,
        ])->assertRedirect();
        $buyer = User::where('email', 'meera.buy@test.in')->firstOrFail();
        $buyerProfile = BuyerProfile::where('user_id', $buyer->id)->firstOrFail();
        $this->assertNotNull($buyerProfile->document_path);
        Storage::disk('local')->assertExists($buyerProfile->document_path);
        $this->post(route('logout'));

        // 4. FPO registration + operating_address + KYC persistence
        $fpoFile = UploadedFile::fake()->create('fpo_kyc.pdf', 100, 'application/pdf');
        $this->post(route('register.submit'), [
            'role' => 'fpo',
            'name' => 'Saurashtra FPO',
            'email' => 'saurashtra.fpo@test.in',
            'phone' => '9811100004',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Junagadh',
            'fpo_name' => 'Saurashtra Kisan FPC',
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'U01100GJ2024PTC000111',
            'operating_address' => 'Market Yard Junagadh',
            'verification_document' => $fpoFile,
        ])->assertRedirect();
        $fpo = FpoOrganization::where('contact_email', 'saurashtra.fpo@test.in')->firstOrFail();
        $this->assertSame('Market Yard Junagadh', $fpo->registered_address);
        $this->assertNotNull($fpo->document_path);
        Storage::disk('local')->assertExists($fpo->document_path);
        $this->post(route('logout'));

        // 5. Server-side validation rejects manipulated admin role and missing operating_address
        $this->post(route('register.submit'), [
            'role' => 'admin',
            'name' => 'Evil Admin',
            'email' => 'evil@test.in',
            'phone' => '9811100009',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Rajkot',
        ])->assertSessionHasErrors('role');

        $this->post(route('register.submit'), [
            'role' => 'fpo',
            'name' => 'Incomplete FPO',
            'email' => 'inc.fpo@test.in',
            'phone' => '9811100010',
            'password' => 'StrongPass#2026',
            'password_confirmation' => 'StrongPass#2026',
            'district' => 'Rajkot',
            'fpo_name' => 'No Address FPO',
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-000',
        ])->assertSessionHasErrors('operating_address');
    }

    public function test_inv002_canonical_kg_conversion_on_direct_po_reservation_partial_dispatch_and_cancellation(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-inv002', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-INV002-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 1000,
            'unit' => 'kg',
            'quantity_in_kg' => 1000,
            'confirmed_quantity_kg' => 1000,
            'available_quantity_kg' => 1000,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 30,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $poService = app(PurchaseOrderLifecycleService::class);

        // Line 1: 2.5 quintals = 250.0 kg; Line 2: 4 bags @ 25.5 kg/bag = 102.0 kg -> Total 352.0 kg
        $po = $poService->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'delivery_address' => 'APMC Yard, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
        ], [
            [
                'item_type' => 'produce',
                'produce_lot_id' => $lot->id,
                'item_description' => 'Lokwan Wheat (Quintals)',
                'ordered_quantity' => 2.5,
                'unit' => 'quintal',
                'unit_price' => 3000,
            ],
            [
                'item_type' => 'produce',
                'produce_lot_id' => $lot->id,
                'item_description' => 'Lokwan Wheat (Bags)',
                'ordered_quantity' => 4,
                'unit' => 'bag',
                'declared_net_weight_per_unit_kg' => 25.5,
                'unit_price' => 765,
            ],
        ]);

        $lot->refresh();
        $this->assertEquals(648.0, (float) $lot->available_quantity_kg);
        $this->assertEquals(352.0, (float) $lot->reserved_quantity_kg);

        // Simulate partial dispatch of 1.0 quintal (100.0 kg) on line 1
        $line1 = $po->items()->where('unit', 'quintal')->firstOrFail();
        $line1->update(['dispatched_quantity' => 1.0]);
        app(ProduceInventoryService::class)->recordPhysicalDispatchCompletion($lot->id, null, 100.0);

        $lot->refresh();
        $this->assertEquals(252.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(100.0, (float) $lot->sold_quantity_kg);

        // Cancel PO -> releases remaining 1.5 quintal (150 kg) + 4 bags (102 kg) = 252.0 kg
        $poService->cancelOrder($po->fresh(), $buyer, 'Partial cancellation');

        $lot->refresh();
        $this->assertEquals(900.0, (float) $lot->available_quantity_kg);
        $this->assertEquals(0.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(100.0, (float) $lot->sold_quantity_kg);
    }

    public function test_inv003_return_release_preserves_other_buyers_active_reservations_is_idempotent_and_atomic(): void
    {
        $crop = Crop::create(['en_name' => 'Groundnut', 'hi_name' => 'मूंगफली', 'gu_name' => 'મગફળી', 'slug' => 'groundnut-inv003', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '25-30°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Junagadh']);
        $buyerA = User::factory()->create(['role' => 'buyer', 'district' => 'Rajkot']);
        $buyerB = User::factory()->create(['role' => 'buyer', 'district' => 'Surat']);
        $manager = User::factory()->create(['role' => 'admin', 'district' => 'Rajkot']);

        // Total 500 kg: Buyer A dispatched 300 kg (sold=300), Buyer B has active reservation 200 kg (reserved=200, available=0)
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-INV003-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'G-20',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 0,
            'reserved_quantity_kg' => 200,
            'sold_quantity_kg' => 300,
            'buyer_sale_price_per_kg' => 80,
            'district' => 'Junagadh',
            'pincode' => '362001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => ProduceLot::STATUS_SOLD_OUT,
        ]);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'INV003 Buyer Org',
            'contact_email' => 'inv003@buyer.in',
            'contact_phone' => '9876543211',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyerA);

        $warehouse = Warehouse::create([
            'name' => 'Rajkot Central WH',
            'code' => 'WH-INV003-'.rand(100, 999),
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'district' => 'Rajkot',
            'address' => 'GIDC Rajkot',
            'total_capacity_mt' => 500,
            'available_capacity_mt' => 400,
            'is_active' => true,
        ]);

        $quarantineComp = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'Q-01',
            'name' => 'Quarantine Bay',
            'type' => 'zone',
            'is_quarantine_zone' => true,
            'is_active' => true,
            'capacity_mt' => 50,
            'used_capacity_mt' => 0,
        ]);

        $storageComp = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'S-01',
            'name' => 'Main Storage',
            'type' => 'bin',
            'is_quarantine_zone' => false,
            'is_active' => true,
            'capacity_mt' => 200,
            'used_capacity_mt' => 0,
        ]);

        $poA = PurchaseOrder::create([
            'po_number' => 'PO-INV003-'.rand(1000, 9999),
            'buyer_id' => $buyerA->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'G-20 Groundnut',
            'quantity' => 300,
            'dispatched_quantity' => 300,
            'unit' => 'kg',
            'unit_price' => 80,
            'subtotal' => 24000,
            'total_amount' => 24000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_DISPATCHED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-INV003-'.rand(1000, 9999),
            'purchase_order_id' => $poA->id,
            'transporter_name' => 'Freight INV003',
            'vehicle_number' => 'GJ-03-INV-01',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_DELIVERED,
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-INV003-'.rand(1000, 9999),
            'purchase_order_id' => $poA->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id,
            'received_by' => $manager->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);

        $grnLine = GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'G-20 Groundnut',
            'received_quantity' => 300,
            'accepted_quantity' => 300,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]);

        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
        ]);

        $returnService = app(ReturnLifecycleService::class);
        $return = $returnService->authorizeReturn($poA, $grn, $manager, [
            'grn_line_item_id' => $grnLine->id,
            'returned_quantity' => 100,
            'unit' => 'kg',
            'return_reason' => 'Excess delivery',
        ], 'ret-auth-inv003');

        $qa = User::factory()->create(['role' => 'buyer', 'district' => 'Rajkot']);
        $returnService->recordPhysicalReceipt($return, $quarantineComp, $manager, 'ret-rcpt-inv003');
        $returnService->inspectReturn($return->fresh(), $qa, [
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'inspection_notes' => 'Sound stock',
        ]);

        // Release 100 kg back to commercial stock
        $returnService->releaseToStorageOrReject($return->fresh(), $storageComp, null, $manager, 'ret-rel-inv003');

        $lot->refresh();
        // Buyer B's 200 kg active reservation MUST remain untouched
        $this->assertEquals(200.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->sold_quantity_kg);
        $this->assertEquals(100.0, (float) $lot->available_quantity_kg);
        $this->assertSame(ProduceLot::STATUS_PARTIALLY_SOLD, $lot->status);

        // Idempotent retry with same key must NOT double-restore
        $returnService->releaseToStorageOrReject($return->fresh(), $storageComp, null, $manager, 'ret-rel-inv003');
        $lot->refresh();
        $this->assertEquals(200.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->sold_quantity_kg);
        $this->assertEquals(100.0, (float) $lot->available_quantity_kg);

        // Transaction rollback test: simulated failure inside transaction preserves DB state
        try {
            DB::transaction(function () use ($lot): void {
                app(ProduceInventoryService::class)->releaseReturnedStockToCommercial($lot->id, 50.0);
                throw new \RuntimeException('Simulated failure');
            });
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException) {
        }

        $lot->refresh();
        $this->assertEquals(200.0, (float) $lot->sold_quantity_kg);
        $this->assertEquals(100.0, (float) $lot->available_quantity_kg);
    }

    public function test_inv001_quarantine_and_rejected_compartment_transfer_blocked_and_release_enforces_qa_manager_segregation(): void
    {
        $ownerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $qaAnalyst = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $whManager = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'INV001 Buyer Org',
            'contact_email' => 'inv001@buyer.in',
            'contact_phone' => '9876543299',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $ownerAdmin);

        $warehouse = Warehouse::create([
            'code' => 'WH-INV001-'.rand(100, 999),
            'name' => 'INV001 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $storageA = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'S-A', 'name' => 'Storage A', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $storageB = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'S-B', 'name' => 'Storage B', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $quarantine = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-1', 'name' => 'Quarantine 1', 'type' => 'zone', 'is_quarantine_zone' => true]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $qaAnalyst->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whManager->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $ledger = app(InventoryLedgerService::class);

        // Seed 50 kg in quarantine via return intake
        $ledger->recordReturnIntake(
            quarantineCompartment: $quarantine,
            produceLotId: null,
            commodityName: 'Lokwan Wheat',
            assignedGrade: 'A',
            unit: 'kg',
            ownerType: 'user',
            ownerId: $ownerAdmin->id,
            quantity: 50,
            actor: $clerk,
            returnId: 901,
            idempotencyKey: 'inv001-seed-q',
            notes: 'Seed quarantine'
        );

        // 1. Direct transfer out of quarantine MUST be blocked
        try {
            $ledger->transferBetweenCompartments($quarantine, $storageA, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 20, $whManager, 'bypass', 'inv001-xfer-q-out');
            $this->fail('Expected ValidationException when transferring out of quarantine.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('from_compartment_id', $e->errors());
        }

        // 2. Direct transfer into quarantine MUST be blocked
        try {
            $ledger->transferBetweenCompartments($storageA, $quarantine, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 10, $whManager, 'bypass', 'inv001-xfer-q-in');
            $this->fail('Expected ValidationException when transferring into quarantine.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('to_compartment_id', $e->errors());
        }

        // 3. Same-actor QA self-approval MUST be blocked
        try {
            $ledger->releaseFromQuarantine($quarantine, $storageA, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 20, $qaAnalyst, 'inv001-self-rel', 'Self approve', $qaAnalyst);
            $this->fail('Expected ValidationException on self-approved quarantine release.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('qa_analyst_id', $e->errors());
        }

        // 4. Non-manager (receiving clerk) approving QA release MUST be blocked
        try {
            $ledger->releaseFromQuarantine($quarantine, $storageA, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 20, $clerk, 'inv001-clerk-rel', 'Clerk approve', $qaAnalyst);
            $this->fail('Expected ValidationException when non-manager approves quarantine release.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('approver_id', $e->errors());
        }

        // 5. Independent QA Analyst recommendation + Warehouse Manager approval SUCCEEDS
        $ledger->releaseFromQuarantine($quarantine, $storageA, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 30, $whManager, 'inv001-ok-rel', 'Approved release', $qaAnalyst);

        // 6. Normal storage-to-storage transfer SUCCEEDS
        $ledger->transferBetweenCompartments($storageA, $storageB, null, 'Lokwan Wheat', 'A', 'kg', 'user', $ownerAdmin->id, 10, $whManager, 'Normal transfer', 'inv001-ok-xfer');

        $this->assertDatabaseHas('inventory_lot_balances', [
            'compartment_id' => $storageB->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(10),
        ]);
    }

    public function test_db002_triggers_and_grn001_supersession_reverses_ledger_and_blocks_downstream_conflicts(): void
    {
        $crop = Crop::create(['en_name' => 'Soybean', 'hi_name' => 'सोयाबीन', 'gu_name' => 'સોયાબીન', 'slug' => 'soy-grn001', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '25-30°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $auth1 = User::factory()->create(['role' => 'admin', 'district' => 'Ahmedabad']);
        $auth2 = User::factory()->create(['role' => 'admin', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'GRN001 Buyer Org',
            'contact_email' => 'grn001@buyer.in',
            'contact_phone' => '9876543288',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-GRN001-'.rand(100, 999),
            'name' => 'GRN001 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $storage = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'STR-G1', 'name' => 'Storage G1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-GRN001-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'JS-335',
            'quantity' => 200,
            'unit' => 'kg',
            'quantity_in_kg' => 200,
            'confirmed_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 50,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'buyer_organization_id' => $buyerOrg->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [
            [
                'produce_lot_id' => $lot->id,
                'item_description' => 'JS-335 Soybean',
                'ordered_quantity' => 100,
                'unit' => 'kg',
                'unit_price' => 50,
            ],
        ]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-GRN001-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-AA-1111',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $grnOriginal = GoodsReceiptNote::create([
            'grn_number' => 'GRN-ORIG-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $clerk->id,
            'received_by' => $clerk->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);
        $origLine = GrnLineItem::create([
            'goods_receipt_note_id' => $grnOriginal->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'JS-335 Soybean',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
            'assigned_grade' => 'A',
        ]);
        $grnOriginal->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now()]);

        // DB-002: Direct UPDATE to status='superseded' without grn_supersessions row MUST be blocked by trigger
        try {
            DB::table('goods_receipt_notes')->where('id', $grnOriginal->id)->update(['status' => GoodsReceiptNote::STATUS_SUPERSEDED]);
            $this->fail('Expected QueryException when bypassing grn_supersessions.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Integrity Error', $e->getMessage());
        }

        // DB-002: Mutating assigned_grade on finalized GRN line item MUST be blocked by trigger
        try {
            DB::table('grn_line_items')->where('id', $origLine->id)->update(['assigned_grade' => 'B', 'posted_to_ledger' => 1]);
            $this->fail('Expected QueryException when mutating assigned_grade on finalized GRN line.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Integrity Error', $e->getMessage());
        }

        // Post original GRN (100 kg) to physical ledger
        $ledger = app(InventoryLedgerService::class);
        $ledger->postGrnStock($grnOriginal->fresh(), $storage, null, $clerk, 'grn001-post-orig');

        // Create finalized replacement GRN (90 kg)
        $grnReplacement = GoodsReceiptNote::create([
            'grn_number' => 'GRN-REPL-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'is_initial' => false,
            'created_by' => $clerk->id,
            'received_by' => $clerk->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);
        GrnLineItem::create([
            'goods_receipt_note_id' => $grnReplacement->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'JS-335 Soybean',
            'received_quantity' => 90,
            'accepted_quantity' => 90,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
            'assigned_grade' => 'A',
        ]);
        $grnReplacement->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now()]);
        $ledger->postGrnStock($grnReplacement->fresh(), $storage, null, $clerk, 'grn001-post-repl');

        // Balance before supersession = 100 + 90 = 190 kg
        $this->assertEquals(190.0, InventoryLotBalance::where('compartment_id', $storage->id)->firstOrFail()->balanceDecimal());

        // Supersede original GRN -> reverses 100 kg, leaving 90 kg from replacement GRN
        $grnService = app(GrnService::class);
        $supersession = $grnService->supersedeGrn($grnOriginal->fresh(), $grnReplacement->fresh(), $auth1, $auth2, 'Weight correction');

        $this->assertNotNull($supersession->id);
        $grnOriginal->refresh();
        $this->assertTrue($grnOriginal->isSuperseded());
        $this->assertFalse($grnOriginal->isFinalized());
        $this->assertEquals(90.0, InventoryLotBalance::where('compartment_id', $storage->id)->firstOrFail()->balanceDecimal());
        $this->assertDatabaseHas('inventory_ledger_entries', [
            'reference_type' => 'grn_supersession_reversal',
            'reference_id' => $grnOriginal->id,
        ]);
        $this->assertSame($grnReplacement->id, $grnService->resolveActiveGrnForShipment($shipment)?->id);

        // Downstream: Superseded GRN cannot be used for invoicing or returns
        try {
            app(FinancialReconciliationService::class)->generateInvoiceFromGrn($grnOriginal, $auth1);
            $this->fail('Expected ValidationException when invoicing superseded GRN.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('grn', $e->errors());
        }

        // Further supersession of a replacement GRN with an active invoice MUST be blocked
        GoodsReceiptNote::where('id', $grnReplacement->id)->update(['commercial_status' => GoodsReceiptNote::COMMERCIAL_ACCEPTED]);
        app(FinancialReconciliationService::class)->generateInvoiceFromGrn($grnReplacement->fresh(), $auth1);

        $grnThird = GoodsReceiptNote::create([
            'grn_number' => 'GRN-3RD-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'is_initial' => false,
            'created_by' => $clerk->id,
            'received_by' => $clerk->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
        ]);

        try {
            $grnService->supersedeGrn($grnReplacement->fresh(), $grnThird->fresh(), $auth1, $auth2, 'Blocked by invoice');
            $this->fail('Expected ValidationException when superseding invoiced GRN.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('supersession', $e->errors());
        }
    }

    public function test_inv001_carryover_platform_admin_override_requires_and_records_audit_reason(): void
    {
        $ownerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $platformAdmin = User::factory()->create(['role' => 'admin', 'district' => 'Gandhinagar']);
        $qaAnalyst = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Admin Override WH Org',
            'contact_email' => 'override@buyer.in',
            'contact_phone' => '9876543201',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $ownerAdmin);

        $warehouse = Warehouse::create([
            'code' => 'WH-OVR-'.rand(100, 999),
            'name' => 'Override Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $storage = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'S-1', 'name' => 'Storage 1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $quarantine = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-1', 'name' => 'Quarantine 1', 'type' => 'zone', 'is_quarantine_zone' => true]);

        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $qaAnalyst->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_QUALITY_ANALYST, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $ledger = app(InventoryLedgerService::class);
        $ledger->recordReturnIntake($quarantine, null, 'Cotton', 'A', 'kg', 'user', $ownerAdmin->id, 40, $clerk, 955, 'ovr-seed');

        // 1. Platform Admin without override reason MUST be blocked
        try {
            $ledger->releaseFromQuarantine($quarantine, $storage, null, 'Cotton', 'A', 'kg', 'user', $ownerAdmin->id, 20, $platformAdmin, 'ovr-no-reason', 'Release', $qaAnalyst);
            $this->fail('Expected ValidationException when Platform Admin omits admin_override_reason.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('admin_override_reason', $e->errors());
        }

        // 2. Platform Admin WITH recorded override reason succeeds and persists audit reason in ledger notes
        $ledger->releaseFromQuarantine($quarantine, $storage, null, 'Cotton', 'A', 'kg', 'user', $ownerAdmin->id, 20, $platformAdmin, 'ovr-with-reason', 'Emergency release', $qaAnalyst, 'Warehouse manager on medical leave; QA pass #QA-88');

        $entry = InventoryLedgerEntry::where('idempotency_key', 'ovr-with-reason:debit')->firstOrFail();
        $this->assertStringContainsString('ADMIN_OVERRIDE_REASON: Warehouse manager on medical leave; QA pass #QA-88', (string) $entry->notes);
    }

    public function test_inv002_carryover_quotation_accept_converts_quintal_to_canonical_kg(): void
    {
        $crop = Crop::create(['en_name' => 'Cumin', 'hi_name' => 'जीरा', 'gu_name' => 'જીરું', 'slug' => 'cumin-q-inv002', 'category' => 'Spices', 'season' => 'Rabi', 'optimal_temp' => '20-30°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Unjha']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-Q-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GC-4',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 250,
            'district' => 'Mehsana',
            'pincode' => '384170',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-INV002-'.rand(100, 999),
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'GC-4 Cumin',
            'crop_slug' => $crop->slug,
            'quantity' => 2.5,
            'unit' => 'quintal',
            'delivery_district' => 'Ahmedabad',
            'delivery_address' => 'Ahmedabad APMC',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'expires_at' => now()->addDays(5),
            'status' => Rfq::STATUS_OPEN,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QT-INV002-'.rand(100, 999),
            'rfq_id' => $rfq->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'produce_lot_id' => $lot->id,
            'quoted_quantity' => 2.5,
            'unit' => 'quintal',
            'unit_price' => 25000,
            'subtotal' => 62500,
            'total_amount' => 62500,
            'estimated_delivery_date' => now()->addDays(7)->toDateString(),
            'valid_until' => now()->addDays(5),
            'status' => Quotation::STATUS_PENDING,
        ]);

        $this->actingAs($buyer)
            ->post(route('quotations.accept', $quotation->id))
            ->assertRedirect();

        $lot->refresh();
        // 2.5 quintals = 250.0 kg
        $this->assertEquals(250.0, (float) $lot->available_quantity_kg);
        $this->assertEquals(250.0, (float) $lot->reserved_quantity_kg);
    }

    public function test_grn001_carryover_blocks_supersession_on_active_return_and_post_dispatch_shortage(): void
    {
        $crop = Crop::create(['en_name' => 'Castor', 'hi_name' => 'अरंडी', 'gu_name' => 'એરંડા', 'slug' => 'castor-grn001', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Patan']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $auth1 = User::factory()->create(['role' => 'admin', 'district' => 'Ahmedabad']);
        $auth2 = User::factory()->create(['role' => 'admin', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'GRN Carryover Org',
            'contact_email' => 'grncarry@buyer.in',
            'contact_phone' => '9876543277',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-GC-'.rand(100, 999),
            'name' => 'GC Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $storage = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'STR-GC', 'name' => 'Storage GC', 'type' => 'bin', 'is_quarantine_zone' => false]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-GC-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GCH-7',
            'quantity' => 200,
            'unit' => 'kg',
            'quantity_in_kg' => 200,
            'confirmed_quantity_kg' => 200,
            'available_quantity_kg' => 200,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 60,
            'district' => 'Patan',
            'pincode' => '384265',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'buyer_organization_id' => $buyerOrg->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'GCH-7 Castor',
            'ordered_quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 60,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-GC-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-GC-1111',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $makeFinalizedGrn = function (string $prefix, bool $isInitial = true) use ($po, $shipment, $warehouse, $clerk, $lot): GoodsReceiptNote {
            $grn = GoodsReceiptNote::create([
                'grn_number' => $prefix.'-'.rand(1000, 9999),
                'purchase_order_id' => $po->id,
                'shipment_id' => $shipment->id,
                'warehouse_id' => $warehouse->id,
                'is_initial' => $isInitial,
                'created_by' => $clerk->id,
                'received_by' => $clerk->id,
                'received_at' => now(),
                'status' => GoodsReceiptNote::STATUS_DRAFT,
            ]);
            GrnLineItem::create([
                'goods_receipt_note_id' => $grn->id,
                'produce_lot_id' => $lot->id,
                'item_description' => 'GCH-7 Castor',
                'received_quantity' => 100,
                'accepted_quantity' => 100,
                'rejected_quantity' => 0,
                'quarantined_quantity' => 0,
                'unit' => 'kg',
                'assigned_grade' => 'A',
            ]);
            $grn->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now()]);

            return $grn->fresh();
        };

        $grn1 = $makeFinalizedGrn('GRN-RETBLK', true);
        $grn2 = $makeFinalizedGrn('GRN-REPL', false);
        $ledger = app(InventoryLedgerService::class);
        $ledger->postGrnStock($grn1, $storage, null, $clerk, 'gc-post-1');

        // 1. Active return blocks supersession
        $ret = app(ReturnLifecycleService::class)->authorizeReturn($po, $grn1, $buyer, [
            'grn_line_item_id' => $grn1->lineItems()->firstOrFail()->id,
            'returned_quantity' => 10,
            'return_reason' => 'Damaged bags',
        ], 'gc-ret-1');

        $grnService = app(GrnService::class);
        try {
            $grnService->supersedeGrn($grn1->fresh(), $grn2, $auth1, $auth2, 'Should block on return');
            $this->fail('Expected ValidationException when active return exists.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('supersession', $e->errors());
        }

        // Cancel return, then dispatch 30 kg outbound -> balance shortage (70 < 100) MUST block supersession & roll back
        $ret->update(['status' => 'cancelled']);
        $ledger->dispatchOutbound($storage, $lot->id, 'GCH-7 Castor', 'A', 'kg', 'buyer_org', $buyerOrg->id, 30, $clerk, 'gc-disp-30');

        try {
            $grnService->supersedeGrn($grn1->fresh(), $grn2, $auth1, $auth2, 'Should block on post-dispatch shortage');
            $this->fail('Expected ValidationException when compartment balance is below GRN posting.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertTrue($grn1->fresh()->isFinalized());
        $this->assertDatabaseMissing('grn_supersessions', ['original_grn_id' => $grn1->id]);
    }
}

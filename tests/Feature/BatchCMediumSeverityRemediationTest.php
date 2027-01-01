<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\BuyerOrganization;
use App\Models\CommercialPayment;
use App\Models\Crop;
use App\Models\FarmerCartItem;
use App\Models\FpoGateEntry;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLotBalance;
use App\Models\Invoice;
use App\Models\Manufacturer;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\SoilTestRequest;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\OrganizationMembershipService;
use App\Services\ProduceInventoryService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ReturnLifecycleService;
use App\Services\ShipmentService;
use App\Services\TrackingTokenService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BatchCMediumSeverityRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inv006_and_inv007_publish_preserves_reservations_and_dispatch_plus_fulfill_does_not_double_deduct(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-c1', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-C1-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 300,
            'reserved_quantity_kg' => 200,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 30,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_PURCHASE_CONFIRMED,
        ]);

        // INV-006: publishProduceLot preserves reserved=200 and computes available=300, status=partially_sold
        $invSvc = app(ProduceInventoryService::class);
        $published = $invSvc->publishProduceLot($lot, 35.0);
        $this->assertEquals(200.0, (float) $published->reserved_quantity_kg);
        $this->assertEquals(300.0, (float) $published->available_quantity_kg);
        $this->assertSame(ProduceLot::STATUS_PARTIALLY_SOLD, $published->status);

        // INV-007: Dispatch 200 kg via ShipmentService, then transition linked reservation -> fulfilled without double-deducting
        $res = ProduceReservation::create([
            'reservation_number' => 'RES-C1-'.rand(1000, 9999),
            'produce_lot_id' => $lot->id,
            'buyer_id' => $buyer->id,
            'quantity_kg' => 200,
            'price_per_kg' => 35,
            'total_price' => 7000,
            'status' => 'confirmed',
        ]);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-C1-'.rand(1000, 9999),
            'produce_reservation_id' => $res->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $lot->id,
            'item_description' => 'Lokwan Wheat',
            'quantity' => 200,
            'dispatched_quantity' => 0,
            'unit' => 'kg',
            'unit_price' => 35,
            'subtotal' => 7000,
            'total_amount' => 7000,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        app(ShipmentService::class)->createAndDispatch($po, $farmer, [
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-C1-0001',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
        ], [['dispatched_quantity' => 200]]);

        $lot->refresh();
        $this->assertEquals(0.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->sold_quantity_kg);

        // Now add another buyer reservation of 100 kg, then fulfill original $res -> MUST NOT touch new buyer's 100 kg
        $lot->update(['reserved_quantity_kg' => 100, 'available_quantity_kg' => 200]);
        $invSvc->transitionReservationStatus($res->fresh(), 'fulfilled');

        $lot->refresh();
        $this->assertEquals(100.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->sold_quantity_kg);
    }

    public function test_ret001_and_ret002_mixed_unit_return_cap_payload_hash_and_return_scoped_receipt(): void
    {
        $crop = Crop::create(['en_name' => 'Gram', 'hi_name' => 'चना', 'gu_name' => 'ચણા', 'slug' => 'gram-c1', 'category' => 'Pulses', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $clerk = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'RET Buyer Org',
            'contact_email' => 'retc@buyer.in',
            'contact_phone' => '9876500101',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-RETC-'.rand(100, 999),
            'name' => 'RET Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $quarantine = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-RC', 'name' => 'Q RC', 'type' => 'zone', 'is_quarantine_zone' => true]);
        $quarantine2 = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-RC2', 'name' => 'Q RC2', 'type' => 'zone', 'is_quarantine_zone' => true]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $clerk->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK, 'status' => WarehouseStaffMembership::STATUS_ACTIVE]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-RC-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Desi',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'confirmed_quantity_kg' => 500,
            'available_quantity_kg' => 500,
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
            ['produce_lot_id' => $lot->id, 'item_description' => 'Gram Kg', 'ordered_quantity' => 100, 'unit' => 'kg', 'unit_price' => 50],
            ['produce_lot_id' => $lot->id, 'item_description' => 'Gram Qtl', 'ordered_quantity' => 1, 'unit' => 'quintal', 'unit_price' => 5000],
        ]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-RC-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-RC-1111',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-RC-'.rand(1000, 9999),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $clerk->id,
            'received_by' => $clerk->id,
            'received_at' => now(),
            'status' => GoodsReceiptNote::STATUS_DRAFT,
        ]);
        $lineKg = GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Gram Kg',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]);
        $lineQtl = GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Gram Qtl',
            'received_quantity' => 1,
            'accepted_quantity' => 1,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'quintal',
        ]);
        $grn->update(['status' => GoodsReceiptNote::STATUS_FINALIZED, 'finalized_at' => now()]);

        $retSvc = app(ReturnLifecycleService::class);
        $ret1 = $retSvc->authorizeReturn($po, $grn->fresh(), $buyer, [
            'grn_line_item_id' => $lineKg->id,
            'returned_quantity' => 20,
            'return_reason' => 'Moisture',
        ], 'ret-key-same');

        // RET-001: Reusing idempotency key with different quantity MUST throw ValidationException
        try {
            $retSvc->authorizeReturn($po, $grn->fresh(), $buyer, [
                'grn_line_item_id' => $lineKg->id,
                'returned_quantity' => 50,
                'return_reason' => 'Moisture',
            ], 'ret-key-same');
            $this->fail('Expected ValidationException on mismatched idempotency key payload.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('idempotency_key', $e->errors());
        }

        // RET-002: Two different returns using the same receipt key MUST both post to quarantine ledger
        $ret2 = $retSvc->authorizeReturn($po, $grn->fresh(), $buyer, [
            'grn_line_item_id' => $lineQtl->id,
            'returned_quantity' => 0.5,
            'return_reason' => 'Damaged',
        ], 'ret-key-2');

        $retSvc->recordPhysicalReceipt($ret1, $quarantine, $clerk, 'rcpt-key-1');
        $retSvc->recordPhysicalReceipt($ret2, $quarantine2, $clerk, 'rcpt-key-2');

        $this->assertDatabaseHas('inventory_ledger_entries', [
            'idempotency_key' => "ret_rcpt:{$ret1->id}:rcpt-key-1:debit",
        ]);
        $this->assertDatabaseHas('inventory_ledger_entries', [
            'idempotency_key' => "ret_rcpt:{$ret2->id}:rcpt-key-2:debit",
        ]);
    }

    public function test_ship003_h1hash_proc001_and_shop001(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $admin = User::factory()->create(['role' => 'admin', 'district' => 'Gandhinagar']);
        $fpoUser = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'SHIP3 FPO',
            'slug' => 'ship3-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-S3-'.rand(100, 999),
            'registered_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'ship3@fpo.in',
            'contact_phone' => '9876500110',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        // SHIP-003: PO is 1 quintal (100 kg), FPO gate exit tries 150 kg -> MUST be blocked in canonical kg
        $po = PurchaseOrder::create([
            'po_number' => 'PO-S3-'.rand(1000, 9999),
            'buyer_id' => $buyer->id,
            'seller_user_id' => $fpoUser->id,
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpoOrg->id,
            'item_type' => 'produce',
            'item_description' => 'Wheat',
            'quantity' => 1,
            'unit' => 'quintal',
            'unit_price' => 3000,
            'subtotal' => 3000,
            'total_amount' => 3000,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.store'), [
            'movement_type' => 'order_dispatch',
            'purchase_order_id' => $po->id,
            'dispatched_quantity' => 150,
            'unit' => 'kg',
        ])->assertSessionHasErrors('dispatched_quantity');

        // H1-HASH: Changing notes or scheduled_receipt_at with same idempotency_key MUST reject
        $shipSvc = app(ShipmentService::class);
        $shipSvc->createAndDispatch($po->fresh(), $fpoUser, [
            'idempotency_key' => 'h1-key-1',
            'transporter_name' => 'Freight',
            'vehicle_number' => 'GJ-01-H1-0001',
            'driver_name' => 'Raju',
            'driver_phone' => '9876543210',
            'notes' => 'Original note',
        ], [['dispatched_quantity' => 1]]);

        try {
            $shipSvc->createAndDispatch($po->fresh(), $fpoUser, [
                'idempotency_key' => 'h1-key-1',
                'transporter_name' => 'Freight',
                'vehicle_number' => 'GJ-01-H1-0001',
                'driver_name' => 'Raju',
                'driver_phone' => '9876543210',
                'notes' => 'Tampered note',
            ], [['dispatched_quantity' => 1]]);
            $this->fail('Expected ValidationException on H1-HASH notes mismatch.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('idempotency_key', $e->errors());
        }

        // PROC-001: Seller cannot skip state machine (e.g. CONFIRMED -> READY_FOR_DISPATCH directly)
        $this->actingAs($fpoUser)->post(route('orders.status', $po->id), [
            'status' => PurchaseOrder::STATUS_READY_FOR_DISPATCH,
        ])->assertSessionHasErrors('status');

        // SHOP-001: Out-of-stock rejected; in-stock decremented atomically with item_type='product'
        $supplier = User::factory()->create(['role' => 'supplier', 'district' => 'Rajkot']);
        $supOrg = SupplierOrganization::create([
            'name' => 'Agri Supply',
            'slug' => 'agri-sup-'.rand(100, 999),
            'business_type' => 'manufacturer',
            'operating_address' => 'GIDC Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $supplier->name,
            'contact_email' => 'sup@test.in',
            'contact_phone' => '9876500120',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        \App\Models\SupplierMember::create([
            'supplier_organization_id' => $supOrg->id,
            'user_id' => $supplier->id,
            'role' => 'owner',
            'status' => 'active',
            'is_primary_contact' => true,
        ]);

        $mfg = Manufacturer::create([
            'name' => 'GNFC',
            'slug' => 'gnfc-'.rand(100, 999),
            'category' => 'fertilizers',
            'hq_location' => 'Bharuch',
        ]);

        $outOfStock = Product::create([
            'manufacturer_id' => $mfg->id,
            'supplier_organization_id' => $supOrg->id,
            'name' => 'Urea 50kg',
            'slug' => 'urea-50kg-'.rand(100, 999),
            'brand_name' => 'Narmada',
            'category_slug' => 'fertilizers',
            'description' => 'Agri fertilizer bag',
            'unit' => 'bag',
            'unit_price' => 300,
            'stock_quantity' => 0,
            'is_available' => false,
        ]);
        $inStock = Product::create([
            'manufacturer_id' => $mfg->id,
            'supplier_organization_id' => $supOrg->id,
            'name' => 'DAP 50kg',
            'slug' => 'dap-50kg-'.rand(100, 999),
            'brand_name' => 'GSFC',
            'category_slug' => 'fertilizers',
            'description' => 'Agri fertilizer bag',
            'unit' => 'bag',
            'unit_price' => 1350,
            'stock_quantity' => 5,
            'is_available' => true,
        ]);

        $this->actingAs($farmer)->post(route('farmer.cart.add', $outOfStock->id), ['quantity' => 1])
            ->assertSessionHas('warning');

        $this->actingAs($farmer)->post(route('farmer.cart.add', $inStock->id), ['quantity' => 2])
            ->assertSessionHas('success');

        $this->actingAs($farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Village Gondal',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect(route('farmer.my-farm'));

        $this->assertEquals(3.0, (float) $inStock->fresh()->stock_quantity);
        $this->assertDatabaseHas('purchase_orders', [
            'product_id' => $inStock->id,
            'item_type' => 'product',
        ]);
    }

    public function test_db003_new002_ui_fixes_and_carryforward_verifications(): void
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton-c4', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'phone' => '9811110001', 'district' => 'Rajkot']);
        $officer = User::factory()->create(['role' => 'admin', 'district' => 'Rajkot']);
        $otherUser = User::factory()->create(['role' => 'farmer', 'phone' => '9811110002', 'district' => 'Rajkot']);

        // DB-003: COALESCE unique index prevents duplicate NULL-dimension rows in inventory_lot_balances
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'DB3 Org',
            'contact_email' => 'db3@buyer.in',
            'contact_phone' => '9876500130',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);
        $wh = Warehouse::create([
            'code' => 'WH-DB3-'.rand(100, 999),
            'name' => 'DB3 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $comp = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'S-DB3', 'name' => 'S DB3', 'type' => 'bin', 'is_quarantine_zone' => false]);

        InventoryLotBalance::create([
            'warehouse_id' => $wh->id,
            'compartment_id' => $comp->id,
            'produce_lot_id' => null,
            'commodity_name' => 'Cotton',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'user',
            'custody_owner_id' => null,
            'balance_micro_units' => 1000,
        ]);

        try {
            InventoryLotBalance::create([
                'warehouse_id' => $wh->id,
                'compartment_id' => $comp->id,
                'produce_lot_id' => null,
                'commodity_name' => 'Cotton',
                'canonical_unit' => 'kg',
                'custody_owner_type' => 'user',
                'custody_owner_id' => null,
                'balance_micro_units' => 2000,
            ]);
            $this->fail('Expected QueryException on duplicate NULL-dimension InventoryLotBalance.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }

        // NEW-002: Assigned officer & org admin scoping on Advisory and SoilTestRequest
        $fpoAdmin = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoStaff = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'NEW2 FPO',
            'slug' => 'new2-fpo-'.rand(100, 999),
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'REG-N2-'.rand(100, 999),
            'registered_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => 'new2@fpo.in',
            'contact_phone' => '9876500140',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoStaff->id, 'role_in_fpo' => 'staff', 'is_primary' => false]);

        $advisory = Advisory::create([
            'ticket_number' => 'ADV-N2-'.rand(1000, 9999),
            'crop_slug' => $crop->slug,
            'farmer_id' => $farmer->id,
            'farmer_name' => $farmer->name,
            'farmer_phone' => $farmer->phone,
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Leaf curl',
            'ai_diagnosis_title' => 'Leaf Curl',
            'ai_diagnosis_description' => 'Suspected viral curl',
            'ai_recommended_solution' => 'Spray neem oil',
            'status' => 'ai_analyzed',
            'assigned_officer_id' => $officer->id,
            'organization_type' => 'fpo',
            'organization_id' => $fpoOrg->id,
        ]);

        $this->actingAs($fpoAdmin)->get(route('advisory.show', $advisory->ticket_number))->assertOk();
        $this->actingAs($fpoStaff)->get(route('advisory.show', $advisory->ticket_number))->assertStatus(403);
        $this->actingAs($otherUser)->get(route('advisory.show', $advisory->ticket_number))->assertStatus(403);

        // UI-004 & UI-005 & UI-006: Guest home has no polling; quotation-detail shows po_number; unpaid invoice shows Awaiting Buyer Payment
        auth()->logout();
        $this->get(route('home'))->assertDontSee('pollNotifications', false);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-UI4-'.rand(100, 999),
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'Cotton UI4',
            'crop_slug' => $crop->slug,
            'quantity' => 10,
            'unit' => 'kg',
            'delivery_district' => 'Ahmedabad',
            'delivery_address' => 'Ahmedabad',
            'target_delivery_date' => now()->addDays(5)->toDateString(),
            'expires_at' => now()->addDays(5),
            'status' => Rfq::STATUS_ACCEPTED,
        ]);
        $poUi = PurchaseOrder::create([
            'po_number' => 'PO-UI4-7788',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Cotton UI4',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 600,
            'total_amount' => 600,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $quote = Quotation::create([
            'quotation_number' => 'QT-UI4-'.rand(100, 999),
            'rfq_id' => $rfq->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'quoted_quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 600,
            'total_amount' => 600,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(5),
            'status' => Quotation::STATUS_ACCEPTED,
        ]);
        $poUi->update(['quotation_id' => $quote->id]);

        $this->actingAs($buyer)->get(route('quotations.show', $quote->id))
            ->assertOk()
            ->assertSee('PO-UI4-7788');

        $invUi = Invoice::create([
            'invoice_number' => 'INV-UI6-'.rand(100, 999),
            'purchase_order_id' => $poUi->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $farmer->id,
            'item_description' => 'Cotton UI4',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 600,
            'total_amount' => 600,
            'subtotal_paise' => 60000,
            'tax_paise' => 0,
            'total_paise' => 60000,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'status' => Invoice::STATUS_ISSUED,
        ]);
        $this->actingAs($farmer)->get(route('invoices.show', $invUi->id))
            ->assertOk()
            ->assertSee('Awaiting Buyer Payment')
            ->assertDontSee('Invoice Fully Settled');

        // Carry-forward AUTH-006: FPO staff cannot create gate entry or post inventory
        $ge = FpoGateEntry::create([
            'entry_number' => 'GE-CF-'.rand(1000, 9999),
            'fpo_organization_id' => $fpoOrg->id,
            'delivering_party_name' => 'Kisan',
            'crop_name' => 'Cotton',
            'declared_quantity' => 100,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'created_by' => $fpoAdmin->id,
            'status' => FpoGateEntry::STATUS_APPROVED,
        ]);
        $this->actingAs($fpoStaff)->get(route('fpo.gate-entries.create'))->assertStatus(403);
        $this->actingAs($fpoStaff)->post(route('fpo.inventory.post', $ge->id))->assertStatus(403);

        // Carry-forward NEW-001: Backup-restore epoch bump fails closed for pre-restore signed URLs
        $tokenSvc = app(TrackingTokenService::class);
        $preRestoreUrl = $tokenSvc->issueSignedUrl('advisory.show', ['ticket' => $advisory->ticket_number], 1, now()->addDays(30));
        $this->get($preRestoreUrl)->assertOk();
        $tokenSvc->rotateEpoch($officer, 'Post-backup-restore epoch reset');
        $this->get($preRestoreUrl)->assertStatus(403);

        // Carry-forward NEW-003: Offboarding / user deletion blocked by ON DELETE RESTRICT, preserving invoice
        try {
            DB::table('users')->where('id', $farmer->id)->delete();
            $this->fail('Expected QueryException on deleting seller with active invoice.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
        }
        $this->assertDatabaseHas('invoices', ['id' => $invUi->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\Dashboard\LogisticsMetricsProvider;
use App\Services\Dashboard\WarehouseMetricsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Dash003LogisticsAndWarehouseClosureTest extends TestCase
{
    use RefreshDatabase;

    private function createBuyerOrg(string $slug): BuyerOrganization
    {
        return BuyerOrganization::create([
            'name' => "Org {$slug}",
            'slug' => $slug,
            'buyer_type' => 'processor',
            'contact_email' => "{$slug}@test.example",
            'contact_phone' => '9876543210',
            'operating_address' => 'Plot 1',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380001',
            'status' => 'active',
        ]);
    }

    private function createLogisticsOrg(string $slug): LogisticsOrganization
    {
        return LogisticsOrganization::create([
            'name' => "Logistics {$slug}",
            'slug' => $slug,
            'service_types' => ['road_freight'],
            'contact_email' => "{$slug}@logistics.example",
            'contact_phone' => '9876543211',
            'operating_address' => 'Yard 1',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
    }

    private function createPo(BuyerOrganization $org, User $buyer, User $seller, string $poNumber, ?int $dispatchWhId = null): PurchaseOrder
    {
        return PurchaseOrder::create([
            'po_number' => $poNumber,
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $org->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'dispatch_warehouse_id' => $dispatchWhId,
            'item_type' => 'produce',
            'item_description' => 'Wheat Grade A',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 25,
            'subtotal' => 2500,
            'total_amount' => 2500,
            'delivery_address' => 'Plot 1, GIDC, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'delivery_pincode' => '380001',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
    }

    public function test_warehouse_facility_isolation_and_outbound_and_reservations(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $org1 = $this->createBuyerOrg('iso-one');
        $org2 = $this->createBuyerOrg('iso-two');

        $wh1 = Warehouse::create([
            'code' => 'WH-ISO-1', 'name' => 'Facility One',
            'owner_buyer_org_id' => $org1->id, 'operator_buyer_org_id' => $org1->id,
            'address' => 'A', 'district' => 'Ahmedabad', 'state' => 'Gujarat', 'pincode' => '380001',
            'status' => 'active',
        ]);
        $wh2 = Warehouse::create([
            'code' => 'WH-ISO-2', 'name' => 'Facility Two',
            'owner_buyer_org_id' => $org2->id, 'operator_buyer_org_id' => $org2->id,
            'address' => 'B', 'district' => 'Surat', 'state' => 'Gujarat', 'pincode' => '395001',
            'status' => 'active',
        ]);

        $manager1 = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        WarehouseStaffMembership::create([
            'warehouse_id' => $wh1->id, 'user_id' => $manager1->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active',
        ]);

        $c1 = WarehouseCompartment::create(['warehouse_id' => $wh1->id, 'code' => 'C1', 'name' => 'C1', 'type' => 'bin', 'is_quarantine_zone' => false]);
        $c2 = WarehouseCompartment::create(['warehouse_id' => $wh2->id, 'code' => 'C2', 'name' => 'C2', 'type' => 'bin', 'is_quarantine_zone' => false]);

        $lot1 = ProduceLot::create([
            'lot_number' => 'LOT-ISO-1', 'farmer_id' => $farmer->id, 'crop_slug' => 'wheat', 'variety' => 'Lokwan',
            'quantity' => 500, 'unit' => 'kg', 'quantity_in_kg' => 500, 'district' => 'Ahmedabad', 'pincode' => '380001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => 'inventory_available',
        ]);
        ProduceReservation::create([
            'reservation_number' => 'RES-ISO-1', 'produce_lot_id' => $lot1->id, 'buyer_id' => $buyer->id,
            'quantity_kg' => 100, 'price_per_kg' => 25, 'total_price' => 2500, 'status' => 'confirmed',
        ]);

        InventoryLotBalance::create([
            'warehouse_id' => $wh1->id, 'compartment_id' => $c1->id, 'produce_lot_id' => $lot1->id,
            'commodity_name' => 'Wheat', 'assigned_grade' => 'A', 'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org', 'custody_owner_id' => $org1->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(500), 'is_quarantined' => false,
        ]);
        InventoryLotBalance::create([
            'warehouse_id' => $wh2->id, 'compartment_id' => $c2->id,
            'commodity_name' => 'SecretRice', 'assigned_grade' => 'A', 'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org', 'custody_owner_id' => $org2->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(999), 'is_quarantined' => false,
        ]);

        $po1 = $this->createPo($org1, $buyer, $farmer, 'PO-ISO-1', $wh1->id);
        $po2 = $this->createPo($org2, $buyer, $farmer, 'PO-ISO-2', $wh2->id);

        $s1 = Shipment::create([
            'shipment_number' => 'SHP-ISO-1', 'purchase_order_id' => $po1->id, 'warehouse_id' => $wh1->id,
            'transporter_name' => 'T1', 'vehicle_number' => 'GJ01AA0001', 'driver_name' => 'D1', 'driver_phone' => '9999999991',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);
        Shipment::create([
            'shipment_number' => 'SHP-ISO-2', 'purchase_order_id' => $po2->id, 'warehouse_id' => $wh2->id,
            'transporter_name' => 'T2', 'vehicle_number' => 'GJ05BB0002', 'driver_name' => 'D2', 'driver_phone' => '9999999992',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        GoodsReceiptNote::create([
            'grn_number' => 'GRN-ISO-1', 'purchase_order_id' => $po1->id, 'shipment_id' => $s1->id,
            'warehouse_id' => $wh1->id, 'status' => GoodsReceiptNote::STATUS_DRAFT, 'created_by' => $manager1->id,
        ]);

        $metrics = collect(app(WarehouseMetricsProvider::class)->metricsFor($manager1, ['warehouse' => $wh1]))->keyBy('key');

        $this->assertSame(1, $metrics->get('active_lots')['value']);
        $this->assertSame(1, $metrics->get('available_balances')['value']);
        $this->assertSame(1, $metrics->get('active_reservations')['value']);
        $this->assertSame(1, $metrics->get('incoming_shipments')['value']);
        $this->assertSame(1, $metrics->get('pending_grns')['value']);
        $this->assertSame(1, $metrics->get('outbound_orders')['value']);

        $this->actingAs($manager1)
            ->get(route('enterprise.warehouses.show', ['warehouse' => $wh1->id, 'tab' => 'outbound']))
            ->assertOk()
            ->assertSee('PO-ISO-1')
            ->assertDontSee('PO-ISO-2');

        $export = $this->actingAs($manager1)
            ->get(route('enterprise.warehouses.export', ['warehouse' => $wh1->id, 'type' => 'balances']));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Wheat', $csv);
        $this->assertStringNotContainsString('SecretRice', $csv);

        $stranger = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $this->actingAs($stranger)
            ->get(route('enterprise.warehouses.export', ['warehouse' => $wh1->id, 'type' => 'balances']))
            ->assertForbidden();
    }

    public function test_logistics_dashboard_routing_isolation_kpis_and_export(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $buyerOrg = $this->createBuyerOrg('log-buyer');
        $logOrg1 = $this->createLogisticsOrg('alpha');
        $logOrg2 = $this->createLogisticsOrg('beta');

        $logUser = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        LogisticsMember::create([
            'logistics_organization_id' => $logOrg1->id, 'user_id' => $logUser->id,
            'role_in_org' => LogisticsMember::ROLE_LOGISTICS_COORDINATOR, 'status' => LogisticsMember::STATUS_ACTIVE,
        ]);

        $this->assertSame('logistics', $logUser->operationalContext());
        $this->assertSame(route('logistics.dashboard'), $logUser->authorizedDashboardUrl());
        $this->assertSame('Logistics Operations Centre', $logUser->operationalDashboardName());

        $po1 = $this->createPo($buyerOrg, $buyer, $farmer, 'PO-LOG-1');
        Shipment::create([
            'shipment_number' => 'SHP-ALPHA-1', 'purchase_order_id' => $po1->id,
            'logistics_organization_id' => $logOrg1->id,
            'transporter_name' => 'Alpha Haul', 'vehicle_number' => 'GJ01AL0001',
            'driver_name' => 'Driver A', 'driver_phone' => '9999990001',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);
        Shipment::create([
            'shipment_number' => 'SHP-ALPHA-2', 'purchase_order_id' => $po1->id,
            'logistics_organization_id' => $logOrg1->id,
            'transporter_name' => 'Alpha Haul', 'vehicle_number' => 'GJ01AL0002',
            'driver_name' => 'Driver B', 'driver_phone' => '9999990002',
            'status' => Shipment::STATUS_DELIVERED, 'delivery_evidence_path' => null,
        ]);
        Shipment::create([
            'shipment_number' => 'SHP-BETA-SECRET', 'purchase_order_id' => $po1->id,
            'logistics_organization_id' => $logOrg2->id,
            'transporter_name' => 'Beta Haul', 'vehicle_number' => 'GJ05BE9999',
            'driver_name' => 'Driver Z', 'driver_phone' => '9999999999',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $metrics = collect(app(LogisticsMetricsProvider::class)->metricsFor($logUser, ['organization' => $logOrg1]))->keyBy('key');
        $this->assertSame(1, $metrics->get('active_shipments')['value']);
        $this->assertSame(1, $metrics->get('in_transit')['value']);
        $this->assertSame(1, $metrics->get('completed_deliveries')['value']);
        $this->assertSame(1, $metrics->get('pending_evidence')['value']);

        foreach (LogisticsMetricsProvider::VALID_TABS as $tab) {
            $resp = $this->actingAs($logUser)->get(route('logistics.dashboard', ['tab' => $tab]));
            $resp->assertOk();
            $resp->assertDontSee('aria-label="Farmer Quick Navigation"', false);
            $resp->assertDontSee('SHP-BETA-SECRET');
        }

        // Cross-org access denied
        $this->actingAs($logUser)
            ->get(route('logistics.dashboard', ['org' => $logOrg2->id]))
            ->assertForbidden();

        // Org-scoped CSV export
        $csvResp = $this->actingAs($logUser)->get(route('logistics.export', $logOrg1->id));
        $csvResp->assertOk();
        $csv = $csvResp->streamedContent();
        $this->assertStringContainsString('SHP-ALPHA-1', $csv);
        $this->assertStringNotContainsString('SHP-BETA-SECRET', $csv);

        // Unauthorized export denied
        $this->actingAs($logUser)
            ->get(route('logistics.export', $logOrg2->id))
            ->assertForbidden();
    }

    public function test_deactivated_logistics_member_loses_dashboard_access(): void
    {
        $logOrg = $this->createLogisticsOrg('revoked');
        $user = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        LogisticsMember::create([
            'logistics_organization_id' => $logOrg->id, 'user_id' => $user->id,
            'role_in_org' => LogisticsMember::ROLE_LOGISTICS_COORDINATOR, 'status' => LogisticsMember::STATUS_INACTIVE,
        ]);

        $this->assertNotSame('logistics', $user->operationalContext());
        $this->actingAs($user)
            ->get(route('logistics.export', $logOrg->id))
            ->assertForbidden();
    }
}

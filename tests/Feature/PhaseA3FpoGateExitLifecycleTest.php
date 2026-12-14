<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\FpoGateExit;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseA3FpoGateExitLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_fpo_gate_exit_and_handover_cannot_bypass_shipment_ledger_or_grn_on_structured_po(): void
    {
        $crop = Crop::create(['en_name' => 'Groundnut', 'hi_name' => 'मूंगफली', 'gu_name' => 'મગફળી', 'slug' => 'groundnut-a3', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '25-32°C']);
        $fpoUser = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'A3 Producer Co.',
            'slug' => 'a3-producer-co',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-A3-01',
            'incorporation_year' => 2022,
            'registered_address' => 'Gondal Road, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'fpo@a3.in',
            'contact_phone' => '9876543210',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'A3 Buyer Hub',
            'contact_email' => 'buyer@a3.in',
            'contact_phone' => '9876543211',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $wh = Warehouse::create([
            'code' => 'WH-A3',
            'name' => 'A3 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $comp = WarehouseCompartment::create(['warehouse_id' => $wh->id, 'code' => 'BIN-A3', 'name' => 'Bin A3', 'type' => 'bin', 'is_quarantine_zone' => false]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-A3-01',
            'farmer_id' => $fpoUser->id,
            'crop_slug' => $crop->slug,
            'variety' => 'G-20',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $poSvc = app(PurchaseOrderLifecycleService::class);
        $po = $poSvc->createDirectOrder($buyer, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $fpoUser->id,
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpoOrg->id,
            'warehouse_id' => $wh->id,
            'delivery_address' => 'Sanand Hub',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'G-20 Groundnut',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 55,
        ]]);

        // Pending confirmation PO cannot even authorize gate exit
        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.store'), [
            'movement_type' => FpoGateExit::MOVEMENT_ORDER_DISPATCH,
            'purchase_order_id' => $po->id,
            'dispatched_quantity' => 200,
            'unit' => 'kg',
        ])->assertSessionHasErrors(['purchase_order_id']);

        $poSvc->acceptOrder($po, $fpoUser);
        $po->update(['status' => PurchaseOrder::STATUS_PROCESSING]);

        // Authorize gate exit for confirmed structured PO
        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.store'), [
            'movement_type' => FpoGateExit::MOVEMENT_ORDER_DISPATCH,
            'purchase_order_id' => $po->id,
            'vehicle_number' => 'GJ-03-FPO-11',
            'dispatched_quantity' => 200,
            'unit' => 'kg',
        ])->assertSessionHasNoErrors();

        $exit = FpoGateExit::where('purchase_order_id', $po->id)->firstOrFail();

        // Confirming physical gate exit CANNOT advance structured PO to DISPATCHED without a Shipment
        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-exit', $exit->id))
            ->assertSessionHasErrors(['purchase_order_id']);
        $this->assertSame(PurchaseOrder::STATUS_READY_FOR_DISPATCH, $po->fresh()->status);
        $this->assertSame(FpoGateExit::STATUS_AUTHORIZED, $exit->fresh()->status);

        // Now create authoritative Shipment + physical outbound ledger movement
        InventoryLotBalance::create([
            'warehouse_id' => $wh->id,
            'compartment_id' => $comp->id,
            'produce_lot_id' => $lot->id,
            'commodity_name' => 'G-20 Groundnut',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $buyerOrg->id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(200),
            'is_quarantined' => false,
        ]);

        $poItem = $po->items()->firstOrFail();
        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $fpoUser, [
            'source_compartment_id' => $comp->id,
            'transporter_name' => 'FPO Fleet',
            'vehicle_number' => 'GJ-03-FPO-11',
            'driver_name' => 'Harish',
            'driver_phone' => '9876543210',
        ], [[
            'purchase_order_item_id' => $poItem->id,
            'assigned_grade' => 'A',
            'dispatched_quantity' => 200,
        ]]);

        // Gate exit succeeds once authoritative Shipment exists
        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-exit', $exit->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(FpoGateExit::STATUS_EXITED, $exit->fresh()->status);

        // Handover CANNOT advance structured PO to DELIVERED without arrived Shipment + finalized GRN
        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-handover', $exit->id))
            ->assertSessionHasErrors(['purchase_order_id']);
        $this->assertSame(PurchaseOrder::STATUS_DISPATCHED, $po->fresh()->status);

        // Mark Shipment arrived & finalize GRN -> handover succeeds cleanly
        app(ShipmentService::class)->markArrivedAtGate($shipment, $buyer);
        $grnSvc = app(GrnService::class);
        $grn = $grnSvc->createDraftForShipment($shipment->fresh(), $buyer, [[
            'shipment_item_id' => $shipment->items->first()->id,
            'purchase_order_item_id' => $poItem->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'G-20 Groundnut',
            'received_quantity' => 200,
            'accepted_quantity' => 200,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnSvc->recordWeightment($grn, $buyer, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 210, 'tare_weight_kg' => 10]);
        $grnSvc->recordSampleAndQualityTest($grn, $buyer, ['moisture_percent' => 8.0, 'assigned_grade' => 'A', 'outcome' => 'passed']);
        $grnSvc->finalizePhysicalGrn($grn, $buyer);

        $this->actingAs($fpoUser)
            ->post(route('fpo.gate-exits.confirm-handover', $exit->id), ['handover_notes' => 'Delivered cleanly'])
            ->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrder::STATUS_DELIVERED, $po->fresh()->status);
    }

    public function test_historical_bilateral_fpo_gate_exit_workflow_remains_compatible(): void
    {
        $fpoUser = User::factory()->create(['role' => 'fpo', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'Legacy FPO',
            'slug' => 'legacy-fpo-a3',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-A3-LEG',
            'incorporation_year' => 2021,
            'registered_address' => 'Gondal Road, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'leg@a3.in',
            'contact_phone' => '9876543219',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-FPO-LEG-A3',
            'fpo_organization_id' => $fpoOrg->id,
            'seller_user_id' => $fpoUser->id,
            'seller_type' => 'fpo',
            'buyer_id' => $buyer->id,
            'delivery_address' => 'Gondal Yard',
            'delivery_district' => 'Rajkot',
            'item_description' => 'Cotton',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 30000,
            'total_amount' => 30000,
            'status' => PurchaseOrder::STATUS_PROCESSING,
        ]);

        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.store'), [
            'movement_type' => FpoGateExit::MOVEMENT_ORDER_DISPATCH,
            'purchase_order_id' => $po->id,
            'vehicle_number' => 'GJ-03-LEG-1',
            'dispatched_quantity' => 500,
            'unit' => 'kg',
        ])->assertSessionHasNoErrors();

        $exit = FpoGateExit::where('purchase_order_id', $po->id)->firstOrFail();

        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.confirm-exit', $exit->id))->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrder::STATUS_DISPATCHED, $po->fresh()->status);

        $this->actingAs($fpoUser)->post(route('fpo.gate-exits.confirm-handover', $exit->id))->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrder::STATUS_DELIVERED, $po->fresh()->status);
    }
}

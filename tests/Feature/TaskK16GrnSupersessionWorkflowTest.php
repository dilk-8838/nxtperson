<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\GoodsReceiptNote;
use App\Models\GrnSupersessionRequest;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK16GrnSupersessionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoFinalizedGrns(): array
    {
        $org = BuyerOrganization::create([
            'name' => 'K16 GRN Org',
            'slug' => 'k16-grn-'.Str::lower(Str::random(6)),
            'registration_number' => 'REG-G-'.Str::upper(Str::random(6)),
            'gst_number' => '24GRN'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'grn@example.test',
            'contact_phone' => '9876500022',
            'operating_address' => 'Anand GRN Rd',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $mgrA = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $mgrB = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $wh = Warehouse::create([
            'code' => 'WH-K16-'.Str::upper(Str::random(4)),
            'name' => 'K16 WH',
            'address' => 'Anand WH Rd',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'status' => 'active',
            'owner_buyer_org_id' => $org->id,
            'operator_buyer_org_id' => $org->id,
        ]);

        foreach ([$mgrA, $mgrB] as $m) {
            WarehouseStaffMembership::create([
                'warehouse_id' => $wh->id,
                'user_id' => $m->id,
                'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
                'status' => WarehouseStaffMembership::STATUS_ACTIVE,
            ]);
        }

        $po = PurchaseOrder::create([
            'po_number' => 'PO-G-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'buyer_organization_id' => $org->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Anand',
            'delivery_district' => 'Anand',
            'status' => 'confirmed',
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-G-'.Str::upper(Str::random(6)),
            'purchase_order_id' => $po->id,
            'warehouse_id' => $wh->id,
            'transporter_name' => 'Test Transport',
            'vehicle_number' => 'GJ-23-ZZ-1111',
            'driver_name' => 'Driver',
            'driver_phone' => '9876500033',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $orig = GoodsReceiptNote::create([
            'grn_number' => 'GRN-O-'.Str::upper(Str::random(5)),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $wh->id,
            'created_by' => $seller->id,
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_by' => $mgrA->id,
            'finalized_at' => now(),
        ]);
        $repl = GoodsReceiptNote::create([
            'grn_number' => 'GRN-R-'.Str::upper(Str::random(5)),
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $wh->id,
            'created_by' => $seller->id,
            'is_initial' => false,
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_by' => $mgrB->id,
            'finalized_at' => now(),
        ]);

        return [$mgrA, $mgrB, $orig, $repl];
    }

    public function test_retired_single_step_supersede_route_is_blocked(): void
    {
        [$mgrA, $mgrB, $orig, $repl] = $this->seedTwoFinalizedGrns();

        $this->actingAs($mgrA)->post(route('grns.supersede', $orig), [
            'replacement_grn_id' => $repl->id,
            'secondary_authorizer_email' => $mgrB->email,
            'reason' => 'Bypass attempt',
        ])->assertSessionHasErrors('supersession');

        $this->assertSame(GoodsReceiptNote::STATUS_FINALIZED, $orig->fresh()->status);
    }

    public function test_two_step_grn_supersession_blocks_self_approval_and_executes_on_independent_approval(): void
    {
        [$mgrA, $mgrB, $orig, $repl] = $this->seedTwoFinalizedGrns();

        // Step 1: mgrA requests supersession (no status change yet)
        $this->actingAs($mgrA)->post(route('grns.supersession-requests.store', $orig), [
            'replacement_grn_id' => $repl->id,
            'reason' => 'Corrected weighbridge entry',
        ])->assertSessionHasNoErrors();

        $req = GrnSupersessionRequest::firstOrFail();
        $this->assertSame(GrnSupersessionRequest::STATUS_PENDING, $req->status);
        $this->assertSame(GoodsReceiptNote::STATUS_FINALIZED, $orig->fresh()->status);

        // Self-approval blocked
        $this->actingAs($mgrA)
            ->post(route('grn-supersession-requests.approve', $req))
            ->assertSessionHasErrors('supersession');
        $this->assertSame(GrnSupersessionRequest::STATUS_PENDING, $req->fresh()->status);

        // Step 2 & 3: Independent mgrB approves -> atomic execution
        $this->actingAs($mgrB)
            ->post(route('grn-supersession-requests.approve', $req), ['decision_notes' => 'Verified replacement'])
            ->assertSessionHasNoErrors();

        $freshReq = $req->fresh();
        $this->assertSame(GrnSupersessionRequest::STATUS_EXECUTED, $freshReq->status);
        $this->assertSame($mgrB->id, $freshReq->reviewed_by);
        $this->assertNotNull($freshReq->grn_supersession_id);
        $this->assertSame(GoodsReceiptNote::STATUS_SUPERSEDED, $orig->fresh()->status);
    }
}

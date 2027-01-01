<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Crop;
use App\Models\Dispute;
use App\Models\InvoiceAdjustment;
use App\Models\OutboxEvent;
use App\Models\ProduceLot;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\DisputeService;
use App\Services\FinancialReconciliationService;
use App\Services\GrnService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch6FinanceAndDisputesTest extends TestCase
{
    use RefreshDatabase;

    public function test_grn_invoicing_compensating_refund_credit_note_and_dispute_escalation(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyerAdmin = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $platformAdmin = User::factory()->create(['role' => 'admin']);
        $whStaff = User::factory()->create();

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Finance Buyers Ltd',
            'contact_email' => 'fin@buyers.in',
            'contact_phone' => '9876540000',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyerAdmin);

        $warehouse = Warehouse::create([
            'code' => 'WH-FIN-1',
            'name' => 'Finance Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        WarehouseStaffMembership::create(['warehouse_id' => $warehouse->id, 'user_id' => $whStaff->id, 'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER, 'status' => 'active']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-FIN-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Sharbati',
            'quantity' => 1000,
            'unit' => 'kg',
            'quantity_in_kg' => 1000,
            'available_quantity_kg' => 1000,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyerAdmin, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'Sanand',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Sharbati',
            'ordered_quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 40,
        ]]);
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po, $farmer);

        $shipment = app(ShipmentService::class)->createAndDispatch($po->fresh(), $farmer, [
            'transporter_name' => 'Freight Co',
            'vehicle_number' => 'GJ-01-FF-1000',
            'driver_name' => 'Driver',
            'driver_phone' => '9876500001',
        ], [[
            'purchase_order_item_id' => $po->items()->first()->id,
            'dispatched_quantity' => 500,
        ]]);

        $grnService = app(GrnService::class);
        $grn = $grnService->createDraftForShipment($shipment, $whStaff, [[
            'shipment_item_id' => $shipment->items()->first()->id,
            'purchase_order_item_id' => $po->items()->first()->id,
            'produce_lot_id' => $lot->id,
            'item_description' => 'Wheat Sharbati',
            'received_quantity' => 500,
            'accepted_quantity' => 450,
            'rejected_quantity' => 50,
            'quarantined_quantity' => 0,
            'unit' => 'kg',
        ]]);
        $grnService->recordWeightment($grn, $whStaff, ['weighbridge_id' => 'WB-1', 'gross_weight_kg' => 1500, 'tare_weight_kg' => 1000]);
        $grnService->recordSampleAndQualityTest($grn, $whStaff, ['moisture_percent' => 11.5, 'assigned_grade' => 'Grade A', 'outcome' => 'passed']);
        $grn = $grnService->finalizePhysicalGrn($grn, $whStaff);
        $grn = $grnService->recordCommercialDecision($grn, $buyerAdmin, 'accept');

        // 1. Invoice generated strictly for 450 kg * Rs 40 = Rs 18,000.00
        $finance = app(FinancialReconciliationService::class);
        $invoice = $finance->generateInvoiceFromGrn($grn, $buyerAdmin, 0.0);
        $this->assertEquals(18000.00, (float) $invoice->total_amount);

        // 2. Payment of Rs 18,000 verified, then compensating refund of Rs 2,000 + Credit Note of Rs 2,000
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-FIN-001',
            'transaction_type' => 'payment',
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyerAdmin->id,
            'recipient_user_id' => $farmer->id,
            'amount' => '18000.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-FIN-998877',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $platformAdmin->id,
            'verified_at' => now(),
        ]);

        $refund = $finance->recordCompensatingRefundOrReversal($payment, $platformAdmin, 'refund', 200000, 'Quality variance credit');
        $this->assertEquals(-2000.00, (float) $refund->amount);
        $this->assertSame($payment->id, $refund->parent_payment_id);

        $creditNote = $finance->issueAdjustment($invoice, $platformAdmin, InvoiceAdjustment::TYPE_CREDIT_NOTE, 200000, 'Credit Note for Rs 2,000', $grn->id, true);
        $finance->approveAdjustment($creditNote, $buyerAdmin);

        $summary = $finance->getOrderReconciliationSummary($po);
        $this->assertEquals(1800000, $summary['invoiced_paise']);
        $this->assertEquals(200000, $summary['credit_notes_paise']);
        $this->assertEquals(1600000, $summary['net_due_paise']);
        $this->assertEquals(1600000, $summary['net_paid_paise']);
        $this->assertEquals(0, $summary['remaining_balance_paise']);

        // 3. Dispute 3-Level Escalation & Mediation
        $disputeService = app(DisputeService::class);
        $dispute = $disputeService->openDispute($po, $buyerAdmin, [
            'goods_receipt_note_id' => $grn->id,
            'category' => 'quality',
            'claimed_amount_paise' => 200000,
            'notes' => '50 kg rejected due to moisture.',
        ]);
        $this->assertSame(1, $dispute->current_level);

        $dispute = $disputeService->escalate($dispute, $buyerAdmin, 'No agreement at Level 1.');
        $this->assertSame(2, $dispute->current_level);

        $dispute = $disputeService->escalate($dispute, $buyerAdmin, 'Escalate to NxtPerson Mediation.');
        $this->assertSame(3, $dispute->current_level);

        // Non-admin cannot resolve Level 3 dispute
        try {
            $disputeService->resolve($dispute, $buyerAdmin, ['resolution_summary' => 'Self-resolve']);
            $this->fail('Expected Level 3 admin mediation requirement.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dispute', $e->errors());
        }

        // Admin mediates & resolves Level 3 dispute
        $dispute = $disputeService->resolve($dispute, $platformAdmin, [
            'resolved_amount_paise' => 200000,
            'resolution_summary' => 'Credit note of Rs 2,000 approved.',
            'financial_consequence' => 'Credit note applied.',
        ]);
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);

        // 4. Outbox processing command
        $this->assertGreaterThan(0, OutboxEvent::where('status', OutboxEvent::STATUS_PENDING)->count());
        $this->artisan('system:process-outbox-and-disputes')->assertExitCode(0);
        $this->assertSame(0, OutboxEvent::where('status', OutboxEvent::STATUS_PENDING)->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\FinancialReconciliationService;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseDFinanceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_balance_due_unifies_adjustments_refunds_and_payment_allocations(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'supplier']);
        $admin = User::factory()->create(['role' => 'admin']);
        $outsider = User::factory()->create(['role' => 'buyer']);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-PHD-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_type' => 'produce',
            'item_description' => 'Groundnut Kernels',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 10000,
            'tax_amount' => 0,
            'total_amount' => 10000,
            'delivery_address' => 'Rajkot Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PHD-001',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_description' => 'Groundnut Kernels',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 10000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 10000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        // Outsider cannot adjust invoice
        $this->actingAs($outsider)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => 'credit_note',
                'amount' => 500,
                'reason' => 'Unauthorized',
            ])
            ->assertStatus(403);

        // Non-admin cannot issue tax_adjustment
        $this->actingAs($buyer)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => 'tax_adjustment',
                'amount' => 500,
                'reason' => 'Tax test',
                'ca_sop_approved' => true,
            ])
            ->assertStatus(403);

        // Admin cannot issue tax_adjustment without ca_sop_approved = true
        try {
            app(FinancialReconciliationService::class)->issueAdjustment(
                $invoice,
                $admin,
                InvoiceAdjustment::TYPE_TAX_ADJUSTMENT,
                50000,
                'Unapproved tax adj',
                null,
                false
            );
            $this->fail('Expected ValidationException when ca_sop_approved is false.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ca_sop_approved', $e->errors());
        }

        // Seller requests Rs 1000.00 credit note -> pending independent/counterparty approval until approved
        $this->actingAs($seller)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => 'credit_note',
                'amount' => 1000,
                'reason' => 'Moisture variance deduction',
            ])
            ->assertRedirect();

        $adj = InvoiceAdjustment::where('invoice_id', $invoice->id)->latest('id')->firstOrFail();
        $this->assertSame('issued', $adj->status);
        $this->actingAs($buyer)
            ->post(route('invoices.adjustments.approve', $adj->id))
            ->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(900000, $invoice->adjustedTotalPaise());
        $this->assertEquals(900000, $invoice->balanceDuePaise());

        // Verified cross-invoice advance payment allocated Rs 5000.00 via HTTP endpoint
        $otherInvoice = Invoice::create([
            'invoice_number' => 'INV-PHD-OTHER',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_description' => 'Initial Advance Invoice',
            'quantity' => 1,
            'unit' => 'kg',
            'unit_price' => 6000,
            'subtotal' => 6000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 6000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        $advance = CommercialPayment::create([
            'payment_number' => 'PAY-ADV-001',
            'transaction_type' => 'advance',
            'is_advance' => true,
            'invoice_id' => null,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $seller->id,
            'amount' => 6000.00,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-ADV-991',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $seller->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($buyer)
            ->post(route('payments.allocate', $advance->id), [
                'invoice_id' => $invoice->id,
                'amount' => 5000,
                'notes' => 'Allocate advance to invoice',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(500000, $invoice->totalVerifiedPaidPaise());
        $this->assertEquals(400000, $invoice->balanceDuePaise());
        $this->assertEquals(Invoice::STATUS_PARTIALLY_PAID, $invoice->status);

        // Direct verified payment Rs 4000.00 -> fully paid, then compensating refund Rs 1000.00 -> balanceDue = 100000 paise
        $directPay = CommercialPayment::create([
            'payment_number' => 'PAY-DIR-002',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $seller->id,
            'amount' => 4000.00,
            'payment_method' => 'rtgs',
            'transaction_reference' => 'UTR-DIR-992',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $seller->id,
            'verified_at' => now(),
        ]);

        $invoice->refresh();
        $this->assertEquals(0, $invoice->balanceDuePaise());

        $this->actingAs($seller)
            ->post(route('payments.compensate', $directPay->id), [
                'transaction_type' => 'refund',
                'amount' => 1000,
                'reason' => 'Shortage refund',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(800000, $invoice->totalVerifiedPaidPaise());
        $this->assertEquals(100000, $invoice->balanceDuePaise());

        $summary = app(FinancialReconciliationService::class)->getOrderReconciliationSummary($po);
        $this->assertEquals(1500000, $summary['net_due_paise']);
        $this->assertEquals(900000, $summary['net_paid_paise']);
        $this->assertEquals(600000, $summary['remaining_balance_paise']);
    }

    public function test_generate_invoice_from_accepted_grn_endpoint(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'farmer']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Phase D Buyer',
            'contact_email' => 'phd@buyer.test',
            'contact_phone' => '9876541111',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-PHD-01',
            'name' => 'Phase D Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC',
            'district' => 'Rajkot',
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-PHD-002',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Cumin Seeds',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 200,
            'subtotal' => 100000,
            'tax_amount' => 0,
            'total_amount' => 100000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-PHD-001',
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'Patel',
            'vehicle_number' => 'GJ-03-XX-1111',
            'driver_name' => 'Dev',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-PHD-001',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $buyer->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING,
        ]);

        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'item_description' => 'Cumin Seeds',
            'unit' => 'kg',
            'received_quantity' => 500,
            'accepted_quantity' => 450,
            'rejected_quantity' => 50,
            'quarantined_quantity' => 0,
        ]);

        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
            'finalized_by' => $buyer->id,
            'commercial_status' => GoodsReceiptNote::COMMERCIAL_ACCEPTED,
            'commercial_accepted_at' => now(),
            'commercial_accepted_by' => $buyer->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('grns.invoice.store', $grn->id), [
                'tax_rate_percent' => 0,
                'document_type' => 'commercial_invoice',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invoices', [
            'goods_receipt_note_id' => $grn->id,
            'total_amount' => '90000.00',
        ]);
    }
}

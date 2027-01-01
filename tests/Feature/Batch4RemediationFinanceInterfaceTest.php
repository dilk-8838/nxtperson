<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\FinancialReconciliationService;
use App\Services\OrganizationMembershipService;
use App\Services\PurchaseOrderLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch4RemediationFinanceInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_order_payment_allocation_and_invoice_ui_forms_render_and_submit(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        // Order 1 with verified overpayment / advance payment
        $po1 = PurchaseOrder::create([
            'po_number' => 'PO-B4-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_type' => 'produce',
            'item_description' => 'Wheat Batch 1',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $inv1 = Invoice::create([
            'invoice_number' => 'INV-B4-001',
            'purchase_order_id' => $po1->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_description' => 'Wheat Batch 1',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 5000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        // Advance payment of Rs 8,000 recorded as unlinked advance (invoice_id = null)
        $pay1 = CommercialPayment::create([
            'payment_number' => 'PAY-B4-ADV',
            'transaction_type' => 'advance',
            'is_advance' => true,
            'invoice_id' => null,
            'purchase_order_id' => $po1->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $seller->id,
            'amount' => 8000.00,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-B4-8000',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $seller->id,
            'verified_at' => now(),
        ]);

        // Order 2 with invoice Rs 6,000
        $po2 = PurchaseOrder::create([
            'po_number' => 'PO-B4-002',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_type' => 'produce',
            'item_description' => 'Wheat Batch 2',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 6000,
            'tax_amount' => 0,
            'total_amount' => 6000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $inv2 = Invoice::create([
            'invoice_number' => 'INV-B4-002',
            'purchase_order_id' => $po2->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_description' => 'Wheat Batch 2',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 60,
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

        // Viewing INV2 renders cross-invoice allocation form for buyer and adjustment form for seller
        $this->actingAs($buyer)
            ->get(route('invoices.show', $inv2->id))
            ->assertOk()
            ->assertSee('Order Financial Reconciliation Summary')
            ->assertSee('Allocate Verified Advance / Cross-Invoice Payment')
            ->assertSee('PAY-B4-ADV');

        $this->actingAs($seller)
            ->get(route('invoices.show', $inv2->id))
            ->assertOk()
            ->assertSee('Issue Credit / Debit / Quality Adjustment');

        // Seller requests Rs 1,000 quality deduction on INV2, buyer approves -> Adjusted Total = Rs 5,000
        $this->actingAs($seller)
            ->post(route('invoices.adjustments.store', $inv2->id), [
                'adjustment_type' => 'quality_deduction',
                'amount' => 1000,
                'reason' => 'Moisture variance',
            ])
            ->assertRedirect();

        $adj = \App\Models\InvoiceAdjustment::where('invoice_id', $inv2->id)->latest('id')->firstOrFail();
        $this->actingAs($buyer)
            ->post(route('invoices.adjustments.approve', $adj->id))
            ->assertRedirect();

        // Allocate Rs 5,000 from PAY-B4-ADV to INV1 and Rs 3,000 to INV2 (on PO2)
        $this->actingAs($buyer)
            ->post(route('payments.allocate', $pay1->id), [
                'invoice_id' => $inv1->id,
                'amount' => 5000,
                'notes' => 'Settle PO1 invoice from advance',
            ])
            ->assertRedirect();

        $this->actingAs($buyer)
            ->post(route('payments.allocate', $pay1->id), [
                'invoice_id' => $inv2->id,
                'amount' => 3000,
                'notes' => 'Cross-PO advance allocation',
            ])
            ->assertRedirect();

        // Both Invoice and Order reconciliation agree cleanly!
        $inv2->refresh();
        $this->assertEquals(500000, $inv2->adjustedTotalPaise());
        $this->assertEquals(300000, $inv2->totalVerifiedPaidPaise());
        $this->assertEquals(200000, $inv2->balanceDuePaise());

        $finance = app(FinancialReconciliationService::class);
        $summaryPo1 = $finance->getOrderReconciliationSummary($po1);
        $summaryPo2 = $finance->getOrderReconciliationSummary($po2);

        $this->assertEquals(500000, $summaryPo1['net_paid_paise']);
        $this->assertEquals(0, $summaryPo1['remaining_balance_paise']);
        $this->assertEquals(300000, $summaryPo2['net_paid_paise']);
        $this->assertEquals(200000, $summaryPo2['remaining_balance_paise']);

        // An outsider cannot start a refund, and a fully allocated advance has nothing left to refund
        $this->actingAs($outsider)
            ->post(route('payments.refund-requests.store', $pay1->id), [
                'transaction_type' => 'refund',
                'amount' => 500,
                'reason' => 'Unauthorized',
            ])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->post(route('payments.refund-requests.store', $pay1->id), [
                'transaction_type' => 'refund',
                'amount' => 500,
                'reason' => 'Nothing left to refund',
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($buyer)
            ->get(route('invoices.show', $inv2->id))
            ->assertOk()
            ->assertSee('Adjusted Invoice Total')
            ->assertSee('Moisture variance');
    }

    public function test_structured_warehouse_po_cannot_bypass_grn_via_legacy_order_invoice_generate(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Structured Gate Co',
            'contact_email' => 'struct@gate.test',
            'contact_phone' => '9876500888',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-STR-01',
            'name' => 'Structured Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC',
            'district' => 'Rajkot',
        ]);

        $po = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $seller->id,
            'warehouse_id' => $warehouse->id,
            'delivery_address' => 'GIDC Rajkot',
            'delivery_district' => 'Rajkot',
        ], [[
            'item_description' => 'Groundnut Bold',
            'ordered_quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 80,
        ]]);

        // Pending confirmation PO blocked
        $this->actingAs($buyer)
            ->post(route('orders.invoice.generate', $po->id))
            ->assertSessionHasErrors('order');

        // Even after confirmation, structured warehouse PO blocked without accepted GRN
        app(PurchaseOrderLifecycleService::class)->acceptOrder($po->fresh(), $seller);
        $this->actingAs($buyer)
            ->post(route('orders.invoice.generate', $po->id))
            ->assertSessionHasErrors('order');

        $this->assertSame(0, Invoice::where('purchase_order_id', $po->id)->count());
    }
}

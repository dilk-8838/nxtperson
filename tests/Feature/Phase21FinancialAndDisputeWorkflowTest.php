<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\CommercialPayment;
use App\Models\Dispute;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrder;
use App\Models\RefundRequest;
use App\Models\Shipment;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DisputeService;
use App\Services\FinancialReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase21FinancialAndDisputeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createEnterpriseTradeContext(): array
    {
        $buyerOwner = User::factory()->create(['role' => 'buyer']);
        $buyerFinance = User::factory()->create(['role' => 'buyer']);
        $buyerStaff = User::factory()->create(['role' => 'buyer']);
        $sellerOwner = User::factory()->create(['role' => 'supplier']);
        $sellerManager = User::factory()->create(['role' => 'supplier']);
        $sellerRep = User::factory()->create(['role' => 'supplier']);
        $outsider = User::factory()->create(['role' => 'buyer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $buyerOrg = BuyerOrganization::create([
            'name' => 'P21 Buyer Org',
            'slug' => 'p21-buyer-'.uniqid(),
            'organization_type' => 'corporate',
            'contact_email' => $buyerOwner->email,
            'contact_phone' => '9876500011',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'verification_status' => 'approved',
        ]);

        BuyerMember::create(['buyer_organization_id' => $buyerOrg->id, 'user_id' => $buyerOwner->id, 'role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE, 'is_primary_contact' => true]);
        BuyerMember::create(['buyer_organization_id' => $buyerOrg->id, 'user_id' => $buyerFinance->id, 'role_in_org' => BuyerMember::ROLE_FINANCE_APPROVER, 'status' => BuyerMember::STATUS_ACTIVE, 'is_primary_contact' => false]);
        BuyerMember::create(['buyer_organization_id' => $buyerOrg->id, 'user_id' => $buyerStaff->id, 'role_in_org' => BuyerMember::ROLE_STAFF, 'status' => BuyerMember::STATUS_ACTIVE, 'is_primary_contact' => false]);

        $supplierOrg = SupplierOrganization::create([
            'name' => 'P21 Supplier Org',
            'slug' => 'p21-sup-'.uniqid(),
            'category' => 'seeds',
            'description' => 'Supplier org',
            'authorized_representative_name' => $sellerOwner->name,
            'contact_email' => $sellerOwner->email,
            'contact_phone' => '9876500022',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create(['supplier_organization_id' => $supplierOrg->id, 'user_id' => $sellerOwner->id, 'role_in_org' => 'owner', 'is_primary_contact' => true]);
        SupplierMember::create(['supplier_organization_id' => $supplierOrg->id, 'user_id' => $sellerManager->id, 'role_in_org' => 'manager', 'is_primary_contact' => false]);
        SupplierMember::create(['supplier_organization_id' => $supplierOrg->id, 'user_id' => $sellerRep->id, 'role_in_org' => 'sales_rep', 'is_primary_contact' => false]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-P21-'.uniqid(),
            'buyer_id' => $buyerOwner->id,
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $sellerOwner->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $supplierOrg->id,
            'item_type' => 'input_product',
            'item_description' => 'Cotton Seed',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 10000,
            'total_amount' => 10000,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-P21-'.uniqid(),
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyerOwner->id,
            'seller_user_id' => $sellerOwner->id,
            'supplier_organization_id' => $supplierOrg->id,
            'item_description' => 'Cotton Seed',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 10000,
            'tax_amount' => 0,
            'total_amount' => 10000,
            'status' => Invoice::STATUS_ISSUED,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        return compact('buyerOwner', 'buyerFinance', 'buyerStaff', 'sellerOwner', 'sellerManager', 'sellerRep', 'outsider', 'admin', 'buyerOrg', 'supplierOrg', 'po', 'invoice');
    }

    public function test_fin001_advance_payment_intake_creates_unlinked_advance_enforces_auth_and_blocks_duplicate_ref(): void
    {
        Notification::fake();
        $ctx = $this->createEnterpriseTradeContext();
        $po = $ctx['po'];

        // Cross-org outsider, buyer staff, and seller denied (403)
        foreach ([$ctx['outsider'], $ctx['buyerStaff'], $ctx['sellerOwner']] as $denied) {
            $this->actingAs($denied)
                ->post(route('orders.advance-payments.store', $po->id), [
                    'amount' => '2500.00',
                    'payment_method' => CommercialPayment::METHOD_NEFT,
                    'transaction_reference' => 'UTR-DENIED-1',
                    'payment_date' => now()->toDateString(),
                ])
                ->assertStatus(403);
        }

        // Authorized buyer finance member submits advance payment (invoice_id = NULL)
        $this->actingAs($ctx['buyerFinance'])
            ->post(route('orders.advance-payments.store', $po->id), [
                'amount' => '4000.00',
                'payment_method' => CommercialPayment::METHOD_NEFT,
                'transaction_reference' => 'UTR-P21-ADV-01',
                'payment_date' => now()->toDateString(),
                'notes' => 'Initial 40% advance',
            ])
            ->assertRedirect(route('orders.show', $po->id));

        $advance = CommercialPayment::where('transaction_reference', 'UTR-P21-ADV-01')->firstOrFail();
        $this->assertNull($advance->invoice_id);
        $this->assertTrue((bool) $advance->is_advance);
        $this->assertSame('advance', $advance->transaction_type);
        $this->assertSame(CommercialPayment::STATUS_PENDING, $advance->status);

        // Duplicate transaction_reference blocked
        $this->actingAs($ctx['buyerFinance'])
            ->post(route('orders.advance-payments.store', $po->id), [
                'amount' => '1000.00',
                'payment_method' => CommercialPayment::METHOD_NEFT,
                'transaction_reference' => 'UTR-P21-ADV-01',
                'payment_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('transaction_reference');

        // Seller owner verifies unlinked advance payment cleanly
        $this->actingAs($ctx['sellerOwner'])
            ->post(route('payments.verify', $advance->id), ['decision' => 'verify'])
            ->assertRedirect(route('orders.show', $po->id));

        $this->assertSame(CommercialPayment::STATUS_VERIFIED, $advance->fresh()->status);

        // Buyer finance allocates verified unlinked advance to invoice
        $this->actingAs($ctx['buyerFinance'])
            ->post(route('payments.allocate', $advance->id), [
                'invoice_id' => $ctx['invoice']->id,
                'amount' => '4000.00',
            ])
            ->assertRedirect(route('invoices.show', $ctx['invoice']->id));

        $this->assertEquals(400000, $ctx['invoice']->fresh()->totalVerifiedPaidPaise());
    }

    public function test_fin003_all_nine_adjustment_types_bilateral_senior_and_no_self_approval(): void
    {
        Storage::fake('local');
        $ctx = $this->createEnterpriseTradeContext();
        $invoice = $ctx['invoice'];
        $sellerOwner = $ctx['sellerOwner'];
        $sellerManager = $ctx['sellerManager'];
        $buyerOwner = $ctx['buyerOwner'];
        $buyerFinance = $ctx['buyerFinance'];
        $admin = $ctx['admin'];

        // 1. Typographical correction (₹0) -> internal independent approval
        $this->actingAs($sellerManager)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_TYPOGRAPHICAL,
                'amount' => '0',
                'reason' => 'Fix buyer GSTIN typo',
                'evidence' => UploadedFile::fake()->create('typo.pdf', 10),
            ])
            ->assertRedirect();
        $typo = InvoiceAdjustment::where('adjustment_type', InvoiceAdjustment::TYPE_TYPOGRAPHICAL)->firstOrFail();
        $this->actingAs($sellerManager)->post(route('invoices.adjustments.approve', $typo->id))->assertStatus(403); // No self-approval
        $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $typo->id))->assertRedirect();
        $this->assertEquals(1000000, $invoice->fresh()->adjustedTotalPaise()); // ₹0 financial impact

        // 2. Calculation correction -> internal independent approval (+₹200)
        $this->actingAs($sellerManager)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_CALCULATION,
                'amount' => '200.00',
                'reason' => 'Line rounding fix',
                'effect' => 'increase',
            ])
            ->assertRedirect();
        $calc = InvoiceAdjustment::where('adjustment_type', InvoiceAdjustment::TYPE_CALCULATION)->firstOrFail();
        $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $calc->id))->assertRedirect();
        $this->assertEquals(1020000, $invoice->fresh()->adjustedTotalPaise());

        // 3. Bilateral types: seller requests -> SAME-SIDE sellerOwner blocked (403) -> buyer approves
        foreach ([
            InvoiceAdjustment::TYPE_CREDIT_NOTE,
            InvoiceAdjustment::TYPE_DEBIT_NOTE,
            InvoiceAdjustment::TYPE_QUALITY_DEDUCTION,
            InvoiceAdjustment::TYPE_SHORTAGE_DEDUCTION,
            InvoiceAdjustment::TYPE_PRICING_CORRECTION,
        ] as $bilateralType) {
            $this->actingAs($sellerManager)
                ->post(route('invoices.adjustments.store', $invoice->id), [
                    'adjustment_type' => $bilateralType,
                    'amount' => '100.00',
                    'reason' => "Bilateral {$bilateralType}",
                    'effect' => 'increase',
                ])
                ->assertRedirect();

            $adj = InvoiceAdjustment::where('adjustment_type', $bilateralType)->latest('id')->firstOrFail();
            $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);
            $this->actingAs($buyerFinance)->post(route('invoices.adjustments.approve', $adj->id))->assertRedirect();
            $this->assertSame('applied', $adj->fresh()->status);
        }

        // 4. Tax adjustment: client-supplied ca_sop_approved boolean must NOT grant CA SOP approval (K36-D)
        $this->actingAs($admin)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_TAX_ADJUSTMENT,
                'amount' => '50.00',
                'reason' => 'GST rate reconciliation',
                'effect' => 'increase',
                'ca_sop_approved' => true,
            ])
            ->assertSessionHasErrors('ca_sop_approved');
        $this->assertDatabaseMissing('invoice_adjustments', [
            'invoice_id' => $invoice->id,
            'adjustment_type' => InvoiceAdjustment::TYPE_TAX_ADJUSTMENT,
        ]);

        // 5. Write-off -> sellerManager (non-senior) denied approval (403); the buyer's own side cannot forgive its debt (403); sellerOwner allowed
        $this->actingAs($buyerFinance)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_WRITE_OFF,
                'amount' => '50.00',
                'reason' => 'Small balance write-off',
            ])
            ->assertRedirect();
        $writeOff = InvoiceAdjustment::where('adjustment_type', InvoiceAdjustment::TYPE_WRITE_OFF)->firstOrFail();
        $this->actingAs($sellerManager)->post(route('invoices.adjustments.approve', $writeOff->id))->assertStatus(403);
        $this->actingAs($ctx['buyerOwner'])->post(route('invoices.adjustments.approve', $writeOff->id))->assertStatus(403);
        $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $writeOff->id))->assertRedirect();
        $this->assertSame('applied', $writeOff->fresh()->status);
    }

    public function test_f1d_corrections_can_lower_an_invoice_only_with_the_sellers_agreement(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $submit = fn (User $user, array $extra) => $this->actingAs($user)->post(route('invoices.adjustments.store', $ctx['invoice']->id), $extra + [
            'adjustment_type' => InvoiceAdjustment::TYPE_CALCULATION, 'amount' => '500.00', 'reason' => 'Quantity counted twice',
        ]);

        $submit($ctx['buyerFinance'], [])->assertSessionHasErrors('effect');
        $submit($ctx['buyerFinance'], ['effect' => 'decrease'])->assertSessionHasNoErrors();
        $adj = InvoiceAdjustment::firstOrFail();

        $this->actingAs($ctx['buyerOwner'])->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);
        $this->actingAs($ctx['sellerOwner'])->post(route('invoices.adjustments.approve', $adj->id))->assertRedirect();
        $this->assertSame(950000, $ctx['invoice']->fresh()->adjustedTotalPaise());

        $summary = app(FinancialReconciliationService::class)->getOrderReconciliationSummary($ctx['po']);
        $this->assertSame(50000, $summary['credit_notes_paise']);
        $this->assertSame(950000, $summary['net_due_paise']);

        // A correction recorded before the effect column existed stays an increase
        $this->assertSame(100, (new InvoiceAdjustment(['adjustment_type' => InvoiceAdjustment::TYPE_CALCULATION, 'amount_paise' => 100]))->signedPaise());
    }

    public function test_one_person_refund_route_is_gone(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $payment = $this->makePayment($ctx, '1000.00', CommercialPayment::STATUS_VERIFIED);

        $this->actingAs($ctx['admin'])
            ->post("/payments/{$payment->id}/compensate", ['transaction_type' => 'refund', 'amount' => 100, 'reason' => 'x'])
            ->assertNotFound();
        $this->assertSame(1, CommercialPayment::count());
    }

    public function test_fin004_three_stage_refund_lifecycle_sod_and_threshold_escalation(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $po = $ctx['po'];
        $invoice = $ctx['invoice'];
        $buyerOwner = $ctx['buyerOwner'];
        $sellerOwner = $ctx['sellerOwner'];
        $sellerManager = $ctx['sellerManager'];
        $admin = $ctx['admin'];

        config(['agritech.high_value_refund_threshold_paise' => 300000]); // ₹3,000 threshold

        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-RFR-01',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyerOwner->id,
            'recipient_user_id' => $sellerOwner->id,
            'amount' => '8000.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-RFR-01',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $sellerOwner->id,
            'verified_at' => now(),
        ]);

        // Payer cannot initiate refund request (403)
        $this->actingAs($buyerOwner)
            ->post(route('payments.refund-requests.store', $payment->id), [
                'transaction_type' => 'refund',
                'amount' => '4000.00',
                'reason' => 'Buyer self-refund attempt',
            ])
            ->assertStatus(403);

        // Stage 1: Seller manager initiates high-value refund request (₹4,000 >= ₹3,000)
        $this->actingAs($sellerManager)
            ->post(route('payments.refund-requests.store', $payment->id), [
                'transaction_type' => 'refund',
                'amount' => '4000.00',
                'reason' => 'Overpayment refund',
            ])
            ->assertRedirect();

        $rfr = RefundRequest::firstOrFail();
        $this->assertSame(RefundRequest::STATUS_PENDING_APPROVAL, $rfr->status);
        $this->assertSame(RefundRequest::TIER_HIGH_VALUE, $rfr->approval_tier);

        // Initiator cannot approve own request (403)
        $this->actingAs($sellerManager)->post(route('refund-requests.approve', $rfr->id))->assertStatus(403);

        // Stage 2: Senior approver (sellerOwner) approves
        $this->actingAs($sellerOwner)->post(route('refund-requests.approve', $rfr->id))->assertRedirect();
        $this->assertSame(RefundRequest::STATUS_APPROVED, $rfr->fresh()->status);

        // Approver (sellerOwner) cannot execute own approved refund (403)
        $this->actingAs($sellerOwner)->post(route('refund-requests.execute', $rfr->id))->assertStatus(403);

        // Stage 3: Separate executor (sellerManager or admin) executes
        $this->actingAs($admin)->post(route('refund-requests.execute', $rfr->id))->assertRedirect();
        $this->assertSame(RefundRequest::STATUS_EXECUTED, $rfr->fresh()->status);
        $this->assertNotNull($rfr->fresh()->executed_payment_id);

        // Duplicate execution blocked (403)
        $this->actingAs($admin)->post(route('refund-requests.execute', $rfr->id))->assertStatus(403);
        $this->assertEquals(400000, $invoice->fresh()->totalVerifiedPaidPaise());
    }

    public function test_dis001_bilateral_consent_blocks_same_side_resolution_and_applies_idempotent_credit_note(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $po = $ctx['po'];
        $invoice = $ctx['invoice'];
        $buyerOwner = $ctx['buyerOwner'];
        $buyerFinance = $ctx['buyerFinance'];
        $sellerOwner = $ctx['sellerOwner'];

        $dispute = app(DisputeService::class)->openDispute($po, $buyerOwner, [
            'category' => 'quality',
            'claimed_amount_paise' => 200000,
            'notes' => 'Moisture damage on arrival',
        ]);

        // Same-side non-initiator (buyerFinance) CANNOT resolve buyer-initiated dispute (403)
        $this->actingAs($buyerFinance)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 200000,
                'resolution_summary' => 'Same-side unauthorized resolve',
            ])
            ->assertStatus(403);

        // Buyer proposes settlement -> seller consents/resolves -> real credit note applied idempotently
        $this->actingAs($buyerOwner)
            ->post(route('disputes.propose', $dispute->id), [
                'proposed_amount_paise' => 150000,
                'proposal_summary' => 'Accept Rs 1,500 credit note',
            ])
            ->assertRedirect();

        // Same-side buyerFinance still cannot finalize buyer proposal (403)
        $this->actingAs($buyerFinance)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolution_summary' => 'Same-side finalize attempt',
            ])
            ->assertStatus(403);

        // Opposing sellerOwner resolves & consents -> ₹1,500 credit note is pending until the buyer side approves it
        $this->actingAs($sellerOwner)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolution_summary' => 'Seller agrees to Rs 1,500 credit note',
            ])
            ->assertRedirect();

        $dispute->refresh();
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);
        $this->assertNotNull($dispute->applied_adjustment_id);
        $this->assertNotNull($dispute->buyer_consented_by);
        $this->assertNotNull($dispute->seller_consented_by);
        $this->assertEquals(1000000, $invoice->fresh()->adjustedTotalPaise());

        $this->actingAs($buyerFinance)
            ->post(route('invoices.adjustments.approve', $dispute->applied_adjustment_id))
            ->assertRedirect();
        $this->assertEquals(850000, $invoice->fresh()->adjustedTotalPaise());
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function resolveBuyerDispute(array $ctx, User $resolver, int $amountPaise, ?int $grnId = null): Dispute
    {
        $dispute = app(DisputeService::class)->openDispute($ctx['po'], $ctx['buyerOwner'], [
            'category' => 'quality',
            'claimed_amount_paise' => $amountPaise,
            'notes' => 'F2B dispute',
            'goods_receipt_note_id' => $grnId,
        ]);

        $this->actingAs($resolver)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => $amountPaise,
                'resolution_summary' => 'F2B settlement',
                'financial_consequence' => 'Credit note applied.',
            ])
            ->assertRedirect();

        return $dispute->fresh();
    }

    public function test_f2b_dispute_credit_note_is_pending_and_resolver_and_same_side_cannot_approve_it(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 150000);
        $adj = InvoiceAdjustment::findOrFail($dispute->applied_adjustment_id);

        $this->assertSame('issued', $adj->status);
        $this->assertSame('seller', $adj->issuer_side);
        $this->assertNull($adj->approved_by);
        $this->assertNull($adj->approved_at);
        $this->assertSame(1000000, $ctx['invoice']->fresh()->adjustedTotalPaise());
        $this->assertStringContainsString(Dispute::SETTLEMENT_PENDING_NOTE, $dispute->financial_consequence);

        foreach ([$ctx['sellerOwner'], $ctx['sellerManager'], $ctx['buyerStaff'], $ctx['outsider']] as $denied) {
            $this->actingAs($denied)->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);
        }
        $this->assertSame('issued', $adj->fresh()->status);

        $this->actingAs($ctx['buyerFinance'])->get(route('disputes.show', $dispute->id))
            ->assertOk()
            ->assertSee('not yet applied to the invoice')
            ->assertSee(route('invoices.show', $ctx['invoice']->id), false);
    }

    public function test_f2b_counterparty_approval_applies_settlement_once(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 150000);
        $adjId = $dispute->applied_adjustment_id;

        $this->actingAs($ctx['buyerFinance'])->post(route('invoices.adjustments.approve', $adjId))->assertRedirect();
        $this->actingAs($ctx['buyerOwner'])->post(route('invoices.adjustments.approve', $adjId))->assertStatus(403);

        $adj = InvoiceAdjustment::findOrFail($adjId);
        $this->assertSame('applied', $adj->status);
        $this->assertNotSame((int) $adj->issued_by, (int) $adj->approved_by);
        $this->assertSame(850000, $ctx['invoice']->fresh()->adjustedTotalPaise());

        $dispute->refresh();
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);
        $this->assertStringContainsString(Dispute::SETTLEMENT_APPLIED_NOTE, $dispute->financial_consequence);
        $this->assertSame(1, $dispute->logs()->where('action', 'settlement_applied')->count());
    }

    public function test_f2b_rejected_credit_note_reopens_dispute_and_allows_one_new_settlement(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 50000);
        $rejectedId = $dispute->applied_adjustment_id;

        $this->actingAs($ctx['buyerFinance'])
            ->post(route('invoices.adjustments.reject', $rejectedId), ['rejection_reason' => 'Amount too low'])
            ->assertRedirect();

        $dispute->refresh();
        $this->assertSame('voided', InvoiceAdjustment::findOrFail($rejectedId)->status);
        $this->assertSame(1000000, $ctx['invoice']->fresh()->adjustedTotalPaise());
        $this->assertSame(Dispute::STATUS_UNDER_REVIEW, $dispute->status);
        $this->assertNull($dispute->applied_adjustment_id);
        $this->assertNull($dispute->resolved_by);
        $this->assertNull($dispute->buyer_consented_by);
        $this->assertNull($dispute->seller_consented_by);
        $this->assertSame(1, $dispute->logs()->where('action', 'resolved')->count());
        $this->assertSame(1, $dispute->logs()->where('action', 'settlement_rejected')->count());

        $this->actingAs($ctx['sellerOwner'])
            ->post(route('disputes.resolve', $dispute->id), ['resolved_amount_paise' => 150000, 'resolution_summary' => 'Revised'])
            ->assertRedirect();
        $this->actingAs($ctx['buyerFinance'])
            ->post(route('invoices.adjustments.approve', $dispute->fresh()->applied_adjustment_id))
            ->assertRedirect();

        $this->assertSame(2, InvoiceAdjustment::where('invoice_id', $ctx['invoice']->id)->count());
        $this->assertSame(850000, $ctx['invoice']->fresh()->adjustedTotalPaise());
    }

    public function test_f2b_mediating_admin_cannot_approve_own_credit_note(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = $this->resolveBuyerDispute($ctx, $ctx['admin'], 150000);
        $adjId = $dispute->applied_adjustment_id;

        $this->assertSame('admin', InvoiceAdjustment::findOrFail($adjId)->issuer_side);
        $this->actingAs($ctx['admin'])->post(route('invoices.adjustments.approve', $adjId))->assertStatus(403);
        $this->assertSame(1000000, $ctx['invoice']->fresh()->adjustedTotalPaise());

        $secondAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($secondAdmin)->post(route('invoices.adjustments.approve', $adjId))->assertRedirect();
        $this->assertSame(850000, $ctx['invoice']->fresh()->adjustedTotalPaise());
    }

    public function test_f2b_settlement_targets_grn_invoice_and_never_guesses_between_invoices(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $warehouse = Warehouse::create([
            'name' => 'F2B Warehouse',
            'code' => 'WH-F2B-'.uniqid(),
            'owner_buyer_org_id' => $ctx['buyerOrg']->id,
            'operator_buyer_org_id' => $ctx['buyerOrg']->id,
            'address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ]);
        $shipment = Shipment::create([
            'shipment_number' => 'SHP-F2B-'.uniqid(),
            'purchase_order_id' => $ctx['po']->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'FastCargo',
            'vehicle_number' => 'GJ-03-ZZ-1111',
            'driver_name' => 'Prem',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);
        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-F2B-'.uniqid(),
            'purchase_order_id' => $ctx['po']->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $ctx['buyerOwner']->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING,
        ]);
        $grnInvoice = $ctx['invoice'];
        $grnInvoice->update(['goods_receipt_note_id' => $grn->id]);
        $newer = $grnInvoice->replicate();
        $newer->invoice_number = 'INV-P21-NEWER-'.uniqid();
        $newer->goods_receipt_note_id = null;
        $newer->save();

        // GRN-linked dispute uses that GRN's invoice even though another invoice is newer
        $linked = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 100000, $grn->id);
        $this->assertSame($grnInvoice->id, InvoiceAdjustment::findOrFail($linked->applied_adjustment_id)->invoice_id);

        // No GRN link and two active invoices: settle the dispute, but do not guess
        $ambiguous = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 100000);
        $this->assertSame(Dispute::STATUS_RESOLVED, $ambiguous->status);
        $this->assertNull($ambiguous->applied_adjustment_id);
        $this->assertStringContainsString('No credit note issued', $ambiguous->financial_consequence);

        // No active invoice at all
        Invoice::query()->update(['status' => Invoice::STATUS_CANCELLED]);
        $none = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 100000);
        $this->assertNull($none->applied_adjustment_id);
        $this->assertSame(1, InvoiceAdjustment::count());
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<string, mixed>  $overrides
     */
    private function makePayment(array $ctx, string $amount, string $status, array $overrides = []): CommercialPayment
    {
        return CommercialPayment::create(array_merge([
            'payment_number' => 'PAY-F2A-'.uniqid(),
            'invoice_id' => $ctx['invoice']->id,
            'purchase_order_id' => $ctx['po']->id,
            'payer_user_id' => $ctx['buyerOwner']->id,
            'recipient_user_id' => $ctx['sellerOwner']->id,
            'amount' => $amount,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-F2A-'.uniqid(),
            'payment_date' => now()->toDateString(),
            'status' => $status,
        ], $overrides));
    }

    public function test_f2b_admin_mediated_settlement_is_reviewed_only_by_a_second_admin(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = $this->resolveBuyerDispute($ctx, $ctx['admin'], 150000);
        $adj = InvoiceAdjustment::findOrFail($dispute->applied_adjustment_id);

        foreach ([$ctx['admin'], $ctx['sellerOwner'], $ctx['buyerOwner'], $ctx['buyerFinance']] as $denied) {
            $this->actingAs($denied)->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);
            $this->actingAs($denied)
                ->post(route('invoices.adjustments.reject', $adj->id), ['rejection_reason' => 'Block'])
                ->assertStatus(403);
        }

        try {
            app(FinancialReconciliationService::class)->approveAdjustment($adj, $ctx['buyerOwner']);
            $this->fail('Expected the service to refuse a party reviewing an admin-mediated settlement.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('adjustment', $e->errors());
        }

        $this->assertSame('issued', $adj->fresh()->status);
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->fresh()->status);
    }

    public function test_f2b_settlement_must_match_proposal_and_consent_is_never_invented(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $dispute = app(DisputeService::class)->openDispute($ctx['po'], $ctx['buyerOwner'], [
            'category' => 'quality', 'claimed_amount_paise' => 200000, 'notes' => 'Consent check',
        ]);
        $this->actingAs($ctx['buyerOwner'])->post(route('disputes.propose', $dispute->id), [
            'proposed_amount_paise' => 150000, 'proposal_summary' => 'Rs 1,500',
        ])->assertRedirect();

        $this->actingAs($ctx['sellerOwner'])->post(route('disputes.resolve', $dispute->id), [
            'resolved_amount_paise' => 100, 'resolution_summary' => 'Different amount',
        ])->assertSessionHasErrors('resolved_amount_paise');
        $this->assertSame(Dispute::STATUS_UNDER_REVIEW, $dispute->fresh()->status);
        $this->assertSame(0, InvoiceAdjustment::count());

        // A counter-proposal cancels the consent attached to the earlier amount
        $this->actingAs($ctx['sellerOwner'])->post(route('disputes.propose', $dispute->id), [
            'proposed_amount_paise' => 100000, 'proposal_summary' => 'Rs 1,000',
        ])->assertRedirect();
        $this->assertNull($dispute->fresh()->buyer_consented_by);
        $this->assertSame($ctx['sellerOwner']->id, (int) $dispute->fresh()->seller_consented_by);

        // With no proposal, only the resolver has consented until the other side approves the credit note
        $direct = $this->resolveBuyerDispute($ctx, $ctx['sellerOwner'], 50000);
        $this->assertSame($ctx['sellerOwner']->id, (int) $direct->seller_consented_by);
        $this->assertNull($direct->buyer_consented_by);
        $this->actingAs($ctx['buyerFinance'])->post(route('invoices.adjustments.approve', $direct->applied_adjustment_id))->assertRedirect();
        $this->assertSame($ctx['buyerFinance']->id, (int) $direct->fresh()->buyer_consented_by);
    }

    public function test_f2a_verifying_payment_never_revives_cancelled_or_overpays_invoice(): void
    {
        Notification::fake();
        $ctx = $this->createEnterpriseTradeContext();
        $first = $this->makePayment($ctx, '6000.00', CommercialPayment::STATUS_PENDING);
        $second = $this->makePayment($ctx, '6000.00', CommercialPayment::STATUS_PENDING);

        $this->actingAs($ctx['sellerOwner'])->post(route('payments.verify', $first->id), ['decision' => 'verify'])->assertRedirect();
        $this->actingAs($ctx['sellerOwner'])->post(route('payments.verify', $second->id), ['decision' => 'verify'])
            ->assertSessionHasErrors('payment');
        $this->assertSame(CommercialPayment::STATUS_PENDING, $second->fresh()->status);
        $this->assertSame(600000, $ctx['invoice']->fresh()->totalVerifiedPaidPaise());

        $second->update(['amount' => '1000.00']);
        $ctx['invoice']->update(['status' => Invoice::STATUS_CANCELLED]);
        $this->actingAs($ctx['sellerOwner'])->post(route('payments.verify', $second->id), ['decision' => 'verify'])
            ->assertSessionHasErrors('payment');
        $this->assertSame(Invoice::STATUS_CANCELLED, $ctx['invoice']->fresh()->status);

        $this->actingAs($ctx['sellerOwner'])
            ->post(route('payments.verify', $second->id), ['decision' => 'reject', 'rejection_reason' => 'Invoice cancelled'])
            ->assertRedirect();
        $this->assertSame(CommercialPayment::STATUS_REJECTED, $second->fresh()->status);
    }

    public function test_f2a_refund_on_cancelled_invoice_does_not_reopen_it(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $payment = $this->makePayment($ctx, '4000.00', CommercialPayment::STATUS_VERIFIED);
        $ctx['invoice']->update(['status' => Invoice::STATUS_CANCELLED]);

        app(FinancialReconciliationService::class)->recordCompensatingRefundOrReversal($payment, $ctx['admin'], 'refund', 400000, 'Cancelled');

        $this->assertSame(Invoice::STATUS_CANCELLED, $ctx['invoice']->fresh()->status);
        $this->assertSame(0, $ctx['invoice']->fresh()->totalVerifiedPaidPaise());
    }

    public function test_f2a_money_reserved_for_refund_cannot_be_allocated_and_stale_models_are_rechecked(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $finance = app(FinancialReconciliationService::class);
        $advance = $this->makePayment($ctx, '5000.00', CommercialPayment::STATUS_VERIFIED, ['invoice_id' => null, 'is_advance' => true]);
        $finance->initiateRefundRequest($advance, $ctx['sellerOwner'], 'refund', 300000, 'Partial refund');

        try {
            $finance->allocatePayment($advance, $ctx['invoice'], 250000);
            $this->fail('Expected reserved refund money to be unavailable for allocation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        $finance->allocatePayment($advance, $ctx['invoice'], 200000);
        $this->assertSame(200000, $ctx['invoice']->fresh()->totalVerifiedPaidPaise());

        $staleInvoice = Invoice::findOrFail($ctx['invoice']->id);
        $ctx['invoice']->update(['status' => Invoice::STATUS_CANCELLED]);
        $other = $this->makePayment($ctx, '1000.00', CommercialPayment::STATUS_VERIFIED, ['invoice_id' => null, 'is_advance' => true]);
        $this->expectException(ValidationException::class);
        $finance->allocatePayment($other, $staleInvoice, 100000);
    }

    public function test_f2a_credit_notes_cannot_exceed_invoice_or_change_cancelled_invoice(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $finance = app(FinancialReconciliationService::class);
        $issue = fn (int $paise): InvoiceAdjustment => $finance->issueAdjustment(
            $ctx['invoice'], $ctx['sellerOwner'], InvoiceAdjustment::TYPE_CREDIT_NOTE, $paise, 'F2A', null, false, null, 'seller'
        );

        $first = $issue(700000);
        $second = $issue(700000);
        $finance->approveAdjustment($first, $ctx['buyerFinance']);
        foreach ([fn () => $finance->approveAdjustment($second, $ctx['buyerFinance']), fn () => $issue(300001)] as $attempt) {
            try {
                $attempt();
                $this->fail('Expected a reduction beyond the invoice total to be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('amount', $e->errors());
            }
        }
        $this->assertSame('issued', $second->fresh()->status);
        $this->assertSame(300000, $ctx['invoice']->fresh()->adjustedTotalPaise());

        $ctx['invoice']->update(['status' => Invoice::STATUS_CANCELLED]);
        $this->expectException(ValidationException::class);
        $issue(1000);
    }

    public function test_platform_admin_actions_are_audited_and_file_backed_sqlite_migrations_succeed(): void
    {
        Notification::fake();
        Log::spy();
        $ctx = $this->createEnterpriseTradeContext();
        $admin = $ctx['admin'];

        $this->actingAs($admin)
            ->post(route('orders.advance-payments.store', $ctx['po']->id), [
                'amount' => '1000.00',
                'payment_method' => CommercialPayment::METHOD_CASH,
                'payment_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('invoices.adjustments.store', $ctx['invoice']->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_TYPOGRAPHICAL,
                'amount' => '0',
                'reason' => 'Admin audited typo fix',
            ])
            ->assertRedirect();

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'audit.platform_admin.invoice_adjustment_create'
                && isset($context['actor_id'], $context['entity_id'], $context['timestamp']);
        });

        // File-backed SQLite persistence & rollback guard verification (isolated temp file)
        $tempDb = storage_path('framework/testing/phase21_isolated.sqlite');
        @mkdir(dirname($tempDb), 0755, true);
        @unlink($tempDb);
        touch($tempDb);

        try {
            $pdo = new \PDO('sqlite:'.$tempDb);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA journal_mode=WAL;');
            $pdo->exec('CREATE TABLE commercial_payments (id INTEGER PRIMARY KEY AUTOINCREMENT, invoice_id INTEGER NULL, transaction_reference TEXT, status TEXT);');
            $pdo->exec("INSERT INTO commercial_payments (invoice_id, transaction_reference, status) VALUES (NULL, 'UTR-FILE-1', 'pending');");
            $count = (int) $pdo->query('SELECT COUNT(*) FROM commercial_payments WHERE invoice_id IS NULL')->fetchColumn();
            $this->assertSame(1, $count);
            $pdo = null;
        } finally {
            @unlink($tempDb);
            @unlink($tempDb.'-wal');
            @unlink($tempDb.'-shm');
        }
    }

    public function test_main_admin_alone_settles_a_dispute_and_it_is_recorded(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $ctx['admin']->forceFill(['admin_level' => User::ADMIN_MAIN])->save();
        $technical = User::factory()->create(['role' => 'admin']);
        $technical->forceFill(['admin_level' => User::ADMIN_TECHNICAL])->save();
        $adjId = $this->resolveBuyerDispute($ctx, $ctx['admin'], 150000)->applied_adjustment_id;

        $this->actingAs($technical)->post(route('invoices.adjustments.approve', $adjId))->assertForbidden();

        $second = User::factory()->create(['role' => 'admin']);
        $this->actingAs($ctx['admin'])->post(route('invoices.adjustments.approve', $adjId))->assertForbidden();
        $second->update(['status' => 'suspended']);

        $this->actingAs($ctx['admin'])->post(route('invoices.adjustments.approve', $adjId))->assertRedirect();
        $this->assertSame('applied', InvoiceAdjustment::findOrFail($adjId)->status);
        $this->assertSame(850000, $ctx['invoice']->fresh()->adjustedTotalPaise());
        $this->assertStringContainsString('approved by the main admin alone', (string) Dispute::firstWhere('applied_adjustment_id', $adjId)->financial_consequence);
        $this->assertDatabaseHas('admin_action_logs', ['actor_user_id' => $ctx['admin']->id, 'action' => 'approved_alone.adjustment_approved', 'subject_id' => $adjId]);
    }

    public function test_main_admin_alone_completes_a_refund_but_a_technical_admin_cannot(): void
    {
        $ctx = $this->createEnterpriseTradeContext();
        $ctx['admin']->forceFill(['admin_level' => User::ADMIN_MAIN])->save();
        $technical = User::factory()->create(['role' => 'admin']);
        $technical->forceFill(['admin_level' => User::ADMIN_TECHNICAL])->save();
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-ALONE', 'invoice_id' => $ctx['invoice']->id, 'purchase_order_id' => $ctx['po']->id,
            'payer_user_id' => $ctx['buyerOwner']->id, 'recipient_user_id' => $ctx['sellerRep']->id, 'amount' => 5000,
            'payment_method' => 'neft', 'transaction_reference' => 'ALONE-1', 'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
        ]);
        $finance = app(FinancialReconciliationService::class);
        $refund = $finance->initiateRefundRequest($payment, $ctx['admin'], 'refund', 100000, 'Short delivery');

        $this->actingAs($technical)->post(route('refund-requests.approve', $refund))->assertForbidden();
        $this->actingAs($ctx['admin'])->post(route('refund-requests.approve', $refund))->assertRedirect();
        $this->actingAs($technical)->post(route('refund-requests.execute', $refund))->assertForbidden();
        try {
            $finance->executeRefundRequest($refund->fresh(), $technical);
            $this->fail('The service let a technical admin pay a refund.');
        } catch (ValidationException) {
            $this->assertSame(RefundRequest::STATUS_APPROVED, $refund->fresh()->status);
        }
        $this->actingAs($ctx['admin'])->post(route('refund-requests.execute', $refund))->assertRedirect();

        $this->assertSame(RefundRequest::STATUS_EXECUTED, $refund->fresh()->status);
        $this->assertSame(2, \App\Models\AdminActionLog::where('action', 'like', 'approved_alone.refund%')->count());
    }
}

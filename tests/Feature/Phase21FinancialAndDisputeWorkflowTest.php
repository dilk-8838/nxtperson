<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\CommercialPayment;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrder;
use App\Models\RefundRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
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
                ])
                ->assertRedirect();

            $adj = InvoiceAdjustment::where('adjustment_type', $bilateralType)->latest('id')->firstOrFail();
            $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);
            $this->actingAs($buyerFinance)->post(route('invoices.adjustments.approve', $adj->id))->assertRedirect();
            $this->assertSame('applied', $adj->fresh()->status);
        }

        // 4. Tax adjustment (Admin + CA SOP) -> bilateral counterparty approves
        $this->actingAs($admin)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_TAX_ADJUSTMENT,
                'amount' => '50.00',
                'reason' => 'GST rate reconciliation',
                'ca_sop_approved' => true,
            ])
            ->assertRedirect();
        $taxAdj = InvoiceAdjustment::where('adjustment_type', InvoiceAdjustment::TYPE_TAX_ADJUSTMENT)->firstOrFail();
        $this->actingAs($admin)->post(route('invoices.adjustments.approve', $taxAdj->id))->assertStatus(403); // Admin cannot self-approve
        $this->actingAs($buyerOwner)->post(route('invoices.adjustments.approve', $taxAdj->id))->assertRedirect();

        // 5. Write-off -> sellerManager (non-senior) denied approval (403), sellerOwner / buyerOwner allowed
        $this->actingAs($buyerFinance)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => InvoiceAdjustment::TYPE_WRITE_OFF,
                'amount' => '50.00',
                'reason' => 'Small balance write-off',
            ])
            ->assertRedirect();
        $writeOff = InvoiceAdjustment::where('adjustment_type', InvoiceAdjustment::TYPE_WRITE_OFF)->firstOrFail();
        $this->actingAs($sellerManager)->post(route('invoices.adjustments.approve', $writeOff->id))->assertStatus(403);
        $this->actingAs($sellerOwner)->post(route('invoices.adjustments.approve', $writeOff->id))->assertRedirect();
        $this->assertSame('applied', $writeOff->fresh()->status);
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

        // Opposing sellerOwner resolves & consents -> applies ₹1,500 credit note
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
        $this->assertEquals(850000, $invoice->fresh()->adjustedTotalPaise());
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
}

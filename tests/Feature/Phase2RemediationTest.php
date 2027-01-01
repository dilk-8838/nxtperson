<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Crop;
use App\Models\Dispute;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PaymentAllocation;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\DisputeService;
use App\Services\FinancialReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase2RemediationTest extends TestCase
{
    use RefreshDatabase;

    private function createSupplierOrgContext(): array
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $owner = User::factory()->create(['role' => 'supplier']);
        $manager = User::factory()->create(['role' => 'supplier']);
        $salesRep = User::factory()->create(['role' => 'supplier']);
        $unknownRoleUser = User::factory()->create(['role' => 'supplier']);
        $outsider = User::factory()->create(['role' => 'supplier']);

        $org = SupplierOrganization::create([
            'name' => 'Phase2 Supplier Org',
            'slug' => 'p2-supplier-'.uniqid(),
            'category' => 'seeds',
            'description' => 'Test supplier org',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9876540001',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create(['supplier_organization_id' => $org->id, 'user_id' => $owner->id, 'role_in_org' => 'owner', 'is_primary_contact' => true]);
        SupplierMember::create(['supplier_organization_id' => $org->id, 'user_id' => $manager->id, 'role_in_org' => 'manager', 'is_primary_contact' => false]);
        SupplierMember::create(['supplier_organization_id' => $org->id, 'user_id' => $salesRep->id, 'role_in_org' => 'sales_rep', 'is_primary_contact' => false]);
        SupplierMember::create(['supplier_organization_id' => $org->id, 'user_id' => $unknownRoleUser->id, 'role_in_org' => 'intern', 'is_primary_contact' => false]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-SUP-'.uniqid(),
            'buyer_id' => $buyer->id,
            'seller_user_id' => $salesRep->id, // Direct seller_user_id on an organizational PO
            'seller_type' => 'supplier',
            'supplier_organization_id' => $org->id,
            'item_type' => 'input_product',
            'item_description' => 'Hybrid Seeds',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Anand',
            'delivery_district' => 'Anand',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-SUP-'.uniqid(),
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $salesRep->id,
            'supplier_organization_id' => $org->id,
            'item_description' => 'Hybrid Seeds',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'status' => Invoice::STATUS_ISSUED,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15),
        ]);

        return compact('buyer', 'owner', 'manager', 'salesRep', 'unknownRoleUser', 'outsider', 'org', 'po', 'invoice');
    }

    public function test_co002_supplier_roles_and_direct_seller_user_id_boundaries(): void
    {
        $ctx = $this->createSupplierOrgContext();
        $po = $ctx['po'];
        $invoice = $ctx['invoice'];

        // Owner & Manager: allowed read + commercial writes
        foreach ([$ctx['owner'], $ctx['manager']] as $leader) {
            $this->assertTrue($leader->can('view', $po));
            $this->assertTrue($leader->can('view', $invoice));
            $this->assertTrue($leader->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
            $this->assertTrue($leader->can('updateStatus', [$po, PurchaseOrder::STATUS_DISPATCHED]));
            $this->assertTrue($leader->can('reject', $po));
            $this->assertTrue($leader->can('cancel', $po));
            $this->assertTrue($leader->can('create', [Shipment::class, $po]));
            $this->assertTrue($leader->can('generate', [Invoice::class, $po]));
            $this->assertTrue($leader->can('update', $invoice));
            $this->assertTrue($leader->can('participateInDispute', $po));
        }

        // sales_rep (also direct seller_user_id on this org PO): read + dispute initiation ONLY; all writes denied
        $rep = $ctx['salesRep'];
        $this->assertTrue($rep->can('view', $po));
        $this->assertTrue($rep->can('view', $invoice));
        $this->assertTrue($rep->can('participateInDispute', $po));
        $this->assertFalse($rep->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
        $this->assertFalse($rep->can('updateStatus', [$po, PurchaseOrder::STATUS_PROCESSING]));
        $this->assertFalse($rep->can('updateStatus', [$po, PurchaseOrder::STATUS_DISPATCHED]));
        $this->assertFalse($rep->can('reject', $po));
        $this->assertFalse($rep->can('cancel', $po));
        $this->assertFalse($rep->can('create', [Shipment::class, $po]));
        $this->assertFalse($rep->can('generate', [Invoice::class, $po]));
        $this->assertFalse($rep->can('update', $invoice));

        // HTTP enforcement for sales_rep
        $this->actingAs($rep)->post(route('orders.accept', $po->id))->assertStatus(403);
        $this->actingAs($rep)->post(route('orders.invoice.generate', $po->id))->assertStatus(403);

        // Unknown role & outsider (cross-tenant): denied everything
        foreach ([$ctx['unknownRoleUser'], $ctx['outsider']] as $denied) {
            $this->assertFalse($denied->can('view', $po));
            $this->assertFalse($denied->can('view', $invoice));
            $this->assertFalse($denied->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
            $this->assertFalse($denied->can('generate', [Invoice::class, $po]));
            $this->assertFalse($denied->can('participateInDispute', $po));
        }
    }

    public function test_co002_fpo_roles_allow_leadership_and_deny_staff_manager_qa_officer_and_outsiders(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $fpoAdmin = User::factory()->create(['role' => 'fpo']);
        $fpoCeo = User::factory()->create(['role' => 'fpo']);
        $fpoBoard = User::factory()->create(['role' => 'fpo']);
        $fpoStaff = User::factory()->create(['role' => 'fpo']);
        $fpoManager = User::factory()->create(['role' => 'fpo']);
        $fpoQa = User::factory()->create(['role' => 'fpo']);
        $outsider = User::factory()->create(['role' => 'fpo']);

        $fpo = FpoOrganization::create([
            'name' => 'Phase2 FPO Org',
            'slug' => 'p2-fpo-'.uniqid(),
            'organization_type' => 'FPC',
            'registration_number' => 'REG-P2-'.uniqid(),
            'incorporation_year' => 2022,
            'registered_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoAdmin->name,
            'contact_email' => $fpoAdmin->email,
            'contact_phone' => '9876540002',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);

        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoAdmin->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoCeo->id, 'role_in_fpo' => 'ceo', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoBoard->id, 'role_in_fpo' => 'board_director', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoStaff->id, 'role_in_fpo' => 'staff', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoManager->id, 'role_in_fpo' => 'manager', 'is_primary' => false]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $fpoQa->id, 'role_in_fpo' => 'qa_officer', 'is_primary' => false]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-FPO-'.uniqid(),
            'buyer_id' => $buyer->id,
            'seller_user_id' => $fpoStaff->id, // Direct seller_user_id on FPO PO must NOT grant write authority
            'seller_type' => 'fpo',
            'fpo_organization_id' => $fpo->id,
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 30000,
            'total_amount' => 30000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-FPO-'.uniqid(),
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $fpoStaff->id,
            'fpo_organization_id' => $fpo->id,
            'item_description' => 'Cotton',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 60,
            'subtotal' => 30000,
            'tax_amount' => 0,
            'total_amount' => 30000,
            'status' => Invoice::STATUS_ISSUED,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15),
        ]);

        // admin, ceo, board_director: allowed read + commercial writes
        foreach ([$fpoAdmin, $fpoCeo, $fpoBoard] as $leader) {
            $this->assertTrue($leader->can('view', $po));
            $this->assertTrue($leader->can('view', $invoice));
            $this->assertTrue($leader->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
            $this->assertTrue($leader->can('updateStatus', [$po, PurchaseOrder::STATUS_DISPATCHED]));
            $this->assertTrue($leader->can('create', [Shipment::class, $po]));
            $this->assertTrue($leader->can('generate', [Invoice::class, $po]));
            $this->assertTrue($leader->can('update', $invoice));
        }

        // staff (also seller_user_id): read ONLY; denied commercial writes & dispute writes
        $this->assertTrue($fpoStaff->can('view', $po));
        $this->assertTrue($fpoStaff->can('view', $invoice));
        $this->assertFalse($fpoStaff->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
        $this->assertFalse($fpoStaff->can('create', [Shipment::class, $po]));
        $this->assertFalse($fpoStaff->can('generate', [Invoice::class, $po]));
        $this->assertFalse($fpoStaff->can('update', $invoice));
        $this->assertFalse($fpoStaff->can('participateInDispute', $po));

        // Unapproved/inconsistent roles (manager, qa_officer) and outsider: denied
        foreach ([$fpoManager, $fpoQa, $outsider] as $denied) {
            $this->assertFalse($denied->can('view', $po));
            $this->assertFalse($denied->can('view', $invoice));
            $this->assertFalse($denied->can('updateStatus', [$po, PurchaseOrder::STATUS_CONFIRMED]));
            $this->assertFalse($denied->can('generate', [Invoice::class, $po]));
        }
    }

    public function test_co007_submit_for_review_rejects_unauthenticated_demo_role_and_allows_owner(): void
    {
        $owner = User::factory()->create(['role' => 'farmer']);
        $other = User::factory()->create(['role' => 'farmer']);
        $crop = Crop::create([
            'en_name' => 'Wheat',
            'hi_name' => 'गेहूं',
            'gu_name' => 'ઘઉં',
            'slug' => 'wheat-co007',
            'category' => 'Cereals',
            'season' => 'Rabi',
            'optimal_temp' => '15-25°C',
        ]);
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-CO007-01',
            'farmer_id' => $owner->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 100,
            'unit' => 'kg',
            'quantity_in_kg' => 100,
            'available_quantity_kg' => 100,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->toDateString(),
            'status' => ProduceLot::STATUS_DRAFT,
        ]);

        // Unauthenticated demo_role session cannot reach or bypass submitForReview
        $this->withSession(['demo_role' => 'farmer'])
            ->post(route('farmer.lots.submit', $lot->id))
            ->assertRedirect(route('login'));

        // Unrelated farmer gets 403
        $this->actingAs($other)
            ->post(route('farmer.lots.submit', $lot->id))
            ->assertStatus(403);

        // Owning farmer succeeds
        $this->actingAs($owner)
            ->post(route('farmer.lots.submit', $lot->id))
            ->assertRedirect();
    }

    public function test_fin001_fin002_advance_only_allocation_counterparty_refund_and_cancelled_guards(): void
    {
        $ctx = $this->createSupplierOrgContext();
        $po = $ctx['po'];
        $inv1 = $ctx['invoice'];
        $buyer = $ctx['buyer'];
        $owner = $ctx['owner'];
        $salesRep = $ctx['salesRep'];
        $outsider = $ctx['outsider'];

        $inv2 = Invoice::create([
            'invoice_number' => 'INV-FIN-2',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $owner->id,
            'supplier_organization_id' => $ctx['org']->id,
            'item_description' => 'Batch 2',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'status' => Invoice::STATUS_ISSUED,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        // Direct invoice-linked payment CANNOT be allocated to another invoice (FIN-001)
        $directPayment = CommercialPayment::create([
            'payment_number' => 'PAY-DIRECT-01',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $inv1->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $salesRep->id,
            'amount' => 5000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-DIR-01',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        $finance = app(FinancialReconciliationService::class);
        try {
            $finance->allocatePayment($directPayment, $inv2, 100000);
            $this->fail('Expected ValidationException when allocating non-advance payment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment', $e->errors());
        }

        // Advance payment (invoice_id = null) from another buyer CANNOT be allocated (FIN-002)
        $foreignAdvance = CommercialPayment::create([
            'payment_number' => 'PAY-FOREIGN-ADV',
            'transaction_type' => 'advance',
            'is_advance' => true,
            'invoice_id' => null,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $outsider->id,
            'recipient_user_id' => $salesRep->id,
            'amount' => 5000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-FOR-01',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        try {
            $finance->allocatePayment($foreignAdvance, $inv2, 100000);
            $this->fail('Expected ValidationException for cross-counterparty allocation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment', $e->errors());
        }

        // Sales rep & outsider blocked by policy (403)
        $advance = CommercialPayment::create([
            'payment_number' => 'PAY-ADV-OK',
            'transaction_type' => 'advance',
            'is_advance' => true,
            'invoice_id' => null,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $owner->id,
            'amount' => 5000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-ADV-OK',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($salesRep)
            ->post(route('payments.allocate', $advance->id), ['invoice_id' => $inv2->id, 'amount' => 1000])
            ->assertStatus(403);

        // Refunded advance amount cannot be allocated
        $admin = User::factory()->create(['role' => 'admin']);
        $finance->recordCompensatingRefundOrReversal($advance, $admin, 'refund', 400000, 'Partial advance refund');
        try {
            $finance->allocatePayment($advance, $inv2, 200000);
            $this->fail('Expected ValidationException when allocating refunded advance balance.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        // Cancelled invoice cannot receive allocations
        $inv2->update(['status' => Invoice::STATUS_CANCELLED]);
        try {
            $finance->allocatePayment($advance, $inv2->fresh(), 50000);
            $this->fail('Expected ValidationException when allocating to cancelled invoice.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('invoice', $e->errors());
        }
    }

    public function test_fin003_fin004_fin005_fin006_adjustments_self_refund_verify_race_and_reopen(): void
    {
        Notification::fake();
        $ctx = $this->createSupplierOrgContext();
        $po = $ctx['po'];
        $invoice = $ctx['invoice'];
        $buyer = $ctx['buyer'];
        $owner = $ctx['owner'];
        $salesRep = $ctx['salesRep'];
        $admin = User::factory()->create(['role' => 'admin']);

        // FIN-003: sales_rep blocked (403); owner request stays 'issued', cannot self-approve, buyer approves -> applied
        $this->actingAs($salesRep)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => 'credit_note',
                'amount' => 500,
                'reason' => 'Unauthorized rep adjustment',
            ])
            ->assertStatus(403);

        $this->actingAs($owner)
            ->post(route('invoices.adjustments.store', $invoice->id), [
                'adjustment_type' => 'credit_note',
                'amount' => 1000,
                'reason' => 'Agreed credit note',
            ])
            ->assertRedirect();

        $adj = InvoiceAdjustment::where('invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame('issued', $adj->status);
        $this->assertEquals(500000, $invoice->fresh()->adjustedTotalPaise()); // Not yet applied

        // Self-approval blocked (403)
        $this->actingAs($owner)->post(route('invoices.adjustments.approve', $adj->id))->assertStatus(403);

        // Counterparty approval applies adjustment
        $this->actingAs($buyer)->post(route('invoices.adjustments.approve', $adj->id))->assertRedirect();
        $this->assertSame('applied', $adj->fresh()->status);
        $this->assertEquals(400000, $invoice->fresh()->adjustedTotalPaise());

        // FIN-005: payment verification uses adjustedTotalPaise() (Rs 4,000), blocks duplicate verify, and notifies refreshed model
        $pendingPay = CommercialPayment::create([
            'payment_number' => 'PAY-FIN5-01',
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoice->id,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $owner->id,
            'amount' => 4000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-FIN5-01',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('payments.verify', $pendingPay->id), ['decision' => 'verify'])
            ->assertRedirect();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // Duplicate verify on already-verified payment rejected (403 by policy / ValidationException post-lock)
        $this->actingAs($admin)
            ->post(route('payments.verify', $pendingPay->id), ['decision' => 'reject', 'rejection_reason' => 'Stale race'])
            ->assertStatus(403);

        // FIN-006: Debit note reopens STATUS_PAID invoice, and cancelled invoices are excluded from order reconciliation
        $debitNote = app(FinancialReconciliationService::class)->issueAdjustment(
            $invoice->fresh(),
            $admin,
            InvoiceAdjustment::TYPE_DEBIT_NOTE,
            50000,
            'Additional freight charge'
        );
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        app(FinancialReconciliationService::class)->approveAdjustment($debitNote, $buyer);
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->fresh()->status);

        $cancelledInv = Invoice::create([
            'invoice_number' => 'INV-CANCELLED-01',
            'purchase_order_id' => $po->id,
            'buyer_id' => $buyer->id,
            'seller_user_id' => $owner->id,
            'supplier_organization_id' => $ctx['org']->id,
            'item_description' => 'Cancelled',
            'quantity' => 10,
            'unit' => 'kg',
            'unit_price' => 100,
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'status' => Invoice::STATUS_CANCELLED,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        $summary = app(FinancialReconciliationService::class)->getOrderReconciliationSummary($po);
        $this->assertEquals(500000, $summary['invoiced_paise']); // Excludes Rs 1,000 cancelled invoice

        // FIN-004: Payer cannot self-refund (403); advance payment refund (invoice_id = null) redirects cleanly
        $this->actingAs($buyer)
            ->post(route('payments.compensate', $pendingPay->id), [
                'transaction_type' => 'refund',
                'amount' => 500,
                'reason' => 'Buyer self-refund attempt',
            ])
            ->assertStatus(403);

        $advance = CommercialPayment::create([
            'payment_number' => 'PAY-ADV-NULL-01',
            'transaction_type' => 'advance',
            'is_advance' => true,
            'invoice_id' => null,
            'purchase_order_id' => $po->id,
            'payer_user_id' => $buyer->id,
            'recipient_user_id' => $owner->id,
            'amount' => 2000,
            'payment_method' => 'neft',
            'transaction_reference' => 'UTR-ADV-NULL',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('payments.compensate', $advance->id), [
                'transaction_type' => 'refund',
                'amount' => 500,
                'reason' => 'Refund unused advance',
            ])
            ->assertRedirect(route('orders.show', $po->id));
    }

    public function test_dis001_dispute_resolution_enforces_authority_no_self_resolve_and_no_reresolve(): void
    {
        $ctx = $this->createSupplierOrgContext();
        $po = $ctx['po'];
        $buyer = $ctx['buyer'];
        $owner = $ctx['owner'];
        $salesRep = $ctx['salesRep'];
        $outsider = $ctx['outsider'];

        $disputeService = app(DisputeService::class);
        $dispute = $disputeService->openDispute($po, $buyer, [
            'category' => 'quality',
            'claimed_amount_paise' => 150000,
            'notes' => 'Quality variance on delivery',
        ]);

        // sales_rep can view/escalate, CANNOT resolve (403)
        $this->actingAs($salesRep)->get(route('disputes.show', $dispute->id))->assertOk();
        $this->actingAs($salesRep)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 0,
                'resolution_summary' => 'Rep unauthorized close',
            ])
            ->assertStatus(403);

        // Initiator (buyer) cannot unilaterally self-resolve (403)
        $this->actingAs($buyer)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 150000,
                'resolution_summary' => 'Buyer self resolve',
            ])
            ->assertStatus(403);

        // Outsider cannot view or resolve (403)
        $this->actingAs($outsider)->get(route('disputes.show', $dispute->id))->assertStatus(403);
        $this->actingAs($outsider)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 0,
                'resolution_summary' => 'Outsider resolve',
            ])
            ->assertStatus(403);

        // Authorized opposing seller leader (owner) resolves and UI field resolved_amount_paise persists
        $this->actingAs($owner)
            ->get(route('disputes.show', $dispute->id))
            ->assertOk()
            ->assertSee('name="resolved_amount_paise"', false);

        $this->actingAs($owner)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 125000,
                'resolution_summary' => 'Agreed Rs 1,250 settlement',
            ])
            ->assertRedirect();

        $dispute->refresh();
        $this->assertSame(Dispute::STATUS_RESOLVED, $dispute->status);
        $this->assertSame(125000, $dispute->resolved_amount_paise);

        // Re-resolving already resolved dispute is blocked
        $this->actingAs($owner)
            ->post(route('disputes.resolve', $dispute->id), [
                'resolved_amount_paise' => 0,
                'resolution_summary' => 'Re-resolve attempt',
            ])
            ->assertStatus(403);
    }
}

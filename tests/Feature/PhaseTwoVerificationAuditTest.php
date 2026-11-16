<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Distributor;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\PaymentStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoVerificationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyer;

    protected User $seller;

    protected User $stranger;

    protected User $admin;

    protected SupplierOrganization $supplierOrg;

    protected PurchaseOrder $order;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->admin = User::where('role', 'admin')->first() ?? User::create([
            'name' => 'Admin Auditor',
            'email' => 'admin.audit@nxtperson.farm',
            'phone' => '9825111111',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $this->buyer = User::create([
            'name' => 'Audit Buyer',
            'email' => 'buyer.audit@nxtperson.farm',
            'phone' => '9825222222',
            'role' => 'buyer',
            'district' => 'Ahmedabad',
            'password' => bcrypt('password123'),
        ]);

        $this->seller = User::create([
            'name' => 'Audit Seller Farmer',
            'email' => 'seller.audit@nxtperson.farm',
            'phone' => '9825333333',
            'role' => 'farmer',
            'district' => 'Rajkot',
            'password' => bcrypt('password123'),
        ]);

        $this->stranger = User::create([
            'name' => 'Unrelated User',
            'email' => 'stranger.audit@nxtperson.farm',
            'phone' => '9825444444',
            'role' => 'buyer',
            'district' => 'Surat',
            'password' => bcrypt('password123'),
        ]);

        $this->supplierOrg = SupplierOrganization::create([
            'name' => 'Kisan Inputs Ltd',
            'slug' => 'kisan-inputs-ltd',
            'category' => 'seeds',
            'description' => 'Commercial hybrid seed farm.',
            'gst_number' => '24AAAAA0000A1Z5',
            'license_number' => 'SEEDS/GJ/001',
            'authorized_representative_name' => 'Kisan Rep',
            'contact_email' => 'rep@kisaninputs.com',
            'contact_phone' => '9825555555',
            'operating_address' => 'GIDC Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        $this->order = PurchaseOrder::create([
            'po_number' => 'PO-AUDIT-001',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Organic Wheat Lot',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 50.00,
            'subtotal' => 50000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 0.00,
            'total_amount' => 52000.00,
            'delivery_address' => 'Ahmedabad APMC',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-AUDIT-001',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Organic Wheat Lot',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 50.00,
            'subtotal' => 50000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 0.00,
            'total_amount' => 52000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);
    }

    /**
     * Audit Check 1: Invoice ownership and access control (Buyer, Seller, Admin allowed; Strangers 403).
     */
    public function test_invoice_access_authorization(): void
    {
        // Buyer can view
        $this->actingAs($this->buyer);
        $this->get(route('invoices.show', $this->invoice->id))->assertOk();
        $this->get(route('invoices.print', $this->invoice->id))->assertOk();

        // Seller can view
        $this->actingAs($this->seller);
        $this->get(route('invoices.show', $this->invoice->id))->assertOk();
        $this->get(route('invoices.print', $this->invoice->id))->assertOk();

        // Admin can view
        $this->actingAs($this->admin);
        $this->get(route('invoices.show', $this->invoice->id))->assertOk();
        $this->get(route('invoices.print', $this->invoice->id))->assertOk();

        // Stranger is blocked (403 Forbidden)
        $this->actingAs($this->stranger);
        $this->get(route('invoices.show', $this->invoice->id))->assertForbidden();
        $this->get(route('invoices.print', $this->invoice->id))->assertForbidden();
    }

    /**
     * Audit Check 2: Invoice generation is idempotent (Duplicate invoices cannot be created).
     */
    public function test_duplicate_invoice_generation_prevented(): void
    {
        $this->actingAs($this->buyer);

        // Attempting to generate invoice for order that already has active invoice
        $response = $this->post(route('orders.invoice.generate', $this->order->id));
        $response->assertRedirect(route('invoices.show', $this->invoice->id));

        // Invoices count for this order must remain exactly 1
        $this->assertEquals(1, Invoice::where('purchase_order_id', $this->order->id)->count());
    }

    /**
     * Audit Check 3: Financial Calculations & Decimal Precision on Invoices.
     */
    public function test_invoice_financial_calculations(): void
    {
        $this->assertEquals(52000.00, (float) $this->invoice->total_amount);
        $this->assertEquals(0.00, $this->invoice->totalVerifiedPaid());
        $this->assertEquals(52000.00, $this->invoice->balanceDue());
        $this->assertFalse($this->invoice->isPaid());
    }

    /**
     * Audit Check 4: Payment Submission by Buyer.
     */
    public function test_buyer_can_submit_payment_reference(): void
    {
        Notification::fake();
        $this->actingAs($this->buyer);

        $file = UploadedFile::fake()->create('rtgs_receipt.pdf', 300, 'application/pdf');

        $response = $this->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => 25000.00,
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS1122334455',
            'payment_date' => now()->toDateString(),
            'proof_document' => $file,
            'notes' => 'First partial installment via RTGS',
        ]);

        $response->assertRedirect(route('invoices.show', $this->invoice->id));

        $payment = CommercialPayment::where('invoice_id', $this->invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('RTGS1122334455', $payment->transaction_reference);
        $this->assertEquals(25000.00, (float) $payment->amount);
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->status);

        // Outstanding balance must NOT decrease until payment is verified
        $this->assertEquals(0.00, $this->invoice->fresh()->totalVerifiedPaid());
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());

        // Invoice status reflects pending verification
        $this->assertEquals(Invoice::PAYMENT_PENDING, $this->invoice->fresh()->payment_status);

        Notification::assertSentTo($this->seller, PaymentStatusNotification::class);
    }

    /**
     * Audit Check 5: Buyer CANNOT verify their own payment (Strict Separation of Duties).
     */
    public function test_buyer_cannot_verify_own_payment(): void
    {
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-001',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 20000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-001',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($this->buyer);
        $response = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);

        // Must be rejected with 403 Forbidden
        $response->assertForbidden();
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->fresh()->status);
    }

    /**
     * Audit Check 6: Unrelated seller CANNOT verify another seller's payment.
     */
    public function test_unauthorized_seller_cannot_verify_payment(): void
    {
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-002',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 20000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-002',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($this->stranger);
        $response = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);

        $response->assertForbidden();
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->fresh()->status);
    }

    /**
     * Audit Check 7: Multiple Partial Payments and Accurate Reconciliation.
     */
    public function test_multiple_partial_payments_and_full_settlement(): void
    {
        // 1. First partial payment: 30,000
        $p1 = CommercialPayment::create([
            'payment_number' => 'PAY-PARTIAL-1',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 30000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-P1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Seller verifies first partial payment
        $this->actingAs($this->seller);
        $this->post(route('payments.verify', $p1->id), ['decision' => 'verify'])->assertRedirect();

        $this->invoice->refresh();
        $this->assertEquals(CommercialPayment::STATUS_VERIFIED, $p1->fresh()->status);
        $this->assertEquals(30000.00, $this->invoice->totalVerifiedPaid());
        $this->assertEquals(22000.00, $this->invoice->balanceDue());
        $this->assertEquals(Invoice::STATUS_PARTIALLY_PAID, $this->invoice->status);
        $this->assertFalse($this->invoice->isPaid());

        // 2. Second partial payment: 22,000 (completes full settlement)
        $p2 = CommercialPayment::create([
            'payment_number' => 'PAY-PARTIAL-2',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 22000.00,
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'RTGS-P2',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->post(route('payments.verify', $p2->id), ['decision' => 'verify'])->assertRedirect();

        $this->invoice->refresh();
        $this->order->refresh();

        $this->assertEquals(52000.00, $this->invoice->totalVerifiedPaid());
        $this->assertEquals(0.00, $this->invoice->balanceDue());
        $this->assertEquals(Invoice::STATUS_PAID, $this->invoice->status);
        $this->assertEquals(Invoice::PAYMENT_PAID, $this->invoice->payment_status);
        $this->assertTrue($this->invoice->isPaid());
        $this->assertEquals(PurchaseOrder::PAYMENT_PAID_OFFLINE, $this->order->payment_status);
    }

    /**
     * Audit Check 8: Rejected Payments Do NOT Reduce Outstanding Balance.
     */
    public function test_rejected_payments_do_not_reduce_balance(): void
    {
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-REJECT-001',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 52000.00,
            'payment_method' => CommercialPayment::METHOD_CHEQUE,
            'transaction_reference' => 'BOUNCED-CHQ-123',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($this->seller);
        $response = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'reject',
            'rejection_reason' => 'Cheque returned with signature mismatch.',
        ]);

        $response->assertRedirect();
        $this->assertEquals(CommercialPayment::STATUS_REJECTED, $payment->fresh()->status);
        $this->assertEquals('Cheque returned with signature mismatch.', $payment->fresh()->rejection_reason);

        // Balance due must remain 100% outstanding
        $this->assertEquals(0.00, $this->invoice->fresh()->totalVerifiedPaid());
        $this->assertEquals(52000.00, $this->invoice->fresh()->balanceDue());
    }

    /**
     * Audit Check 9: Duplicate Verification Prevention (Cannot verify an already verified payment).
     */
    public function test_payment_cannot_be_verified_twice(): void
    {
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-ONCE-001',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 10000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-ONCE',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($this->seller);
        $firstVerify = $this->post(route('payments.verify', $payment->id), ['decision' => 'verify']);
        $firstVerify->assertRedirect();
        $this->assertEquals(CommercialPayment::STATUS_VERIFIED, $payment->fresh()->status);

        // Second verification attempt must be blocked by policy (403 Forbidden)
        $secondVerify = $this->post(route('payments.verify', $payment->id), ['decision' => 'verify']);
        $secondVerify->assertForbidden();
    }

    /**
     * Audit Check 10: Private Payment Proof Streaming Authorization.
     */
    public function test_payment_proof_streaming_security(): void
    {
        $path = 'private/payment_proofs/audit_secret_receipt.pdf';
        Storage::put($path, 'Confidential bank deposit slip contents');

        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-PROOF-001',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => 10000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'NEFT-PROOF',
            'payment_date' => now()->toDateString(),
            'proof_document_path' => $path,
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Buyer can stream proof
        $this->actingAs($this->buyer);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        // Seller can stream proof
        $this->actingAs($this->seller);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        // Admin can stream proof
        $this->actingAs($this->admin);
        $this->get(route('payments.proof', $payment->id))->assertOk();

        // Stranger is blocked (403 Forbidden)
        $this->actingAs($this->stranger);
        $this->get(route('payments.proof', $payment->id))->assertForbidden();
    }

    /**
     * Audit Check 11: Distributor Lookup API Security and Pincode Validation.
     */
    public function test_distributor_api_validation_and_leakage(): void
    {
        Distributor::create([
            'name' => 'Mehsana Fertilizer Depo',
            'business_name' => 'Mehsana Agro Inputs Pvt Ltd',
            'license_number' => 'DIST/GJ/2026/888',
            'district' => 'Mehsana',
            'taluka' => 'Kadi',
            'address' => 'Near Railway Crossing, Kadi',
            'pincode' => '382715',
            'phone' => '9825999999',
            'authorized_categories' => ['fertilizer'],
            'is_verified' => true,
            'is_active' => true,
        ]);

        // Valid 6-digit query
        $response = $this->getJson(route('api.distributors.lookup', ['pincode' => '382715']));
        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Mehsana Fertilizer Depo');

        // Invalid pincode formats
        $this->getJson(route('api.distributors.lookup', ['pincode' => '38271']))->assertStatus(422);
        $this->getJson(route('api.distributors.lookup', ['pincode' => '3827155']))->assertStatus(422);
        $this->getJson(route('api.distributors.lookup', ['pincode' => 'ABCDEF']))->assertStatus(422);

        // Security check: No internal passwords, timestamps, or tokens exposed
        $data = $response->json('data.0');
        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
        $this->assertArrayNotHasKey('created_at', $data);
        $this->assertArrayNotHasKey('updated_at', $data);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ControlledRemediationSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $buyer;

    protected User $unrelatedBuyer;

    protected User $seller;

    protected User $unrelatedSeller;

    protected PurchaseOrder $order;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create test actors
        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin.audit@example.com',
            'phone' => '9999000001',
            'role' => 'admin',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        $this->buyer = User::create([
            'name' => 'Buyer User',
            'email' => 'buyer.audit@example.com',
            'phone' => '9999000002',
            'role' => 'buyer',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        $this->unrelatedBuyer = User::create([
            'name' => 'Unrelated Buyer',
            'email' => 'unrelated.buyer@example.com',
            'phone' => '9999000003',
            'role' => 'buyer',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        $this->seller = User::create([
            'name' => 'Seller Farmer',
            'email' => 'seller.audit@example.com',
            'phone' => '9999000004',
            'role' => 'farmer',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        $this->unrelatedSeller = User::create([
            'name' => 'Unrelated Seller',
            'email' => 'unrelated.seller@example.com',
            'phone' => '9999000005',
            'role' => 'farmer',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        // 2. Create base order
        $this->order = PurchaseOrder::create([
            'po_number' => 'PO-AUDIT-001',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Organic Shankar Cotton 1000kg',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 70.00,
            'subtotal' => 70000.00,
            'additional_charges' => 0,
            'tax_amount' => 0,
            'total_amount' => 70000.00,
            'delivery_address' => 'Gondal APMC, Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        // 3. Create base invoice
        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-AUDIT-001',
            'purchase_order_id' => $this->order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Organic Shankar Cotton 1000kg',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 70.00,
            'subtotal' => 70000.00,
            'tax_rate_percent' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total_amount' => 70000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);
    }

    // =========================================================================
    // SEC-01: Order Detail Blade View Crash Fix Verification
    // =========================================================================

    public function test_sec_01_order_detail_view_renders_cleanly_for_authorized_parties_in_all_stages(): void
    {
        $stages = [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
        ];

        foreach ($stages as $stage) {
            $this->order->update(['status' => $stage]);

            // Test seller can render page and status form targets orders.status
            $response = $this->actingAs($this->seller)->get(route('orders.show', $this->order->id));
            $response->assertStatus(200);
            $response->assertSee(route('orders.status', $this->order->id), false);
            $response->assertDontSee('orders.update-status', false);

            // Test buyer can view order detail cleanly
            $buyerResponse = $this->actingAs($this->buyer)->get(route('orders.show', $this->order->id));
            $buyerResponse->assertStatus(200);
            $buyerResponse->assertDontSee('orders.update-status', false);
        }
    }

    // =========================================================================
    // SEC-02: Commercial Transaction Routes Require Authentication
    // =========================================================================

    public function test_sec_02_guest_requests_to_commercial_routes_are_redirected_to_login(): void
    {
        $routes = [
            ['GET', route('orders.index')],
            ['GET', route('orders.show', $this->order->id)],
            ['GET', route('invoices.index')],
            ['GET', route('invoices.show', $this->invoice->id)],
            ['GET', route('invoices.print', $this->invoice->id)],
            ['GET', route('rfqs.index')],
            ['GET', route('rfqs.create')],
            ['POST', route('invoices.payments.store', $this->invoice->id)],
        ];

        foreach ($routes as [$method, $uri]) {
            $response = $this->call($method, $uri);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_sec_02_unrelated_authenticated_users_are_forbidden(): void
    {
        // Unrelated buyer cannot view seller's invoice
        $response = $this->actingAs($this->unrelatedBuyer)->get(route('invoices.show', $this->invoice->id));
        $response->assertStatus(403);

        // Unrelated seller cannot view order
        $responseOrder = $this->actingAs($this->unrelatedSeller)->get(route('orders.show', $this->order->id));
        $responseOrder->assertStatus(403);

        // Authorized buyer and seller CAN view
        $this->actingAs($this->buyer)->get(route('invoices.show', $this->invoice->id))->assertStatus(200);
        $this->actingAs($this->seller)->get(route('orders.show', $this->order->id))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('invoices.show', $this->invoice->id))->assertStatus(200);
    }

    // =========================================================================
    // SEC-03: Purchase Order Authorization & Payment Status Injection Removal
    // =========================================================================

    public function test_sec_03_buyer_cannot_execute_seller_fulfillment_transitions(): void
    {
        $this->order->update(['status' => PurchaseOrder::STATUS_CONFIRMED]);

        // Buyer attempts to advance to processing (seller only)
        $response = $this->actingAs($this->buyer)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_PROCESSING,
        ]);
        $response->assertStatus(403);

        // Buyer attempts to advance to dispatched (seller only)
        $response2 = $this->actingAs($this->buyer)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_DISPATCHED,
        ]);
        $response2->assertStatus(403);

        // Order remains confirmed
        $this->assertEquals(PurchaseOrder::STATUS_CONFIRMED, $this->order->fresh()->status);
    }

    public function test_sec_03_seller_can_advance_seller_fulfillment_stages(): void
    {
        $this->order->update(['status' => PurchaseOrder::STATUS_CONFIRMED]);

        // Seller advances confirmed -> processing
        $res = $this->actingAs($this->seller)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_PROCESSING,
        ]);
        $res->assertRedirect(route('orders.show', $this->order->id));
        $this->assertEquals(PurchaseOrder::STATUS_PROCESSING, $this->order->fresh()->status);

        // Seller advances processing -> ready_for_dispatch
        $res2 = $this->actingAs($this->seller)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_READY_FOR_DISPATCH,
        ]);
        $res2->assertRedirect(route('orders.show', $this->order->id));
        $this->assertEquals(PurchaseOrder::STATUS_READY_FOR_DISPATCH, $this->order->fresh()->status);

        // Seller advances ready_for_dispatch -> dispatched
        $res3 = $this->actingAs($this->seller)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_DISPATCHED,
        ]);
        $res3->assertRedirect(route('orders.show', $this->order->id));
        $this->assertEquals(PurchaseOrder::STATUS_DISPATCHED, $this->order->fresh()->status);
    }

    public function test_sec_03_buyer_can_confirm_final_delivery_when_dispatched(): void
    {
        $this->order->update(['status' => PurchaseOrder::STATUS_DISPATCHED]);

        $res = $this->actingAs($this->buyer)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_DELIVERED,
        ]);
        $res->assertRedirect(route('orders.show', $this->order->id));
        $this->assertEquals(PurchaseOrder::STATUS_DELIVERED, $this->order->fresh()->status);
        $this->assertNotNull($this->order->fresh()->actual_delivery_date);
    }

    public function test_sec_03_payment_status_injection_into_order_status_endpoint_is_ignored(): void
    {
        $this->order->update([
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        // Attempt to maliciously inject payment_status = paid_offline into generic status endpoint
        $res = $this->actingAs($this->seller)->post(route('orders.status', $this->order->id), [
            'status' => PurchaseOrder::STATUS_PROCESSING,
            'payment_status' => PurchaseOrder::PAYMENT_PAID_OFFLINE,
        ]);

        $res->assertRedirect();
        $freshOrder = $this->order->fresh();
        $this->assertEquals(PurchaseOrder::STATUS_PROCESSING, $freshOrder->status);
        // payment_status must remain unpaid!
        $this->assertEquals(PurchaseOrder::PAYMENT_UNPAID, $freshOrder->payment_status);
    }

    // =========================================================================
    // SEC-04: Integer-Paise Settlement in Commercial Payment Verification
    // =========================================================================

    public function test_sec_04_payment_verification_uses_integer_paise_settlement(): void
    {
        // Invoice total is 70000.00 (7,000,000 paise)
        // 1. Submit partial payment of 30000.00
        $payment1 = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-001',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '30000.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'UTR-RTGS-001',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Seller verifies payment1 -> invoice becomes partially_paid
        $this->actingAs($this->seller)->post(route('payments.verify', $payment1->id), [
            'decision' => 'verify',
        ])->assertRedirect();

        $freshInvoice = $this->invoice->fresh();
        $this->assertEquals(Invoice::STATUS_PARTIALLY_PAID, $freshInvoice->status);
        $this->assertEquals(Invoice::PAYMENT_PENDING, $freshInvoice->payment_status);

        // 2. Submit remaining payment of 40000.00
        $payment2 = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-002',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '40000.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-NEFT-002',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Seller verifies payment2 -> total is now 70000.00 -> invoice becomes paid
        $this->actingAs($this->seller)->post(route('payments.verify', $payment2->id), [
            'decision' => 'verify',
        ])->assertRedirect();

        $finalInvoice = $this->invoice->fresh();
        $this->assertEquals(Invoice::STATUS_PAID, $finalInvoice->status);
        $this->assertEquals(Invoice::PAYMENT_PAID, $finalInvoice->payment_status);
        $this->assertNotNull($finalInvoice->paid_at);
        $this->assertEquals(PurchaseOrder::PAYMENT_PAID_OFFLINE, $this->order->fresh()->payment_status);
    }

    public function test_sec_04_rejection_of_payment_does_not_settle_invoice(): void
    {
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-REJECT',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '70000.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-REJECT-001',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        $this->actingAs($this->seller)->post(route('payments.verify', $payment->id), [
            'decision' => 'reject',
            'rejection_reason' => 'Bank UTR not received in account statement.',
        ])->assertRedirect();

        $this->assertEquals(CommercialPayment::STATUS_REJECTED, $payment->fresh()->status);
        $this->assertEquals(Invoice::STATUS_ISSUED, $this->invoice->fresh()->status);
        $this->assertEquals(Invoice::PAYMENT_UNPAID, $this->invoice->fresh()->payment_status);
    }

    // =========================================================================
    // SEC-05: Duplicate Commercial Invoice Prevention
    // =========================================================================

    public function test_sec_05_duplicate_invoice_generation_is_prevented_and_idempotent(): void
    {
        // $this->order already has $this->invoice (active)
        $initialCount = Invoice::count();

        // Attempting to generate another invoice returns existing invoice with info flash
        $response = $this->actingAs($this->seller)->post(route('orders.invoice.generate', $this->order->id));
        $response->assertRedirect(route('invoices.show', $this->invoice->id));
        $response->assertSessionHas('info');

        // Invoice count did not increase
        $this->assertEquals($initialCount, Invoice::count());
    }

    public function test_sec_05_cancelled_invoice_can_be_replaced(): void
    {
        // Cancel initial invoice
        $this->invoice->update(['status' => Invoice::STATUS_CANCELLED]);

        // Now generating an invoice succeeds
        $response = $this->actingAs($this->seller)->post(route('orders.invoice.generate', $this->order->id));
        $response->assertRedirect();

        $activeInvoices = $this->order->invoices()->where('status', '!=', Invoice::STATUS_CANCELLED)->get();
        $this->assertCount(1, $activeInvoices);
        $this->assertNotEquals($this->invoice->id, $activeInvoices->first()->id);
    }

    // =========================================================================
    // SEC-06: Payment Transaction Reference Replay Protection
    // =========================================================================

    public function test_sec_06_duplicate_payment_reference_is_rejected(): void
    {
        // Submit first payment with UTR-UNIQUE-999
        $response1 = $this->actingAs($this->buyer)->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '500.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'UTR-UNIQUE-999',
            'payment_date' => now()->toDateString(),
        ]);
        $response1->assertRedirect();
        $this->assertDatabaseHas('commercial_payments', [
            'transaction_reference' => 'UTR-UNIQUE-999',
            'status' => CommercialPayment::STATUS_PENDING,
        ]);

        // Attempt to submit duplicate reference on same invoice
        $response2 = $this->actingAs($this->buyer)->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '500.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'UTR-UNIQUE-999',
            'payment_date' => now()->toDateString(),
        ]);
        $response2->assertSessionHasErrors('transaction_reference');

        // Attempt to submit duplicate reference on another invoice
        $order2 = PurchaseOrder::create(array_merge($this->order->toArray(), [
            'po_number' => 'PO-AUDIT-002',
        ]));
        $invoice2 = Invoice::create(array_merge($this->invoice->toArray(), [
            'invoice_number' => 'INV-AUDIT-002',
            'purchase_order_id' => $order2->id,
        ]));

        $response3 = $this->actingAs($this->buyer)->post(route('invoices.payments.store', $invoice2->id), [
            'amount' => '500.00',
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR-UNIQUE-999',
            'payment_date' => now()->toDateString(),
        ]);
        $response3->assertSessionHasErrors('transaction_reference');
    }

    public function test_sec_06_rejected_payment_reference_can_be_resubmitted(): void
    {
        // Submit payment with UTR-RESUBMIT-1
        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-TEST-RESUB',
            'invoice_id' => $this->invoice->id,
            'purchase_order_id' => $this->order->id,
            'payer_user_id' => $this->buyer->id,
            'recipient_user_id' => $this->seller->id,
            'amount' => '500.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'UTR-RESUBMIT-1',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_REJECTED,
            'rejection_reason' => 'Invalid bank branch code.',
        ]);

        // Payer resubmits the same reference after correction
        $response = $this->actingAs($this->buyer)->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '500.00',
            'payment_method' => CommercialPayment::METHOD_RTGS,
            'transaction_reference' => 'UTR-RESUBMIT-1',
            'payment_date' => now()->toDateString(),
        ]);
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_sec_06_cash_payment_permits_null_transaction_reference(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('invoices.payments.store', $this->invoice->id), [
            'amount' => '1000.00',
            'payment_method' => CommercialPayment::METHOD_CASH,
            'payment_date' => now()->toDateString(),
            'notes' => 'Handed cash at Mandi collection counter',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('commercial_payments', [
            'invoice_id' => $this->invoice->id,
            'payment_method' => CommercialPayment::METHOD_CASH,
            'transaction_reference' => null,
        ]);
    }

    // =========================================================================
    // SEC-07: Demo Mode Explicit and Fail-Closed Configuration
    // =========================================================================

    public function test_sec_07_demo_mode_disabled_by_default_rejects_demo_endpoints_with_403(): void
    {
        // Force demo mode to false
        config(['app.demo_mode' => false]);

        // Attempting to switch role in production must be 403 Forbidden
        $response = $this->post(route('demo.switch-role'), ['role' => 'admin']);
        $response->assertStatus(403);

        // Attempting simulated OTP in production must be 403 Forbidden
        $sendResponse = $this->post(route('demo.send-otp'), ['phone' => '9876543210']);
        $sendResponse->assertStatus(403);

        $verifyResponse = $this->post(route('demo.verify-otp'), ['phone' => '9876543210', 'otp' => '123456']);
        $verifyResponse->assertStatus(403);
    }

    public function test_sec_07_demo_mode_enabled_permits_authorized_evaluation(): void
    {
        config(['app.demo_mode' => true]);

        $response = $this->post(route('demo.switch-role'), ['role' => 'farmer']);
        $response->assertRedirect();
        $this->assertAuthenticated();
        $this->assertEquals('farmer', Auth::user()->role);
    }

    // =========================================================================
    // SEC-08: Secure Logout Session Invalidation
    // =========================================================================

    public function test_sec_08_logout_invalidates_session_and_clears_identity(): void
    {
        $this->actingAs($this->buyer);
        $this->assertAuthenticated();

        session(['demo_role' => 'buyer', 'custom_key' => 'secret_val']);

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();

        // Protected commercial routes can no longer be accessed
        $this->get(route('invoices.show', $this->invoice->id))->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Distributor;
use App\Models\FpoOrganization;
use App\Models\Invoice;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\InvoiceGeneratedNotification;
use App\Notifications\QuotationStatusNotification;
use App\Notifications\SupplierEnquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoMarketplaceAndTransactionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyer;

    protected User $farmer;

    protected User $supplierUser;

    protected User $fpoUser;

    protected User $admin;

    protected SupplierOrganization $supplierOrg;

    protected FpoOrganization $fpoOrg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->admin = User::where('role', 'admin')->first() ?? User::create([
            'name' => 'Admin User',
            'email' => 'admin.test@nxtperson.farm',
            'phone' => '9900000001',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $this->buyer = User::create([
            'name' => 'Gujarat Agri Buyer',
            'email' => 'buyer.test@nxtperson.farm',
            'phone' => '9900000002',
            'role' => 'buyer',
            'district' => 'Ahmedabad',
            'password' => bcrypt('password123'),
        ]);

        $this->farmer = User::create([
            'name' => 'Rajkot Cotton Farmer',
            'email' => 'farmer.test@nxtperson.farm',
            'phone' => '9900000003',
            'role' => 'farmer',
            'district' => 'Rajkot',
            'password' => bcrypt('password123'),
        ]);

        $this->supplierUser = User::create([
            'name' => 'Gujarat Seeds Lead',
            'email' => 'supplier.test@nxtperson.farm',
            'phone' => '9900000004',
            'role' => 'supplier',
            'district' => 'Anand',
            'password' => bcrypt('password123'),
        ]);

        $this->supplierOrg = SupplierOrganization::create([
            'name' => 'Gujarat Agro Seed Solutions',
            'slug' => 'gujarat-agro-seed-solutions',
            'category' => 'seeds',
            'description' => 'Certified high-yield hybrid seed developer.',
            'gst_number' => '24ABCDE1234F1Z5',
            'license_number' => 'SEEDS/GJ/2026/099',
            'authorized_representative_name' => 'Gujarat Seeds Lead',
            'contact_email' => 'seeds@gujaratagro.com',
            'contact_phone' => '9900000004',
            'operating_address' => 'Anand GIDC Phase 2',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $this->supplierOrg->users()->attach($this->supplierUser->id, ['role_in_org' => 'admin', 'is_primary_contact' => true]);

        $this->fpoUser = User::create([
            'name' => 'Saurashtra FPO Manager',
            'email' => 'fpo.test@nxtperson.farm',
            'phone' => '9900000005',
            'role' => 'fpo',
            'district' => 'Rajkot',
            'password' => bcrypt('password123'),
        ]);

        $this->fpoOrg = FpoOrganization::create([
            'name' => 'Saurashtra Farmers Producer Co',
            'slug' => 'saurashtra-farmers-producer-co',
            'registration_number' => 'FPO/GJ/2026/441',
            'description' => 'Farmer cooperative pool.',
            'registered_address' => 'Gondal Road, Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'Saurashtra FPO Manager',
            'contact_email' => 'contact@saurashtrafpo.org',
            'contact_phone' => '9900000005',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        $this->fpoOrg->authorizedUsers()->attach($this->fpoUser->id, ['role_in_fpo' => 'admin', 'is_primary' => true]);
    }

    /**
     * Test Module A: Marketplace filtering on produce lots.
     */
    public function test_marketplace_filtering_produce_lots(): void
    {
        $lot1 = ProduceLot::create([
            'lot_number' => 'LOT-P2-001',
            'farmer_id' => $this->farmer->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6',
            'quantity' => 2000,
            'unit' => 'kg',
            'quantity_in_kg' => 2000,
            'available_quantity_kg' => 2000,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => '2026-11-01',
            'approved_grade' => 'Good',
            'buyer_sale_price_per_kg' => 85.00,
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
            'published_at' => now(),
        ]);

        $lot2 = ProduceLot::create([
            'lot_number' => 'LOT-P2-002',
            'farmer_id' => $this->farmer->id,
            'crop_slug' => 'banana',
            'variety' => 'Grand Naine',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'district' => 'Anand',
            'pincode' => '388001',
            'harvest_date' => '2026-10-15',
            'approved_grade' => 'Intermediate',
            'buyer_sale_price_per_kg' => 25.00,
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
            'published_at' => now(),
        ]);

        $this->actingAs($this->buyer);

        // Filter by price range
        $response = $this->get(route('buyer.marketplace', ['price_min' => 50, 'price_max' => 100]));
        $response->assertOk();
        $response->assertSee('LOT-P2-001');
        $response->assertDontSee('LOT-P2-002');

        // Filter by min quantity
        $qtyResponse = $this->get(route('buyer.marketplace', ['min_quantity' => 1000]));
        $qtyResponse->assertOk();
        $qtyResponse->assertSee('LOT-P2-001');
        $qtyResponse->assertDontSee('LOT-P2-002');

        // Filter by district
        $distResponse = $this->get(route('buyer.marketplace', ['district' => 'Anand']));
        $distResponse->assertOk();
        $distResponse->assertSee('LOT-P2-002');
        $distResponse->assertDontSee('LOT-P2-001');
    }

    /**
     * Test Module B: Supplier Directory & Public Profiles.
     */
    public function test_supplier_directory_and_enquiry_workflow(): void
    {
        Notification::fake();

        // Create unapproved supplier (should be hidden from public directory)
        $unapprovedOrg = SupplierOrganization::create([
            'name' => 'Pending Supplier Corp',
            'slug' => 'pending-supplier-corp',
            'category' => 'fertilizer',
            'authorized_representative_name' => 'Pending Rep',
            'contact_email' => 'pending@corp.com',
            'contact_phone' => '9900000099',
            'operating_address' => 'GIDC Surat Phase 1',
            'district' => 'Surat',
            'verification_status' => SupplierOrganization::STATUS_PENDING,
        ]);

        $this->actingAs($this->buyer);

        // Directory index
        $indexResponse = $this->get(route('suppliers.directory'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Gujarat Agro Seed Solutions');
        $indexResponse->assertDontSee('Pending Supplier Corp');

        // Show view
        $showResponse = $this->get(route('suppliers.directory.show', $this->supplierOrg->slug));
        $showResponse->assertOk();
        $showResponse->assertSee('Gujarat Agro Seed Solutions');
        $showResponse->assertSee('GST &amp; License Verified', false);

        // Submit commercial enquiry
        $enquiryResponse = $this->post(route('suppliers.enquiries.store', $this->supplierOrg->slug), [
            'subject' => 'Need 500 bags of certified hybrid seeds',
            'message' => 'Please provide quotation for Rajkot district delivery by end of month.',
            'target_quantity' => 500,
            'target_unit' => 'bags',
        ]);

        $enquiryResponse->assertRedirect();
        $this->assertDatabaseHas('supplier_enquiries', [
            'supplier_organization_id' => $this->supplierOrg->id,
            'buyer_id' => $this->buyer->id,
            'subject' => 'Need 500 bags of certified hybrid seeds',
            'target_quantity' => 500,
            'status' => 'open',
        ]);

        Notification::assertSentTo($this->supplierUser, SupplierEnquiryNotification::class);
    }

    /**
     * Test Module D: Quotation Rejection Workflow.
     */
    public function test_buyer_can_reject_quotation(): void
    {
        Notification::fake();

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-P2-001',
            'buyer_id' => $this->buyer->id,
            'item_type' => 'produce',
            'title' => 'Need 10 Tonnes Cotton',
            'quantity' => 10000,
            'unit' => 'kg',
            'delivery_district' => 'Ahmedabad',
            'target_delivery_date' => now()->addDays(10),
            'status' => Rfq::STATUS_OPEN,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QT-P2-001',
            'rfq_id' => $rfq->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'quoted_quantity' => 10000,
            'unit' => 'kg',
            'unit_price' => 80.00,
            'subtotal' => 800000,
            'total_amount' => 800000,
            'estimated_delivery_date' => now()->addDays(5),
            'valid_until' => now()->addDays(15),
            'status' => Quotation::STATUS_PENDING,
        ]);

        // Non-buyer cannot reject (farmer attempts to reject own or other's quote)
        $this->actingAs($this->farmer);
        $forbiddenResponse = $this->post(route('quotations.reject', $quotation->id), [
            'reason' => 'Unauthorized rejection',
        ]);
        $forbiddenResponse->assertForbidden();

        // RFQ Buyer rejects quote
        $this->actingAs($this->buyer);
        $rejectResponse = $this->post(route('quotations.reject', $quotation->id), [
            'reason' => 'Price quoted is above current mandi benchmark.',
        ]);

        $rejectResponse->assertRedirect();
        $this->assertEquals(Quotation::STATUS_DECLINED, $quotation->fresh()->status);
        $this->assertEquals('Price quoted is above current mandi benchmark.', $quotation->fresh()->rejection_reason);

        Notification::assertSentTo($this->farmer, QuotationStatusNotification::class);
    }

    /**
     * Test Module F: Invoice generation and duplicate prevention.
     */
    public function test_invoice_generation_and_duplicate_prevention(): void
    {
        Notification::fake();

        $order = PurchaseOrder::create([
            'po_number' => 'PO-P2-001',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Grade A Cotton Lot',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 80.00,
            'subtotal' => 80000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 0.00,
            'total_amount' => 82000.00,
            'delivery_address' => 'Sanand, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->actingAs($this->buyer);

        // Generate Invoice
        $genResponse = $this->post(route('orders.invoice.generate', $order->id));
        $genResponse->assertRedirect();

        $invoice = Invoice::where('purchase_order_id', $order->id)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(82000.00, (float) $invoice->total_amount);
        $this->assertEquals(Invoice::STATUS_ISSUED, $invoice->status);
        $this->assertEquals(Invoice::PAYMENT_UNPAID, $invoice->payment_status);

        Notification::assertSentTo($this->buyer, InvoiceGeneratedNotification::class);

        // Duplicate invoice generation should redirect to existing invoice and not create duplicate
        $dupResponse = $this->post(route('orders.invoice.generate', $order->id));
        $dupResponse->assertRedirect(route('invoices.show', $invoice->id));
        $this->assertEquals(1, Invoice::where('purchase_order_id', $order->id)->count());

        // View invoice detail and print view
        $viewResponse = $this->get(route('invoices.show', $invoice->id));
        $viewResponse->assertOk();
        $viewResponse->assertSee($invoice->invoice_number);
        $viewResponse->assertSee('82,000.00');

        $printResponse = $this->get(route('invoices.print', $invoice->id));
        $printResponse->assertOk();
        $printResponse->assertSee('Commercial Tax Invoice');
    }

    /**
     * Test Module G: Offline Payment Reference Submission and Settlement.
     */
    public function test_commercial_offline_payment_and_verification(): void
    {
        Notification::fake();

        $order = PurchaseOrder::create([
            'po_number' => 'PO-P2-002',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Wheat Bulk Consignment',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 30.00,
            'subtotal' => 30000.00,
            'total_amount' => 30000.00,
            'delivery_address' => 'Naroda, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-P2-002',
            'purchase_order_id' => $order->id,
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_description' => 'Wheat Bulk Consignment',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 30.00,
            'subtotal' => 30000.00,
            'total_amount' => 30000.00,
            'status' => Invoice::STATUS_ISSUED,
            'payment_status' => Invoice::PAYMENT_UNPAID,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        // Buyer records offline payment reference
        $this->actingAs($this->buyer);
        $file = UploadedFile::fake()->create('bank_receipt.pdf', 200, 'application/pdf');

        $payResponse = $this->post(route('invoices.payments.store', $invoice->id), [
            'amount' => 30000.00,
            'payment_method' => CommercialPayment::METHOD_NEFT,
            'transaction_reference' => 'UTR998877665544',
            'payment_date' => now()->toDateString(),
            'proof_document' => $file,
            'notes' => 'SBI NEFT transfer from corporate account',
        ]);

        $payResponse->assertRedirect();

        $payment = CommercialPayment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(CommercialPayment::STATUS_PENDING, $payment->status);
        $this->assertEquals('UTR998877665544', $payment->transaction_reference);
        $this->assertNotNull($payment->proof_document_path);

        $this->assertEquals(Invoice::PAYMENT_PENDING, $invoice->fresh()->payment_status);
        $this->assertEquals(PurchaseOrder::PAYMENT_PENDING, $order->fresh()->payment_status);

        // Seller verifies payment
        $this->actingAs($this->farmer);
        $verifyResponse = $this->post(route('payments.verify', $payment->id), [
            'decision' => 'verify',
        ]);

        $verifyResponse->assertRedirect();
        $this->assertEquals(CommercialPayment::STATUS_VERIFIED, $payment->fresh()->status);
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertEquals(Invoice::PAYMENT_PAID, $invoice->fresh()->payment_status);
        $this->assertEquals(PurchaseOrder::PAYMENT_PAID_OFFLINE, $order->fresh()->payment_status);

        // Test proof document streaming
        $proofResponse = $this->get(route('payments.proof', $payment->id));
        $proofResponse->assertOk();

        // Stranger should be denied
        $stranger = User::create([
            'name' => 'Stranger User',
            'email' => 'stranger@demo.com',
            'phone' => '9900000098',
            'role' => 'farmer',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($stranger);
        $this->get(route('payments.proof', $payment->id))->assertForbidden();
    }

    /**
     * Test Module H: Distributor Lookup JSON API.
     */
    public function test_distributor_lookup_json_api(): void
    {
        $distributor = Distributor::create([
            'name' => 'Patel Agro Kendra',
            'business_name' => 'Patel Agro Chemicals Ltd',
            'license_number' => 'DIST/GJ/2026/101',
            'district' => 'Rajkot',
            'taluka' => 'Gondal',
            'address' => 'Near Marketing Yard, Gondal',
            'pincode' => '360399',
            'phone' => '9825000001',
            'authorized_categories' => ['fertilizer', 'seeds'],
            'is_verified' => true,
            'is_active' => true,
        ]);

        // 1. Valid lookup by pincode
        $response = $this->getJson(route('api.distributors.lookup', ['pincode' => '360399']));
        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'total' => 1,
        ]);
        $response->assertJsonFragment(['license_number' => 'DIST/GJ/2026/101']);

        // 2. Invalid pincode format (e.g. 5 digits) returns 422
        $invalidResponse = $this->getJson(route('api.distributors.lookup', ['pincode' => '12345']));
        $invalidResponse->assertStatus(422);
        $invalidResponse->assertJson(['success' => false]);

        // 3. Honest empty state for unknown location
        $emptyResponse = $this->getJson(route('api.distributors.lookup', ['pincode' => '999999']));
        $emptyResponse->assertOk();
        $emptyResponse->assertJson([
            'success' => true,
            'total' => 0,
            'data' => [],
        ]);

        // 4. Filter by district
        $distResponse = $this->getJson(route('api.distributors.lookup', ['district' => 'Rajkot']));
        $distResponse->assertOk();
        $distResponse->assertJsonFragment(['name' => 'Patel Agro Kendra']);
    }
}

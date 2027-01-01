<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Distributor;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\FinancialReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskK17Batch1VerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_refund_request_idempotency_replays_matching_payload_and_rejects_mismatch(): void
    {
        $payer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $initiator = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $po = \App\Models\PurchaseOrder::create([
            'po_number' => 'PO-IDEM-001',
            'buyer_id' => $payer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_description' => 'Idempotency Test Lot',
            'quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 20,
            'subtotal' => 1000,
            'total_amount' => 1000,
            'delivery_address' => 'Anand',
            'delivery_district' => 'Anand',
            'status' => 'confirmed',
        ]);

        $payment = CommercialPayment::create([
            'payment_number' => 'PAY-IDEM-001',
            'purchase_order_id' => $po->id,
            'payer_user_id' => $payer->id,
            'recipient_user_id' => $seller->id,
            'transaction_type' => 'payment',
            'amount' => '1000.00',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'REF-IDEM-001',
            'payment_date' => now()->toDateString(),
            'status' => CommercialPayment::STATUS_VERIFIED,
            'recorded_by' => $initiator->id,
            'verified_by' => $initiator->id,
            'verified_at' => now(),
        ]);

        $svc = app(FinancialReconciliationService::class);
        $first = $svc->initiateRefundRequest($payment, $initiator, 'refund', 25000, 'Partial damaged lot', null, 'idem-key-k17-1');
        $replay = $svc->initiateRefundRequest($payment, $initiator, 'refund', 25000, 'Partial damaged lot', null, 'idem-key-k17-1');

        $this->assertSame($first->id, $replay->id);
        $this->assertSame(1, RefundRequest::count());

        $mismatchBlocked = false;
        try {
            $svc->initiateRefundRequest($payment, $initiator, 'refund', 50000, 'Different amount', null, 'idem-key-k17-1');
        } catch (ValidationException $e) {
            $mismatchBlocked = isset($e->errors()['idempotency_key']);
        }
        $this->assertTrue($mismatchBlocked);
        $this->assertSame(1, RefundRequest::count());
    }

    public function test_fictional_distributor_directory_filters_and_hides_inactive_rows(): void
    {
        Distributor::create([
            'business_name' => 'Fictional Anand Agro Traders',
            'name' => 'Fictional Contact A',
            'license_number' => 'FIC-ANAND-001',
            'district' => 'Anand',
            'taluka' => 'Anand',
            'address' => 'Synthetic Test Road 1',
            'pincode' => '388001',
            'phone' => '9000000001',
            'is_active' => true,
            'is_verified' => true,
            'verification_status' => Distributor::STATUS_VERIFIED,
            'source_type' => Distributor::SOURCE_INTERNAL,
            'contract_valid_from' => now()->subDays(10)->toDateString(),
            'contract_valid_until' => now()->addDays(90)->toDateString(),
        ]);
        Distributor::create([
            'business_name' => 'Fictional Suspended Traders',
            'name' => 'Fictional Contact B',
            'license_number' => 'FIC-SUSP-001',
            'district' => 'Rajkot',
            'taluka' => 'Rajkot',
            'address' => 'Synthetic Test Road 2',
            'pincode' => '360001',
            'phone' => '9000000002',
            'is_active' => false,
            'is_verified' => false,
            'verification_status' => Distributor::STATUS_SUSPENDED,
            'source_type' => Distributor::SOURCE_INTERNAL,
        ]);

        $res = $this->get(route('distributors.index', ['district' => 'Anand']));
        $res->assertOk();
        $res->assertSee('Fictional Anand Agro Traders');
        $res->assertDontSee('Fictional Suspended Traders');
    }

    public function test_about_page_has_updated_dilkhush_linkedin_and_client_requirements(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();
        $this->assertStringContainsString('https://www.linkedin.com/in/dilkhushlabana13/', $html);
        $this->assertStringNotContainsString('dilkhush-labana-73180b3b5', $html);
        $this->assertStringContainsString('https://www.linkedin.com/in/talatisnehal/', $html);
        $this->assertStringContainsString('https://www.linkedin.com/in/karanbhatt1/', $html);
        $this->assertStringNotContainsString('Registered Office (Anand)', $html);
        $this->assertStringContainsString('i-Hub', $html);
        $this->assertStringContainsString('GSFC', $html);
    }
}

<?php

namespace Tests\Feature;

use App\Models\RefundRequest;
use App\Models\Rfq;
use App\Models\RfqInvitation;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Policies\InvoiceAdjustmentPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK16RfqBiddingModesTest extends TestCase
{
    use RefreshDatabase;

    private function makeSupplierWithOrg(string $verificationStatus): array
    {
        $user = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $org = SupplierOrganization::create([
            'name' => 'Sup '.Str::random(5),
            'slug' => 'sup-'.Str::lower(Str::random(6)),
            'authorized_representative_name' => 'Rep',
            'operating_address' => 'Anand Rd',
            'contact_email' => 's-'.Str::lower(Str::random(5)).'@example.test',
            'contact_phone' => '9876500044',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => $verificationStatus,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $user->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_ACTIVE,
        ]);

        return [$user, $org];
    }

    public function test_open_rfq_allows_approved_supplier_and_blocks_pending_rejected_suspended_orgs(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        [$approvedUser] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_APPROVED);
        [$pendingUser] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_PENDING);
        [$rejectedUser] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_REJECTED);
        [$suspendedUser] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_SUSPENDED);

        $openRfq = Rfq::create([
            'rfq_number' => 'RFQ-OPN-'.Str::upper(Str::random(5)),
            'buyer_id' => $buyer->id,
            'item_type' => 'supplier_product',
            'title' => 'Open Input Tender',
            'quantity' => 50,
            'unit' => 'kg',
            'delivery_district' => 'Anand',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
            'bidding_mode' => Rfq::BIDDING_OPEN,
        ]);

        $this->assertTrue($approvedUser->can('submitQuote', $openRfq));
        $this->assertFalse($pendingUser->can('submitQuote', $openRfq));
        $this->assertFalse($rejectedUser->can('submitQuote', $openRfq));
        $this->assertFalse($suspendedUser->can('submitQuote', $openRfq));
    }

    public function test_private_rfq_blocks_uninvited_approved_supplier_and_allows_invited(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        [$invitedUser, $invitedOrg] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_APPROVED);
        [$uninvitedUser] = $this->makeSupplierWithOrg(SupplierOrganization::STATUS_APPROVED);

        $privateRfq = Rfq::create([
            'rfq_number' => 'RFQ-PRV-'.Str::upper(Str::random(5)),
            'buyer_id' => $buyer->id,
            'item_type' => 'supplier_product',
            'title' => 'Private Input Tender',
            'quantity' => 50,
            'unit' => 'kg',
            'delivery_district' => 'Anand',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
            // omitted bidding_mode must default to private (legacy privacy preserved)
        ]);

        RfqInvitation::create([
            'rfq_id' => $privateRfq->id,
            'recipient_type' => 'supplier',
            'supplier_organization_id' => $invitedOrg->id,
            'status' => 'pending',
        ]);

        $this->assertSame(Rfq::BIDDING_PRIVATE, $privateRfq->fresh()->bidding_mode);
        $this->assertTrue($invitedUser->can('submitQuote', $privateRfq));
        $this->assertFalse($uninvitedUser->can('submitQuote', $privateRfq));
        $this->assertFalse($uninvitedUser->can('view', $privateRfq));
    }

    public function test_refund_initiator_cannot_execute_own_approved_refund(): void
    {
        $initiator = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $approver = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $third = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $refund = new RefundRequest([
            'status' => RefundRequest::STATUS_APPROVED,
            'initiated_by' => $initiator->id,
            'approved_by' => $approver->id,
        ]);

        $policy = new InvoiceAdjustmentPolicy;
        $this->assertFalse($policy->executeRefundRequest($initiator, $refund));
        $this->assertFalse($policy->executeRefundRequest($approver, $refund));
        $this->assertTrue($policy->executeRefundRequest($third, $refund));
    }
}

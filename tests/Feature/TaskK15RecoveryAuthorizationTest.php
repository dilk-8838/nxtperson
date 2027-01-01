<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK15RecoveryAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeBuyerOrg(string $status = 'active'): BuyerOrganization
    {
        return BuyerOrganization::create([
            'name' => 'Recovery Test Buyer '.Str::random(5),
            'slug' => 'rec-buyer-'.Str::lower(Str::random(8)),
            'registration_number' => 'REG-'.Str::upper(Str::random(8)),
            'gst_number' => '24AAA'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'buyer-'.Str::lower(Str::random(5)).'@example.test',
            'contact_phone' => '9876500001',
            'operating_address' => 'Anand Test Road',
            'district' => 'Anand',
            'status' => $status,
            'verification_status' => 'verified',
        ]);
    }

    private function makeRecovery(array $overrides = []): OrganizationOwnerRecoveryRequest
    {
        $org = $this->makeBuyerOrg();

        return OrganizationOwnerRecoveryRequest::create(array_merge([
            'request_number' => 'REC-'.date('Ymd').'-'.Str::upper(Str::random(5)),
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Original Requester',
            'requester_email' => 'requester@example.test',
            'reason' => 'Owner account lost',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ], $overrides));
    }

    public function test_admin_cannot_self_approve_recovery_request_submitted_by_same_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $recovery = $this->makeRecovery([
            'requester_user_id' => $admin->id,
            'requester_email' => 'other@example.test',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'target_user_email' => $target->email,
            'resolution_notes' => 'Self approval attempt',
        ]);

        $response->assertRedirect(route('admin.enterprise.index'));
        $response->assertSessionHasErrors('recovery');
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_PENDING, $recovery->fresh()->status);
    }

    public function test_admin_cannot_grant_recovered_owner_access_to_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $recovery = $this->makeRecovery();

        $response = $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'target_user_email' => $admin->email,
            'resolution_notes' => 'Self grant attempt',
        ]);

        $response->assertRedirect(route('admin.enterprise.index'));
        $response->assertSessionHasErrors('target_user_email');
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_PENDING, $recovery->fresh()->status);
    }

    public function test_admin_cannot_approve_recovery_for_suspended_target_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'buyer', 'status' => 'suspended']);
        $recovery = $this->makeRecovery();

        $response = $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'target_user_email' => $target->email,
            'resolution_notes' => 'Suspended target attempt',
        ]);

        $response->assertRedirect(route('admin.enterprise.index'));
        $response->assertSessionHasErrors('target_user_email');
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_PENDING, $recovery->fresh()->status);
    }

    public function test_admin_cannot_approve_recovery_for_suspended_organization(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $org = $this->makeBuyerOrg('suspended');
        $recovery = $this->makeRecovery(['organization_id' => $org->id]);

        $response = $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'target_user_email' => $target->email,
            'resolution_notes' => 'Suspended org attempt',
        ]);

        $response->assertRedirect(route('admin.enterprise.index'));
        $response->assertSessionHasErrors('recovery');
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_PENDING, $recovery->fresh()->status);
    }

    public function test_valid_independent_admin_approval_grants_buyer_owner_and_reactivates_supplier_fpo_members(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $buyerTarget = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $buyerRecovery = $this->makeRecovery();

        $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $buyerRecovery), [
            'decision' => 'approve',
            'target_user_email' => $buyerTarget->email,
            'resolution_notes' => 'Verified documents',
        ])->assertSessionHasNoErrors();

        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_APPROVED, $buyerRecovery->fresh()->status);
        $this->assertTrue(BuyerMember::where('buyer_organization_id', $buyerRecovery->organization_id)
            ->where('user_id', $buyerTarget->id)
            ->where('role_in_org', BuyerMember::ROLE_OWNER)
            ->where('status', BuyerMember::STATUS_ACTIVE)
            ->exists());

        // Supplier reactivation check
        $supplierTarget = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $supplierOrg = SupplierOrganization::create([
            'name' => 'Rec Supplier Co',
            'slug' => 'rec-sup-'.Str::lower(Str::random(6)),
            'authorized_representative_name' => 'Supplier Rep',
            'operating_address' => 'Anand Test Road',
            'contact_email' => 'sup@example.test',
            'contact_phone' => '9876543210',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => 'verified',
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $supplierOrg->id,
            'user_id' => $supplierTarget->id,
            'role_in_org' => 'staff',
            'status' => SupplierMember::STATUS_INACTIVE,
            'deactivated_at' => now(),
        ]);
        $supplierRecovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-SUP-'.Str::upper(Str::random(5)),
            'organization_type' => 'supplier',
            'organization_id' => $supplierOrg->id,
            'requester_name' => 'Supplier Req',
            'requester_email' => 'sup-req@example.test',
            'reason' => 'Lost access',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $supplierRecovery), [
            'decision' => 'approve',
            'target_user_email' => $supplierTarget->email,
            'resolution_notes' => 'Supplier verified',
        ])->assertSessionHasNoErrors();

        $supplierMember = SupplierMember::where('supplier_organization_id', $supplierOrg->id)
            ->where('user_id', $supplierTarget->id)
            ->firstOrFail();
        $this->assertSame(SupplierMember::STATUS_ACTIVE, $supplierMember->status);
        $this->assertNull($supplierMember->deactivated_at);
        $this->assertSame('owner', $supplierMember->role_in_org);

        // FPO reactivation check
        $fpoTarget = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpoOrg = FpoOrganization::create([
            'name' => 'Rec FPO Co',
            'slug' => 'rec-fpo-'.Str::lower(Str::random(6)),
            'registration_number' => 'FPO-REG-'.Str::upper(Str::random(6)),
            'registered_address' => 'Anand FPO Rd',
            'authorized_representative_name' => 'FPO Rep',
            'contact_email' => 'fpo@example.test',
            'contact_phone' => '9876543211',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => 'verified',
        ]);
        FpoMember::create([
            'fpo_organization_id' => $fpoOrg->id,
            'user_id' => $fpoTarget->id,
            'role_in_fpo' => 'staff',
            'status' => FpoMember::STATUS_INACTIVE,
            'deactivated_at' => now(),
        ]);
        $fpoRecovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-FPO-'.Str::upper(Str::random(5)),
            'organization_type' => 'fpo',
            'organization_id' => $fpoOrg->id,
            'requester_name' => 'FPO Req',
            'requester_email' => 'fpo-req@example.test',
            'reason' => 'Lost access',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $fpoRecovery), [
            'decision' => 'approve',
            'target_user_email' => $fpoTarget->email,
            'resolution_notes' => 'FPO verified',
        ])->assertSessionHasNoErrors();

        $fpoMember = FpoMember::where('fpo_organization_id', $fpoOrg->id)
            ->where('user_id', $fpoTarget->id)
            ->firstOrFail();
        $this->assertSame(FpoMember::STATUS_ACTIVE, $fpoMember->status);
        $this->assertNull($fpoMember->deactivated_at);
        $this->assertSame('admin', $fpoMember->role_in_fpo);
    }
}

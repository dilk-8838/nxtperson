<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\OrganizationOwnerRecoveryAuditLog;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK16RecoveryAuditTest extends TestCase
{
    use RefreshDatabase;

    private function makeBuyerOrg(): BuyerOrganization
    {
        return BuyerOrganization::create([
            'name' => 'K16 Buyer '.Str::random(5),
            'slug' => 'k16-buyer-'.Str::lower(Str::random(8)),
            'registration_number' => 'REG-K16-'.Str::upper(Str::random(6)),
            'gst_number' => '24K16'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'k16-'.Str::lower(Str::random(5)).'@example.test',
            'contact_phone' => '9876500011',
            'operating_address' => 'Anand K16 Road',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);
    }

    public function test_additional_owner_recovery_preserves_existing_owner_and_writes_immutable_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $existingOwner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $newOwner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $org = $this->makeBuyerOrg();

        BuyerMember::create([
            'buyer_organization_id' => $org->id,
            'user_id' => $existingOwner->id,
            'role_in_org' => BuyerMember::ROLE_OWNER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        $recovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-ADD-'.Str::upper(Str::random(5)),
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Co-owner Request',
            'requester_email' => 'coowner@example.test',
            'reason' => 'Adding second owner',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
            'recovery_mode' => OrganizationOwnerRecoveryRequest::MODE_ADDITIONAL_OWNER,
        ]);

        $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'recovery_mode' => 'additional_owner',
            'target_user_email' => $newOwner->email,
            'resolution_notes' => 'Verified co-owner resolution',
        ])->assertSessionHasNoErrors();

        $fresh = $recovery->fresh();
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_APPROVED, $fresh->status);
        $this->assertSame($newOwner->id, $fresh->granted_user_id);

        // Both existing and new owners remain active
        $this->assertSame(2, BuyerMember::where('buyer_organization_id', $org->id)->where('status', BuyerMember::STATUS_ACTIVE)->count());

        $audit = OrganizationOwnerRecoveryAuditLog::where('recovery_request_id', $recovery->id)->firstOrFail();
        $this->assertSame($admin->id, $audit->actor_user_id);
        $this->assertSame($newOwner->id, $audit->granted_user_id);
        $this->assertSame(1, $audit->active_owner_count_before);
        $this->assertSame(2, $audit->active_owner_count_after);

        // SQLite append-only trigger blocks mutation
        $this->expectException(QueryException::class);
        $audit->update(['resolution_notes' => 'Tampered']);
    }

    public function test_compromised_owner_recovery_revokes_only_targeted_owner_and_clears_remember_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $safeOwner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $compromised = User::factory()->create(['role' => 'buyer', 'status' => 'active', 'remember_token' => 'comp-tok']);
        $replacement = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $org = $this->makeBuyerOrg();

        BuyerMember::create(['buyer_organization_id' => $org->id, 'user_id' => $safeOwner->id, 'role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE]);
        BuyerMember::create(['buyer_organization_id' => $org->id, 'user_id' => $compromised->id, 'role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE]);

        $recovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-CMP-'.Str::upper(Str::random(5)),
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Board Request',
            'requester_email' => 'board@example.test',
            'reason' => 'Compromised owner account',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
            'recovery_mode' => OrganizationOwnerRecoveryRequest::MODE_COMPROMISED_OWNER,
            'compromised_owner_email' => $compromised->email,
        ]);

        $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'recovery_mode' => 'compromised_owner',
            'target_user_email' => $replacement->email,
            'compromised_owner_email' => $compromised->email,
            'resolution_notes' => 'Confirmed compromise',
        ])->assertSessionHasNoErrors();

        $this->assertSame(BuyerMember::STATUS_SUSPENDED, BuyerMember::where('buyer_organization_id', $org->id)->where('user_id', $compromised->id)->value('status'));
        $this->assertSame(BuyerMember::STATUS_ACTIVE, BuyerMember::where('buyer_organization_id', $org->id)->where('user_id', $safeOwner->id)->value('status'));
        $this->assertSame(BuyerMember::STATUS_ACTIVE, BuyerMember::where('buyer_organization_id', $org->id)->where('user_id', $replacement->id)->value('status'));
        $this->assertNull($compromised->fresh()->remember_token);
    }

    public function test_pending_unique_index_blocks_mixed_case_duplicate_pending_recovery(): void
    {
        $org = $this->makeBuyerOrg();

        OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-DUP-1',
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Req 1',
            'requester_email' => 'dup@example.test',
            'reason' => 'First',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ]);

        $this->expectException(QueryException::class);
        OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-DUP-2',
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Req 2',
            'requester_email' => 'DUP@Example.Test',
            'reason' => 'Duplicate',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ]);
    }
}

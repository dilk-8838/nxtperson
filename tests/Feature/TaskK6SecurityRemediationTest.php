<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\Distributor;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskK6SecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_distributor_search_respects_district_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Distributor::create([
            'name' => 'Alpha Owner',
            'business_name' => 'Kisan Agro Rajkot',
            'license_number' => 'LIC-R1',
            'district' => 'Rajkot',
            'taluka' => 'Rajkot',
            'address' => 'Main Road',
            'pincode' => '360001',
            'phone' => '9000000001',
            'is_active' => true,
            'is_verified' => false,
        ]);

        Distributor::create([
            'name' => 'Alpha Owner Two',
            'business_name' => 'Kisan Agro Anand',
            'license_number' => 'LIC-A1',
            'district' => 'Anand',
            'taluka' => 'Anand',
            'address' => 'Station Road',
            'pincode' => '388001',
            'phone' => '9000000002',
            'is_active' => true,
            'is_verified' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.distributors', [
            'search' => 'Alpha',
            'district' => 'Rajkot',
        ]));

        $response->assertOk();
        $response->assertSee('Kisan Agro Rajkot');
        $response->assertDontSee('Kisan Agro Anand');
    }

    public function test_admin_cannot_reprocess_non_pending_recovery_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'buyer', 'email' => 'recover-target@example.test']);
        $org = BuyerOrganization::create([
            'name' => 'Recovery Test Buyer',
            'slug' => 'recovery-test-buyer',
            'contact_email' => 'buyer-org-1@example.test',
            'contact_phone' => '9111111111',
            'operating_address' => 'Test Address 1',
            'district' => 'Ahmedabad',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);

        $recovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-TEST-LOCK1',
            'organization_type' => 'buyer',
            'organization_id' => $org->id,
            'requester_name' => 'Test Requester',
            'requester_email' => 'req@example.test',
            'reason' => 'Lost access',
            'supporting_document_path' => 'private/recovery_docs/test.pdf',
            'status' => OrganizationOwnerRecoveryRequest::STATUS_REJECTED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'resolution_notes' => 'Rejected initially',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.enterprise.recovery.review', $recovery), [
            'decision' => 'approve',
            'target_user_email' => $target->email,
            'resolution_notes' => 'Attempted replay approval',
        ]);

        $response->assertRedirect(route('admin.enterprise.index'));
        $response->assertSessionHasErrors('recovery');
        $this->assertSame(OrganizationOwnerRecoveryRequest::STATUS_REJECTED, $recovery->fresh()->status);
    }

    public function test_org_recovery_uses_generic_response_and_prevents_duplicate_pending(): void
    {
        Storage::fake('local');

        $org = BuyerOrganization::create([
            'name' => 'Enum Guard Buyer',
            'slug' => 'enum-guard-buyer',
            'contact_email' => 'buyer-org-2@example.test',
            'contact_phone' => '9222222222',
            'operating_address' => 'Test Address 2',
            'district' => 'Ahmedabad',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);

        $unknown = $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => 'does-not-exist-xyz',
            'requester_name' => 'Tester',
            'requester_email' => 'tester@example.test',
            'reason' => 'Checking generic message',
            'supporting_document' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        ]);
        $unknown->assertRedirect(route('org.recovery.request'));
        $unknown->assertSessionHas('status');

        $first = $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => $org->slug,
            'requester_name' => 'Tester',
            'requester_email' => 'dup@example.test',
            'reason' => 'First request',
            'supporting_document' => UploadedFile::fake()->create('proof1.pdf', 100, 'application/pdf'),
        ]);
        $first->assertRedirect(route('org.recovery.request'));

        $second = $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => $org->slug,
            'requester_name' => 'Tester',
            'requester_email' => 'dup@example.test',
            'reason' => 'Duplicate request',
            'supporting_document' => UploadedFile::fake()->create('proof2.pdf', 100, 'application/pdf'),
        ]);
        $second->assertRedirect(route('org.recovery.request'));

        $this->assertSame(
            1,
            OrganizationOwnerRecoveryRequest::where('organization_id', $org->id)
                ->where('requester_email', 'dup@example.test')
                ->where('status', OrganizationOwnerRecoveryRequest::STATUS_PENDING)
                ->count()
        );
    }
}

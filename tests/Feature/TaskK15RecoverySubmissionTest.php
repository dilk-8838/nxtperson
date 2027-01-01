<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\OrganizationOwnerRecoveryRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK15RecoverySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_submission_normalizes_email_stores_on_local_disk_and_cleans_duplicate_uploads(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $org = BuyerOrganization::create([
            'name' => 'Sub Test Buyer',
            'slug' => 'sub-buyer-'.Str::lower(Str::random(6)),
            'registration_number' => 'REG-SUB-'.Str::upper(Str::random(6)),
            'gst_number' => '24BBB'.rand(1000, 9999).'A1Z5',
            'contact_email' => 'sub-buyer@example.test',
            'contact_phone' => '9876500002',
            'operating_address' => 'Anand Test Road',
            'district' => 'Anand',
            'status' => 'active',
            'verification_status' => 'verified',
        ]);

        $first = $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => $org->slug,
            'requester_name' => 'Owner One',
            'requester_email' => '  Owner.One@Example.TEST  ',
            'reason' => 'Lost primary owner credentials',
            'supporting_document' => UploadedFile::fake()->create('proof1.pdf', 100, 'application/pdf'),
        ]);

        $first->assertRedirect(route('org.recovery.request'));
        $first->assertSessionHas('status');

        $this->assertSame(1, OrganizationOwnerRecoveryRequest::count());
        $record = OrganizationOwnerRecoveryRequest::firstOrFail();
        $this->assertSame('owner.one@example.test', $record->requester_email);
        $this->assertStringStartsWith('recovery_docs/', $record->supporting_document_path);
        Storage::disk('local')->assertExists($record->supporting_document_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // Mixed-case duplicate pending request must be suppressed and orphan upload cleaned up.
        $second = $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => $org->slug,
            'requester_name' => 'Owner One',
            'requester_email' => 'OWNER.ONE@example.test',
            'reason' => 'Duplicate attempt with different casing',
            'supporting_document' => UploadedFile::fake()->create('proof2.pdf', 100, 'application/pdf'),
        ]);

        $second->assertRedirect(route('org.recovery.request'));
        $second->assertSessionHas('status');

        $this->assertSame(1, OrganizationOwnerRecoveryRequest::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('recovery_docs'));
    }
}

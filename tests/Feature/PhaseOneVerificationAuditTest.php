<?php

namespace Tests\Feature;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseOneVerificationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    /**
     * Audit 1.1: Registration validation enforces required fields per role.
     */
    public function test_registration_validation_enforces_required_fields(): void
    {
        // Missing basic fields
        $response = $this->post(route('register.submit'), []);
        $response->assertSessionHasErrors(['name', 'email', 'phone', 'password', 'role', 'district']);

        // Missing role-specific fields for supplier
        $supplierResponse = $this->post(route('register.submit'), [
            'role' => 'supplier',
            'name' => 'Supplier Test',
            'email' => 'supplier.test@nxtperson.farm',
            'phone' => '9988776655',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'district' => 'Rajkot',
        ]);
        $supplierResponse->assertSessionHasErrors(['business_name', 'business_category']);

        // Missing role-specific fields for FPO
        $fpoResponse = $this->post(route('register.submit'), [
            'role' => 'fpo',
            'name' => 'FPO Test',
            'email' => 'fpo.test@nxtperson.farm',
            'phone' => '9988776656',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'district' => 'Rajkot',
        ]);
        $fpoResponse->assertSessionHasErrors(['fpo_name', 'organization_type', 'registration_number']);
    }

    /**
     * Audit 1.2: Duplicate email and duplicate phone are rejected.
     */
    public function test_duplicate_email_and_phone_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing.farmer@nxtperson.farm',
            'phone' => '9825998877',
        ]);

        // Attempt duplicate email
        $dupEmail = $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Duplicate Email User',
            'email' => 'existing.farmer@nxtperson.farm',
            'phone' => '9111111111',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'district' => 'Rajkot',
        ]);
        $dupEmail->assertSessionHasErrors('email');

        // Attempt duplicate phone
        $dupPhone = $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Duplicate Phone User',
            'email' => 'unique.farmer@nxtperson.farm',
            'phone' => '9825998877',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'district' => 'Rajkot',
        ]);
        $dupPhone->assertSessionHasErrors('phone');
    }

    /**
     * Audit 1.3: Document upload validation rejects invalid extensions and oversized files.
     */
    public function test_document_upload_validation_rejects_invalid_files(): void
    {
        // 1. Disallowed file extension (.exe)
        $exeFile = UploadedFile::fake()->create('malicious.exe', 100, 'application/x-msdownload');
        $responseExe = $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Security Tester',
            'email' => 'sec.test@nxtperson.farm',
            'phone' => '9825990011',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'district' => 'Rajkot',
            'verification_document' => $exeFile,
        ]);
        $responseExe->assertSessionHasErrors('verification_document');

        // 2. Oversized file (> 5120 KB)
        $hugeFile = UploadedFile::fake()->create('oversized.pdf', 6000, 'application/pdf');
        $responseHuge = $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Security Tester 2',
            'email' => 'sec2.test@nxtperson.farm',
            'phone' => '9825990022',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'district' => 'Rajkot',
            'verification_document' => $hugeFile,
        ]);
        $responseHuge->assertSessionHasErrors('verification_document');
    }

    /**
     * Audit 1.4: Login works with newly registered credentials (both email and phone).
     */
    public function test_login_authenticates_with_email_and_phone(): void
    {
        $user = User::factory()->create([
            'email' => 'login.test@nxtperson.farm',
            'phone' => '9825000088',
            'password' => Hash::make('MySecretPass123!'),
            'role' => 'farmer',
            'status' => 'active',
        ]);

        // Login using email
        $emailLogin = $this->post(route('login.submit'), [
            'login' => 'login.test@nxtperson.farm',
            'password' => 'MySecretPass123!',
        ]);
        $emailLogin->assertRedirect(route('farmer.dashboard'));
        $this->assertAuthenticatedAs($user);

        // Logout
        $this->post(route('logout'));
        $this->assertGuest();

        // Login using phone number
        $phoneLogin = $this->post(route('login.submit'), [
            'login' => '9825000088',
            'password' => 'MySecretPass123!',
        ]);
        $phoneLogin->assertRedirect(route('farmer.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Audit 2.1: Complete verification lifecycle for Buyer with notifications persistence.
     */
    public function test_complete_buyer_verification_lifecycle_and_notifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $doc = UploadedFile::fake()->create('buyer_cert.pdf', 500, 'application/pdf');

        // Step 1: Register Buyer with document -> pending
        $regResponse = $this->post(route('register.submit'), [
            'role' => 'buyer',
            'name' => 'Kisan Agro Traders',
            'email' => 'kisan.agro@traders.com',
            'phone' => '9825112233',
            'password' => 'Pass1234!',
            'password_confirmation' => 'Pass1234!',
            'district' => 'Ahmedabad',
            'company_name' => 'Kisan Agro Traders Pvt Ltd',
            'buyer_type' => 'processor',
            'gst_number' => '24AAACK1234L1Z1',
            'verification_document' => $doc,
        ]);
        $regResponse->assertRedirect(route('buyer.dashboard'));

        $buyer = User::where('email', 'kisan.agro@traders.com')->first();
        $profile = $buyer->buyerProfile;
        $this->assertEquals(BuyerProfile::STATUS_PENDING, $profile->verification_status);

        // Verify admin received submission notification
        $adminNotifCount = $admin->notifications()->count();
        $this->assertGreaterThan(0, $adminNotifCount);

        // Step 2: Admin visits queue and rejects buyer with reason
        $rejectResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $profile->id), [
            'action' => 'reject',
            'rejection_reason' => 'PAN number mismatch with GST certificate.',
        ]);
        $rejectResponse->assertRedirect();
        $profile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_REJECTED, $profile->verification_status);
        $this->assertEquals('PAN number mismatch with GST certificate.', $profile->rejection_reason);

        // Verify buyer received rejection notification stored in database
        $buyerNotif = $buyer->notifications()->first();
        $this->assertNotNull($buyerNotif);
        $this->assertEquals(BuyerProfile::STATUS_REJECTED, $buyerNotif->data['status']);
        $this->assertStringContainsString('PAN number mismatch', $buyerNotif->data['reason']);

        // Step 3: Buyer visits profile and views rejection notice
        $profileView = $this->actingAs($buyer)->get(route('profile.show'));
        $profileView->assertStatus(200);
        $profileView->assertSee('Verification Rejected');
        $profileView->assertSee('PAN number mismatch with GST certificate.');

        // Step 4: Buyer re-submits corrected verification document
        $newDoc = UploadedFile::fake()->create('corrected_buyer_cert.pdf', 600, 'application/pdf');
        $resubmitResponse = $this->actingAs($buyer)->post(route('profile.resubmit-verification'), [
            'verification_document' => $newDoc,
        ]);
        $resubmitResponse->assertRedirect();
        $profile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertNull($profile->rejection_reason);

        // Step 5: Admin reviews queue and approves buyer
        $approveResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $profile->id), [
            'action' => 'approve',
        ]);
        $approveResponse->assertRedirect();
        $profile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_APPROVED, $profile->verification_status);
        $this->assertNotNull($profile->verified_at);
        $this->assertEquals($admin->id, $profile->verified_by);

        // Step 6: Admin suspends buyer
        $suspendResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $profile->id), [
            'action' => 'suspend',
        ]);
        $suspendResponse->assertRedirect();
        $profile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_SUSPENDED, $profile->verification_status);
    }

    /**
     * Audit 3.1: Cross-user and unauthorized document access is rejected with 403 / 404.
     */
    public function test_document_streaming_security_and_path_manipulation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $otherUser = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $docPath = 'verification_documents/farmer_7_12.pdf';
        Storage::disk('local')->put($docPath, '%PDF-1.4 test farmer document');

        $farmerProfile = FarmerProfile::create([
            'user_id' => $owner->id,
            'farm_name' => 'Owner Farm',
            'village' => 'Gondal',
            'district' => 'Rajkot',
            'total_acreage' => 10,
            'document_path' => $docPath,
        ]);

        // Unauthorized user attempts to stream farmer's document -> 403 Forbidden
        $unauth = $this->actingAs($otherUser)->get(route('admin.verification-documents.show', [
            'type' => 'farmer',
            'id' => $farmerProfile->id,
        ]));
        $unauth->assertStatus(403);

        // Invalid type parameter manipulation -> 404
        $invalidType = $this->actingAs($admin)->get('/verification-documents/invalid_type/'.$farmerProfile->id);
        $invalidType->assertStatus(404);

        // Non-existent document ID -> 404
        $nonExistent = $this->actingAs($admin)->get(route('admin.verification-documents.show', [
            'type' => 'farmer',
            'id' => 99999,
        ]));
        $nonExistent->assertStatus(404);

        // Admin successfully streams document -> 200
        $adminStream = $this->actingAs($admin)->get(route('admin.verification-documents.show', [
            'type' => 'farmer',
            'id' => $farmerProfile->id,
        ]));
        $adminStream->assertStatus(200);

        // Owner successfully streams document -> 200
        $ownerStream = $this->actingAs($owner)->get(route('admin.verification-documents.show', [
            'type' => 'farmer',
            'id' => $farmerProfile->id,
        ]));
        $ownerStream->assertStatus(200);
    }

    /**
     * Audit 3.2: Password update validates current password before modifying.
     */
    public function test_password_update_security(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CorrectPassword123!'),
            'role' => 'farmer',
            'status' => 'active',
        ]);

        // Wrong current password fails validation
        $wrongPass = $this->actingAs($user)->post(route('profile.password'), [
            'current_password' => 'WrongPassword!',
            'password' => 'NewSecretPassword123!',
            'password_confirmation' => 'NewSecretPassword123!',
        ]);
        $wrongPass->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('CorrectPassword123!', $user->password));

        // Correct current password succeeds
        $correctPass = $this->actingAs($user)->post(route('profile.password'), [
            'current_password' => 'CorrectPassword123!',
            'password' => 'NewSecretPassword123!',
            'password_confirmation' => 'NewSecretPassword123!',
        ]);
        $correctPass->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecretPassword123!', $user->password));
    }
}

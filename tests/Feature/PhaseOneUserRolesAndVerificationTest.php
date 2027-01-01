<?php

namespace Tests\Feature;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\FpoOrganization;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\AccountAwaitingApprovalNotification;
use App\Notifications\BuyerVerificationStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseOneUserRolesAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    /**
     * Test 1: Farmer registration establishes user, farmer profile, crops, harvest estimates and secure document.
     */
    public function test_farmer_registration_with_all_role_specific_fields(): void
    {
        $doc = UploadedFile::fake()->create('land_record_7_12.pdf', 500, 'application/pdf');

        $response = $this->post(route('register.submit'), [
            'role' => 'farmer',
            'name' => 'Ramesh Patel',
            'email' => 'ramesh.farmer@nxtperson.farm',
            'phone' => '9825100001',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360311',
            'farm_name' => 'Patel Organic Farms',
            'village' => 'Gondal',
            'total_acreage' => 15.5,
            'soil_type' => 'Medium Black Soil',
            'irrigation_type' => 'drip',
            'crops_cultivated' => ['cotton', 'groundnut'],
            'expected_harvest_date' => now()->addDays(45)->toDateString(),
            'estimated_harvest_quantity' => 120,
            'estimated_harvest_unit' => 'Quintal',
            'verification_document' => $doc,
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'ramesh.farmer@nxtperson.farm',
            'role' => 'farmer',
            'district' => 'Rajkot',
        ]);

        $user = User::where('email', 'ramesh.farmer@nxtperson.farm')->first();
        $this->assertNotNull($user->farmerProfile);
        $this->assertEquals('Patel Organic Farms', $user->farmerProfile->farm_name);
        $this->assertEquals(15.5, (float) $user->farmerProfile->total_acreage);
        $this->assertContains('cotton', $user->farmerProfile->crops_cultivated);
        $this->assertNotNull($user->farmerProfile->document_path);
        Storage::disk('local')->assertExists($user->farmerProfile->document_path);
    }

    /**
     * Test 2: Supplier registration establishes organization, member, pending verification and document.
     */
    public function test_supplier_registration_with_business_credentials(): void
    {
        $doc = UploadedFile::fake()->create('seed_license.pdf', 600, 'application/pdf');

        $response = $this->post(route('register.submit'), [
            'role' => 'supplier',
            'name' => 'Ketan Shah',
            'email' => 'ketan.shah@seeds.farm',
            'phone' => '9825200002',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'business_name' => 'Gujarat Agri Seed Center',
            'business_category' => 'seeds',
            'operating_address' => 'GIDC Phase 2, Anand',
            'gst_number' => '24ABCDE1234F1Z5',
            'license_number' => 'SEED-LIC-GJ-2024-998',
            'verification_document' => $doc,
        ]);

        $response->assertRedirect(route('supplier.dashboard'));

        $user = User::where('email', 'ketan.shah@seeds.farm')->first();
        $this->assertEquals('supplier', $user->role);

        $org = SupplierOrganization::where('name', 'Gujarat Agri Seed Center')->first();
        $this->assertNotNull($org);
        $this->assertEquals('pending', $org->verification_status);
        $this->assertNotNull($org->document_path);
        Storage::disk('local')->assertExists($org->document_path);

        $this->assertDatabaseHas('supplier_members', [
            'supplier_organization_id' => $org->id,
            'user_id' => $user->id,
            'role_in_org' => 'owner',
        ]);
    }

    /**
     * Test 3: Buyer registration establishes buyer profile with trade info and triggers admin notification.
     */
    public function test_buyer_registration_with_trade_license_and_pending_verification(): void
    {
        Notification::fake();
        $doc = UploadedFile::fake()->create('trade_license.pdf', 400, 'application/pdf');

        $response = $this->post(route('register.submit'), [
            'role' => 'buyer',
            'name' => 'Vikram Singhania',
            'email' => 'vikram@agroprocure.com',
            'phone' => '9825300003',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'company_name' => 'Singhania Agro Foods Pvt Ltd',
            'buyer_type' => 'processor',
            'gst_number' => '24AABCS1429B1ZB',
            'pan_number' => 'AABCS1429B',
            'trade_license' => 'APMC-AMD-TR-4481',
            'procurement_interests' => ['wheat', 'cotton'],
            'verification_document' => $doc,
        ]);

        $response->assertRedirect(route('buyer.dashboard'));

        $user = User::where('email', 'vikram@agroprocure.com')->first();
        $this->assertEquals('buyer', $user->role);

        $profile = BuyerProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals(BuyerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertEquals('Singhania Agro Foods Pvt Ltd', $profile->company_name);
        $this->assertNotNull($profile->document_path);
        Storage::disk('local')->assertExists($profile->document_path);

        $admins = User::where('role', 'admin')->get();
        Notification::assertSentTo($admins, AccountAwaitingApprovalNotification::class);
    }

    /**
     * Test 4: FPO registration establishes cooperative organization, admin member, and document.
     */
    public function test_fpo_registration_establishes_cooperative_entity(): void
    {
        $doc = UploadedFile::fake()->create('fpo_registration_certificate.pdf', 800, 'application/pdf');

        $response = $this->post(route('register.submit'), [
            'role' => 'fpo',
            'name' => 'Jayesh Dholakia',
            'email' => 'jayesh@saurashtrakisan.org',
            'phone' => '9825400004',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'district' => 'Junagadh',
            'state' => 'Gujarat',
            'pincode' => '362001',
            'fpo_name' => 'Gir Saurashtra Farmer Producer Company Ltd',
            'organization_type' => 'Farmer Producer Company (FPC)',
            'registration_number' => 'U01409GJ2024PTC150220',
            'operating_address' => 'Near APMC Yard, Junagadh',
            'verification_document' => $doc,
        ]);

        $response->assertRedirect(route('fpo.dashboard'));

        $user = User::where('email', 'jayesh@saurashtrakisan.org')->first();
        $this->assertEquals('fpo', $user->role);

        $org = FpoOrganization::where('registration_number', 'U01409GJ2024PTC150220')->first();
        $this->assertNotNull($org);
        $this->assertEquals('pending', $org->verification_status);
        $this->assertNotNull($org->document_path);
        Storage::disk('local')->assertExists($org->document_path);

        $this->assertDatabaseHas('fpo_members', [
            'fpo_organization_id' => $org->id,
            'user_id' => $user->id,
            'role_in_fpo' => 'admin',
        ]);
    }

    /**
     * Test 5: Privilege escalation prevention (users cannot self-register as admin).
     */
    public function test_privilege_escalation_is_prevented(): void
    {
        $response = $this->post(route('register.submit'), [
            'role' => 'admin',
            'name' => 'Infiltrator',
            'email' => 'infiltrator@nxtperson.farm',
            'phone' => '9999999999',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'district' => 'Ahmedabad',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'infiltrator@nxtperson.farm']);
    }

    /**
     * Test 6: Suspended users receive 403 Forbidden across protected areas.
     */
    public function test_suspended_user_is_denied_access(): void
    {
        $suspendedBuyer = User::factory()->create([
            'role' => 'buyer',
            'status' => 'suspended',
        ]);

        $response = $this->actingAs($suspendedBuyer)->get(route('buyer.dashboard'));
        $response->assertStatus(403);
    }

    /**
     * Test 7: Strict RBAC route protection across all roles.
     */
    public function test_strict_role_based_route_protection(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $supplier = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $fpo = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        // 1. Farmer cannot access admin, supplier, fpo, or buyer portals
        $this->actingAs($farmer)->get('/admin')->assertStatus(403);
        $this->actingAs($farmer)->get('/supplier/dashboard')->assertStatus(403);
        $this->actingAs($farmer)->get('/fpo/dashboard')->assertStatus(403);
        $this->actingAs($farmer)->get('/buyer/dashboard')->assertStatus(403);

        // 2. Buyer cannot access admin, supplier, fpo, or farmer dashboard
        $this->actingAs($buyer)->get('/admin')->assertStatus(403);
        $this->actingAs($buyer)->get('/supplier/dashboard')->assertStatus(403);
        $this->actingAs($buyer)->get('/fpo/dashboard')->assertStatus(403);
        $this->actingAs($buyer)->get('/farmer/dashboard')->assertStatus(403);

        // 3. Supplier cannot access admin, fpo, buyer, or farmer dashboard
        $this->actingAs($supplier)->get('/admin')->assertStatus(403);
        $this->actingAs($supplier)->get('/fpo/dashboard')->assertStatus(403);
        $this->actingAs($supplier)->get('/buyer/dashboard')->assertStatus(403);
        $this->actingAs($supplier)->get('/farmer/dashboard')->assertStatus(403);

        // 4. FPO cannot access admin, supplier, buyer, or farmer dashboard
        $this->actingAs($fpo)->get('/admin')->assertStatus(403);
        $this->actingAs($fpo)->get('/supplier/dashboard')->assertStatus(403);
        $this->actingAs($fpo)->get('/buyer/dashboard')->assertStatus(403);
        $this->actingAs($fpo)->get('/farmer/dashboard')->assertStatus(403);
    }

    /**
     * Test 8: Admin can view buyer verification queue and approve, reject, or suspend buyers.
     */
    public function test_admin_buyer_verification_workflow(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $buyerUser = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $buyerProfile = BuyerProfile::updateOrCreate(['user_id' => $buyerUser->id], [
            'company_name' => 'Gujarat Agro Processors',
            'buyer_type' => 'processor',
            'gst_number' => '24AAACG1234M1Z1',
            'verification_status' => BuyerProfile::STATUS_PENDING,
        ]);

        // 1. Admin accesses buyer verification queue
        $response = $this->actingAs($admin)->get(route('admin.buyers'));
        $response->assertStatus(200);
        $response->assertSee('Gujarat Agro Processors');

        // 2. Admin rejects buyer application with reason
        $rejectResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $buyerProfile->id), [
            'action' => 'reject',
            'rejection_reason' => 'GST certificate blurred and illegible.',
        ]);
        $rejectResponse->assertRedirect();
        $buyerProfile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_REJECTED, $buyerProfile->verification_status);
        $this->assertEquals('GST certificate blurred and illegible.', $buyerProfile->rejection_reason);
        Notification::assertSentTo($buyerUser, BuyerVerificationStatusNotification::class);

        // 3. Admin approves buyer application
        $approveResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $buyerProfile->id), [
            'action' => 'approve',
        ]);
        $approveResponse->assertRedirect();
        $buyerProfile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_APPROVED, $buyerProfile->verification_status);

        // 4. Admin suspends buyer
        $suspendResponse = $this->actingAs($admin)->post(route('admin.buyers.review', $buyerProfile->id), [
            'action' => 'suspend',
        ]);
        $suspendResponse->assertRedirect();
        $buyerProfile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_SUSPENDED, $buyerProfile->verification_status);
    }

    /**
     * Test 9: Secure verification document streaming allows admin and entity owner, but forbids others.
     */
    public function test_secure_verification_document_streaming_authorization(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $intruder = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $docPath = 'verification_documents/test_gst_cert.pdf';
        Storage::disk('local')->put($docPath, '%PDF-1.4 test document content');

        $profile = BuyerProfile::updateOrCreate(['user_id' => $owner->id], [
            'company_name' => 'Owner Agro',
            'buyer_type' => 'exporter',
            'document_path' => $docPath,
            'verification_status' => BuyerProfile::STATUS_PENDING,
        ]);

        // 1. Admin can stream document
        $adminResponse = $this->actingAs($admin)->get(route('admin.verification-documents.show', [
            'type' => 'buyer',
            'id' => $profile->id,
        ]));
        $adminResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $adminResponse->headers->get('Content-Type'));

        // 2. Profile owner can stream own document
        $ownerResponse = $this->actingAs($owner)->get(route('admin.verification-documents.show', [
            'type' => 'buyer',
            'id' => $profile->id,
        ]));
        $ownerResponse->assertStatus(200);

        // 3. Unauthorized third-party user gets 403 Forbidden
        $intruderResponse = $this->actingAs($intruder)->get(route('admin.verification-documents.show', [
            'type' => 'buyer',
            'id' => $profile->id,
        ]));
        $intruderResponse->assertStatus(403);
    }

    /**
     * Test 10: Re-submitting verification document after rejection updates status back to pending.
     */
    public function test_resubmit_verification_document_after_rejection(): void
    {
        $user = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $profile = BuyerProfile::updateOrCreate(['user_id' => $user->id], [
            'company_name' => 'Rejected Agro',
            'buyer_type' => 'processor',
            'verification_status' => BuyerProfile::STATUS_REJECTED,
            'rejection_reason' => 'Invalid document uploaded.',
        ]);

        $newDoc = UploadedFile::fake()->create('fresh_trade_license.pdf', 700, 'application/pdf');

        $response = $this->actingAs($user)->post(route('profile.resubmit-verification'), [
            'verification_document' => $newDoc,
        ]);

        $response->assertSessionHas('success');
        $profile->refresh();
        $this->assertEquals(BuyerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertNull($profile->rejection_reason);
        $this->assertNotNull($profile->document_path);
        Storage::disk('local')->assertExists($profile->document_path);
    }

    /**
     * Test 11: Profile updates and password changes work cleanly.
     */
    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'role' => 'farmer',
            'status' => 'active',
            'district' => 'Rajkot',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $farmerProfile = FarmerProfile::updateOrCreate(['user_id' => $user->id], [
            'farm_name' => 'Initial Farm',
            'village' => 'Gondal',
            'total_acreage' => 10,
        ]);

        // 1. Update basic profile and farmer details
        $profileResponse = $this->actingAs($user)->post(route('profile.update'), [
            'name' => 'Rameshwar Patel',
            'email' => $user->email,
            'phone' => '9825999999',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'farm_name' => 'Rameshwar Organic Nursery',
            'total_acreage' => 20,
            'soil_type' => 'Alluvial Loam',
            'irrigation_type' => 'canal',
        ]);

        $profileResponse->assertSessionHas('success');
        $user->refresh();
        $farmerProfile->refresh();

        $this->assertEquals('Rameshwar Patel', $user->name);
        $this->assertEquals('9825999999', $user->phone);
        $this->assertEquals('Rameshwar Organic Nursery', $farmerProfile->farm_name);
        $this->assertEquals(20, (float) $farmerProfile->total_acreage);

        // 2. Update password
        $passwordResponse = $this->actingAs($user)->post(route('profile.password'), [
            'current_password' => 'OldPassword123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $passwordResponse->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword123!', $user->password));
    }
}

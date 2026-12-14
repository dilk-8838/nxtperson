<?php

namespace Tests\Feature;

use App\Http\Controllers\PasswordResetController;
use App\Models\BuyerMember;
use App\Models\LogisticsMember;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\OrganizationMembershipService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class Batch1FoundationAndOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_and_account_recovery_workflows(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer.recovery@nxtperson.test',
            'role' => 'buyer',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        $token = 'test-reset-token-123456';
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass456!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_sole_owner_organization_recovery_request_and_restoration(): void
    {
        Storage::fake('local');

        $service = app(OrganizationMembershipService::class);
        $oldOwner = User::factory()->create(['role' => 'buyer']);
        $org = $service->createBuyerOrganizationWithOwner([
            'name' => 'Saurashtra Agro Mills',
            'gst_number' => '24AABCS1234A1Z5',
            'contact_email' => 'ops@saurashtra.test',
            'contact_phone' => '9876500001',
            'operating_address' => 'GIDC Gondal',
            'district' => 'Rajkot',
        ], $oldOwner);

        $this->get(route('org.recovery.request'))->assertOk();

        $this->post(route('org.recovery.submit'), [
            'organization_type' => 'buyer',
            'organization_identifier' => '24AABCS1234A1Z5',
            'requester_name' => 'Kiran Patel',
            'requester_email' => 'kiran@saurashtra.test',
            'requester_phone' => '9876500002',
            'reason' => 'Sole owner lost access to registered corporate email.',
            'supporting_document' => UploadedFile::fake()->create('board_resolution.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('org.recovery.request'))->assertSessionHas('status');

        $recovery = OrganizationOwnerRecoveryRequest::firstOrFail();
        $this->assertSame('pending', $recovery->status);

        $newOwner = User::factory()->create(['role' => 'buyer', 'email' => 'kiran@saurashtra.test']);
        PasswordResetController::grantRecoveredOwnerAccess($recovery, $newOwner);

        $this->assertTrue($org->hasActiveMember($newOwner, [BuyerMember::ROLE_OWNER]));
    }

    public function test_legal_identity_change_triggers_reverification(): void
    {
        $user = User::factory()->create(['role' => 'supplier', 'district' => 'Anand']);
        $org = SupplierOrganization::create([
            'name' => 'Verified Inputs Ltd',
            'slug' => 'verified-inputs-ltd',
            'category' => 'seeds',
            'gst_number' => '24AAACA1111A1Z1',
            'authorized_representative_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => '9876543210',
            'operating_address' => 'Anand GIDC',
            'district' => 'Anand',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $user->id,
            'role_in_org' => 'owner',
            'is_primary_contact' => true,
        ]);

        $this->actingAs($user)->post(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '9876543210',
            'district' => 'Anand',
            'business_name' => 'Verified Inputs Ltd',
            'gst_number' => '24BBBCB2222B1Z9',
        ])->assertRedirect();

        $org->refresh();
        $this->assertSame(SupplierOrganization::STATUS_PENDING, $org->verification_status);
        $this->assertNull($org->verified_at);
    }

    public function test_last_active_admin_protection_triggers_and_service_for_buyer_and_logistics(): void
    {
        $service = app(OrganizationMembershipService::class);
        $owner = User::factory()->create(['role' => 'buyer']);
        $org1 = $service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Corp One',
            'contact_email' => 'one@buyer.test',
            'contact_phone' => '9876511111',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $owner);
        $org2 = $service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Corp Two',
            'contact_email' => 'two@buyer.test',
            'contact_phone' => '9876522222',
            'operating_address' => 'Surat',
            'district' => 'Surat',
        ], User::factory()->create(['role' => 'buyer']));

        $member = $org1->members()->where('user_id', $owner->id)->firstOrFail();

        // 1. Service rejects demotion/deactivation of last admin
        try {
            $service->updateBuyerMembership($member, BuyerMember::ROLE_STAFF, null);
            $this->fail('Expected ValidationException on last-admin demotion.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('membership', $e->errors());
        }

        // 2. Raw SQL trigger rejects deactivation
        $this->expectException(QueryException::class);
        DB::table('buyer_members')->where('id', $member->id)->update(['status' => 'inactive']);
    }

    public function test_last_admin_delete_and_cross_org_reassignment_blocked_by_sqlite_triggers(): void
    {
        $service = app(OrganizationMembershipService::class);
        $owner = User::factory()->create(['role' => 'buyer']);
        $org1 = $service->createBuyerOrganizationWithOwner([
            'name' => 'Logistics Protect Test',
            'contact_email' => 'a@test.in',
            'contact_phone' => '9876533333',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $owner);
        $org2 = $service->createBuyerOrganizationWithOwner([
            'name' => 'Second Org',
            'contact_email' => 'b@test.in',
            'contact_phone' => '9876544444',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], User::factory()->create(['role' => 'buyer']));

        $member = $org1->members()->firstOrFail();

        // Cross-org reassignment blocked
        try {
            DB::table('buyer_members')->where('id', $member->id)->update(['buyer_organization_id' => $org2->id]);
            $this->fail('Expected trigger abort on cross-org reassignment.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('last active owner/admin', $e->getMessage());
        }

        // Direct DELETE blocked
        try {
            DB::table('buyer_members')->where('id', $member->id)->delete();
            $this->fail('Expected trigger abort on DELETE of last active admin.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('last active owner/admin', $e->getMessage());
        }

        // Logistics org equivalent trigger check
        $logOwner = User::factory()->create();
        $logOrg = $service->createLogisticsOrganizationWithOwner([
            'name' => '3PL Express',
            'contact_email' => 'ops@3pl.in',
            'contact_phone' => '9876555555',
            'operating_address' => 'Mundra',
            'district' => 'Kutch',
        ], $logOwner);
        $logMember = $logOrg->members()->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('logistics_members')->where('id', $logMember->id)->update(['role_in_org' => LogisticsMember::ROLE_STAFF]);
    }

    public function test_warehouse_four_permitted_combinations_and_exclusive_check_constraints(): void
    {
        $service = app(OrganizationMembershipService::class);
        $buyer = $service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Hub',
            'contact_email' => 'b@hub.in',
            'contact_phone' => '9876566661',
            'operating_address' => 'Anand',
            'district' => 'Anand',
        ], User::factory()->create());

        $logistics = $service->createLogisticsOrganizationWithOwner([
            'name' => '3PL Hub',
            'contact_email' => 'l@hub.in',
            'contact_phone' => '9876566662',
            'operating_address' => 'Mundra',
            'district' => 'Kutch',
        ], User::factory()->create());

        // 4 valid combinations
        $w1 = Warehouse::create(['code' => 'WH-BB', 'name' => 'Buyer-Buyer', 'owner_buyer_org_id' => $buyer->id, 'operator_buyer_org_id' => $buyer->id, 'address' => 'A', 'district' => 'Anand']);
        $w2 = Warehouse::create(['code' => 'WH-BL', 'name' => 'Buyer-3PL', 'owner_buyer_org_id' => $buyer->id, 'operator_logistics_org_id' => $logistics->id, 'address' => 'B', 'district' => 'Anand']);
        $w3 = Warehouse::create(['code' => 'WH-LB', 'name' => '3PL-Buyer', 'owner_logistics_org_id' => $logistics->id, 'operator_buyer_org_id' => $buyer->id, 'address' => 'C', 'district' => 'Kutch']);
        $w4 = Warehouse::create(['code' => 'WH-LL', 'name' => '3PL-3PL', 'owner_logistics_org_id' => $logistics->id, 'operator_logistics_org_id' => $logistics->id, 'address' => 'D', 'district' => 'Kutch']);

        $this->assertCount(4, [$w1, $w2, $w3, $w4]);

        // Zero owners rejected
        try {
            Warehouse::create(['code' => 'WH-BAD1', 'name' => 'Bad', 'operator_buyer_org_id' => $buyer->id, 'address' => 'X', 'district' => 'Anand']);
            $this->fail('Expected CHECK constraint failure for zero owners.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('chk_warehouse_owner_exclusive', $e->getMessage());
        }

        // Dual owners rejected
        try {
            Warehouse::create(['code' => 'WH-BAD2', 'name' => 'Bad', 'owner_buyer_org_id' => $buyer->id, 'owner_logistics_org_id' => $logistics->id, 'operator_buyer_org_id' => $buyer->id, 'address' => 'X', 'district' => 'Anand']);
            $this->fail('Expected CHECK constraint failure for dual owners.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('chk_warehouse_owner_exclusive', $e->getMessage());
        }
    }

    public function test_compartment_hierarchy_cross_warehouse_and_staff_authorization_policies(): void
    {
        $service = app(OrganizationMembershipService::class);
        $ownerUser = User::factory()->create();
        $staffUser = User::factory()->create();

        $buyer = $service->createBuyerOrganizationWithOwner([
            'name' => 'Owner Corp',
            'contact_email' => 'o@corp.in',
            'contact_phone' => '9876577771',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $ownerUser);

        $wh1 = Warehouse::create(['code' => 'WH-01', 'name' => 'Main Silo', 'owner_buyer_org_id' => $buyer->id, 'operator_buyer_org_id' => $buyer->id, 'address' => 'Rajkot', 'district' => 'Rajkot']);
        $wh2 = Warehouse::create(['code' => 'WH-02', 'name' => 'Sub Silo', 'owner_buyer_org_id' => $buyer->id, 'operator_buyer_org_id' => $buyer->id, 'address' => 'Gondal', 'district' => 'Rajkot']);

        $chamber = WarehouseCompartment::create(['warehouse_id' => $wh1->id, 'code' => 'CH-1', 'name' => 'Chamber 1', 'type' => 'chamber']);
        $zone = WarehouseCompartment::create(['warehouse_id' => $wh1->id, 'parent_id' => $chamber->id, 'code' => 'ZN-1', 'name' => 'Quarantine Zone', 'type' => 'zone', 'is_quarantine_zone' => true]);

        // Cross-warehouse parent rejected
        try {
            WarehouseCompartment::create(['warehouse_id' => $wh2->id, 'parent_id' => $chamber->id, 'code' => 'ZN-X', 'name' => 'Bad Zone', 'type' => 'zone']);
            $this->fail('Expected cross-warehouse parent exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('same warehouse', $e->getMessage());
        }

        // Invalid hierarchy level (chamber under zone) rejected
        try {
            WarehouseCompartment::create(['warehouse_id' => $wh1->id, 'parent_id' => $zone->id, 'code' => 'CH-BAD', 'name' => 'Bad Chamber', 'type' => 'chamber']);
            $this->fail('Expected invalid hierarchy exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Invalid hierarchy', $e->getMessage());
        }

        // Owner without staff membership cannot operate warehouse
        $this->assertTrue($ownerUser->can('updateFacility', $wh1));
        $this->assertFalse($ownerUser->can('operate', $wh1));

        // Active staff membership grants operate
        $staffMembership = WarehouseStaffMembership::create([
            'warehouse_id' => $wh1->id,
            'user_id' => $staffUser->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);
        $this->assertTrue($staffUser->can('operate', $wh1));
        $this->assertTrue($staffUser->associatedWarehouses()->where('warehouses.id', $wh1->id)->exists());

        // Suspending staff revokes operate immediately
        $staffMembership->update(['status' => WarehouseStaffMembership::STATUS_SUSPENDED]);
        $this->assertFalse($staffUser->fresh()->can('operate', $wh1));
    }
}

<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class Task015MembershipLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private OrganizationMembershipService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(OrganizationMembershipService::class);
    }

    public function test_supplier_member_remove_deactivates_without_deleting_and_revokes_access(): void
    {
        $owner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $otherOwner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $org = SupplierOrganization::create([
            'name' => 'Test Supplier Org',
            'slug' => 'test-supplier-org',
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => $owner->phone ?? '9800000001',
            'operating_address' => 'Test Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $otherOrg = SupplierOrganization::create([
            'name' => 'Other Supplier Org',
            'slug' => 'other-supplier-org',
            'category' => 'seeds',
            'authorized_representative_name' => $otherOwner->name,
            'contact_email' => $otherOwner->email,
            'contact_phone' => $otherOwner->phone ?? '9800000002',
            'operating_address' => 'Other Addr',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        $ownerMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $owner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);
        $staffMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $staff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $otherOrg->id,
            'user_id' => $staff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $otherOrg->id,
            'user_id' => $otherOwner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);

        // Cross-org deactivation denied
        $this->actingAs($otherOwner)
            ->post(route('supplier.members.status', $staffMember), ['status' => 'inactive'])
            ->assertForbidden();

        // DELETE route deactivates rather than physically deleting
        $this->actingAs($owner)
            ->delete(route('supplier.members.destroy', $staffMember))
            ->assertRedirect();

        $staffMember->refresh();
        $this->assertSame(SupplierMember::STATUS_INACTIVE, $staffMember->status);
        $this->assertNotNull($staffMember->deactivated_at);
        $firstDeactivatedAt = $staffMember->deactivated_at->toIso8601String();

        // Idempotent repeated deactivation preserves deactivated_at
        $this->service->updateSupplierMembership($staffMember, null, SupplierMember::STATUS_INACTIVE);
        $this->assertSame($firstDeactivatedAt, $staffMember->fresh()->deactivated_at->toIso8601String());

        // Access immediately revoked for Org A, preserved for Org B
        $this->assertFalse($staff->fresh()->can('view', $org));
        $this->assertFalse($staff->fresh()->can('update', $org));
        $this->assertFalse($org->hasMember($staff->fresh()));
        $this->assertTrue($staff->fresh()->can('view', $otherOrg));
        $this->assertCount(1, $staff->fresh()->supplierOrganizations);

        // Last-active-owner protection
        $this->expectException(ValidationException::class);
        $this->service->updateSupplierMembership($ownerMember, null, SupplierMember::STATUS_INACTIVE);
    }

    public function test_supplier_member_reactivation_restores_access(): void
    {
        $owner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $org = SupplierOrganization::create([
            'name' => 'Reactivate Supplier',
            'slug' => 'reactivate-supplier',
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9800000003',
            'operating_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $owner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);
        $staffMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $staff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_INACTIVE,
            'deactivated_at' => now(),
        ]);

        $this->assertFalse($staff->can('update', $org));

        $this->actingAs($owner)
            ->post(route('supplier.members.status', $staffMember), ['status' => 'active'])
            ->assertRedirect();

        $staffMember->refresh();
        $this->assertSame(SupplierMember::STATUS_ACTIVE, $staffMember->status);
        $this->assertNull($staffMember->deactivated_at);
        $this->assertTrue($staff->fresh()->can('update', $org));
    }

    public function test_supplier_add_member_rejects_and_preserves_deactivated_and_active_memberships(): void
    {
        $owner = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $inactiveStaff = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $activeStaff = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $org = SupplierOrganization::create([
            'name' => 'No Implicit Reactivate Supplier',
            'slug' => 'no-implicit-reactivate-supplier',
            'category' => 'seeds',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '9800000004',
            'operating_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $owner->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);

        $deactivatedAt = now()->subDays(3)->startOfSecond();
        $inactiveMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $inactiveStaff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_INACTIVE,
            'is_primary_contact' => false,
            'deactivated_at' => $deactivatedAt,
        ]);

        $activeMember = SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $activeStaff->id,
            'role_in_org' => SupplierMember::ROLE_MANAGER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
        ]);

        // Attempt to implicitly reactivate and change role of deactivated member
        $this->actingAs($owner)
            ->post(route('supplier.members.store'), [
                'name' => $inactiveStaff->name,
                'email' => $inactiveStaff->email,
                'phone' => '9800000044',
                'role_in_org' => 'sales_rep',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email')
            ->assertSessionHas('warning');

        $inactiveMember->refresh();
        $this->assertSame(SupplierMember::STATUS_INACTIVE, $inactiveMember->status);
        $this->assertSame(SupplierMember::ROLE_MANAGER, $inactiveMember->role_in_org);
        $this->assertSame($deactivatedAt->toIso8601String(), $inactiveMember->deactivated_at->toIso8601String());
        $this->assertFalse($inactiveStaff->fresh()->can('update', $org));
        $this->assertSame(1, SupplierMember::where('supplier_organization_id', $org->id)->where('user_id', $inactiveStaff->id)->count());

        // Attempt to silently overwrite role of existing active member
        $this->actingAs($owner)
            ->post(route('supplier.members.store'), [
                'name' => $activeStaff->name,
                'email' => $activeStaff->email,
                'phone' => '9800000045',
                'role_in_org' => 'operations',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email')
            ->assertSessionHas('warning');

        $activeMember->refresh();
        $this->assertSame(SupplierMember::STATUS_ACTIVE, $activeMember->status);
        $this->assertSame(SupplierMember::ROLE_MANAGER, $activeMember->role_in_org);
        $this->assertSame(1, SupplierMember::where('supplier_organization_id', $org->id)->where('user_id', $activeStaff->id)->count());
    }

    public function test_warehouse_store_staff_rejects_and_preserves_deactivated_and_active_memberships(): void
    {
        $owner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $inactiveStaff = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $activeStaff = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $buyerOrg = $this->service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Corp WH Guard',
            'buyer_type' => 'processor',
            'contact_email' => $owner->email,
            'contact_phone' => '9800000030',
            'operating_address' => 'Addr',
            'district' => 'Ahmedabad',
        ], $owner);

        $warehouse = Warehouse::create([
            'name' => 'WH Guard Test',
            'code' => 'WH-GUARD-01',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Addr',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'status' => Warehouse::STATUS_ACTIVE,
        ]);

        $deactivatedAt = now()->subDays(2)->startOfSecond();
        $inactiveMembership = WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $inactiveStaff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            'status' => WarehouseStaffMembership::STATUS_INACTIVE,
            'deactivated_at' => $deactivatedAt,
        ]);

        $activeMembership = WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $activeStaff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        // Attempt to implicitly reactivate and change role of deactivated warehouse staff
        $this->actingAs($owner)
            ->post(route('enterprise.staff.store', $warehouse), [
                'email' => $inactiveStaff->email,
                'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            ])
            ->assertRedirect(route('enterprise.warehouses.show', $warehouse->id))
            ->assertSessionHasErrors('email');

        $inactiveMembership->refresh();
        $this->assertSame(WarehouseStaffMembership::STATUS_INACTIVE, $inactiveMembership->status);
        $this->assertSame(WarehouseStaffMembership::ROLE_RECEIVING_CLERK, $inactiveMembership->role_in_facility);
        $this->assertSame($deactivatedAt->toIso8601String(), $inactiveMembership->deactivated_at->toIso8601String());
        $this->assertFalse($inactiveStaff->fresh()->can('operate', $warehouse));
        $this->assertSame(1, WarehouseStaffMembership::where('warehouse_id', $warehouse->id)->where('user_id', $inactiveStaff->id)->count());

        // Attempt to silently overwrite role of existing active warehouse staff
        $this->actingAs($owner)
            ->post(route('enterprise.staff.store', $warehouse), [
                'email' => $activeStaff->email,
                'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            ])
            ->assertRedirect(route('enterprise.warehouses.show', $warehouse->id))
            ->assertSessionHasErrors('email');

        $activeMembership->refresh();
        $this->assertSame(WarehouseStaffMembership::STATUS_ACTIVE, $activeMembership->status);
        $this->assertSame(WarehouseStaffMembership::ROLE_RECEIVING_CLERK, $activeMembership->role_in_facility);
        $this->assertSame(1, WarehouseStaffMembership::where('warehouse_id', $warehouse->id)->where('user_id', $activeStaff->id)->count());
    }

    public function test_fpo_member_lifecycle_isolation_and_last_admin_protection(): void
    {
        $admin = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $fpo = FpoOrganization::create([
            'name' => 'Test FPO',
            'slug' => 'test-fpo',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-FPO-01',
            'registered_address' => 'Addr',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $admin->name,
            'contact_email' => $admin->email,
            'contact_phone' => '9800000010',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
        $otherFpo = FpoOrganization::create([
            'name' => 'Other FPO',
            'slug' => 'other-fpo',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-FPO-02',
            'registered_address' => 'Addr',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'authorized_representative_name' => $outsider->name,
            'contact_email' => $outsider->email,
            'contact_phone' => '9800000011',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);

        $adminMember = FpoMember::create([
            'fpo_organization_id' => $fpo->id,
            'user_id' => $admin->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN,
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => true,
        ]);
        $staffMember = FpoMember::create([
            'fpo_organization_id' => $fpo->id,
            'user_id' => $staff->id,
            'role_in_fpo' => FpoMember::ROLE_CEO,
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => false,
        ]);
        FpoMember::create([
            'fpo_organization_id' => $otherFpo->id,
            'user_id' => $outsider->id,
            'role_in_fpo' => FpoMember::ROLE_ADMIN,
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => true,
        ]);

        // Cross-org denied
        $this->actingAs($outsider)
            ->post(route('fpo.staff-members.status', $staffMember), ['status' => 'inactive'])
            ->assertForbidden();

        // Deactivate CEO via HTTP
        $this->actingAs($admin)
            ->post(route('fpo.staff-members.status', $staffMember), ['status' => 'inactive'])
            ->assertRedirect();

        $this->assertFalse($staff->fresh()->can('view', $fpo));
        $this->assertFalse($fpo->hasStaffMember($staff->fresh()));
        $this->assertCount(0, $staff->fresh()->fpoOrganizations);

        // Reactivate CEO via HTTP
        $this->actingAs($admin)
            ->post(route('fpo.staff-members.status', $staffMember), ['status' => 'active'])
            ->assertRedirect();
        $this->assertTrue($staff->fresh()->can('update', $fpo));

        // Deactivate CEO again, then verify last-admin protection on remaining admin
        $this->service->updateFpoMembership($staffMember, null, FpoMember::STATUS_INACTIVE);
        $this->expectException(ValidationException::class);
        $this->service->updateFpoMembership($adminMember, null, FpoMember::STATUS_INACTIVE);
    }

    public function test_buyer_logistics_and_warehouse_member_http_lifecycle(): void
    {
        $owner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $staff = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $buyerOrg = $this->service->createBuyerOrganizationWithOwner([
            'name' => 'Buyer Corp A',
            'buyer_type' => 'processor',
            'contact_email' => $owner->email,
            'contact_phone' => '9800000020',
            'operating_address' => 'Addr',
            'district' => 'Ahmedabad',
        ], $owner);
        $buyerStaff = BuyerMember::create([
            'buyer_organization_id' => $buyerOrg->id,
            'user_id' => $staff->id,
            'role_in_org' => BuyerMember::ROLE_PROCUREMENT_OFFICER,
            'status' => BuyerMember::STATUS_ACTIVE,
        ]);
        $buyerOwnerMember = BuyerMember::where('buyer_organization_id', $buyerOrg->id)->where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($outsider)
            ->post(route('enterprise.buyer-orgs.members.status', [$buyerOrg, $buyerStaff]), ['status' => 'inactive'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('enterprise.buyer-orgs.members.status', [$buyerOrg, $buyerStaff]), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertFalse($staff->fresh()->can('procure', $buyerOrg));

        $this->actingAs($owner)
            ->post(route('enterprise.buyer-orgs.members.status', [$buyerOrg, $buyerStaff]), ['status' => 'active'])
            ->assertRedirect();
        $this->assertTrue($staff->fresh()->can('procure', $buyerOrg));

        // Logistics Org
        $logOrg = $this->service->createLogisticsOrganizationWithOwner([
            'name' => 'Logistics Corp A',
            'contact_email' => $owner->email,
            'contact_phone' => '9800000021',
            'operating_address' => 'Addr',
            'district' => 'Rajkot',
        ], $owner);
        $logStaff = LogisticsMember::create([
            'logistics_organization_id' => $logOrg->id,
            'user_id' => $staff->id,
            'role_in_org' => LogisticsMember::ROLE_DISPATCHER,
            'status' => LogisticsMember::STATUS_ACTIVE,
        ]);

        $this->actingAs($owner)
            ->post(route('enterprise.logistics-orgs.members.status', [$logOrg, $logStaff]), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertFalse($staff->fresh()->can('view', $logOrg));

        $this->actingAs($owner)
            ->post(route('enterprise.logistics-orgs.members.status', [$logOrg, $logStaff]), ['status' => 'active'])
            ->assertRedirect();
        $this->assertTrue($staff->fresh()->can('view', $logOrg));

        // Warehouse Staff Membership
        $warehouse = Warehouse::create([
            'name' => 'WH Test',
            'code' => 'WH-TEST-01',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Addr',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'status' => Warehouse::STATUS_ACTIVE,
        ]);
        $whStaff = WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $staff->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        $this->actingAs($owner)
            ->post(route('enterprise.staff.status', [$warehouse, $whStaff]), ['status' => 'inactive'])
            ->assertRedirect();
        $this->assertFalse($staff->fresh()->can('operate', $warehouse));
        $this->assertDatabaseHas('warehouse_staff_memberships', ['id' => $whStaff->id, 'status' => 'inactive']);

        $this->actingAs($owner)
            ->post(route('enterprise.staff.status', [$warehouse, $whStaff]), ['status' => 'active'])
            ->assertRedirect();
        $this->assertTrue($staff->fresh()->can('operate', $warehouse));

        // Last-admin protection on Buyer & Logistics
        $buyerOrg->update(['status' => BuyerOrganization::STATUS_ACTIVE]);
        $this->assertThrows(
            fn () => $this->service->updateBuyerMembership($buyerOwnerMember, null, BuyerMember::STATUS_INACTIVE),
            ValidationException::class
        );
        $logOwnerMember = LogisticsMember::where('logistics_organization_id', $logOrg->id)->where('user_id', $owner->id)->firstOrFail();
        $this->assertThrows(
            fn () => $this->service->updateLogisticsMembership($logOwnerMember, null, LogisticsMember::STATUS_INACTIVE),
            ValidationException::class
        );
    }

    public function test_migration_up_and_rollback_guard_on_disposable_file_sqlite(): void
    {
        $tmpPath = sys_get_temp_dir().'/nxt_task015_'.uniqid('', true).'.sqlite';
        touch($tmpPath);

        try {
            Config::set('database.connections.disposable_015', [
                'driver' => 'sqlite',
                'database' => $tmpPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            DB::purge('disposable_015');

            $exitCode = Artisan::call('migrate', [
                '--database' => 'disposable_015',
                '--force' => true,
                '--no-interaction' => true,
            ]);
            $this->assertSame(0, $exitCode, Artisan::output());

            $conn = DB::connection('disposable_015');
            $this->assertTrue($conn->getSchemaBuilder()->hasColumn('supplier_members', 'status'));
            $this->assertTrue($conn->getSchemaBuilder()->hasColumn('supplier_members', 'deactivated_at'));
            $this->assertTrue($conn->getSchemaBuilder()->hasColumn('fpo_members', 'status'));
            $this->assertTrue($conn->getSchemaBuilder()->hasColumn('fpo_members', 'deactivated_at'));

            $this->assertSame('ok', $conn->selectOne('PRAGMA integrity_check')->integrity_check);
            $this->assertSame([], $conn->select('PRAGMA foreign_key_check'));

            // Seed inactive supplier member and verify down() aborts without losing data
            $userId = $conn->table('users')->insertGetId([
                'name' => 'Sup User',
                'email' => 'sup@example.test',
                'phone' => '9800000099',
                'role' => 'supplier',
                'status' => 'active',
                'password' => 'x',
            ]);
            $orgId = $conn->table('supplier_organizations')->insertGetId([
                'name' => 'Sup Org',
                'slug' => 'sup-org-015',
                'category' => 'seeds',
                'authorized_representative_name' => 'Sup User',
                'contact_email' => 'sup@example.test',
                'contact_phone' => '9800000099',
                'operating_address' => 'Addr',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'verification_status' => 'approved',
            ]);
            $conn->table('supplier_members')->insert([
                'supplier_organization_id' => $orgId,
                'user_id' => $userId,
                'role_in_org' => 'manager',
                'status' => 'inactive',
                'is_primary_contact' => 0,
                'deactivated_at' => now()->toDateTimeString(),
            ]);

            $migration = require database_path('migrations/2026_12_14_000001_add_lifecycle_status_to_supplier_and_fpo_members.php');
            $ref = new \ReflectionProperty($migration, 'connection');
            $ref->setAccessible(true);
            $ref->setValue($migration, 'disposable_015');

            $this->expectException(RuntimeException::class);
            $migration->down();
        } finally {
            DB::purge('disposable_015');
            foreach ([$tmpPath, $tmpPath.'-wal', $tmpPath.'-shm', $tmpPath.'-journal'] as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }
        }
    }
}

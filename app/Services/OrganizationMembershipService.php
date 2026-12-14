<?php

namespace App\Services;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\FpoMember;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\SupplierMember;
use App\Models\User;
use App\Models\WarehouseStaffMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrganizationMembershipService
{
    public function __construct(
        protected ?OffboardingAuditService $offboardingAuditService = null,
    ) {
        $this->offboardingAuditService ??= app(OffboardingAuditService::class);
    }

    /**
     * Atomically create a BuyerOrganization and its initial active Owner membership.
     *
     * @param  array<string, mixed>  $orgData
     */
    public function createBuyerOrganizationWithOwner(array $orgData, User $ownerUser): BuyerOrganization
    {
        return $this->runSerializedWrite(function () use ($orgData, $ownerUser): BuyerOrganization {
            $slug = $orgData['slug'] ?? (Str::slug($orgData['name']).'-'.Str::lower(Str::random(4)));

            $org = BuyerOrganization::create(array_merge($orgData, [
                'slug' => $slug,
                'status' => $orgData['status'] ?? BuyerOrganization::STATUS_ACTIVE,
                'verification_status' => $orgData['verification_status'] ?? BuyerOrganization::VERIFICATION_PENDING,
            ]));

            BuyerMember::create([
                'buyer_organization_id' => $org->id,
                'user_id' => $ownerUser->id,
                'role_in_org' => BuyerMember::ROLE_OWNER,
                'status' => BuyerMember::STATUS_ACTIVE,
                'is_primary_contact' => true,
            ]);

            return $org->fresh(['members']);
        });
    }

    /**
     * Atomically create a LogisticsOrganization and its initial active Owner membership.
     *
     * @param  array<string, mixed>  $orgData
     */
    public function createLogisticsOrganizationWithOwner(array $orgData, User $ownerUser): LogisticsOrganization
    {
        return $this->runSerializedWrite(function () use ($orgData, $ownerUser): LogisticsOrganization {
            $slug = $orgData['slug'] ?? (Str::slug($orgData['name']).'-'.Str::lower(Str::random(4)));

            $org = LogisticsOrganization::create(array_merge($orgData, [
                'slug' => $slug,
                'status' => $orgData['status'] ?? LogisticsOrganization::STATUS_ACTIVE,
                'verification_status' => $orgData['verification_status'] ?? LogisticsOrganization::VERIFICATION_PENDING,
            ]));

            LogisticsMember::create([
                'logistics_organization_id' => $org->id,
                'user_id' => $ownerUser->id,
                'role_in_org' => LogisticsMember::ROLE_OWNER,
                'status' => LogisticsMember::STATUS_ACTIVE,
                'is_primary_contact' => true,
            ]);

            return $org->fresh(['members']);
        });
    }

    /**
     * Update a BuyerMember role or status while enforcing last-active-administrator protection.
     */
    public function updateBuyerMembership(
        BuyerMember $member,
        ?string $newRole = null,
        ?string $newStatus = null,
        ?User $actor = null,
        ?string $reason = null,
    ): BuyerMember {
        return $this->runSerializedWrite(function () use ($member, $newRole, $newStatus, $actor, $reason): BuyerMember {
            $locked = BuyerMember::findOrFail($member->id);

            $previousRole = $locked->role_in_org;
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            if (! in_array($targetRole, BuyerMember::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'role_in_org' => ["Invalid corporate buyer role: {$targetRole}."],
                ]);
            }

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked->fresh();
            }

            if ($locked->isAdminRole() && $locked->isActive()) {
                $losingAdminAuthority = $targetStatus !== BuyerMember::STATUS_ACTIVE
                    || ! in_array($targetRole, BuyerMember::ADMIN_ROLES, true);

                if ($losingAdminAuthority) {
                    $otherActiveAdmins = BuyerMember::where('buyer_organization_id', $locked->buyer_organization_id)
                        ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
                        ->where('status', BuyerMember::STATUS_ACTIVE)
                        ->where('id', '!=', $locked->id)
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        throw ValidationException::withMessages([
                            'membership' => ['Cannot deactivate, suspend, or demote the last active owner/admin of the buyer organization.'],
                        ]);
                    }
                }
            }

            $locked->role_in_org = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === BuyerMember::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: 'buyer_member',
                membershipId: (int) $locked->id,
                organizationType: 'buyer_organization',
                organizationId: (int) $locked->buyer_organization_id,
                previousStatus: $previousStatus,
                newStatus: $targetStatus,
                previousRole: $previousRole,
                newRole: $targetRole,
                reason: $reason,
            );

            return $locked->fresh();
        });
    }

    /**
     * Update a LogisticsMember role or status while enforcing last-active-administrator protection.
     */
    public function updateLogisticsMembership(
        LogisticsMember $member,
        ?string $newRole = null,
        ?string $newStatus = null,
        ?User $actor = null,
        ?string $reason = null,
    ): LogisticsMember {
        return $this->runSerializedWrite(function () use ($member, $newRole, $newStatus, $actor, $reason): LogisticsMember {
            $locked = LogisticsMember::findOrFail($member->id);

            $previousRole = $locked->role_in_org;
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            if (! in_array($targetRole, LogisticsMember::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'role_in_org' => ["Invalid logistics role: {$targetRole}."],
                ]);
            }

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked->fresh();
            }

            if ($locked->isAdminRole() && $locked->isActive()) {
                $losingAdminAuthority = $targetStatus !== LogisticsMember::STATUS_ACTIVE
                    || ! in_array($targetRole, LogisticsMember::ADMIN_ROLES, true);

                if ($losingAdminAuthority) {
                    $otherActiveAdmins = LogisticsMember::where('logistics_organization_id', $locked->logistics_organization_id)
                        ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
                        ->where('status', LogisticsMember::STATUS_ACTIVE)
                        ->where('id', '!=', $locked->id)
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        throw ValidationException::withMessages([
                            'membership' => ['Cannot deactivate, suspend, or demote the last active owner/admin of the logistics organization.'],
                        ]);
                    }
                }
            }

            $locked->role_in_org = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === LogisticsMember::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: 'logistics_member',
                membershipId: (int) $locked->id,
                organizationType: 'logistics_organization',
                organizationId: (int) $locked->logistics_organization_id,
                previousStatus: $previousStatus,
                newStatus: $targetStatus,
                previousRole: $previousRole,
                newRole: $targetRole,
                reason: $reason,
            );

            return $locked->fresh();
        });
    }

    /**
     * Update a WarehouseStaffMembership role or status idempotently without physical deletion.
     */
    public function updateWarehouseStaffMembership(
        WarehouseStaffMembership $membership,
        ?string $newRole = null,
        ?string $newStatus = null,
        ?User $actor = null,
        ?string $reason = null,
    ): WarehouseStaffMembership {
        return $this->runSerializedWrite(function () use ($membership, $newRole, $newStatus, $actor, $reason): WarehouseStaffMembership {
            $locked = WarehouseStaffMembership::findOrFail($membership->id);

            $previousRole = $locked->role_in_facility;
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            if (! in_array($targetRole, WarehouseStaffMembership::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'role_in_facility' => ["Invalid warehouse staff role: {$targetRole}."],
                ]);
            }

            if (! in_array($targetStatus, [WarehouseStaffMembership::STATUS_ACTIVE, WarehouseStaffMembership::STATUS_INACTIVE, WarehouseStaffMembership::STATUS_SUSPENDED], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid warehouse membership status: {$targetStatus}."],
                ]);
            }

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked->fresh();
            }

            $locked->role_in_facility = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === WarehouseStaffMembership::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: 'warehouse_staff_membership',
                membershipId: (int) $locked->id,
                organizationType: 'warehouse',
                organizationId: (int) $locked->warehouse_id,
                previousStatus: $previousStatus,
                newStatus: $targetStatus,
                previousRole: $previousRole,
                newRole: $targetRole,
                reason: $reason,
            );

            return $locked->fresh();
        });
    }

    /**
     * Update a SupplierMember role or status while enforcing last-active-owner protection.
     */
    public function updateSupplierMembership(
        SupplierMember $member,
        ?string $newRole = null,
        ?string $newStatus = null,
        ?User $actor = null,
        ?string $reason = null,
    ): SupplierMember {
        return $this->runSerializedWrite(function () use ($member, $newRole, $newStatus, $actor, $reason): SupplierMember {
            $locked = SupplierMember::findOrFail($member->id);

            $previousRole = $locked->role_in_org;
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            if (! in_array($targetRole, SupplierMember::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'role_in_org' => ["Invalid supplier role: {$targetRole}."],
                ]);
            }

            if (! in_array($targetStatus, SupplierMember::ALLOWED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid supplier membership status: {$targetStatus}."],
                ]);
            }

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked->fresh();
            }

            if ($locked->isAdminRole() && $locked->isActive()) {
                $losingAdminAuthority = $targetStatus !== SupplierMember::STATUS_ACTIVE
                    || ! in_array($targetRole, SupplierMember::ADMIN_ROLES, true);

                if ($losingAdminAuthority) {
                    $otherActiveAdmins = SupplierMember::where('supplier_organization_id', $locked->supplier_organization_id)
                        ->whereIn('role_in_org', SupplierMember::ADMIN_ROLES)
                        ->where('status', SupplierMember::STATUS_ACTIVE)
                        ->where('id', '!=', $locked->id)
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        throw ValidationException::withMessages([
                            'membership' => ['Cannot deactivate, suspend, or demote the last active owner of the supplier organization.'],
                        ]);
                    }
                }
            }

            $locked->role_in_org = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === SupplierMember::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: 'supplier_member',
                membershipId: (int) $locked->id,
                organizationType: 'supplier_organization',
                organizationId: (int) $locked->supplier_organization_id,
                previousStatus: $previousStatus,
                newStatus: $targetStatus,
                previousRole: $previousRole,
                newRole: $targetRole,
                reason: $reason,
            );

            return $locked->fresh();
        });
    }

    /**
     * Update an FpoMember role or status while enforcing last-active-admin protection.
     */
    public function updateFpoMembership(
        FpoMember $member,
        ?string $newRole = null,
        ?string $newStatus = null,
        ?User $actor = null,
        ?string $reason = null,
    ): FpoMember {
        return $this->runSerializedWrite(function () use ($member, $newRole, $newStatus, $actor, $reason): FpoMember {
            $locked = FpoMember::findOrFail($member->id);

            $previousRole = $locked->role_in_fpo;
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            if (! in_array($targetRole, FpoMember::ALLOWED_ROLES, true)) {
                throw ValidationException::withMessages([
                    'role_in_fpo' => ["Invalid FPO role: {$targetRole}."],
                ]);
            }

            if (! in_array($targetStatus, FpoMember::ALLOWED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Invalid FPO membership status: {$targetStatus}."],
                ]);
            }

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked->fresh();
            }

            if ($locked->isAdminRole() && $locked->isActive()) {
                $losingAdminAuthority = $targetStatus !== FpoMember::STATUS_ACTIVE
                    || ! in_array($targetRole, FpoMember::ADMIN_ROLES, true);

                if ($losingAdminAuthority) {
                    $otherActiveAdmins = FpoMember::where('fpo_organization_id', $locked->fpo_organization_id)
                        ->whereIn('role_in_fpo', FpoMember::ADMIN_ROLES)
                        ->where('status', FpoMember::STATUS_ACTIVE)
                        ->where('id', '!=', $locked->id)
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        throw ValidationException::withMessages([
                            'membership' => ['Cannot deactivate, suspend, or demote the last active administrator of the FPO organization.'],
                        ]);
                    }
                }
            }

            $locked->role_in_fpo = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === FpoMember::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: 'fpo_member',
                membershipId: (int) $locked->id,
                organizationType: 'fpo_organization',
                organizationId: (int) $locked->fpo_organization_id,
                previousStatus: $previousStatus,
                newStatus: $targetStatus,
                previousRole: $previousRole,
                newRole: $targetRole,
                reason: $reason,
            );

            return $locked->fresh();
        });
    }

    /**
     * Execute write operation with SQLite-safe immediate serialization when at root transaction level.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    protected function runSerializedWrite(callable $callback): mixed
    {
        if (DB::getDriverName() === 'sqlite' && DB::transactionLevel() === 0) {
            $pdo = DB::getPdo();
            $pdo->exec('BEGIN IMMEDIATE');

            try {
                $result = $callback();
                $pdo->exec('COMMIT');

                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                }

                throw $e;
            }
        }

        return DB::transaction($callback);
    }
}

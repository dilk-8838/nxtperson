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
use App\Support\Reject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
     * Update a BuyerMember role or status while the organization keeps at least one active administrator.
     */
    public function updateBuyerMembership(BuyerMember $member, ?string $newRole = null, ?string $newStatus = null, ?User $actor = null, ?string $reason = null): BuyerMember
    {
        return $this->updateMembership($member, 'role_in_org', 'buyer_organization_id', 'buyer_member', 'buyer_organization', 'corporate buyer', 'owner/admin of the buyer organization', $newRole, $newStatus, $actor, $reason);
    }

    /**
     * Update a LogisticsMember role or status while the organization keeps at least one active administrator.
     */
    public function updateLogisticsMembership(LogisticsMember $member, ?string $newRole = null, ?string $newStatus = null, ?User $actor = null, ?string $reason = null): LogisticsMember
    {
        return $this->updateMembership($member, 'role_in_org', 'logistics_organization_id', 'logistics_member', 'logistics_organization', 'logistics', 'owner/admin of the logistics organization', $newRole, $newStatus, $actor, $reason);
    }

    /**
     * Update a WarehouseStaffMembership role or status without physical deletion.
     */
    public function updateWarehouseStaffMembership(WarehouseStaffMembership $membership, ?string $newRole = null, ?string $newStatus = null, ?User $actor = null, ?string $reason = null): WarehouseStaffMembership
    {
        return $this->updateMembership($membership, 'role_in_facility', 'warehouse_id', 'warehouse_staff_membership', 'warehouse', 'warehouse staff', null, $newRole, $newStatus, $actor, $reason);
    }

    /**
     * Update a SupplierMember role or status while the organization keeps at least one active administrator.
     */
    public function updateSupplierMembership(SupplierMember $member, ?string $newRole = null, ?string $newStatus = null, ?User $actor = null, ?string $reason = null): SupplierMember
    {
        return $this->updateMembership($member, 'role_in_org', 'supplier_organization_id', 'supplier_member', 'supplier_organization', 'supplier', 'owner of the supplier organization', $newRole, $newStatus, $actor, $reason);
    }

    /**
     * Update a FpoMember role or status while the organization keeps at least one active administrator.
     */
    public function updateFpoMembership(FpoMember $member, ?string $newRole = null, ?string $newStatus = null, ?User $actor = null, ?string $reason = null): FpoMember
    {
        return $this->updateMembership($member, 'role_in_fpo', 'fpo_organization_id', 'fpo_member', 'fpo_organization', 'FPO', 'administrator of the FPO organization', $newRole, $newStatus, $actor, $reason);
    }

    /**
     * The rules every membership change follows, whatever the organization.
     *
     * @template T of BuyerMember|LogisticsMember|WarehouseStaffMembership|SupplierMember|FpoMember
     *
     * @param  T  $member
     * @param  string|null  $lastAdminLabel  null when the organization may be left without an administrator
     * @return T
     */
    private function updateMembership(Model $member, string $roleColumn, string $orgColumn, string $membershipType, string $organizationType, string $label, ?string $lastAdminLabel, ?string $newRole, ?string $newStatus, ?User $actor, ?string $reason): Model
    {
        return $this->runSerializedWrite(function () use ($member, $roleColumn, $orgColumn, $membershipType, $organizationType, $label, $lastAdminLabel, $newRole, $newStatus, $actor, $reason): Model {
            $locked = $member::findOrFail($member->id);

            $previousRole = $locked->{$roleColumn};
            $previousStatus = $locked->status;
            $targetRole = $newRole ?? $previousRole;
            $targetStatus = $newStatus ?? $previousStatus;

            Reject::if(! in_array($targetRole, $member::ALLOWED_ROLES, true), $roleColumn, "Invalid {$label} role: {$targetRole}.");
            Reject::if(! in_array($targetStatus, [$member::STATUS_ACTIVE, $member::STATUS_INACTIVE, $member::STATUS_SUSPENDED], true), 'status', "Invalid {$label} membership status: {$targetStatus}.");

            if ($previousStatus === $targetStatus && $previousRole === $targetRole) {
                return $locked;
            }

            if ($lastAdminLabel !== null && $locked->isAdminRole() && $locked->isActive()
                && ($targetStatus !== $member::STATUS_ACTIVE || ! in_array($targetRole, $member::ADMIN_ROLES, true))) {
                $hasAnotherAdmin = $member::where($orgColumn, $locked->{$orgColumn})
                    ->whereIn($roleColumn, $member::ADMIN_ROLES)
                    ->where('status', $member::STATUS_ACTIVE)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                Reject::if(! $hasAnotherAdmin, 'membership', "Cannot deactivate, suspend, or demote the last active {$lastAdminLabel}.");
            }

            $locked->{$roleColumn} = $targetRole;
            $locked->status = $targetStatus;
            $locked->deactivated_at = $targetStatus === $member::STATUS_ACTIVE ? null : ($locked->deactivated_at ?? now());
            $locked->save();

            $this->offboardingAuditService->recordMembershipTransition(
                actor: $actor,
                targetUserId: (int) $locked->user_id,
                membershipType: $membershipType,
                membershipId: (int) $locked->id,
                organizationType: $organizationType,
                organizationId: (int) $locked->{$orgColumn},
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
        return \App\Support\SqliteSerializedWrite::run($callback);
    }

    /**
     * Find the person to add to a company's team, or open a new account for them. New members set their own password
     * through "Forgot password".
     *
     * @param  array{name: string, email: string, phone: string}  $person
     */
    public function findOrCreateTeamUser(array $person, string $role, ?string $district, ?string $state): User
    {
        $user = User::where('email', $person['email'])->first();
        Reject::if($user && $user->role !== $role, 'email', 'This email already belongs to another type of account.');

        if ($user) {
            return $user;
        }

        $phone = preg_replace('/[^0-9]/', '', $person['phone']);
        Reject::if(strlen($phone) < 10, 'phone', 'Enter a valid phone number.');
        Reject::if(User::where('phone', $phone)->exists(), 'phone', 'This phone number is already used by another account.');

        return User::create([
            'name' => $person['name'], 'email' => $person['email'], 'phone' => $phone, 'role' => $role, 'status' => 'active',
            'district' => $district, 'state' => $state, 'password' => Hash::make(Str::random(32)),
        ]);
    }
}

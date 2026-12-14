<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\LogisticsMember;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;

class WarehousePolicy
{
    public function view(User $user, Warehouse $warehouse): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->isOwnerAdmin($user, $warehouse) || $this->isOperatorAdmin($user, $warehouse)) {
            return true;
        }

        return $warehouse->staffMemberships()
            ->where('user_id', $user->id)
            ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
            ->exists();
    }

    public function updateFacility(User $user, Warehouse $warehouse): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->isOwnerAdmin($user, $warehouse) && $warehouse->isOwnerActive();
    }

    public function manageStaff(User $user, Warehouse $warehouse): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $warehouse->isActive() || ! $warehouse->isOperatorActive()) {
            return false;
        }

        return $this->isOperatorAdmin($user, $warehouse)
            || $warehouse->hasActiveStaffMember($user, [WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER]);
    }

    /**
     * Physical operational access (gate entry, weighment, QA, bin transfer, GRN finalization).
     * Owner status alone does NOT grant operational permissions.
     */
    public function operate(User $user, Warehouse $warehouse): bool
    {
        if ($user->isSuspended() || $user->isAdmin()) {
            return false;
        }

        return $warehouse->hasActiveStaffMember($user);
    }

    protected function isOwnerAdmin(User $user, Warehouse $warehouse): bool
    {
        if ($warehouse->owner_buyer_org_id !== null) {
            return $warehouse->ownerBuyerOrganization?->members()
                ->where('user_id', $user->id)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
                ->exists() ?? false;
        }

        if ($warehouse->owner_logistics_org_id !== null) {
            return $warehouse->ownerLogisticsOrganization?->members()
                ->where('user_id', $user->id)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
                ->exists() ?? false;
        }

        return false;
    }

    protected function isOperatorAdmin(User $user, Warehouse $warehouse): bool
    {
        if ($warehouse->operator_buyer_org_id !== null) {
            return $warehouse->operatorBuyerOrganization?->members()
                ->where('user_id', $user->id)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
                ->exists() ?? false;
        }

        if ($warehouse->operator_logistics_org_id !== null) {
            return $warehouse->operatorLogisticsOrganization?->members()
                ->where('user_id', $user->id)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
                ->exists() ?? false;
        }

        return false;
    }
}

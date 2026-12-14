<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\User;

class BuyerOrganizationPolicy
{
    public function view(User $user, BuyerOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->members()
            ->where('user_id', $user->id)
            ->where('status', BuyerMember::STATUS_ACTIVE)
            ->exists();
    }

    public function update(User $user, BuyerOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->hasActiveMember($user, BuyerMember::ADMIN_ROLES);
    }

    public function manageMembers(User $user, BuyerOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->hasActiveMember($user, BuyerMember::ADMIN_ROLES);
    }

    public function procure(User $user, BuyerOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $organization->hasActiveMember($user, [
            BuyerMember::ROLE_OWNER,
            BuyerMember::ROLE_ADMIN,
            BuyerMember::ROLE_MANAGER,
            BuyerMember::ROLE_PROCUREMENT_OFFICER,
        ]);
    }

    public function approveFinance(User $user, BuyerOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $organization->hasActiveMember($user, [
            BuyerMember::ROLE_OWNER,
            BuyerMember::ROLE_ADMIN,
            BuyerMember::ROLE_FINANCE_APPROVER,
        ]);
    }
}

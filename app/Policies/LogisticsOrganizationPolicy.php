<?php

namespace App\Policies;

use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\User;

class LogisticsOrganizationPolicy
{
    public function view(User $user, LogisticsOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->members()
            ->where('user_id', $user->id)
            ->where('status', LogisticsMember::STATUS_ACTIVE)
            ->exists();
    }

    public function update(User $user, LogisticsOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->hasActiveMember($user, LogisticsMember::ADMIN_ROLES);
    }

    public function manageMembers(User $user, LogisticsOrganization $organization): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $organization->hasActiveMember($user, LogisticsMember::ADMIN_ROLES);
    }
}

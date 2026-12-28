<?php

namespace App\Policies;

use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\User;

class FpoOrganizationPolicy
{
    /**
     * Determine whether the user can view the FPO details and private roster.
     */
    public function view(User $user, FpoOrganization $fpo): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($fpo->verification_status === FpoOrganization::STATUS_SUSPENDED) {
            return false;
        }

        return $fpo->hasStaffMember($user)
            || $fpo->memberFarmers()->where('users.id', $user->id)->wherePivot('status', 'active')->exists();
    }

    /**
     * Determine whether the user can update the FPO profile.
     */
    public function update(User $user, FpoOrganization $fpo): bool
    {
        if ($user->isSuspended() || $fpo->verification_status === FpoOrganization::STATUS_SUSPENDED) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $fpo->fpoMembers()
            ->where('user_id', $user->id)
            ->where('status', FpoMember::STATUS_ACTIVE)
            ->whereIn('role_in_fpo', ['admin', 'board_director', 'ceo'])
            ->exists();
    }

    /**
     * Determine whether the user can manage farmer memberships.
     */
    public function manageMembers(User $user, FpoOrganization $fpo): bool
    {
        if ($user->isSuspended() || $fpo->verification_status === FpoOrganization::STATUS_SUSPENDED) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $fpo->fpoMembers()
            ->where('user_id', $user->id)
            ->where('status', FpoMember::STATUS_ACTIVE)
            ->whereIn('role_in_fpo', FpoMember::ADMIN_ROLES)
            ->exists();
    }
}

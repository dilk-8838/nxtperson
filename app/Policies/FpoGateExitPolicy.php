<?php

namespace App\Policies;

use App\Models\FpoGateExit;
use App\Models\User;

class FpoGateExitPolicy
{
    /**
     * Determine whether user can view the gate exit.
     */
    public function view(User $user, FpoGateExit $exit): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isFpo()) {
            return $user->isActiveInFpo($exit->fpo_organization_id);
        }

        return false;
    }

    /**
     * Determine whether user can authorize gate exit.
     */
    public function authorize(User $user, FpoGateExit $exit): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isFpo()) {
            return $user->isActiveInFpo($exit->fpo_organization_id, FpoGateEntryPolicy::OPERATOR_ROLES);
        }

        return false;
    }

    /**
     * Determine whether user can confirm handover / exit.
     */
    public function confirmHandover(User $user, FpoGateExit $exit): bool
    {
        return $this->authorize($user, $exit);
    }
}

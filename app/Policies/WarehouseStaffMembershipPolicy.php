<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarehouseStaffMembership;

class WarehouseStaffMembershipPolicy
{
    public function view(User $user, WarehouseStaffMembership $membership): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin() || (int) $membership->user_id === (int) $user->id) {
            return true;
        }

        return app(WarehousePolicy::class)->manageStaff($user, $membership->warehouse);
    }

    public function manage(User $user, WarehouseStaffMembership $membership): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return app(WarehousePolicy::class)->manageStaff($user, $membership->warehouse);
    }
}

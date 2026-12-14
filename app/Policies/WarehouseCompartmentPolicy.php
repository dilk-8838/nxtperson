<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;

class WarehouseCompartmentPolicy
{
    public function view(User $user, WarehouseCompartment $compartment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $compartment->warehouse->hasActiveStaffMember($user);
    }

    public function manage(User $user, WarehouseCompartment $compartment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $compartment->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            WarehouseStaffMembership::ROLE_INVENTORY_CONTROLLER,
        ]);
    }
}

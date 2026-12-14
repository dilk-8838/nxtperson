<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\User;
use App\Models\WarehouseStaffMembership;

class PurchaseOrderReturnPolicy
{
    public function view(User $user, PurchaseOrderReturn $return): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($return->warehouse?->hasActiveStaffMember($user)) {
            return true;
        }

        return app(PurchaseOrderPolicy::class)->view($user, $return->purchaseOrder);
    }

    public function authorizeReturn(User $user, PurchaseOrder $order): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $order->seller_user_id === (int) $user->id || (int) $order->buyer_id === (int) $user->id) {
            return true;
        }

        if ($order->buyer_organization_id) {
            return $order->buyerOrganization?->hasActiveMember($user, [
                BuyerMember::ROLE_OWNER,
                BuyerMember::ROLE_ADMIN,
                BuyerMember::ROLE_MANAGER,
                BuyerMember::ROLE_PROCUREMENT_OFFICER,
            ]) ?? false;
        }

        if ($order->supplier_organization_id && $user->supplierOrganizations()->where('supplier_organizations.id', $order->supplier_organization_id)->exists()) {
            return true;
        }

        if ($order->fpo_organization_id && $user->fpoOrganizations()->where('fpo_organizations.id', $order->fpo_organization_id)->exists()) {
            return true;
        }

        return false;
    }

    public function receivePhysical(User $user, PurchaseOrderReturn $return): bool
    {
        return $return->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
        ]);
    }

    public function inspect(User $user, PurchaseOrderReturn $return): bool
    {
        return $return->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_QUALITY_ANALYST,
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
        ]);
    }

    public function release(User $user, PurchaseOrderReturn $return): bool
    {
        return $return->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            WarehouseStaffMembership::ROLE_INVENTORY_CONTROLLER,
        ]) || $user->can('manageStaff', $return->warehouse);
    }
}

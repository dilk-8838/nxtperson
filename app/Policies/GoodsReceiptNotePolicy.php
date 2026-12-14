<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\GoodsReceiptNote;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WarehouseStaffMembership;

class GoodsReceiptNotePolicy
{
    public function view(User $user, GoodsReceiptNote $grn): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($grn->warehouse->hasActiveStaffMember($user)) {
            return true;
        }

        return app(PurchaseOrderPolicy::class)->view($user, $grn->purchaseOrder);
    }

    public function createDraft(User $user, Shipment $shipment): bool
    {
        if (! $shipment->warehouse_id) {
            return false;
        }

        return $shipment->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
        ]);
    }

    public function recordWeightment(User $user, GoodsReceiptNote $grn): bool
    {
        return $grn->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_WEIGHBRIDGE_CLERK,
        ]);
    }

    public function recordReceiptEvent(User $user, GoodsReceiptNote $grn): bool
    {
        return $grn->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
            WarehouseStaffMembership::ROLE_WEIGHBRIDGE_CLERK,
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
        ]);
    }

    public function recordQualityTest(User $user, GoodsReceiptNote $grn): bool
    {
        return $grn->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_QUALITY_ANALYST,
        ]);
    }

    public function finalizePhysical(User $user, GoodsReceiptNote $grn): bool
    {
        return $grn->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
        ]);
    }

    public function commercialDecide(User $user, GoodsReceiptNote $grn): bool
    {
        $po = $grn->purchaseOrder;
        if ($po->buyer_organization_id !== null) {
            return $po->buyerOrganization?->hasActiveMember($user, [
                BuyerMember::ROLE_OWNER,
                BuyerMember::ROLE_ADMIN,
                BuyerMember::ROLE_MANAGER,
                BuyerMember::ROLE_PROCUREMENT_OFFICER,
            ]) ?? false;
        }

        return (int) $po->buyer_id === (int) $user->id;
    }

    public function supersede(User $user, GoodsReceiptNote $grn): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->finalizePhysical($user, $grn);
    }
}

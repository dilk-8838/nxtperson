<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\WarehouseStaffMembership;

class ShipmentPolicy
{
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (app(PurchaseOrderPolicy::class)->view($user, $shipment->purchaseOrder)) {
            return true;
        }

        if ($shipment->warehouse_id !== null && $shipment->warehouse?->hasActiveStaffMember($user)) {
            return true;
        }

        if ($shipment->logistics_organization_id !== null && $shipment->logisticsOrganization?->hasActiveMember($user)) {
            return true;
        }

        return false;
    }

    public function create(User $user, PurchaseOrder $order): bool
    {
        return app(PurchaseOrderPolicy::class)->updateStatus($user, $order, PurchaseOrder::STATUS_DISPATCHED);
    }

    public function markArrived(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($shipment->warehouse_id === null) {
            $order = $shipment->purchaseOrder;
            if (! $order) {
                return false;
            }

            if ((int) $order->buyer_id === (int) $user->id) {
                return true;
            }

            return $order->buyer_organization_id !== null
                && ($order->buyerOrganization?->hasActiveMember($user) ?? false);
        }

        return $shipment->warehouse->hasActiveStaffMember($user, [
            WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            WarehouseStaffMembership::ROLE_RECEIVING_CLERK,
        ]);
    }

    public function uploadEvidence(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->markArrived($user, $shipment)) {
            return true;
        }

        return $shipment->purchaseOrder !== null
            && app(PurchaseOrderPolicy::class)->updateStatus($user, $shipment->purchaseOrder, PurchaseOrder::STATUS_DISPATCHED);
    }
}

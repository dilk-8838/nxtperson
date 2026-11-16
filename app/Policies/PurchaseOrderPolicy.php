<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    /**
     * Determine whether the user can view the purchase order.
     */
    public function view(User $user, PurchaseOrder $po): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($po->buyer_id === $user->id || $po->seller_user_id === $user->id) {
            return true;
        }

        if ($po->supplier_organization_id) {
            if ($user->supplierOrganizations()->where('supplier_organizations.id', $po->supplier_organization_id)->exists()) {
                return true;
            }
        }

        if ($po->fpo_organization_id) {
            if ($user->fpoOrganizations()->where('fpo_organizations.id', $po->fpo_organization_id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user is an authorized seller party for this order.
     */
    protected function isSeller(User $user, PurchaseOrder $po): bool
    {
        if ($po->seller_user_id === $user->id) {
            return true;
        }

        if ($po->supplier_organization_id && $user->supplierOrganizations()->where('supplier_organizations.id', $po->supplier_organization_id)->exists()) {
            return true;
        }

        if ($po->fpo_organization_id && $user->fpoOrganizations()->where('fpo_organizations.id', $po->fpo_organization_id)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user is the authorized buyer party for this order.
     */
    protected function isBuyer(User $user, PurchaseOrder $po): bool
    {
        return $po->buyer_id === $user->id;
    }

    /**
     * Determine whether the user can update the purchase order status.
     * Enforces strict counterparty role boundaries:
     * - Admin has full operational oversight.
     * - Seller manages packaging and dispatch fulfillment transitions (confirmed -> processing -> ready_for_dispatch -> dispatched).
     * - Buyer (receiving party) or Seller or Admin can confirm final delivery & handover (dispatched -> delivered).
     * - Buyers are strictly prohibited from performing seller fulfillment/dispatch steps.
     */
    public function updateStatus(User $user, PurchaseOrder $po, ?string $targetStatus = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $isSeller = $this->isSeller($user, $po);
        $isBuyer = $this->isBuyer($user, $po);

        if (! $isSeller && ! $isBuyer) {
            return false;
        }

        // If target status is provided, validate specific transition capability
        if ($targetStatus !== null) {
            return match ($targetStatus) {
                PurchaseOrder::STATUS_CONFIRMED => $isSeller || $isBuyer,
                PurchaseOrder::STATUS_PROCESSING,
                PurchaseOrder::STATUS_READY_FOR_DISPATCH,
                PurchaseOrder::STATUS_DISPATCHED => $isSeller,
                PurchaseOrder::STATUS_DELIVERED => $isBuyer || $isSeller,
                default => false,
            };
        }

        // If no target status specified, evaluate based on current order status
        return match ($po->status) {
            PurchaseOrder::STATUS_PENDING_CONFIRMATION => $isSeller || $isBuyer,
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH => $isSeller,
            PurchaseOrder::STATUS_DISPATCHED => $isBuyer || $isSeller,
            default => false,
        };
    }

    /**
     * Determine whether the user can cancel the purchase order.
     */
    public function cancel(User $user, PurchaseOrder $po): bool
    {
        if (! $po->canBeCancelled()) {
            return false;
        }

        return $user->isAdmin() || $po->buyer_id === $user->id || $po->seller_user_id === $user->id;
    }
}

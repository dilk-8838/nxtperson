<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    /**
     * Determine whether the user can view the purchase order.
     */
    public function view(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($po->buyer_organization_id === null && (int) $po->buyer_id === (int) $user->id) {
            return true;
        }

        if (! $po->supplier_organization_id && ! $po->fpo_organization_id && (int) $po->seller_user_id === (int) $user->id) {
            return true;
        }

        if ($po->buyer_organization_id) {
            if ($po->buyerOrganization?->hasActiveMember($user)) {
                return true;
            }
        }

        if ($po->supplier_organization_id) {
            if ($user->supplierOrganizations()
                ->where('supplier_organizations.id', $po->supplier_organization_id)
                ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_org', ['owner', 'manager', 'sales_rep'])
                ->exists()) {
                return true;
            }
        }

        if ($po->fpo_organization_id) {
            if ($user->fpoOrganizations()
                ->where('fpo_organizations.id', $po->fpo_organization_id)
                ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director', 'staff'])
                ->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user is an authorized seller party for commercial/write operations.
     * Direct seller_user_id ownership grants read access only, not organizational approval/dispatch authority.
     */
    public function isAuthorizedSellerOperator(User $user, PurchaseOrder $po): bool
    {
        return $this->isSeller($user, $po);
    }

    /**
     * Determine whether the user can initiate or escalate a dispute on this purchase order.
     */
    public function participateInDispute(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->isBuyer($user, $po) || $this->isSeller($user, $po)) {
            return true;
        }

        if ($po->supplier_organization_id) {
            return $user->supplierOrganizations()
                ->where('supplier_organizations.id', $po->supplier_organization_id)
                ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_org', ['owner', 'manager', 'sales_rep'])
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user is an authorized seller party for this order.
     * On organizational orders, direct seller_user_id ownership grants read access only.
     */
    protected function isSeller(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($po->supplier_organization_id) {
            return $user->supplierOrganizations()
                ->where('supplier_organizations.id', $po->supplier_organization_id)
                ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_org', ['owner', 'manager'])
                ->exists();
        }

        if ($po->fpo_organization_id) {
            return $user->fpoOrganizations()
                ->where('fpo_organizations.id', $po->fpo_organization_id)
                ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                ->exists();
        }

        return $po->seller_user_id === $user->id;
    }

    /**
     * Determine whether the user is the authorized buyer party for this order.
     */
    protected function isBuyer(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($po->buyer_organization_id) {
            return $po->buyerOrganization?->hasActiveMember($user, [
                BuyerMember::ROLE_OWNER,
                BuyerMember::ROLE_ADMIN,
                BuyerMember::ROLE_MANAGER,
                BuyerMember::ROLE_PROCUREMENT_OFFICER,
            ]) ?? false;
        }

        return (int) $po->buyer_id === (int) $user->id;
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
        if ($user->isSuspended()) {
            return false;
        }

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
                PurchaseOrder::STATUS_CONFIRMED => $isSeller,
                PurchaseOrder::STATUS_PROCESSING,
                PurchaseOrder::STATUS_READY_FOR_DISPATCH,
                PurchaseOrder::STATUS_DISPATCHED => $isSeller,
                PurchaseOrder::STATUS_DELIVERED => $isBuyer || $isSeller,
                default => false,
            };
        }

        // If no target status specified, evaluate based on current order status
        return match ($po->status) {
            PurchaseOrder::STATUS_PENDING_CONFIRMATION => $isSeller,
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH => $isSeller,
            PurchaseOrder::STATUS_DISPATCHED => $isBuyer || $isSeller,
            default => false,
        };
    }

    public function reject(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $po->status === PurchaseOrder::STATUS_PENDING_CONFIRMATION
            && ($user->isAdmin() || $this->isSeller($user, $po));
    }

    /**
     * Determine whether the user can cancel the purchase order.
     */
    public function cancel(User $user, PurchaseOrder $po): bool
    {
        if ($user->isSuspended() || ! $po->canBeCancelled()) {
            return false;
        }

        return $user->isAdmin() || $this->isBuyer($user, $po) || $this->isSeller($user, $po);
    }
}

<?php

namespace App\Policies;

use App\Models\Dispute;
use App\Models\User;

class DisputePolicy
{
    public function view(User $user, Dispute $dispute): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return app(PurchaseOrderPolicy::class)->view($user, $dispute->purchaseOrder);
    }

    public function escalate(User $user, Dispute $dispute): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $dispute->purchaseOrder
            && app(PurchaseOrderPolicy::class)->participateInDispute($user, $dispute->purchaseOrder);
    }

    public function proposeSettlement(User $user, Dispute $dispute): bool
    {
        if ($user->isSuspended() || in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_CLOSED], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $dispute->purchaseOrder
            && app(PurchaseOrderPolicy::class)->participateInDispute($user, $dispute->purchaseOrder);
    }

    public function resolve(User $user, Dispute $dispute): bool
    {
        if ($user->isSuspended() || in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_CLOSED], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($dispute->current_level === 3) {
            return false;
        }

        $po = $dispute->purchaseOrder;
        if (! $po) {
            return false;
        }

        $isAuthorizedBuyerResolver = $po->buyer_organization_id
            ? ($po->buyerOrganization?->hasActiveMember($user, \App\Models\BuyerMember::FINANCE_ROLES) ?? false)
            : ((int) $po->buyer_id === (int) $user->id);

        $isAuthorizedSellerResolver = app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $po);

        if (! $isAuthorizedBuyerResolver && ! $isAuthorizedSellerResolver) {
            return false;
        }

        // Accepting the other side's offer is joint consent, so even the person who raised the dispute may do it.
        if (($dispute->proposed_side === 'seller' && $isAuthorizedBuyerResolver && ! $isAuthorizedSellerResolver)
            || ($dispute->proposed_side === 'buyer' && $isAuthorizedSellerResolver && ! $isAuthorizedBuyerResolver)) {
            return true;
        }

        // Initiator cannot unilaterally resolve their own dispute
        if ((int) $dispute->raised_by === (int) $user->id) {
            return false;
        }

        // Same-side participation must not grant independent resolution authority
        $initiatorIsBuyer = (int) $dispute->raised_by === (int) $po->buyer_id
            || ($po->buyer_organization_id && $dispute->raiser && ($po->buyerOrganization?->hasActiveMember($dispute->raiser) ?? false));

        if ($initiatorIsBuyer && $isAuthorizedBuyerResolver && ! $isAuthorizedSellerResolver) {
            return false;
        }
        if (! $initiatorIsBuyer && $isAuthorizedSellerResolver && ! $isAuthorizedBuyerResolver) {
            return false;
        }

        // If a settlement proposal exists from one side, only the opposing side can consent/finalize
        if ($dispute->proposed_side === 'buyer' && ! $isAuthorizedSellerResolver) {
            return false;
        }
        if ($dispute->proposed_side === 'seller' && ! $isAuthorizedBuyerResolver) {
            return false;
        }

        return true;
    }
}

<?php

namespace App\Policies;

use App\Models\FpoOrganization;
use App\Models\Rfq;
use App\Models\SupplierOrganization;
use App\Models\User;

class RfqPolicy
{
    /**
     * Determine whether the user can view the RFQ.
     */
    public function view(User $user, Rfq $rfq): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin() || (int) $user->id === (int) $rfq->buyer_id) {
            return true;
        }

        // Explicitly invited recipient or active approved invited org
        if ($rfq->isInvitedSeller($user)) {
            return true;
        }

        // Seller who already submitted a quote on this RFQ (non-org or active approved org)
        if ($rfq->quotations()
            ->whereNull('supplier_organization_id')
            ->whereNull('fpo_organization_id')
            ->where('seller_user_id', $user->id)
            ->exists()) {
            return true;
        }

        // Open bidding RFQ visible to eligible sellers matching item_type
        if ($rfq->isOpenBidding() && $rfq->isOpen() && $rfq->matchesSellerItemType($user)) {
            if ($user->isFarmer()) {
                return true;
            }
            if ($user->isSupplier() && $user->supplierOrganizations()
                ->where('supplier_organizations.verification_status', SupplierOrganization::STATUS_APPROVED)
                ->exists()) {
                return true;
            }
            if ($user->isFpo() && $user->fpoOrganizations()
                ->where('fpo_organizations.verification_status', FpoOrganization::STATUS_APPROVED)
                ->exists()) {
                return true;
            }
        }

        // Target produce lot owner
        if ($rfq->produce_lot_id && $rfq->produceLot && (int) $rfq->produceLot->farmer_id === (int) $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can compare quotations on the RFQ.
     * STRICT CONFIDENTIALITY: Only the owning buyer or admin can compare!
     */
    public function compare(User $user, Rfq $rfq): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $user->isAdmin() || (int) $user->id === (int) $rfq->buyer_id;
    }

    /**
     * Determine whether the user can submit a quotation for the RFQ.
     * Decisions #3 & #4:
     * - Only active, approved organizations may submit org-based quotations.
     * - Private RFQs permit only explicitly invited eligible sellers.
     * - Open RFQs permit eligible approved suppliers/FPOs/farmers matching item_type.
     */
    public function submitQuote(User $user, Rfq $rfq): bool
    {
        if ($user->isSuspended() || ! $rfq->isOpen()) {
            return false;
        }

        // Buyer cannot quote on their own RFQ
        if ((int) $user->id === (int) $rfq->buyer_id) {
            return false;
        }

        if (! $user->isFarmer() && ! $user->isSupplier() && ! $user->isFpo()) {
            return false;
        }

        // Org eligibility (Decision #3): supplier/FPO must hold an active, APPROVED org membership.
        if ($user->isSupplier() && ! $user->supplierOrganizations()
            ->where('supplier_organizations.verification_status', SupplierOrganization::STATUS_APPROVED)
            ->exists()) {
            return false;
        }
        if ($user->isFpo() && ! $user->fpoOrganizations()
            ->where('fpo_organizations.verification_status', FpoOrganization::STATUS_APPROVED)
            ->exists()) {
            return false;
        }

        // Bidding mode (Decision #4)
        if ($rfq->isPrivateBidding()) {
            return $rfq->isInvitedSeller($user);
        }

        return $rfq->matchesSellerItemType($user) || $rfq->isInvitedSeller($user);
    }

    /**
     * Determine whether the user can close/cancel the RFQ.
     */
    public function update(User $user, Rfq $rfq): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $user->isAdmin() || (int) $user->id === (int) $rfq->buyer_id;
    }
}

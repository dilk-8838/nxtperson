<?php

namespace App\Policies;

use App\Models\FpoOrganization;
use App\Models\Quotation;
use App\Models\SupplierOrganization;
use App\Models\User;

class QuotationPolicy
{
    /**
     * Determine whether the user can view the quotation.
     * STRICT CONFIDENTIALITY: Competitors cannot view!
     */
    public function view(User $user, Quotation $quotation): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        // RFQ buyer can view quotations submitted on their RFQ
        if ($quotation->rfq && (int) $quotation->rfq->buyer_id === (int) $user->id) {
            return true;
        }

        // Individual (non-organizational) seller user who submitted the quote
        if (! $quotation->supplier_organization_id && ! $quotation->fpo_organization_id) {
            return (int) $quotation->seller_user_id === (int) $user->id;
        }

        // Active member of non-suspended supplier organization
        if ($quotation->supplier_organization_id) {
            if ($user->supplierOrganizations()
                ->where('supplier_organizations.id', $quotation->supplier_organization_id)
                ->where('supplier_organizations.verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED)
                ->exists()) {
                return true;
            }
        }

        // Active member of non-suspended FPO organization
        if ($quotation->fpo_organization_id) {
            if ($user->fpoOrganizations()
                ->where('fpo_organizations.id', $quotation->fpo_organization_id)
                ->where('fpo_organizations.verification_status', '!=', FpoOrganization::STATUS_SUSPENDED)
                ->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can accept the quotation.
     */
    public function accept(User $user, Quotation $quotation): bool
    {
        if ($user->isSuspended() || ! $quotation->isAcceptable()) {
            return false;
        }

        return $user->isAdmin() || ($quotation->rfq && (int) $quotation->rfq->buyer_id === (int) $user->id);
    }

    /**
     * Determine whether the user can decline/reject the quotation.
     */
    public function reject(User $user, Quotation $quotation): bool
    {
        if ($user->isSuspended() || ! $quotation->isPending()) {
            return false;
        }

        return $user->isAdmin() || ($quotation->rfq && (int) $quotation->rfq->buyer_id === (int) $user->id);
    }

    /**
     * Determine whether the user can withdraw/update the quotation.
     */
    public function update(User $user, Quotation $quotation): bool
    {
        if ($user->isSuspended() || ! $quotation->isPending()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        // Individual (non-organizational) seller user who submitted the quote
        if (! $quotation->supplier_organization_id && ! $quotation->fpo_organization_id) {
            return (int) $quotation->seller_user_id === (int) $user->id;
        }

        if ($quotation->supplier_organization_id) {
            return $user->supplierOrganizations()
                ->where('supplier_organizations.id', $quotation->supplier_organization_id)
                ->where('supplier_organizations.verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED)
                ->exists();
        }

        if ($quotation->fpo_organization_id) {
            return $user->fpoOrganizations()
                ->where('fpo_organizations.id', $quotation->fpo_organization_id)
                ->where('fpo_organizations.verification_status', '!=', FpoOrganization::STATUS_SUSPENDED)
                ->exists();
        }

        return false;
    }
}

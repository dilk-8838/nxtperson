<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Determine whether the user can view the invoice.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $buyerOrgId = $invoice->purchaseOrder?->buyer_organization_id;
        if ($buyerOrgId === null && (int) $invoice->buyer_id === (int) $user->id) {
            return true;
        }

        if ($buyerOrgId && $invoice->purchaseOrder?->buyerOrganization?->hasActiveMember($user)) {
            return true;
        }

        if (! $invoice->supplier_organization_id && ! $invoice->fpo_organization_id && (int) $invoice->seller_user_id === (int) $user->id) {
            return true;
        }

        if ($user->isActiveInSupplier($invoice->supplier_organization_id, ['owner', 'manager', 'sales_rep'])) {
            return true;
        }
        return $user->isActiveInFpo($invoice->fpo_organization_id, ['admin', 'ceo', 'board_director', 'staff']);
    }

    /**
     * Determine whether the user can print the invoice.
     */
    public function print(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }

    /**
     * Determine whether the user can create/generate an invoice for a purchase order.
     */
    public function generate(User $user, PurchaseOrder $po): bool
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

        if ($po->buyer_organization_id && $po->buyerOrganization?->hasActiveMember($user, \App\Models\BuyerMember::PROCUREMENT_ROLES)) {
            return true;
        }

        return app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $po);
    }

    /**
     * Determine whether the user can manage or update the invoice.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isActiveInSupplier($invoice->supplier_organization_id, ['owner', 'manager'])) {
            return true;
        }

        if ($invoice->fpo_organization_id) {
            return $user->isActiveInFpo($invoice->fpo_organization_id, ['admin', 'ceo', 'board_director']);
        }
        return ! $invoice->supplier_organization_id && ! $invoice->fpo_organization_id && $invoice->seller_user_id === $user->id;
    }
}

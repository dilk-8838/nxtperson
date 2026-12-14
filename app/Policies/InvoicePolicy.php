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
        if ($user->isAdmin()) {
            return true;
        }

        if ($invoice->buyer_id === $user->id || $invoice->seller_user_id === $user->id) {
            return true;
        }

        if ($invoice->supplier_organization_id) {
            if ($user->supplierOrganizations()
                ->where('supplier_organizations.id', $invoice->supplier_organization_id)
                ->wherePivotIn('role_in_org', ['owner', 'manager', 'sales_rep'])
                ->exists()) {
                return true;
            }
        }

        if ($invoice->fpo_organization_id) {
            if ($user->fpoOrganizations()
                ->where('fpo_organizations.id', $invoice->fpo_organization_id)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director', 'staff'])
                ->exists()) {
                return true;
            }
        }

        return false;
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
        if ($user->isAdmin()) {
            return true;
        }

        if ($po->buyer_id === $user->id) {
            return true;
        }

        if ($po->buyer_organization_id && $po->buyerOrganization?->hasActiveMember($user, [
            \App\Models\BuyerMember::ROLE_OWNER,
            \App\Models\BuyerMember::ROLE_ADMIN,
            \App\Models\BuyerMember::ROLE_MANAGER,
            \App\Models\BuyerMember::ROLE_PROCUREMENT_OFFICER,
        ])) {
            return true;
        }

        return app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $po);

        return false;
    }

    /**
     * Determine whether the user can manage or update the invoice.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($invoice->supplier_organization_id) {
            if ($user->supplierOrganizations()
                ->where('supplier_organizations.id', $invoice->supplier_organization_id)
                ->wherePivotIn('role_in_org', ['owner', 'manager'])
                ->exists()) {
                return true;
            }
        }

        if ($invoice->fpo_organization_id) {
            return $user->fpoOrganizations()
                ->where('fpo_organizations.id', $invoice->fpo_organization_id)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                ->exists();
        }

        if (! $invoice->supplier_organization_id && $invoice->seller_user_id === $user->id) {
            return true;
        }

        return false;
    }
}

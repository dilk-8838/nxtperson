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
            if ($user->supplierOrganizations()->where('supplier_organizations.id', $invoice->supplier_organization_id)->exists()) {
                return true;
            }
        }

        if ($invoice->fpo_organization_id) {
            if ($user->fpoOrganizations()->where('fpo_organizations.id', $invoice->fpo_organization_id)->exists()) {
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

        // Seller or buyer associated with the purchase order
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
     * Determine whether the user can manage or update the invoice.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($invoice->seller_user_id === $user->id) {
            return true;
        }

        if ($invoice->supplier_organization_id) {
            if ($user->supplierOrganizations()->where('supplier_organizations.id', $invoice->supplier_organization_id)->exists()) {
                return true;
            }
        }

        if ($invoice->fpo_organization_id) {
            if ($user->fpoOrganizations()->where('fpo_organizations.id', $invoice->fpo_organization_id)->exists()) {
                return true;
            }
        }

        return false;
    }
}

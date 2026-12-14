<?php

namespace App\Policies;

use App\Models\BuyerMember;
use App\Models\CommercialPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;

class CommercialPaymentPolicy
{
    /**
     * Determine whether the user can view the payment.
     */
    public function view(User $user, CommercialPayment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($payment->payer_user_id === $user->id || $payment->recipient_user_id === $user->id) {
            return true;
        }

        if ($payment->invoice && ($payment->invoice->buyer_id === $user->id || $payment->invoice->seller_user_id === $user->id)) {
            return true;
        }

        if ($payment->invoice?->supplier_organization_id) {
            if ($user->supplierOrganizations()->where('supplier_organizations.id', $payment->invoice->supplier_organization_id)->exists()) {
                return true;
            }
        }

        if ($payment->invoice?->fpo_organization_id) {
            if ($user->fpoOrganizations()->where('fpo_organizations.id', $payment->invoice->fpo_organization_id)->exists()) {
                return true;
            }
        }

        if ($payment->invoice_id === null && $payment->purchaseOrder) {
            return app(PurchaseOrderPolicy::class)->view($user, $payment->purchaseOrder);
        }

        return false;
    }

    /**
     * Determine whether the user can submit an unlinked advance payment against a purchase order.
     */
    public function submitAdvance(User $user, PurchaseOrder $order): bool
    {
        if (in_array($order->status, [
            PurchaseOrder::STATUS_CANCELLED,
            PurchaseOrder::STATUS_REJECTED,
            PurchaseOrder::STATUS_EXPIRED,
        ], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($order->buyer_organization_id) {
            return $order->buyerOrganization?->hasActiveMember($user, [
                BuyerMember::ROLE_OWNER,
                BuyerMember::ROLE_ADMIN,
                BuyerMember::ROLE_MANAGER,
                BuyerMember::ROLE_PROCUREMENT_OFFICER,
                BuyerMember::ROLE_FINANCE_APPROVER,
            ]) ?? false;
        }

        return (int) $order->buyer_id === (int) $user->id;
    }

    /**
     * Determine whether the user can submit payment against an invoice.
     */
    public function submit(User $user, Invoice $invoice): bool
    {
        if ($invoice->isPaid() || $invoice->status === Invoice::STATUS_CANCELLED) {
            return false;
        }

        return $user->isAdmin() || $invoice->buyer_id === $user->id;
    }

    /**
     * Determine whether the user can verify (approve or reject) the payment.
     */
    public function verify(User $user, CommercialPayment $payment): bool
    {
        if ($payment->status !== CommercialPayment::STATUS_PENDING && $payment->status !== CommercialPayment::STATUS_PENDING_VERIFICATION) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($payment->recipient_user_id === $user->id || ($payment->invoice && $payment->invoice->seller_user_id === $user->id)) {
            return true;
        }

        if ($payment->invoice?->supplier_organization_id) {
            if ($user->supplierOrganizations()->where('supplier_organizations.id', $payment->invoice->supplier_organization_id)->exists()) {
                return true;
            }
        }

        if ($payment->invoice?->fpo_organization_id) {
            if ($user->fpoOrganizations()->where('fpo_organizations.id', $payment->invoice->fpo_organization_id)->exists()) {
                return true;
            }
        }

        if ($payment->invoice_id === null && $payment->purchaseOrder) {
            return app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $payment->purchaseOrder);
        }

        return false;
    }
}

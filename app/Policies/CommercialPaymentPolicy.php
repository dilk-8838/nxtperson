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
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $po = $payment->purchaseOrder ?? $payment->invoice?->purchaseOrder;
        $buyerOrgId = $po?->buyer_organization_id;
        $isOrgSeller = ($payment->invoice && ($payment->invoice->supplier_organization_id || $payment->invoice->fpo_organization_id))
            || ($payment->purchaseOrder && ($payment->purchaseOrder->supplier_organization_id || $payment->purchaseOrder->fpo_organization_id));

        if ($buyerOrgId === null && (int) $payment->payer_user_id === (int) $user->id) {
            return true;
        }

        if (! $isOrgSeller && (int) $payment->recipient_user_id === (int) $user->id) {
            return true;
        }

        if ($buyerOrgId && $po?->buyerOrganization?->hasActiveMember($user)) {
            return true;
        }

        if ($buyerOrgId === null && $payment->invoice && (int) $payment->invoice->buyer_id === (int) $user->id) {
            return true;
        }

        if (! $isOrgSeller && $payment->invoice && (int) $payment->invoice->seller_user_id === (int) $user->id) {
            return true;
        }

        if ($user->isActiveInSupplier($payment->invoice?->supplier_organization_id)) {
            return true;
        }

        if ($user->isActiveInFpo($payment->invoice?->fpo_organization_id)) {
            return true;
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
        if ($user->isSuspended()) {
            return false;
        }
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
            return $order->buyerOrganization?->hasActiveMember($user, BuyerMember::PAYMENT_ROLES) ?? false;
        }

        return (int) $order->buyer_id === (int) $user->id;
    }

    /**
     * Determine whether the user can submit payment against an invoice.
     */
    public function submit(User $user, Invoice $invoice): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($invoice->isPaid() || $invoice->status === Invoice::STATUS_CANCELLED) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($invoice->purchaseOrder?->buyer_organization_id) {
            return $invoice->purchaseOrder->buyerOrganization?->hasActiveMember($user, BuyerMember::PAYMENT_ROLES) ?? false;
        }

        return (int) $invoice->buyer_id === (int) $user->id;
    }

    /**
     * Determine whether the user can verify (approve or reject) the payment.
     */
    public function verify(User $user, CommercialPayment $payment): bool
    {
        if ($user->isSuspended() || $user->isTechnicalAdmin()) {
            return false;
        }

        if ($payment->status !== CommercialPayment::STATUS_PENDING && $payment->status !== CommercialPayment::STATUS_PENDING_VERIFICATION) {
            return false;
        }

        if ((int) $payment->payer_user_id === (int) $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $isOrgPayment = ($payment->invoice && ($payment->invoice->supplier_organization_id || $payment->invoice->fpo_organization_id))
            || ($payment->purchaseOrder && ($payment->purchaseOrder->supplier_organization_id || $payment->purchaseOrder->fpo_organization_id));

        if (! $isOrgPayment && $payment->recipient_user_id === $user->id) {
            return true;
        }

        if ($payment->invoice && ! $payment->invoice->supplier_organization_id && ! $payment->invoice->fpo_organization_id && $payment->invoice->seller_user_id === $user->id) {
            return true;
        }

        if ($user->isActiveInSupplier($payment->invoice?->supplier_organization_id, ['owner', 'manager'])) {
            return true;
        }

        if ($user->isActiveInFpo($payment->invoice?->fpo_organization_id, ['admin', 'ceo', 'board_director'])) {
            return true;
        }

        if ($payment->invoice_id === null && $payment->purchaseOrder) {
            return app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $payment->purchaseOrder);
        }

        return false;
    }
}

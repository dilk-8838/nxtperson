<?php

namespace App\Policies;

use App\Models\CommercialPayment;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\RefundRequest;
use App\Models\User;

class InvoiceAdjustmentPolicy
{
    public function generateFromGrn(User $user, GoodsReceiptNote $grn): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $po = $grn->purchaseOrder;

        return $po && app(InvoicePolicy::class)->generate($user, $po);
    }

    public function createAdjustment(User $user, Invoice $invoice, ?string $adjustmentType = null): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($adjustmentType === InvoiceAdjustment::TYPE_TAX_ADJUSTMENT) {
            return $user->isAdmin();
        }

        if ($user->isAdmin()) {
            return true;
        }

        $isAuthorizedSeller = app(InvoicePolicy::class)->update($user, $invoice);
        $po = $invoice->purchaseOrder;
        $isAuthorizedBuyer = $po?->buyer_organization_id
            ? ($po->buyerOrganization?->hasActiveMember($user, [
                \App\Models\BuyerMember::ROLE_OWNER,
                \App\Models\BuyerMember::ROLE_ADMIN,
                \App\Models\BuyerMember::ROLE_MANAGER,
                \App\Models\BuyerMember::ROLE_FINANCE_APPROVER,
            ]) ?? false)
            : ((int) $invoice->buyer_id === (int) $user->id);

        if (in_array($adjustmentType, [InvoiceAdjustment::TYPE_TYPOGRAPHICAL, InvoiceAdjustment::TYPE_CALCULATION, InvoiceAdjustment::TYPE_WRITE_OFF], true)) {
            return $isAuthorizedSeller || $isAuthorizedBuyer;
        }

        return $isAuthorizedSeller || $isAuthorizedBuyer;
    }

    public function approveAdjustment(User $user, InvoiceAdjustment $adjustment): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($adjustment->status !== 'issued') {
            return false;
        }

        if ((int) $adjustment->issued_by === (int) $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($adjustment->isAdminMediatedSettlement()) {
            return false;
        }

        $invoice = $adjustment->invoice;
        if (! $invoice) {
            return false;
        }

        $po = $invoice->purchaseOrder;
        $isBuyerApprover = $po?->buyer_organization_id
            ? ($po->buyerOrganization?->hasActiveMember($user, [
                \App\Models\BuyerMember::ROLE_OWNER,
                \App\Models\BuyerMember::ROLE_ADMIN,
                \App\Models\BuyerMember::ROLE_MANAGER,
                \App\Models\BuyerMember::ROLE_FINANCE_APPROVER,
            ]) ?? false)
            : ((int) $invoice->buyer_id === (int) $user->id);

        $isSellerApprover = app(InvoicePolicy::class)->update($user, $invoice);

        if ($adjustment->adjustment_type === InvoiceAdjustment::TYPE_WRITE_OFF) {
            $isBuyerSenior = $po?->buyer_organization_id
                ? ($po->buyerOrganization?->hasActiveMember($user, [
                    \App\Models\BuyerMember::ROLE_OWNER,
                    \App\Models\BuyerMember::ROLE_ADMIN,
                    \App\Models\BuyerMember::ROLE_FINANCE_APPROVER,
                ]) ?? false)
                : ((int) $invoice->buyer_id === (int) $user->id);

            $isSellerSenior = $invoice->supplier_organization_id
                ? $user->supplierOrganizations()
                    ->where('supplier_organizations.id', $invoice->supplier_organization_id)
                    ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                    ->wherePivot('role_in_org', 'owner')
                    ->exists()
                : ($invoice->fpo_organization_id
                    ? $user->fpoOrganizations()
                        ->where('fpo_organizations.id', $invoice->fpo_organization_id)
                        ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                        ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                        ->exists()
                    : false);

            return $adjustment->issuer_side === 'buyer' ? $isSellerSenior : ($isBuyerSenior || $isSellerSenior);
        }

        // A buyer cannot lower what it owes without the seller's agreement, whatever the correction is called.
        if ($adjustment->issuer_side === 'buyer' && $adjustment->signedPaise() < 0) {
            return $isSellerApprover;
        }

        if (in_array($adjustment->adjustment_type, InvoiceAdjustment::BILATERAL_TYPES, true)) {
            if ($adjustment->issuer_side === 'seller') {
                return $isBuyerApprover;
            }
            if ($adjustment->issuer_side === 'buyer') {
                return $isSellerApprover;
            }
        }

        return $isBuyerApprover || $isSellerApprover;
    }

    public function allocatePayment(User $user, Invoice $invoice): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $po = $invoice->purchaseOrder;
        if ($po?->buyer_organization_id && ($po->buyerOrganization?->hasActiveMember($user, [
            \App\Models\BuyerMember::ROLE_OWNER,
            \App\Models\BuyerMember::ROLE_ADMIN,
            \App\Models\BuyerMember::ROLE_MANAGER,
            \App\Models\BuyerMember::ROLE_FINANCE_APPROVER,
        ]) ?? false)) {
            return true;
        }

        if ((int) $invoice->buyer_id === (int) $user->id && ! $po?->buyer_organization_id) {
            return true;
        }

        return app(InvoicePolicy::class)->update($user, $invoice);
    }

    private function managesIncomingPayment(User $user, CommercialPayment $payment): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ((int) $payment->payer_user_id === (int) $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($payment->invoice) {
            return app(InvoicePolicy::class)->update($user, $payment->invoice);
        }

        if ($payment->purchaseOrder) {
            return app(PurchaseOrderPolicy::class)->isAuthorizedSellerOperator($user, $payment->purchaseOrder);
        }

        return (int) $payment->recipient_user_id === (int) $user->id;
    }

    public function initiateRefundRequest(User $user, CommercialPayment $payment): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        return $this->managesIncomingPayment($user, $payment);
    }

    public function approveRefundRequest(User $user, RefundRequest $refundRequest): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($refundRequest->status !== RefundRequest::STATUS_PENDING_APPROVAL) {
            return false;
        }

        if ((int) $refundRequest->initiated_by === (int) $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $payment = $refundRequest->commercialPayment;
        if (! $payment || (int) $payment->payer_user_id === (int) $user->id) {
            return false;
        }

        $invoice = $payment->invoice;
        $po = $payment->purchaseOrder ?? $invoice?->purchaseOrder;

        if ($refundRequest->approval_tier === RefundRequest::TIER_HIGH_VALUE) {
            if ($po?->supplier_organization_id) {
                return $user->supplierOrganizations()
                    ->where('supplier_organizations.id', $po->supplier_organization_id)
                    ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                    ->wherePivot('role_in_org', 'owner')
                    ->exists();
            }
            if ($po?->fpo_organization_id) {
                return $user->fpoOrganizations()
                    ->where('fpo_organizations.id', $po->fpo_organization_id)
                    ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                    ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                    ->exists();
            }

            return false;
        }

        return $this->managesIncomingPayment($user, $payment);
    }

    public function executeRefundRequest(User $user, RefundRequest $refundRequest): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($refundRequest->status !== RefundRequest::STATUS_APPROVED) {
            return false;
        }

        if ((int) $refundRequest->approved_by === (int) $user->id) {
            return false;
        }

        if ((int) $refundRequest->initiated_by === (int) $user->id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $payment = $refundRequest->commercialPayment;

        return $payment ? $this->managesIncomingPayment($user, $payment) : false;
    }
}

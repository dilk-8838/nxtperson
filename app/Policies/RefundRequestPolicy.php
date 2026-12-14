<?php

namespace App\Policies;

use App\Models\RefundRequest;
use App\Models\User;

class RefundRequestPolicy
{
    public function approveRefundRequest(User $user, RefundRequest $refundRequest): bool
    {
        return app(InvoiceAdjustmentPolicy::class)->approveRefundRequest($user, $refundRequest);
    }

    public function executeRefundRequest(User $user, RefundRequest $refundRequest): bool
    {
        return app(InvoiceAdjustmentPolicy::class)->executeRefundRequest($user, $refundRequest);
    }
}

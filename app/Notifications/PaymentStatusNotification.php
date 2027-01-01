<?php

namespace App\Notifications;

use App\Models\CommercialPayment;

class PaymentStatusNotification extends InAppNotification
{
    public function __construct(
        public CommercialPayment $payment,
        public string $event // 'submitted', 'verified', 'rejected'
    ) {}

    public function toArray(object $notifiable): array
    {
        $statusText = match ($this->payment->status) {
            CommercialPayment::STATUS_VERIFIED => 'verified and credited',
            CommercialPayment::STATUS_REJECTED => 'rejected',
            default => 'recorded pending verification',
        };

        return [
            'type' => 'payment_status_updated',
            'payment_id' => $this->payment->id,
            'payment_number' => $this->payment->payment_number,
            'invoice_id' => $this->payment->invoice_id,
            'status' => $this->payment->status,
            'title' => "Payment #{$this->payment->payment_number} {$statusText}",
            'message' => "Offline payment reference #{$this->payment->payment_number} (₹".number_format((float) $this->payment->amount, 2).") has been {$statusText}.",
            'view_url' => $this->payment->invoice_id
                ? route('invoices.show', $this->payment->invoice_id)
                : route('orders.show', $this->payment->purchase_order_id),
            'action_label' => 'View Invoice & Payments',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

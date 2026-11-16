<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InvoiceGeneratedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Invoice $invoice
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'invoice_generated',
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'order_id' => $this->invoice->purchase_order_id,
            'total_amount' => $this->invoice->total_amount,
            'title' => "Commercial Invoice #{$this->invoice->invoice_number} Issued",
            'message' => "Invoice #{$this->invoice->invoice_number} for ₹".number_format((float) $this->invoice->total_amount, 2).' has been generated.',
            'view_url' => route('invoices.show', $this->invoice->id),
            'action_label' => 'View Invoice',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

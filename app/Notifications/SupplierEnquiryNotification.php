<?php

namespace App\Notifications;

use App\Models\SupplierEnquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SupplierEnquiryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SupplierEnquiry $enquiry
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $buyerName = $this->enquiry->buyer ? $this->enquiry->buyer->name : 'Prospective Buyer';

        return [
            'type' => 'supplier_enquiry_received',
            'enquiry_id' => $this->enquiry->id,
            'enquiry_number' => $this->enquiry->enquiry_number,
            'supplier_organization_id' => $this->enquiry->supplier_organization_id,
            'title' => "New Buyer Enquiry #{$this->enquiry->enquiry_number}",
            'message' => "{$buyerName} sent an enquiry: \"{$this->enquiry->subject}\"",
            'view_url' => route('suppliers.directory.show', $this->enquiry->supplierOrganization->slug),
            'action_label' => 'View Supplier Profile',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

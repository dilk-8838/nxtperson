<?php

namespace App\Notifications;

use App\Models\SupplierOrganization;

class SupplierRegistrationSubmittedNotification extends InAppNotification
{
    public function __construct(
        public SupplierOrganization $supplier
    ) {}

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'supplier_registration_submitted',
            'supplier_id' => $this->supplier->id,
            'supplier_name' => $this->supplier->name,
            'category' => $this->supplier->category,
            'representative' => $this->supplier->authorized_representative_name,
            'district' => $this->supplier->district,
            'title' => "New Supplier Registration: {$this->supplier->name}",
            'message' => "Supplier '{$this->supplier->name}' ({$this->supplier->category}) in {$this->supplier->district} has registered and submitted credentials for verification.",
            'view_url' => route('admin.suppliers'),
            'action_label' => 'Review Supplier Application',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

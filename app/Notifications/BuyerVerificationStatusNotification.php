<?php

namespace App\Notifications;

use App\Models\BuyerProfile;

class BuyerVerificationStatusNotification extends InAppNotification
{
    public function __construct(
        public BuyerProfile $buyerProfile,
        public string $status,
        public ?string $reason = null
    ) {}

    public function toArray(object $notifiable): array
    {
        $statusLabel = match ($this->status) {
            'verified' => 'Approved & Verified',
            'pending' => 'Pending Review',
            'rejected' => 'Application Rejected',
            'suspended' => 'Account Suspended',
            default => ucfirst($this->status),
        };

        $companyName = $this->buyerProfile->company_name ?? 'Procurement Account';

        $msg = match ($this->status) {
            'verified' => "Congratulations! {$companyName} has been verified and approved as an institutional procurement buyer on NxtPerson.",
            'pending' => "Buyer procurement application registered for '{$companyName}'. Account is awaiting verification review.",
            'rejected' => "Your buyer procurement registration for '{$companyName}' was reviewed and rejected. Reason: ".($this->reason ?? 'Information could not be verified.'),
            'suspended' => "Your buyer procurement account '{$companyName}' has been temporarily suspended. Reason: ".($this->reason ?? 'Administrative review.'),
            default => "Buyer verification status for {$companyName} has been updated to {$this->status}.",
        };

        return [
            'type' => 'buyer_verification_status',
            'buyer_profile_id' => $this->buyerProfile->id,
            'company_name' => $companyName,
            'status' => $this->status,
            'reason' => $this->reason,
            'title' => "Buyer Account {$statusLabel}",
            'message' => $msg,
            'view_url' => route('buyer.dashboard'),
            'action_label' => 'View Buyer Dashboard',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

<?php

namespace App\Notifications;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;

/**
 * Tells administrators that a new buyer or farmer is waiting for them.
 */
class AccountAwaitingApprovalNotification extends InAppNotification
{
    public function __construct(
        public BuyerProfile|FarmerProfile $profile
    ) {}

    public function toArray(object $notifiable): array
    {
        $isBuyer = $this->profile instanceof BuyerProfile;
        $label = $isBuyer ? 'Buyer' : 'Farmer';
        $name = ($isBuyer ? $this->profile->company_name : null) ?? $this->profile->user->name;

        return [
            'type' => 'account_awaiting_approval',
            'status' => 'pending',
            'title' => "New {$label} Registration: {$name}",
            'message' => "{$label} '{$name}' has registered and cannot trade until you approve the account."
                .($this->profile->document_path ? '' : ' No verification document was uploaded.'),
            'view_url' => route($isBuyer ? 'admin.buyers' : 'admin.farmers', ['status' => 'pending']),
            'action_label' => "Review {$label}",
            'created_at' => now()->toIso8601String(),
        ];
    }
}

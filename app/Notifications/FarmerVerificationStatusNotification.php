<?php

namespace App\Notifications;

class FarmerVerificationStatusNotification extends InAppNotification
{
    public function __construct(
        public string $status,
        public ?string $reason = null
    ) {}

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'farmer_verification_status',
            'status' => $this->status,
            'reason' => $this->reason,
            'title' => 'Farmer Account '.ucfirst($this->status),
            'message' => match ($this->status) {
                'verified' => 'Your farmer account has been approved. You can now sell produce and order inputs.',
                'rejected' => 'Your farmer account was not approved. Reason: '.($this->reason ?? 'Information could not be verified.'),
                default => 'Your farmer account has been suspended. Reason: '.($this->reason ?? 'Administrative review.'),
            },
            'view_url' => route('profile.show'),
            'action_label' => 'View Profile',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

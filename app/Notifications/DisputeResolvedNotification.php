<?php

namespace App\Notifications;

use App\Models\Rating;
use App\Models\RatingDispute;

class DisputeResolvedNotification extends InAppNotification
{
    public function __construct(
        public Rating $rating,
        public RatingDispute $dispute,
        public string $resolutionOutcome
    ) {}

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'dispute_resolved',
            'rating_id' => $this->rating->id,
            'dispute_id' => $this->dispute->id,
            'title' => 'Dispute Resolution Decision Recorded',
            'message' => "The dispute for review #{$this->rating->id} has been resolved by an administrator: {$this->resolutionOutcome}.",
            'view_url' => route('orders.show', $this->rating->transaction_id),
            'action_label' => 'View Order',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

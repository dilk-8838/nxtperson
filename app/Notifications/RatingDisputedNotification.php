<?php

namespace App\Notifications;

use App\Models\Rating;
use App\Models\RatingDispute;

class RatingDisputedNotification extends InAppNotification
{
    public function __construct(
        public Rating $rating,
        public RatingDispute $dispute
    ) {}

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'rating_disputed',
            'rating_id' => $this->rating->id,
            'dispute_id' => $this->dispute->id,
            'title' => 'Rating Formally Disputed',
            'message' => "A formal dispute has been lodged regarding review #{$this->rating->id}: \"{$this->dispute->reason}\". An administrator is reviewing evidence.",
            'view_url' => route('orders.show', $this->rating->transaction_id),
            'action_label' => 'View Dispute Details',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

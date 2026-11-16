<?php

namespace App\Notifications;

use App\Models\Rating;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RatingReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(public Rating $rating) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $reviewerName = $this->rating->reviewer?->name ?? 'A verified counterparty';
        $entityName = $this->rating->getTargetDisplayName();

        return [
            'type' => 'rating_received',
            'rating_id' => $this->rating->id,
            'overall_rating' => $this->rating->overall_rating,
            'title' => "New Verified Rating: {$this->rating->overall_rating}/5 Stars",
            'message' => "{$reviewerName} submitted a verified transaction rating for {$entityName}.",
            'view_url' => route('orders.show', $this->rating->transaction_id),
            'action_label' => 'View Review & Transaction',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

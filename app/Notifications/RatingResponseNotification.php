<?php

namespace App\Notifications;

use App\Models\Rating;
use App\Models\RatingResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RatingResponseNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Rating $rating,
        public RatingResponse $response
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $responderName = $this->response->responder?->name ?? 'The rated party';

        return [
            'type' => 'rating_response_posted',
            'rating_id' => $this->rating->id,
            'response_id' => $this->response->id,
            'title' => 'Official Response to Your Rating',
            'message' => "{$responderName} posted an official response to your transaction review.",
            'view_url' => route('orders.show', $this->rating->transaction_id),
            'action_label' => 'Read Response',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

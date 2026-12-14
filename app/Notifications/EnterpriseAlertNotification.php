<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class EnterpriseAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $alertType,
        public string $title,
        public string $message,
        public string $viewUrl,
        public string $actionLabel = 'View Details',
        public array $metadata = []
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge($this->metadata, [
            'type' => $this->alertType,
            'title' => $this->title,
            'message' => $this->message,
            'view_url' => $this->viewUrl,
            'action_label' => $this->actionLabel,
            'created_at' => now()->toIso8601String(),
        ]);
    }
}

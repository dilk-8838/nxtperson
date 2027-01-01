<?php

namespace App\Notifications;

use App\Models\Rating;
use App\Models\RatingReport;

class RatingReportedNotification extends InAppNotification
{
    public function __construct(
        public Rating $rating,
        public RatingReport $report
    ) {}

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'rating_reported',
            'rating_id' => $this->rating->id,
            'report_id' => $this->report->id,
            'title' => 'Review Reported for Abuse',
            'message' => "Review #{$this->rating->id} has been reported for \"{$this->report->reason}\" and requires moderation.",
            'view_url' => route('admin.ratings.show', $this->rating->id),
            'action_label' => 'Inspect Review',
            'created_at' => now()->toIso8601String(),
        ];
    }
}

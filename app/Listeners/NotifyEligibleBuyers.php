<?php

namespace App\Listeners;

use App\Events\ProduceInventoryPublished;
use App\Models\ProduceLot;
use App\Models\User;
use App\Notifications\ProduceAvailableNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotifyEligibleBuyers
{
    /**
     * Handle the event without N+1 per-buyer queries.
     */
    public function handle(ProduceInventoryPublished $event): void
    {
        $lot = $event->lot;

        // Guard: Only notify buyers when produce is approved and genuinely available for purchase
        if (! $lot || ! $lot->isAvailableForBuyers() || in_array($lot->status, [ProduceLot::STATUS_DRAFT, ProduceLot::STATUS_SUBMITTED, ProduceLot::STATUS_ASSESSED, ProduceLot::STATUS_UNDER_REVIEW, ProduceLot::STATUS_REJECTED])) {
            return;
        }

        $alreadyNotifiedIds = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where(function ($query): void {
                $query->where('type', ProduceAvailableNotification::class)
                    ->orWhere('data', 'like', '%"type":"produce_stock_available"%');
            })
            ->where('data', 'like', '%"lot_id":'.$lot->id.'%')
            ->pluck('notifiable_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $notification = new ProduceAvailableNotification($lot);

        User::where('role', 'buyer')
            ->when(! empty($alreadyNotifiedIds), fn ($q) => $q->whereNotIn('id', $alreadyNotifiedIds))
            ->orderBy('id')
            ->chunkById(100, function ($buyersChunk) use ($notification, $lot): void {
                try {
                    Notification::send($buyersChunk, $notification);
                } catch (\Throwable $e) {
                    Log::warning('NotifyEligibleBuyers batch send failed', [
                        'lot_id' => $lot->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
    }
}

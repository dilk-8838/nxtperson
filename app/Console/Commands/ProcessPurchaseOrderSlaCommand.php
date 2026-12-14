<?php

namespace App\Console\Commands;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\OutboxService;
use App\Services\PurchaseOrderLifecycleService;
use Illuminate\Console\Command;

class ProcessPurchaseOrderSlaCommand extends Command
{
    protected $signature = 'orders:process-sla';

    protected $description = 'Enqueue Day 6 reminders and auto-expire Day 7 unaccepted Purchase Orders via transactional outbox.';

    public function handle(PurchaseOrderLifecycleService $lifecycleService, OutboxService $outbox): int
    {
        $now = now();

        // 1. Day 6 Reminder: Orders expiring within 24 hours that haven't received a reminder
        $reminderOrders = PurchaseOrder::where('status', PurchaseOrder::STATUS_PENDING_CONFIRMATION)
            ->whereNotNull('expires_at')
            ->whereNull('reminder_sent_at')
            ->where('expires_at', '>', $now)
            ->where('expires_at', '<=', $now->copy()->addHours(24))
            ->get();

        foreach ($reminderOrders as $order) {
            $outbox->enqueue(
                'PoSlaReminder',
                'purchase_order',
                $order->id,
                ['order_id' => $order->id, 'po_number' => $order->po_number],
                "po_sla_reminder:{$order->id}"
            );
            $order->update(['reminder_sent_at' => $now]);
        }

        // 2. Day 7 Auto-Expiry: Orders past expires_at still pending confirmation
        $expiredOrders = PurchaseOrder::where('status', PurchaseOrder::STATUS_PENDING_CONFIRMATION)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get();

        $systemActor = User::where('role', 'admin')->first();
        $expiredCount = 0;

        foreach ($expiredOrders as $order) {
            $actor = $systemActor ?? $order->buyer;
            if ($actor) {
                $lifecycleService->expireOrder($order, $actor);
                $outbox->enqueue(
                    'PoSlaExpired',
                    'purchase_order',
                    $order->id,
                    ['order_id' => $order->id, 'po_number' => $order->po_number],
                    "po_sla_expired:{$order->id}"
                );
                $expiredCount++;
            }
        }

        $this->info("Enqueued {$reminderOrders->count()} reminders and expired {$expiredCount} overdue Purchase Orders.");

        return self::SUCCESS;
    }
}

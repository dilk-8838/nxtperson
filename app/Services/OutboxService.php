<?php

namespace App\Services;

use App\Models\CorporateEnquiry;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\OutboxEvent;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\EnterpriseAlertNotification;
use App\Notifications\PurchaseOrderStatusNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class OutboxService
{
    /**
     * Enqueue a domain event idempotently using a unique deduplication key.
     *
     * @param  array<string, mixed>  $payload
     */
    public function enqueue(
        string $eventType,
        string $aggregateType,
        int $aggregateId,
        array $payload,
        string $deduplicationKey,
        int $maxAttempts = 5
    ): OutboxEvent {
        $existing = OutboxEvent::where('deduplication_key', $deduplicationKey)->first();
        if ($existing) {
            return $existing;
        }

        try {
            return OutboxEvent::create([
                'deduplication_key' => $deduplicationKey,
                'event_type' => $eventType,
                'aggregate_type' => $aggregateType,
                'aggregate_id' => $aggregateId,
                'payload' => $payload,
                'status' => OutboxEvent::STATUS_PENDING,
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'available_at' => now(),
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() == 23000) {
                return OutboxEvent::where('deduplication_key', $deduplicationKey)->firstOrFail();
            }

            throw $e;
        }
    }

    /**
     * Claim and dispatch pending outbox events safely under concurrent workers.
     *
     * @return array{dispatched: int, failed: int, permanently_failed: int}
     */
    public function processPending(int $limit = 100): array
    {
        $claimedIds = $this->claimPendingEventIds($limit);

        $stats = ['dispatched' => 0, 'failed' => 0, 'permanently_failed' => 0];

        foreach ($claimedIds as $eventId) {
            $event = OutboxEvent::find($eventId);
            if (! $event) {
                continue;
            }

            try {
                $this->dispatchEvent($event);

                $event->update([
                    'status' => 'dispatched',
                    'dispatched_at' => now(),
                    'processed_at' => now(),
                    'last_error' => null,
                ]);

                $stats['dispatched']++;
            } catch (Throwable $e) {
                $nextAttempts = $event->attempts + 1;
                $isPermanent = $nextAttempts >= ($event->max_attempts ?? 5);

                $event->update([
                    'status' => $isPermanent ? 'permanently_failed' : OutboxEvent::STATUS_FAILED,
                    'attempts' => $nextAttempts,
                    'last_error' => mb_substr($e->getMessage(), 0, 2000),
                    'available_at' => $isPermanent ? $event->available_at : now()->addSeconds(30 * $nextAttempts),
                    'locked_at' => null,
                ]);

                if ($isPermanent) {
                    $stats['permanently_failed']++;
                } else {
                    $stats['failed']++;
                }
            }
        }

        return $stats;
    }

    /**
     * Re-queue a failed or permanently failed outbox event for controlled administrative retry.
     */
    public function retryEvent(OutboxEvent $event): OutboxEvent
    {
        $event->update([
            'status' => OutboxEvent::STATUS_PENDING,
            'available_at' => now(),
            'locked_at' => null,
        ]);

        return $event->fresh();
    }

    /**
     * Atomically claim due pending/retryable events so concurrent workers do not double-dispatch.
     *
     * @return array<int, int>
     */
    protected function claimPendingEventIds(int $limit): array
    {
        $staleSeconds = (int) config('agritech.outbox_lock_timeout_seconds', 300);

        $claim = function () use ($limit, $staleSeconds): array {
            $now = now();
            $staleBefore = $now->copy()->subSeconds($staleSeconds);

            $events = OutboxEvent::whereNull('dispatched_at')
                ->where(function ($query) use ($now, $staleBefore): void {
                    $query->where(function ($sub) use ($now): void {
                        $sub->whereIn('status', [OutboxEvent::STATUS_PENDING, OutboxEvent::STATUS_FAILED])
                            ->where('available_at', '<=', $now);
                    })->orWhere(function ($sub) use ($staleBefore): void {
                        $sub->where('status', 'processing')
                            ->where('locked_at', '<=', $staleBefore);
                    });
                })
                ->orderBy('id')
                ->limit($limit)
                ->get(['id']);

            $ids = $events->pluck('id')->all();
            if (! empty($ids)) {
                OutboxEvent::whereIn('id', $ids)
                    ->whereNull('dispatched_at')
                    ->where(function ($query) use ($staleBefore): void {
                        $query->whereIn('status', [OutboxEvent::STATUS_PENDING, OutboxEvent::STATUS_FAILED])
                            ->orWhere(function ($sub) use ($staleBefore): void {
                                $sub->where('status', 'processing')
                                    ->where('locked_at', '<=', $staleBefore);
                            });
                    })
                    ->update([
                        'status' => 'processing',
                        'locked_at' => $now,
                    ]);
            }

            return $ids;
        };

        if (DB::getDriverName() === 'sqlite' && DB::transactionLevel() === 0 && ! DB::getPdo()->inTransaction()) {
            $pdo = DB::getPdo();
            $pdo->exec('BEGIN IMMEDIATE');

            try {
                $ids = $claim();
                $pdo->exec('COMMIT');

                return $ids;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                }
                throw $e;
            }
        }

        return DB::transaction($claim);
    }

    protected function dispatchEvent(OutboxEvent $event): void
    {
        match ($event->event_type) {
            'PoSlaReminder' => $this->handlePoSlaReminder($event),
            'PoSlaExpired' => $this->handlePoSlaExpired($event),
            'DisputeOpened', 'DisputeEscalated', 'DisputeSlaOverdue' => $this->handleDisputeAlert($event),
            'CorporateEnquirySubmitted' => $this->handleCorporateEnquiry($event),
            'InvoiceIssuedFromGrn' => $this->handleInvoiceIssued($event),
            default => null,
        };
    }

    protected function handlePoSlaReminder(OutboxEvent $event): void
    {
        $order = PurchaseOrder::with('sellerUser')->findOrFail($event->aggregate_id);
        if ($order->sellerUser) {
            $order->sellerUser->notify(new EnterpriseAlertNotification(
                'po_sla_reminder',
                "Action Required: Accept Purchase Order #{$order->po_number}",
                "Purchase Order #{$order->po_number} expires within 24 hours. Please accept or reject it.",
                route('orders.show', $order->id),
                'Review Order',
                ['order_id' => $order->id]
            ));
        }
    }

    protected function handlePoSlaExpired(OutboxEvent $event): void
    {
        $order = PurchaseOrder::with(['buyer', 'sellerUser'])->findOrFail($event->aggregate_id);
        foreach (collect([$order->buyer, $order->sellerUser])->filter()->unique('id') as $recipient) {
            $recipient->notify(new PurchaseOrderStatusNotification($order, PurchaseOrder::STATUS_PENDING_CONFIRMATION));
        }
    }

    protected function handleDisputeAlert(OutboxEvent $event): void
    {
        $dispute = Dispute::with(['purchaseOrder.buyer', 'purchaseOrder.sellerUser'])->findOrFail($event->aggregate_id);
        $recipients = $this->resolveDisputeRecipients($dispute);

        foreach ($recipients as $recipient) {
            $recipient->notify(new EnterpriseAlertNotification(
                strtolower($event->event_type),
                "Dispute #{$dispute->dispute_number} (Level {$dispute->current_level})",
                "Dispute #{$dispute->dispute_number} requires attention. Status: {$dispute->status}.",
                route('disputes.show', $dispute->id),
                'View Dispute',
                ['dispute_id' => $dispute->id, 'level' => $dispute->current_level]
            ));
        }
    }

    protected function handleCorporateEnquiry(OutboxEvent $event): void
    {
        $enquiry = CorporateEnquiry::findOrFail($event->aggregate_id);
        $admins = User::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            $admin->notify(new EnterpriseAlertNotification(
                'corporate_enquiry',
                "New Corporate Enquiry #{$enquiry->enquiry_number}",
                "{$enquiry->name} ({$enquiry->email}) submitted a {$enquiry->type} enquiry.",
                route('admin.enterprise.index'),
                'Review Enquiries',
                ['enquiry_id' => $enquiry->id]
            ));
        }
    }

    protected function handleInvoiceIssued(OutboxEvent $event): void
    {
        $invoiceId = $event->aggregate_id;
        $invoice = Invoice::with(['buyer', 'sellerUser', 'purchaseOrder.buyer', 'purchaseOrder.sellerUser'])->findOrFail($invoiceId);
        $orderId = $event->payload['order_id'] ?? $invoice->purchase_order_id;
        $order = $orderId ? PurchaseOrder::with(['buyer', 'sellerUser'])->find($orderId) : $invoice->purchaseOrder;

        $recipients = collect([$order?->buyer, $invoice->buyer, $order?->sellerUser, $invoice->sellerUser])
            ->filter()
            ->unique('id');

        foreach ($recipients as $recipient) {
            $recipient->notify(new EnterpriseAlertNotification(
                'invoice_issued',
                "New Invoice #{$invoice->invoice_number} Issued from Accepted GRN",
                "Invoice #{$invoice->invoice_number} has been issued for PO #{$order?->po_number}.",
                route('invoices.show', $invoice->id),
                'View Invoice',
                ['invoice_id' => $invoice->id, 'order_id' => $order?->id]
            ));
        }
    }

    /**
     * @return Collection<int, User>
     */
    protected function resolveDisputeRecipients(Dispute $dispute): Collection
    {
        $recipients = collect();
        $po = $dispute->purchaseOrder;

        if ($po?->buyer) {
            $recipients->push($po->buyer);
        }
        if ($po?->sellerUser) {
            $recipients->push($po->sellerUser);
        }
        if ($dispute->current_level >= 3) {
            $recipients = $recipients->merge(User::where('role', 'admin')->get());
        }

        return $recipients->filter()->unique('id');
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Dispute;
use App\Services\OutboxService;
use Illuminate\Console\Command;

class ProcessOutboxAndDisputesCommand extends Command
{
    protected $signature = 'system:process-outbox-and-disputes';

    protected $description = 'Enqueue overdue dispute SLA alerts and dispatch pending transactional outbox events.';

    public function handle(OutboxService $outbox): int
    {
        $overdueDisputes = Dispute::whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW, Dispute::STATUS_ESCALATED])
            ->where('sla_due_at', '<=', now())
            ->get();

        foreach ($overdueDisputes as $dispute) {
            $outbox->enqueue(
                'DisputeSlaOverdue',
                'dispute',
                $dispute->id,
                ['dispute_id' => $dispute->id, 'level' => $dispute->current_level],
                "dispute_sla_overdue:{$dispute->id}:L{$dispute->current_level}"
            );
        }

        $stats = $outbox->processPending(100);

        $this->info("Dispatched: {$stats['dispatched']}, Failed: {$stats['failed']}, Permanently Failed: {$stats['permanently_failed']}, Overdue SLA disputes: {$overdueDisputes->count()}.");

        return self::SUCCESS;
    }
}

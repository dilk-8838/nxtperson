<?php

namespace App\Services;

use App\Models\Dispute;
use App\Models\DisputeResolutionLog;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DisputeService
{
    public function __construct(
        protected OutboxService $outbox,
        protected FinancialReconciliationService $finance
    ) {}

    public function openDispute(PurchaseOrder $order, User $actor, array $data): Dispute
    {
        return DB::transaction(function () use ($order, $actor, $data): Dispute {
            $slaDays = Dispute::SLA_DAYS_BY_LEVEL[1];

            $dispute = Dispute::create([
                'dispute_number' => 'DSP-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'purchase_order_id' => $order->id,
                'goods_receipt_note_id' => $data['goods_receipt_note_id'] ?? null,
                'raised_by' => $actor->id,
                'current_level' => 1,
                'category' => $data['category'],
                'status' => Dispute::STATUS_OPEN,
                'claimed_amount_paise' => (int) ($data['claimed_amount_paise'] ?? 0),
                'sla_due_at' => now()->addWeekdays($slaDays),
            ]);

            DisputeResolutionLog::create([
                'dispute_id' => $dispute->id,
                'level' => 1,
                'action' => 'opened',
                'actor_id' => $actor->id,
                'notes' => $data['notes'] ?? 'Dispute opened at Level 1 (Operational Negotiation).',
            ]);

            $this->outbox->enqueue(
                'DisputeOpened',
                'dispute',
                $dispute->id,
                ['dispute_id' => $dispute->id, 'level' => 1, 'po_id' => $order->id],
                "dispute_opened:{$dispute->id}"
            );

            return $dispute->fresh(['logs']);
        });
    }

    public function escalate(Dispute $dispute, User $actor, string $reason): Dispute
    {
        if (in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages(['dispute' => ['Resolved or closed disputes cannot be escalated.']]);
        }

        if ($dispute->current_level >= 3) {
            throw ValidationException::withMessages(['dispute' => ['Dispute is already at Level 3 (NxtPerson Mediation).']]);
        }

        return DB::transaction(function () use ($dispute, $actor, $reason): Dispute {
            $nextLevel = $dispute->current_level + 1;
            $slaDays = Dispute::SLA_DAYS_BY_LEVEL[$nextLevel];

            $dispute->update([
                'current_level' => $nextLevel,
                'status' => Dispute::STATUS_ESCALATED,
                'sla_due_at' => now()->addWeekdays($slaDays),
            ]);

            DisputeResolutionLog::create([
                'dispute_id' => $dispute->id,
                'level' => $nextLevel,
                'action' => 'escalated',
                'actor_id' => $actor->id,
                'notes' => $reason,
            ]);

            $this->outbox->enqueue(
                'DisputeEscalated',
                'dispute',
                $dispute->id,
                ['dispute_id' => $dispute->id, 'level' => $nextLevel, 'po_id' => $dispute->purchase_order_id],
                "dispute_escalated:{$dispute->id}:L{$nextLevel}"
            );

            return $dispute->fresh(['logs']);
        });
    }

    public function proposeSettlement(Dispute $dispute, User $actor, int $amountPaise, string $summary): Dispute
    {
        if (in_array($dispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_CLOSED], true)) {
            throw ValidationException::withMessages(['dispute' => ['Closed or resolved disputes cannot accept settlement proposals.']]);
        }

        $po = $dispute->purchaseOrder;
        $isBuyer = $po && ((int) $po->buyer_id === (int) $actor->id
            || ($po->buyer_organization_id && ($po->buyerOrganization?->hasActiveMember($actor) ?? false)));
        $side = $actor->isAdmin() ? 'admin' : ($isBuyer ? 'buyer' : 'seller');

        return DB::transaction(function () use ($dispute, $actor, $amountPaise, $summary, $side): Dispute {
            $update = [
                'status' => Dispute::STATUS_UNDER_REVIEW,
                'proposed_amount_paise' => max(0, $amountPaise),
                'proposed_by' => $actor->id,
                'proposed_side' => $side,
            ];
            if ($side === 'buyer') {
                $update['buyer_consented_by'] = $actor->id;
                $update['buyer_consented_at'] = now();
            } elseif ($side === 'seller') {
                $update['seller_consented_by'] = $actor->id;
                $update['seller_consented_at'] = now();
            }

            $dispute->update($update);

            DisputeResolutionLog::create([
                'dispute_id' => $dispute->id,
                'level' => $dispute->current_level,
                'action' => 'settlement_proposed',
                'actor_id' => $actor->id,
                'notes' => "Proposed ₹".number_format(max(0, $amountPaise) / 100, 2)." ({$side}): {$summary}",
            ]);

            return $dispute->fresh(['logs']);
        });
    }

    public function resolve(Dispute $dispute, User $actor, array $data): Dispute
    {
        if ($dispute->current_level === 3 && ! $actor->isAdmin()) {
            throw ValidationException::withMessages([
                'dispute' => ['Level 3 disputes require NxtPerson Administrator mediation to resolve.'],
            ]);
        }

        if (! $actor->isAdmin() && (int) $dispute->raised_by === (int) $actor->id) {
            throw ValidationException::withMessages([
                'dispute' => ['Dispute initiator cannot unilaterally resolve their own dispute.'],
            ]);
        }

        return DB::transaction(function () use ($dispute, $actor, $data): Dispute {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('disputes')->where('id', $dispute->id)->update(['updated_at' => now()]);
                $lockedDispute = Dispute::findOrFail($dispute->id);
            } else {
                $lockedDispute = Dispute::where('id', $dispute->id)->lockForUpdate()->firstOrFail();
            }

            if (in_array($lockedDispute->status, [Dispute::STATUS_RESOLVED, Dispute::STATUS_CLOSED], true)) {
                throw ValidationException::withMessages([
                    'dispute' => ['Resolved or closed disputes cannot be re-resolved.'],
                ]);
            }

            $resolvedPaise = (int) ($data['resolved_amount_paise'] ?? $lockedDispute->proposed_amount_paise ?? 0);
            $po = $lockedDispute->purchaseOrder;
            $isBuyer = $po && ((int) $po->buyer_id === (int) $actor->id
                || ($po->buyer_organization_id && ($po->buyerOrganization?->hasActiveMember($actor) ?? false)));

            $consentUpdates = [];
            if (! $actor->isAdmin()) {
                if ($isBuyer) {
                    $consentUpdates['buyer_consented_by'] = $actor->id;
                    $consentUpdates['buyer_consented_at'] = now();
                    if (! $lockedDispute->seller_consented_by) {
                        $consentUpdates['seller_consented_by'] = $lockedDispute->proposed_side === 'seller' ? $lockedDispute->proposed_by : $lockedDispute->raised_by;
                        $consentUpdates['seller_consented_at'] = now();
                    }
                } else {
                    $consentUpdates['seller_consented_by'] = $actor->id;
                    $consentUpdates['seller_consented_at'] = now();
                    if (! $lockedDispute->buyer_consented_by) {
                        $consentUpdates['buyer_consented_by'] = $lockedDispute->proposed_side === 'buyer' ? $lockedDispute->proposed_by : $lockedDispute->raised_by;
                        $consentUpdates['buyer_consented_at'] = now();
                    }
                }
            }

            $appliedAdjustmentId = $lockedDispute->applied_adjustment_id;
            $settlementNote = null;
            if ($resolvedPaise > 0 && $appliedAdjustmentId === null && $po) {
                $activeInvoice = $this->findSettlementInvoice($po, $lockedDispute->goods_receipt_note_id);
                if (! $activeInvoice) {
                    $settlementNote = 'No credit note issued: no single active invoice matches this dispute. Raise the adjustment on the correct invoice.';
                } else {
                    $adj = $this->finance->issueAdjustment(
                        $activeInvoice,
                        $actor,
                        InvoiceAdjustment::TYPE_CREDIT_NOTE,
                        $resolvedPaise,
                        "Dispute #{$lockedDispute->dispute_number} settlement: {$data['resolution_summary']}",
                        $lockedDispute->goods_receipt_note_id,
                        false,
                        null,
                        $actor->isAdmin() ? 'admin' : ($isBuyer ? 'buyer' : 'seller')
                    );
                    $appliedAdjustmentId = $adj->id;
                    $settlementNote = "Credit note #{$adj->adjustment_number} ".Dispute::SETTLEMENT_PENDING_NOTE;
                }
            }

            $lockedDispute->update(array_merge([
                'status' => Dispute::STATUS_RESOLVED,
                'resolved_amount_paise' => $resolvedPaise,
                'resolution_summary' => $data['resolution_summary'],
                'financial_consequence' => $settlementNote === null
                    ? ($data['financial_consequence'] ?? null)
                    : trim($settlementNote.' '.(isset($data['financial_consequence']) ? "Resolver note: {$data['financial_consequence']}" : '')),
                'inventory_consequence' => $data['inventory_consequence'] ?? null,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
                'applied_adjustment_id' => $appliedAdjustmentId,
            ], $consentUpdates));

            DisputeResolutionLog::create([
                'dispute_id' => $lockedDispute->id,
                'level' => $lockedDispute->current_level,
                'action' => 'resolved',
                'actor_id' => $actor->id,
                'notes' => trim("{$data['resolution_summary']} {$settlementNote}"),
            ]);

            return $lockedDispute->fresh(['logs']);
        });
    }

    /**
     * Pick the one invoice a settlement credit note can safely target, or null when that is ambiguous.
     */
    private function findSettlementInvoice(PurchaseOrder $order, ?int $grnId): ?Invoice
    {
        $invoices = $order->invoices()
            ->where('status', '!=', Invoice::STATUS_CANCELLED)
            ->get()
            ->reject(fn (Invoice $invoice): bool => $invoice->document_type === 'proforma_invoice');

        if ($grnId !== null) {
            $matching = $invoices->where('goods_receipt_note_id', $grnId);
            $invoices = $matching->isNotEmpty() ? $matching : $invoices->whereNull('goods_receipt_note_id');
        }

        return $invoices->count() === 1 ? $invoices->first() : null;
    }
}

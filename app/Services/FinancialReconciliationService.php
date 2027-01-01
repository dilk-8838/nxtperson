<?php

namespace App\Services;

use App\Models\CommercialPayment;
use App\Models\Dispute;
use App\Models\DisputeResolutionLog;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\PaymentAllocation;
use App\Models\PurchaseOrder;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinancialReconciliationService
{
    public function __construct(
        protected GstService $gst,
        protected OutboxService $outbox
    ) {}

    /**
     * Generate a commercial invoice grounded in accepted physical GRN quantities,
     * ensuring total invoiced amount cannot exceed accepted commercial value.
     */
    public function generateInvoiceFromGrn(
        GoodsReceiptNote $grn,
        User $actor,
        ?float $taxRatePercent = null,
        string $documentType = 'commercial_invoice'
    ): Invoice {
        if (! $grn->isFinalized() || $grn->commercial_status !== GoodsReceiptNote::COMMERCIAL_ACCEPTED) {
            throw ValidationException::withMessages([
                'grn' => ['GRN must be physically finalized and commercially accepted before invoicing.'],
            ]);
        }

        $this->gst->assertTransactionsAllowed('grn');
        $grn->load(['lineItems', 'purchaseOrder']);
        $po = $grn->purchaseOrder;

        $acceptedQty = 0.0;
        $subtotalPaise = 0;
        $deductionPaise = 0;

        foreach ($grn->lineItems as $item) {
            $qty = (float) $item->accepted_quantity;
            $unitPrice = $item->purchaseOrderItem ? (float) $item->purchaseOrderItem->unit_price : (float) $po->unit_price;
            $acceptedQty = round($acceptedQty + $qty, 4);
            $subtotalPaise += (int) round($qty * $unitPrice * 100);
            $deductionPaise += (int) $item->deduction_amount_paise;
        }

        $netSubtotalPaise = max(0, $subtotalPaise - $deductionPaise);
        [$taxPaise, $taxRatePercent] = $this->grnInvoiceTax($po, $netSubtotalPaise, $taxRatePercent);
        $totalPaise = $netSubtotalPaise + $taxPaise;

        if ($totalPaise <= 0) {
            throw ValidationException::withMessages([
                'grn' => ['Accepted commercial value must be positive to generate an invoice.'],
            ]);
        }

        return DB::transaction(function () use ($grn, $po, $actor, $acceptedQty, $netSubtotalPaise, $taxRatePercent, $taxPaise, $totalPaise, $documentType): Invoice {
            $existing = Invoice::where('goods_receipt_note_id', $grn->id)
                ->where('status', '!=', Invoice::STATUS_CANCELLED)
                ->first();

            if ($existing) {
                return $existing;
            }

            $invoice = Invoice::create([
                'invoice_number' => 'INV-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'document_type' => $documentType,
                'purchase_order_id' => $po->id,
                'goods_receipt_note_id' => $grn->id,
                'buyer_id' => $po->buyer_id,
                'seller_user_id' => $po->seller_user_id,
                'seller_type' => $po->seller_type,
                'supplier_organization_id' => $po->supplier_organization_id,
                'fpo_organization_id' => $po->fpo_organization_id,
                'item_description' => "{$po->item_description} (GRN #{$grn->grn_number})",
                'quantity' => $acceptedQty,
                'unit' => $po->unit,
                'unit_price' => $po->unit_price,
                'subtotal' => number_format($netSubtotalPaise / 100, 2, '.', ''),
                'tax_rate_percent' => $taxRatePercent,
                'hsn_code' => $po->hsn_code,
                'gst_rate_bps' => $po->gst_rate_bps,
                'gst_supply_type' => $po->gst_supply_type,
                'tax_amount' => number_format($taxPaise / 100, 2, '.', ''),
                'additional_charges' => 0,
                'total_amount' => number_format($totalPaise / 100, 2, '.', ''),
                'status' => Invoice::STATUS_ISSUED,
                'payment_status' => Invoice::PAYMENT_UNPAID,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
            ]);

            $this->outbox->enqueue(
                'InvoiceIssuedFromGrn',
                'invoice',
                $invoice->id,
                [
                    'invoice_id' => $invoice->id,
                    'order_id' => $po->id,
                    'grn_id' => $grn->id,
                    'total_paise' => $totalPaise,
                    'issued_by' => $actor->id,
                ],
                "invoice_issued_grn:{$grn->id}"
            );

            return $invoice;
        });
    }

    /**
     * Tax for accepted goods: the order's GST classification wins, then an explicit rate, then the order's
     * agreed tax in proportion to the accepted value.
     *
     * @return array{0: int, 1: float}
     */
    private function grnInvoiceTax(PurchaseOrder $order, int $netSubtotalPaise, ?float $taxRatePercent): array
    {
        if ($order->gst_rate_bps !== null) {
            return [
                $this->gst->taxPaise($netSubtotalPaise, $order->gst_rate_bps, $order->gst_supply_type),
                $order->gst_rate_bps / 100,
            ];
        }

        if ($taxRatePercent !== null) {
            return [$this->gst->taxPaise($netSubtotalPaise, (int) round($taxRatePercent * 100), null), $taxRatePercent];
        }

        $orderTaxPaise = Invoice::parseMoneyToPaise((string) $order->tax_amount) ?? 0;
        $orderSubtotalPaise = Invoice::parseMoneyToPaise((string) $order->subtotal) ?? 0;
        if ($orderTaxPaise === 0 || $orderSubtotalPaise === 0) {
            return [0, 0.0];
        }

        return [
            intdiv(2 * $orderTaxPaise * $netSubtotalPaise + $orderSubtotalPaise, 2 * $orderSubtotalPaise),
            round($orderTaxPaise / $orderSubtotalPaise * 100, 2),
        ];
    }

    /**
     * Record the payment side of an approved refund or reversal without overwriting the original payment.
     * Reached only through executeRefundRequest(), which enforces three separate people (OD-FIN-005).
     */
    public function recordCompensatingRefundOrReversal(
        CommercialPayment $originalPayment,
        User $actor,
        string $transactionType,
        int $amountPaise,
        string $reason
    ): CommercialPayment {
        if (! in_array($transactionType, ['refund', 'reversal'], true)) {
            throw ValidationException::withMessages([
                'transaction_type' => ['Compensating transaction must be either refund or reversal.'],
            ]);
        }

        if ($originalPayment->status !== CommercialPayment::STATUS_VERIFIED) {
            throw ValidationException::withMessages([
                'payment' => ['Only verified payments can be refunded or reversed via compensating transactions.'],
            ]);
        }

        if (! $actor->isAdmin() && (int) $actor->id === (int) $originalPayment->payer_user_id) {
            throw ValidationException::withMessages([
                'payment' => ['Payers cannot initiate or execute self-refunds on their own payments.'],
            ]);
        }

        return DB::transaction(function () use ($originalPayment, $actor, $transactionType, $amountPaise, $reason): CommercialPayment {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('commercial_payments')->where('id', $originalPayment->id)->update(['updated_at' => now()]);
                $lockedPayment = CommercialPayment::findOrFail($originalPayment->id);
            } else {
                $lockedPayment = CommercialPayment::where('id', $originalPayment->id)->lockForUpdate()->firstOrFail();
            }

            if ($lockedPayment->status !== CommercialPayment::STATUS_VERIFIED) {
                throw ValidationException::withMessages([
                    'payment' => ['Only verified payments can be refunded or reversed via compensating transactions.'],
                ]);
            }

            $originalPaise = Invoice::parseMoneyToPaise((string) $lockedPayment->amount) ?? 0;
            $alreadyCompensatedPaise = $this->sumUnsignedPaise(
                CommercialPayment::where('parent_payment_id', $lockedPayment->id)
                    ->where('status', CommercialPayment::STATUS_VERIFIED)
                    ->pluck('amount')
            );
            $alreadyAllocatedPaise = (int) PaymentAllocation::where('commercial_payment_id', $lockedPayment->id)
                ->sum('allocated_amount_paise');

            if ($amountPaise <= 0 || ($alreadyCompensatedPaise + $alreadyAllocatedPaise + $amountPaise) > $originalPaise) {
                throw ValidationException::withMessages([
                    'amount' => ['Refund/reversal amount exceeds remaining unallocated and unrefunded verified amount on original payment.'],
                ]);
            }

            $negativeAmount = number_format(-($amountPaise / 100), 2, '.', '');

            $comp = CommercialPayment::create([
                'payment_number' => strtoupper(substr($transactionType, 0, 3)).'-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'transaction_type' => $transactionType,
                'is_advance' => false,
                'invoice_id' => $lockedPayment->invoice_id,
                'purchase_order_id' => $lockedPayment->purchase_order_id,
                'parent_payment_id' => $lockedPayment->id,
                'payer_user_id' => $lockedPayment->recipient_user_id,
                'recipient_user_id' => $lockedPayment->payer_user_id,
                'amount' => $negativeAmount,
                'payment_method' => $lockedPayment->payment_method,
                'transaction_reference' => null,
                'payment_date' => now()->toDateString(),
                'status' => CommercialPayment::STATUS_VERIFIED,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'notes' => "Compensating {$transactionType} against #{$lockedPayment->payment_number}: {$reason}",
            ]);

            $invoice = $lockedPayment->invoice;
            // Refunding money received against a cancelled invoice must never reopen that invoice.
            if ($invoice && $invoice->status !== Invoice::STATUS_CANCELLED) {
                $netPaidPaise = $this->netVerifiedPaidPaise($invoice);
                $adjustedTotalPaise = $invoice->adjustedTotalPaise();

                if ($netPaidPaise <= 0) {
                    $invoice->update(['status' => Invoice::STATUS_ISSUED, 'payment_status' => Invoice::PAYMENT_REFUNDED]);
                } elseif ($netPaidPaise < $adjustedTotalPaise) {
                    $invoice->update(['status' => Invoice::STATUS_PARTIALLY_PAID, 'payment_status' => Invoice::PAYMENT_PENDING]);
                }
            }

            return $comp;
        });
    }

    public function initiateRefundRequest(
        CommercialPayment $payment,
        User $initiator,
        string $transactionType,
        int $amountPaise,
        string $reason,
        ?string $evidencePath = null,
        ?string $idempotencyKey = null
    ): RefundRequest {
        if (! in_array($transactionType, ['refund', 'reversal'], true)) {
            throw ValidationException::withMessages(['transaction_type' => ['Transaction type must be refund or reversal.']]);
        }

        if ($payment->status !== CommercialPayment::STATUS_VERIFIED) {
            throw ValidationException::withMessages(['payment' => ['Only verified payments can be refunded or reversed.']]);
        }

        if (! $initiator->isAdmin() && (int) $initiator->id === (int) $payment->payer_user_id) {
            throw ValidationException::withMessages(['payment' => ['Payers cannot initiate refund requests on their own payments.']]);
        }

        $normalizedKey = $idempotencyKey !== null && trim($idempotencyKey) !== '' ? substr(trim($idempotencyKey), 0, 128) : null;
        $payloadHash = $normalizedKey !== null
            ? hash('sha256', implode('|', [(int) $payment->id, (int) $initiator->id, $transactionType, $amountPaise, trim($reason)]))
            : null;

        return \App\Support\SqliteSerializedWrite::run(function () use ($payment, $initiator, $transactionType, $amountPaise, $reason, $evidencePath, $normalizedKey, $payloadHash): RefundRequest {
            if ($normalizedKey !== null) {
                $existing = RefundRequest::where('commercial_payment_id', $payment->id)
                    ->where('idempotency_key', $normalizedKey)
                    ->first();
                if ($existing) {
                    if ((int) $existing->initiated_by !== (int) $initiator->id
                        || $existing->idempotency_payload_hash === null
                        || $existing->idempotency_payload_hash !== $payloadHash) {
                        throw ValidationException::withMessages([
                            'idempotency_key' => ['This idempotency key was already used with a different refund request payload or actor.'],
                        ]);
                    }

                    return $existing;
                }
            }

            $lockedPayment = CommercialPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status !== CommercialPayment::STATUS_VERIFIED) {
                throw ValidationException::withMessages(['payment' => ['Only verified payments can be refunded or reversed.']]);
            }
            if (! $initiator->isAdmin() && (int) $initiator->id === (int) $lockedPayment->payer_user_id) {
                throw ValidationException::withMessages(['payment' => ['Payers cannot initiate refund requests on their own payments.']]);
            }

            $originalPaise = Invoice::parseMoneyToPaise((string) $lockedPayment->amount);
            if ($originalPaise === null) {
                throw ValidationException::withMessages(['payment' => ['Stored payment amount has invalid monetary precision.']]);
            }
            $alreadyCompensatedPaise = 0;
            foreach (CommercialPayment::where('parent_payment_id', $lockedPayment->id)
                ->where('status', CommercialPayment::STATUS_VERIFIED)
                ->pluck('amount') as $compAmt) {
                $p = Invoice::parseMoneyToPaise(ltrim((string) $compAmt, '-'));
                if ($p === null) {
                    throw ValidationException::withMessages(['payment' => ['Stored compensating payment amount has invalid precision.']]);
                }
                $alreadyCompensatedPaise += $p;
            }
            $alreadyAllocatedPaise = (int) PaymentAllocation::where('commercial_payment_id', $lockedPayment->id)
                ->sum('allocated_amount_paise');
            $pendingRequestsPaise = (int) RefundRequest::where('commercial_payment_id', $lockedPayment->id)
                ->whereIn('status', [RefundRequest::STATUS_PENDING_APPROVAL, RefundRequest::STATUS_APPROVED])
                ->sum('amount_paise');

            if ($amountPaise <= 0 || ($alreadyCompensatedPaise + $alreadyAllocatedPaise + $pendingRequestsPaise + $amountPaise) > $originalPaise) {
                throw ValidationException::withMessages([
                    'amount' => ['Refund request amount exceeds remaining unallocated and unrefunded verified balance.'],
                ]);
            }

            $threshold = (int) config('agritech.high_value_refund_threshold_paise', 5000000);
            $tier = $amountPaise >= $threshold ? RefundRequest::TIER_HIGH_VALUE : RefundRequest::TIER_ORDINARY;

            return RefundRequest::create([
                'request_number' => 'RFR-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'idempotency_key' => $normalizedKey,
                'idempotency_payload_hash' => $payloadHash,
                'commercial_payment_id' => $lockedPayment->id,
                'transaction_type' => $transactionType,
                'amount_paise' => $amountPaise,
                'reason' => $reason,
                'evidence_path' => $evidencePath,
                'status' => RefundRequest::STATUS_PENDING_APPROVAL,
                'approval_tier' => $tier,
                'initiated_by' => $initiator->id,
            ]);
        });
    }

    public function approveRefundRequest(RefundRequest $refundRequest, User $approver): RefundRequest
    {
        if ((int) $refundRequest->initiated_by === (int) $approver->id) {
            throw ValidationException::withMessages(['refund' => ['Refund initiator cannot approve their own request.']]);
        }

        return DB::transaction(function () use ($refundRequest, $approver): RefundRequest {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('refund_requests')->where('id', $refundRequest->id)->update(['updated_at' => now()]);
                $locked = RefundRequest::findOrFail($refundRequest->id);
            } else {
                $locked = RefundRequest::where('id', $refundRequest->id)->lockForUpdate()->firstOrFail();
            }

            if ($locked->status !== RefundRequest::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages(['refund' => ['Only pending refund requests can be approved.']]);
            }

            $locked->update([
                'status' => RefundRequest::STATUS_APPROVED,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function rejectRefundRequest(RefundRequest $refundRequest, User $actor, string $reason): RefundRequest
    {
        if ((int) $refundRequest->initiated_by === (int) $actor->id) {
            throw ValidationException::withMessages(['refund' => ['Refund initiator cannot reject via approval action.']]);
        }

        return DB::transaction(function () use ($refundRequest, $actor, $reason): RefundRequest {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('refund_requests')->where('id', $refundRequest->id)->update(['updated_at' => now()]);
                $locked = RefundRequest::findOrFail($refundRequest->id);
            } else {
                $locked = RefundRequest::where('id', $refundRequest->id)->lockForUpdate()->firstOrFail();
            }

            if ($locked->status !== RefundRequest::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages(['refund' => ['Only pending refund requests can be rejected.']]);
            }

            $locked->update([
                'status' => RefundRequest::STATUS_REJECTED,
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }

    public function executeRefundRequest(RefundRequest $refundRequest, User $executor): RefundRequest
    {
        if ($executor->isSuspended()) {
            throw ValidationException::withMessages(['refund' => ['Suspended users cannot execute refund requests.']]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($refundRequest, $executor): RefundRequest {
            $locked = RefundRequest::where('id', $refundRequest->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->approved_by === (int) $executor->id) {
                throw ValidationException::withMessages(['refund' => ['Refund approver cannot execute their own approved refund.']]);
            }

            if ((int) $locked->initiated_by === (int) $executor->id) {
                throw ValidationException::withMessages(['refund' => ['Refund initiator cannot execute their own refund request.']]);
            }

            if ($locked->status !== RefundRequest::STATUS_APPROVED) {
                throw ValidationException::withMessages(['refund' => ['Only approved refund requests can be executed.']]);
            }

            $comp = $this->recordCompensatingRefundOrReversal(
                $locked->commercialPayment,
                $executor,
                $locked->transaction_type,
                (int) $locked->amount_paise,
                $locked->reason
            );

            $updated = RefundRequest::where('id', $locked->id)
                ->where('status', RefundRequest::STATUS_APPROVED)
                ->update([
                    'status' => RefundRequest::STATUS_EXECUTED,
                    'executed_by' => $executor->id,
                    'executed_at' => now(),
                    'executed_payment_id' => $comp->id,
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages(['refund' => ['Refund request was already executed concurrently.']]);
            }

            return $locked->fresh(['executedPayment']);
        });
    }

    /**
     * Issue a Credit Note, Debit Note, Quality Deduction, or CA-SOP-marked adjustment.
     */
    public function issueAdjustment(
        Invoice $invoice,
        User $actor,
        string $adjustmentType,
        int $amountPaise,
        string $reason,
        ?int $grnId = null,
        bool $caSopApproved = false,
        ?string $evidencePath = null,
        ?string $issuerSide = null,
        string $effect = InvoiceAdjustment::EFFECT_INCREASE
    ): InvoiceAdjustment {
        if (! in_array($adjustmentType, InvoiceAdjustment::ALL_TYPES, true)) {
            throw ValidationException::withMessages(['adjustment_type' => ['Invalid adjustment type specified.']]);
        }

        if ($adjustmentType === InvoiceAdjustment::TYPE_TYPOGRAPHICAL) {
            if ($amountPaise !== 0) {
                throw ValidationException::withMessages(['amount' => ['Typographical corrections must have zero financial impact (₹0.00).']]);
            }
        } elseif ($amountPaise <= 0) {
            throw ValidationException::withMessages(['amount' => ['Adjustment amount must be positive.']]);
        }

        if ($adjustmentType === InvoiceAdjustment::TYPE_TAX_ADJUSTMENT && ! $caSopApproved) {
            throw ValidationException::withMessages([
                'ca_sop_approved' => ['Tax adjustments require explicit CA SOP approval.'],
            ]);
        }

        // OD-FIN-005: every adjustment starts pending; only approveAdjustment() by a different actor can apply it.
        return DB::transaction(function () use ($invoice, $actor, $adjustmentType, $amountPaise, $reason, $grnId, $caSopApproved, $evidencePath, $issuerSide, $effect): InvoiceAdjustment {
            $adjustment = new InvoiceAdjustment([
                'adjustment_number' => 'ADJ-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'goods_receipt_note_id' => $grnId,
                'adjustment_type' => $adjustmentType,
                'amount_paise' => $amountPaise,
                'reason' => $reason,
                'evidence_path' => $evidencePath,
                'ca_sop_approved' => $caSopApproved,
                'status' => 'issued',
                'issued_by' => $actor->id,
                'issuer_side' => $issuerSide,
                'effect' => in_array($adjustmentType, InvoiceAdjustment::DIRECTIONAL_TYPES, true) ? $effect : null,
            ]);
            $this->assertAdjustmentFitsInvoice($this->lockInvoice($invoice->id), $adjustment);
            $adjustment->save();

            return $adjustment;
        });
    }

    public function approveAdjustment(InvoiceAdjustment $adjustment, User $approver): InvoiceAdjustment
    {
        if ((int) $adjustment->issued_by === (int) $approver->id) {
            throw ValidationException::withMessages([
                'adjustment' => ['Adjustment requester cannot self-approve their own adjustment.'],
            ]);
        }

        return DB::transaction(function () use ($adjustment, $approver): InvoiceAdjustment {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('invoice_adjustments')->where('id', $adjustment->id)->update(['updated_at' => now()]);
                $locked = InvoiceAdjustment::findOrFail($adjustment->id);
            } else {
                $locked = InvoiceAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();
            }

            if ($locked->status !== 'issued') {
                throw ValidationException::withMessages([
                    'adjustment' => ['Only pending issued adjustments can be approved.'],
                ]);
            }
            $this->assertAdminSettlementReviewer($locked, $approver);
            $this->assertAdjustmentFitsInvoice($this->lockInvoice($locked->invoice_id), $locked);

            $locked->update([
                'status' => 'applied',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);
            $this->syncInvoiceStatusFromBalances($locked->invoice?->fresh());
            $this->recordSettlementApplied($locked, $approver);

            return $locked->fresh();
        });
    }

    public function rejectAdjustment(InvoiceAdjustment $adjustment, User $actor, string $reason): InvoiceAdjustment
    {
        if ((int) $adjustment->issued_by === (int) $actor->id) {
            throw ValidationException::withMessages([
                'adjustment' => ['Adjustment requester cannot self-reject via approval action.'],
            ]);
        }

        return DB::transaction(function () use ($adjustment, $actor, $reason): InvoiceAdjustment {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('invoice_adjustments')->where('id', $adjustment->id)->update(['updated_at' => now()]);
                $locked = InvoiceAdjustment::findOrFail($adjustment->id);
            } else {
                $locked = InvoiceAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();
            }

            if ($locked->status !== 'issued') {
                throw ValidationException::withMessages([
                    'adjustment' => ['Only pending issued adjustments can be rejected.'],
                ]);
            }
            $this->assertAdminSettlementReviewer($locked, $actor);

            $locked->update([
                'status' => 'voided',
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->reopenDisputeAfterRejectedSettlement($locked, $actor, $reason);

            return $locked->fresh();
        });
    }

    /**
     * Take the write lock on an invoice and return its current state.
     */
    private function lockInvoice(int $invoiceId): Invoice
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::table('invoices')->where('id', $invoiceId)->update(['updated_at' => now()]);

            return Invoice::findOrFail($invoiceId);
        }

        return Invoice::where('id', $invoiceId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Cancelled invoices cannot be adjusted, and a reduction cannot exceed what the invoice is still worth.
     */
    private function assertAdjustmentFitsInvoice(Invoice $invoice, InvoiceAdjustment $adjustment): void
    {
        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['adjustment' => ['Cancelled invoices cannot be adjusted.']]);
        }

        if (-$adjustment->signedPaise() > $invoice->adjustedTotalPaise()) {
            throw ValidationException::withMessages(['amount' => ['This reduction exceeds the current adjusted invoice total.']]);
        }
    }

    /**
     * A settlement mediated by an administrator is reviewed only by a second administrator.
     */
    private function assertAdminSettlementReviewer(InvoiceAdjustment $adjustment, User $reviewer): void
    {
        if ($adjustment->isAdminMediatedSettlement() && ! $reviewer->isAdmin()) {
            throw ValidationException::withMessages([
                'adjustment' => ['A settlement mediated by an administrator must be reviewed by a second administrator.'],
            ]);
        }
    }

    /**
     * Mark the linked dispute's settlement as applied once its credit note is independently approved.
     */
    private function recordSettlementApplied(InvoiceAdjustment $adjustment, User $approver): void
    {
        $dispute = Dispute::where('applied_adjustment_id', $adjustment->id)->first();
        if (! $dispute) {
            return;
        }

        $consent = [];
        if ($adjustment->issuer_side === 'seller' && ! $approver->isAdmin() && ! $dispute->buyer_consented_by) {
            $consent = ['buyer_consented_by' => $approver->id, 'buyer_consented_at' => now()];
        } elseif ($adjustment->issuer_side === 'buyer' && ! $approver->isAdmin() && ! $dispute->seller_consented_by) {
            $consent = ['seller_consented_by' => $approver->id, 'seller_consented_at' => now()];
        }

        $dispute->update([
            'financial_consequence' => str_replace(
                Dispute::SETTLEMENT_PENDING_NOTE,
                Dispute::SETTLEMENT_APPLIED_NOTE,
                (string) $dispute->financial_consequence
            ),
            ...$consent,
        ]);

        DisputeResolutionLog::create([
            'dispute_id' => $dispute->id,
            'level' => $dispute->current_level,
            'action' => 'settlement_applied',
            'actor_id' => $approver->id,
            'notes' => "Credit note #{$adjustment->adjustment_number} approved and applied.",
        ]);
    }

    /**
     * A rejected credit note means no settlement took effect: reopen the dispute for a new proposal.
     * The voided adjustment and every earlier log entry are preserved.
     */
    private function reopenDisputeAfterRejectedSettlement(InvoiceAdjustment $adjustment, User $actor, string $reason): void
    {
        $dispute = Dispute::where('applied_adjustment_id', $adjustment->id)->first();
        if (! $dispute) {
            return;
        }

        $dispute->update([
            'status' => Dispute::STATUS_UNDER_REVIEW,
            'sla_due_at' => now()->addWeekdays(Dispute::SLA_DAYS_BY_LEVEL[$dispute->current_level]),
            'applied_adjustment_id' => null,
            'resolved_amount_paise' => 0,
            'resolution_summary' => null,
            'financial_consequence' => null,
            'inventory_consequence' => null,
            'resolved_by' => null,
            'resolved_at' => null,
            'proposed_amount_paise' => null,
            'proposed_by' => null,
            'proposed_side' => null,
            'buyer_consented_by' => null,
            'buyer_consented_at' => null,
            'seller_consented_by' => null,
            'seller_consented_at' => null,
        ]);

        DisputeResolutionLog::create([
            'dispute_id' => $dispute->id,
            'level' => $dispute->current_level,
            'action' => 'settlement_rejected',
            'actor_id' => $actor->id,
            'notes' => "Credit note #{$adjustment->adjustment_number} rejected, dispute reopened: {$reason}",
        ]);
    }

    protected function syncInvoiceStatusFromBalances(?Invoice $freshInvoice): void
    {
        if (! $freshInvoice || $freshInvoice->status === Invoice::STATUS_CANCELLED) {
            return;
        }

        $duePaise = $freshInvoice->balanceDuePaise();
        $paidPaise = $freshInvoice->totalVerifiedPaidPaise();

        if ($duePaise === 0 && $freshInvoice->adjustedTotalPaise() > 0) {
            $freshInvoice->update([
                'status' => Invoice::STATUS_PAID,
                'payment_status' => Invoice::PAYMENT_PAID,
            ]);
        } elseif ($duePaise > 0 && $freshInvoice->status === Invoice::STATUS_PAID) {
            $freshInvoice->update([
                'status' => $paidPaise > 0 ? Invoice::STATUS_PARTIALLY_PAID : Invoice::STATUS_ISSUED,
                'payment_status' => $paidPaise > 0 ? Invoice::PAYMENT_PENDING : Invoice::PAYMENT_UNPAID,
            ]);
        }
    }

    /**
     * Allocate a verified advance payment (invoice_id IS NULL) to an invoice.
     */
    public function allocatePayment(CommercialPayment $payment, Invoice $invoice, int $amountPaise, ?string $notes = null): PaymentAllocation
    {
        if ($amountPaise <= 0) {
            throw ValidationException::withMessages(['amount' => ['Allocated amount must be positive.']]);
        }

        if ($payment->status !== CommercialPayment::STATUS_VERIFIED) {
            throw ValidationException::withMessages(['payment' => ['Only verified payments can be allocated to invoices.']]);
        }

        if ($payment->invoice_id !== null) {
            throw ValidationException::withMessages([
                'payment' => ['Only advance payments (unlinked to an invoice) can be allocated across invoices.'],
            ]);
        }

        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'invoice' => ['Cannot allocate payments to a cancelled invoice.'],
            ]);
        }

        if ((int) $payment->payer_user_id !== (int) $invoice->buyer_id) {
            throw ValidationException::withMessages([
                'payment' => ['Payment payer does not match target invoice buyer.'],
            ]);
        }

        if ($payment->recipient_user_id !== null && $invoice->seller_user_id !== null
            && (int) $payment->recipient_user_id !== (int) $invoice->seller_user_id) {
            throw ValidationException::withMessages([
                'payment' => ['Payment recipient does not match target invoice seller.'],
            ]);
        }

        return DB::transaction(function () use ($payment, $invoice, $amountPaise, $notes): PaymentAllocation {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('commercial_payments')->where('id', $payment->id)->update(['updated_at' => now()]);
                DB::table('invoices')->where('id', $invoice->id)->update(['updated_at' => now()]);
                $lockedPayment = CommercialPayment::findOrFail($payment->id);
                $lockedInvoice = Invoice::findOrFail($invoice->id);
            } else {
                $lockedPayment = CommercialPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
                $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();
            }

            if ($lockedPayment->status !== CommercialPayment::STATUS_VERIFIED || $lockedPayment->invoice_id !== null) {
                throw ValidationException::withMessages(['payment' => ['Only verified advance payments can be allocated to invoices.']]);
            }
            if ($lockedInvoice->status === Invoice::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['invoice' => ['Cannot allocate payments to a cancelled invoice.']]);
            }

            $paymentPaise = Invoice::parseMoneyToPaise((string) $lockedPayment->amount) ?? 0;
            if ($paymentPaise <= 0) {
                throw ValidationException::withMessages(['payment' => ['Only positive payments can be allocated.']]);
            }

            $refundedPaise = $this->sumUnsignedPaise(
                CommercialPayment::where('parent_payment_id', $lockedPayment->id)
                    ->where('status', CommercialPayment::STATUS_VERIFIED)
                    ->pluck('amount')
            );
            $alreadyAllocated = (int) PaymentAllocation::where('commercial_payment_id', $lockedPayment->id)->sum('allocated_amount_paise');
            $reservedForRefundPaise = (int) RefundRequest::where('commercial_payment_id', $lockedPayment->id)
                ->whereIn('status', [RefundRequest::STATUS_PENDING_APPROVAL, RefundRequest::STATUS_APPROVED])
                ->sum('amount_paise');
            $remainingUnallocated = max(0, $paymentPaise - $refundedPaise - $alreadyAllocated - $reservedForRefundPaise);

            if ($amountPaise > $remainingUnallocated) {
                throw ValidationException::withMessages([
                    'amount' => ['Allocation exceeds remaining unallocated amount on this verified payment.'],
                ]);
            }

            $invoiceBalanceDue = $lockedInvoice->balanceDuePaise();
            if ($amountPaise > $invoiceBalanceDue) {
                throw ValidationException::withMessages([
                    'amount' => ['Allocation exceeds remaining balance due on the target invoice.'],
                ]);
            }

            $allocation = PaymentAllocation::create([
                'commercial_payment_id' => $lockedPayment->id,
                'invoice_id' => $lockedInvoice->id,
                'allocated_amount_paise' => $amountPaise,
                'notes' => $notes,
            ]);

            $freshInvoice = $lockedInvoice->fresh();
            if ($freshInvoice) {
                $newDue = $freshInvoice->balanceDuePaise();
                $paid = $freshInvoice->totalVerifiedPaidPaise();
                if ($newDue === 0 && $paid > 0) {
                    $freshInvoice->update(['status' => Invoice::STATUS_PAID, 'payment_status' => Invoice::PAYMENT_PAID]);
                } elseif ($paid > 0) {
                    $freshInvoice->update(['status' => Invoice::STATUS_PARTIALLY_PAID, 'payment_status' => Invoice::PAYMENT_PENDING]);
                }
            }

            return $allocation;
        });
    }

    public function netVerifiedPaidPaise(Invoice $invoice): int
    {
        return $invoice->totalVerifiedPaidPaise();
    }

    /**
     * Full reconciliation summary for a Purchase Order in integer paise.
     *
     * @return array<string, int>
     */
    public function getOrderReconciliationSummary(PurchaseOrder $order): array
    {
        $invoices = $order->invoices()->where('status', '!=', Invoice::STATUS_CANCELLED)->get();
        $invoicedPaise = 0;
        $creditNotesPaise = 0;
        $debitNotesPaise = 0;
        $verifiedPaidPaise = 0;
        $refundedPaise = 0;

        foreach ($invoices as $inv) {
            $invoicedPaise += $inv->totalAmountPaise();

            foreach (InvoiceAdjustment::where('invoice_id', $inv->id)->where('status', 'applied')->get() as $adj) {
                $signedPaise = $adj->signedPaise();
                if ($signedPaise < 0) {
                    $creditNotesPaise -= $signedPaise;
                } else {
                    $debitNotesPaise += $signedPaise;
                }
            }
        }

        $orderInvoiceIds = $invoices->pluck('id')->all();

        foreach ($order->payments()->where('status', CommercialPayment::STATUS_VERIFIED)->get() as $pay) {
            $rawAmt = trim((string) $pay->amount);
            $absPaise = Invoice::parseMoneyToPaise(ltrim($rawAmt, '-'));
            if ($absPaise === null) {
                throw ValidationException::withMessages(['payment' => ['Stored payment amount has invalid monetary precision.']]);
            }
            $paise = str_starts_with($rawAmt, '-') ? -$absPaise : $absPaise;
            if ($paise >= 0) {
                $allocatedElsewherePaise = (int) PaymentAllocation::where('commercial_payment_id', $pay->id)
                    ->whereNotIn('invoice_id', $orderInvoiceIds)
                    ->sum('allocated_amount_paise');
                $verifiedPaidPaise += max(0, $paise - $allocatedElsewherePaise);
            } else {
                $refundedPaise += abs($paise);
            }
        }

        // Also include verified cross-order PaymentAllocations directed to invoices of this order
        if (! empty($orderInvoiceIds)) {
            $crossOrderAllocationsPaise = (int) PaymentAllocation::whereIn('invoice_id', $orderInvoiceIds)
                ->whereHas('payment', function ($q) use ($order): void {
                    $q->where('status', CommercialPayment::STATUS_VERIFIED)
                        ->where(function ($inner) use ($order): void {
                            $inner->whereNull('purchase_order_id')
                                ->orWhere('purchase_order_id', '!=', $order->id);
                        });
                })
                ->sum('allocated_amount_paise');

            $verifiedPaidPaise += $crossOrderAllocationsPaise;
        }

        $netDuePaise = max(0, $invoicedPaise - $creditNotesPaise + $debitNotesPaise);
        $netPaidPaise = $verifiedPaidPaise - $refundedPaise;
        $remainingPaise = max(0, $netDuePaise - $netPaidPaise);

        return [
            'contracted_paise' => Invoice::parseMoneyToPaise((string) $order->total_amount) ?? 0,
            'invoiced_paise' => $invoicedPaise,
            'credit_notes_paise' => $creditNotesPaise,
            'debit_notes_paise' => $debitNotesPaise,
            'net_due_paise' => $netDuePaise,
            'verified_paid_paise' => $verifiedPaidPaise,
            'refunded_paise' => $refundedPaise,
            'net_paid_paise' => $netPaidPaise,
            'remaining_balance_paise' => $remainingPaise,
        ];
    }

    /**
     * Sum absolute paise values strictly per row without float multiplication.
     *
     * @param  iterable<int, string|int|float|null>  $amounts
     */
    private function sumUnsignedPaise(iterable $amounts): int
    {
        $total = 0;
        foreach ($amounts as $amount) {
            $parsed = Invoice::parseMoneyToPaise(ltrim(trim((string) $amount), '-'));
            if ($parsed === null) {
                throw ValidationException::withMessages(['payment' => ['Stored compensating payment amount has invalid monetary precision.']]);
            }
            $total += $parsed;
        }

        return $total;
    }
}

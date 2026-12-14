<?php

namespace App\Services;

use App\Models\CommercialPayment;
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
        protected OutboxService $outbox
    ) {}

    /**
     * Generate a commercial invoice grounded in accepted physical GRN quantities,
     * ensuring total invoiced amount cannot exceed accepted commercial value.
     */
    public function generateInvoiceFromGrn(
        GoodsReceiptNote $grn,
        User $actor,
        float $taxRatePercent = 0.0,
        string $documentType = 'commercial_invoice'
    ): Invoice {
        if (! $grn->isFinalized() || $grn->commercial_status !== GoodsReceiptNote::COMMERCIAL_ACCEPTED) {
            throw ValidationException::withMessages([
                'grn' => ['GRN must be physically finalized and commercially accepted before invoicing.'],
            ]);
        }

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
        $taxPaise = (int) round($netSubtotalPaise * ($taxRatePercent / 100));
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
     * Record a compensating refund or reversal without ever overwriting an existing payment.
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

            $originalPaise = Invoice::parseMoneyToPaise((string) $lockedPayment->amount) ?? 0;
            $alreadyCompensatedPaise = (int) round(
                abs((float) CommercialPayment::where('parent_payment_id', $lockedPayment->id)
                    ->where('status', CommercialPayment::STATUS_VERIFIED)
                    ->sum('amount')) * 100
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
            if ($invoice) {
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
        ?string $evidencePath = null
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

        return DB::transaction(function () use ($payment, $initiator, $transactionType, $amountPaise, $reason, $evidencePath): RefundRequest {
            $originalPaise = Invoice::parseMoneyToPaise((string) $payment->amount) ?? 0;
            $alreadyCompensatedPaise = (int) round(
                abs((float) CommercialPayment::where('parent_payment_id', $payment->id)
                    ->where('status', CommercialPayment::STATUS_VERIFIED)
                    ->sum('amount')) * 100
            );
            $alreadyAllocatedPaise = (int) PaymentAllocation::where('commercial_payment_id', $payment->id)
                ->sum('allocated_amount_paise');
            $pendingRequestsPaise = (int) RefundRequest::where('commercial_payment_id', $payment->id)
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
                'commercial_payment_id' => $payment->id,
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
        if ((int) $refundRequest->approved_by === (int) $executor->id) {
            throw ValidationException::withMessages(['refund' => ['Refund approver cannot execute their own approved refund.']]);
        }

        return DB::transaction(function () use ($refundRequest, $executor): RefundRequest {
            if (DB::getDriverName() === 'sqlite') {
                DB::table('refund_requests')->where('id', $refundRequest->id)->update(['updated_at' => now()]);
                $locked = RefundRequest::findOrFail($refundRequest->id);
            } else {
                $locked = RefundRequest::where('id', $refundRequest->id)->lockForUpdate()->firstOrFail();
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

            $locked->update([
                'status' => RefundRequest::STATUS_EXECUTED,
                'executed_by' => $executor->id,
                'executed_at' => now(),
                'executed_payment_id' => $comp->id,
            ]);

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
        bool $autoApply = true,
        ?string $evidencePath = null,
        ?string $issuerSide = null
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

        return DB::transaction(function () use ($invoice, $actor, $adjustmentType, $amountPaise, $reason, $grnId, $caSopApproved, $autoApply, $evidencePath, $issuerSide): InvoiceAdjustment {
            $adjustment = InvoiceAdjustment::create([
                'adjustment_number' => 'ADJ-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'goods_receipt_note_id' => $grnId,
                'adjustment_type' => $adjustmentType,
                'amount_paise' => $amountPaise,
                'reason' => $reason,
                'evidence_path' => $evidencePath,
                'ca_sop_approved' => $caSopApproved,
                'status' => $autoApply ? 'applied' : 'issued',
                'issued_by' => $actor->id,
                'issuer_side' => $issuerSide,
                'approved_by' => $autoApply ? $actor->id : null,
                'approved_at' => $autoApply ? now() : null,
            ]);

            $this->syncInvoiceStatusFromBalances($invoice->fresh());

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

            $locked->update([
                'status' => 'applied',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);
            $this->syncInvoiceStatusFromBalances($locked->invoice?->fresh());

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

            $locked->update([
                'status' => 'voided',
                'rejected_by' => $actor->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $locked->fresh();
        });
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

            $paymentPaise = Invoice::parseMoneyToPaise((string) $lockedPayment->amount) ?? 0;
            if ($paymentPaise <= 0) {
                throw ValidationException::withMessages(['payment' => ['Only positive payments can be allocated.']]);
            }

            $refundedPaise = (int) round(
                abs((float) CommercialPayment::where('parent_payment_id', $lockedPayment->id)
                    ->where('status', CommercialPayment::STATUS_VERIFIED)
                    ->sum('amount')) * 100
            );
            $alreadyAllocated = (int) PaymentAllocation::where('commercial_payment_id', $lockedPayment->id)->sum('allocated_amount_paise');
            $remainingUnallocated = max(0, $paymentPaise - $refundedPaise - $alreadyAllocated);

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
                if (in_array($adj->adjustment_type, InvoiceAdjustment::ZERO_IMPACT_TYPES, true)) {
                    continue;
                }
                if (in_array($adj->adjustment_type, InvoiceAdjustment::REDUCING_TYPES, true)) {
                    $creditNotesPaise += (int) $adj->amount_paise;
                } else {
                    $debitNotesPaise += (int) $adj->amount_paise;
                }
            }
        }

        $orderInvoiceIds = $invoices->pluck('id')->all();

        foreach ($order->payments()->where('status', CommercialPayment::STATUS_VERIFIED)->get() as $pay) {
            $paise = (int) round((float) $pay->amount * 100);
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
            'contracted_paise' => (int) round((float) $order->total_amount * 100),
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
}

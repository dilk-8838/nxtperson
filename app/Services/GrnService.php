<?php

namespace App\Services;

use App\Models\GoodsReceiptNote;
use App\Models\GrnApproval;
use App\Models\GrnLineItem;
use App\Models\GrnReceiptEvent;
use App\Models\GrnSupersession;
use App\Models\Invoice;
use App\Models\PurchaseOrderReturn;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Models\WarehouseQualityTest;
use App\Models\WarehouseSample;
use App\Models\WarehouseWeightment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class GrnService
{
    /**
     * Create an initial draft GRN for a Shipment (1 shipment -> 1 initial GRN).
     *
     * @param  array<int, array<string, mixed>>  $lineItems
     */
    public function createDraftForShipment(Shipment $shipment, User $actor, array $lineItems, ?string $notes = null): GoodsReceiptNote
    {
        if ($shipment->warehouse_id === null) {
            throw ValidationException::withMessages([
                'warehouse_id' => ['Shipment must be assigned to a destination warehouse before creating a GRN.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($shipment, $actor, $lineItems, $notes): GoodsReceiptNote {
            $existingInitial = GoodsReceiptNote::where('shipment_id', $shipment->id)
                ->where('is_initial', true)
                ->first();

            if ($existingInitial) {
                if ($existingInitial->status === GoodsReceiptNote::STATUS_DRAFT) {
                    return $existingInitial->fresh(['lineItems']);
                }

                throw ValidationException::withMessages([
                    'shipment_id' => ['An initial GRN already exists for this shipment. Use supersession to correct a finalized GRN.'],
                ]);
            }

            $grn = GoodsReceiptNote::create([
                'grn_number' => 'GRN-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'purchase_order_id' => $shipment->purchase_order_id,
                'shipment_id' => $shipment->id,
                'warehouse_id' => $shipment->warehouse_id,
                'is_initial' => true,
                'status' => GoodsReceiptNote::STATUS_DRAFT,
                'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING,
                'created_by' => $actor->id,
                'notes' => $notes,
            ]);

            foreach ($lineItems as $item) {
                $received = (float) $item['received_quantity'];
                $accepted = (float) ($item['accepted_quantity'] ?? 0);
                $rejected = (float) ($item['rejected_quantity'] ?? 0);
                $quarantined = (float) ($item['quarantined_quantity'] ?? 0);

                if (abs($received - ($accepted + $rejected + $quarantined)) > 0.001) {
                    throw ValidationException::withMessages([
                        'line_items' => ['Received quantity must equal Accepted + Rejected + Quarantined quantities.'],
                    ]);
                }

                $grn->lineItems()->create([
                    'shipment_item_id' => $item['shipment_item_id'] ?? null,
                    'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
                    'produce_lot_id' => $item['produce_lot_id'] ?? null,
                    'item_description' => $item['item_description'],
                    'received_quantity' => $received,
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $rejected,
                    'quarantined_quantity' => $quarantined,
                    'unit' => $item['unit'] ?? 'kg',
                    'assigned_grade' => $item['assigned_grade'] ?? null,
                    'deduction_amount_paise' => (int) ($item['deduction_amount_paise'] ?? 0),
                ]);
            }

            return $grn->fresh(['lineItems']);
        });
    }

    /**
     * Record an incremental physical unloading/receipt event against a draft GRN with idempotency protection.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordIncrementalReceipt(
        GoodsReceiptNote $grn,
        User $actor,
        int $shipmentItemId,
        array $data,
        string $idempotencyKey
    ): GrnReceiptEvent {
        if ($grn->status !== GoodsReceiptNote::STATUS_DRAFT || $grn->isFinalized()) {
            throw ValidationException::withMessages([
                'grn' => ['Incremental physical receipts can only be recorded on a draft GRN.'],
            ]);
        }

        $received = (float) ($data['received_quantity'] ?? 0);
        $accepted = (float) ($data['accepted_quantity'] ?? 0);
        $rejected = (float) ($data['rejected_quantity'] ?? 0);
        $quarantined = (float) ($data['quarantined_quantity'] ?? 0);

        if ($received <= 0) {
            throw ValidationException::withMessages([
                'received_quantity' => ['Incremental received quantity must be positive.'],
            ]);
        }

        if (abs($received - ($accepted + $rejected + $quarantined)) > 0.001) {
            throw ValidationException::withMessages([
                'received_quantity' => ['Received quantity must equal Accepted + Rejected + Quarantined quantities.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use (
            $grn,
            $actor,
            $shipmentItemId,
            $data,
            $idempotencyKey,
            $received,
            $accepted,
            $rejected,
            $quarantined
        ): GrnReceiptEvent {
            $lockedGrn = GoodsReceiptNote::findOrFail($grn->id);
            if ($lockedGrn->status !== GoodsReceiptNote::STATUS_DRAFT || $lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'grn' => ['Incremental physical receipts can only be recorded on a draft GRN.'],
                ]);
            }

            $existingEvent = GrnReceiptEvent::where('idempotency_key', $idempotencyKey)->first();
            if ($existingEvent) {
                return $existingEvent;
            }

            $shipmentItem = ShipmentItem::where('id', $shipmentItemId)
                ->where('shipment_id', $grn->shipment_id)
                ->firstOrFail();

            $lineItem = GrnLineItem::where('goods_receipt_note_id', $grn->id)
                ->where('shipment_item_id', $shipmentItem->id)
                ->first();

            $currentReceived = $lineItem ? (float) $lineItem->received_quantity : 0.0;
            $newTotalReceived = round($currentReceived + $received, 2);

            if ($newTotalReceived - (float) $shipmentItem->dispatched_quantity > 0.001) {
                throw ValidationException::withMessages([
                    'received_quantity' => ["Cumulative received quantity ({$newTotalReceived}) exceeds dispatched shipment quantity ({$shipmentItem->dispatched_quantity})."],
                ]);
            }

            if ($lineItem) {
                $lineItem->update([
                    'received_quantity' => $newTotalReceived,
                    'accepted_quantity' => round((float) $lineItem->accepted_quantity + $accepted, 2),
                    'rejected_quantity' => round((float) $lineItem->rejected_quantity + $rejected, 2),
                    'quarantined_quantity' => round((float) $lineItem->quarantined_quantity + $quarantined, 2),
                    'assigned_grade' => $data['assigned_grade'] ?? $lineItem->assigned_grade,
                ]);
            } else {
                $poItem = $shipmentItem->purchaseOrderItem;
                $grn->lineItems()->create([
                    'shipment_item_id' => $shipmentItem->id,
                    'purchase_order_item_id' => $shipmentItem->purchase_order_item_id,
                    'produce_lot_id' => $poItem?->produce_lot_id ?? $grn->purchaseOrder?->produce_lot_id,
                    'item_description' => $shipmentItem->item_description,
                    'received_quantity' => $received,
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $rejected,
                    'quarantined_quantity' => $quarantined,
                    'unit' => $shipmentItem->unit,
                    'assigned_grade' => $data['assigned_grade'] ?? null,
                    'deduction_amount_paise' => (int) ($data['deduction_amount_paise'] ?? 0),
                ]);
            }

            return GrnReceiptEvent::create([
                'idempotency_key' => $idempotencyKey,
                'goods_receipt_note_id' => $grn->id,
                'shipment_item_id' => $shipmentItem->id,
                'received_quantity' => $received,
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $rejected,
                'quarantined_quantity' => $quarantined,
                'recorded_by' => $actor->id,
                'received_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function recordWeightment(GoodsReceiptNote $grn, User $weighbridgeClerk, array $data): WarehouseWeightment
    {
        if ($grn->isFinalized()) {
            throw ValidationException::withMessages([
                'grn' => ['Cannot record weighment on a finalized GRN.'],
            ]);
        }

        $gross = (float) $data['gross_weight_kg'];
        $tare = (float) $data['tare_weight_kg'];
        $net = round($gross - $tare, 4);

        if ($net <= 0) {
            throw ValidationException::withMessages([
                'net_weight_kg' => ['Net weight (Gross - Tare) must be positive.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($grn, $weighbridgeClerk, $data, $gross, $tare, $net): WarehouseWeightment {
            $lockedGrn = GoodsReceiptNote::findOrFail($grn->id);
            if ($lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'grn' => ['Cannot record weighment on a finalized GRN.'],
                ]);
            }

            return WarehouseWeightment::create([
                'goods_receipt_note_id' => $lockedGrn->id,
                'weighbridge_id' => $data['weighbridge_id'],
                'certificate_number' => $data['certificate_number'] ?? null,
                'gross_weight_kg' => $gross,
                'tare_weight_kg' => $tare,
                'net_weight_kg' => $net,
                'recorded_by' => $weighbridgeClerk->id,
                'recorded_at' => now(),
                'evidence_path' => $data['evidence_path'] ?? null,
            ]);
        });
    }

    public function recordSampleAndQualityTest(GoodsReceiptNote $grn, User $qaAnalyst, array $data): WarehouseQualityTest
    {
        if ($grn->isFinalized()) {
            throw ValidationException::withMessages([
                'grn' => ['Cannot record quality tests on a finalized GRN.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($grn, $qaAnalyst, $data): WarehouseQualityTest {
            $lockedGrn = GoodsReceiptNote::findOrFail($grn->id);
            if ($lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'grn' => ['Cannot record quality tests on a finalized GRN.'],
                ]);
            }

            $sample = WarehouseSample::create([
                'goods_receipt_note_id' => $grn->id,
                'sample_code' => $data['sample_code'] ?? ('SMP-'.date('Ymd').'-'.Str::upper(Str::random(5))),
                'seal_number' => $data['seal_number'] ?? null,
                'sampled_by' => $qaAnalyst->id,
                'sampled_at' => now(),
            ]);

            return WarehouseQualityTest::create([
                'goods_receipt_note_id' => $grn->id,
                'warehouse_sample_id' => $sample->id,
                'moisture_percent' => $data['moisture_percent'],
                'foreign_matter_percent' => $data['foreign_matter_percent'] ?? 0,
                'damaged_percent' => $data['damaged_percent'] ?? 0,
                'assigned_grade' => $data['assigned_grade'],
                'outcome' => $data['outcome'],
                'tested_by' => $qaAnalyst->id,
                'tested_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Atomically finalize physical GRN with cryptographic SHA-256 hash.
     */
    public function finalizePhysicalGrn(GoodsReceiptNote $grn, User $warehouseManager, ?string $remarks = null): GoodsReceiptNote
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($grn, $warehouseManager, $remarks): GoodsReceiptNote {
            $lockedGrn = GoodsReceiptNote::with(['lineItems', 'weightments', 'qualityTests', 'samples'])
                ->findOrFail($grn->id);

            if ($lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'grn' => ['GRN is already finalized.'],
                ]);
            }

            if ($lockedGrn->lineItems->isEmpty() || $lockedGrn->weightments->isEmpty() || $lockedGrn->qualityTests->isEmpty()) {
                throw ValidationException::withMessages([
                    'grn' => ['GRN finalization requires at least one line item, one weighment, and one quality test.'],
                ]);
            }

            foreach ($lockedGrn->lineItems as $item) {
                $sum = round((float) $item->accepted_quantity + (float) $item->rejected_quantity + (float) $item->quarantined_quantity, 4);
                if (abs((float) $item->received_quantity - $sum) > 0.001) {
                    throw ValidationException::withMessages([
                        'line_items' => ["Line item '{$item->item_description}' quantities do not balance."],
                    ]);
                }
            }

            $payload = [
                'v' => 1,
                'grn_id' => $lockedGrn->id,
                'po_id' => $lockedGrn->purchase_order_id,
                'shipment_id' => $lockedGrn->shipment_id,
                'warehouse_id' => $lockedGrn->warehouse_id,
                'items' => $lockedGrn->lineItems->map(fn (GrnLineItem $i): array => [
                    'id' => $i->id,
                    'rec' => (string) $i->received_quantity,
                    'acc' => (string) $i->accepted_quantity,
                    'rej' => (string) $i->rejected_quantity,
                    'qua' => (string) $i->quarantined_quantity,
                ])->values()->all(),
                'weights' => $lockedGrn->weightments->map(fn (WarehouseWeightment $w): array => [
                    'gross' => (string) $w->gross_weight_kg,
                    'tare' => (string) $w->tare_weight_kg,
                    'net' => (string) $w->net_weight_kg,
                ])->values()->all(),
                'quality' => $lockedGrn->qualityTests->map(fn (WarehouseQualityTest $t): array => [
                    'grade' => $t->assigned_grade,
                    'moisture' => (string) $t->moisture_percent,
                    'outcome' => $t->outcome,
                ])->values()->all(),
            ];

            $hash = 'v1:sha256:'.hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

            GrnApproval::create([
                'goods_receipt_note_id' => $lockedGrn->id,
                'approval_type' => GrnApproval::TYPE_PHYSICAL_FINALIZATION,
                'approved_by' => $warehouseManager->id,
                'role_at_approval' => 'warehouse_manager',
                'remarks' => $remarks,
                'approved_at' => now(),
            ]);

            $updated = GoodsReceiptNote::where('id', $lockedGrn->id)
                ->where('status', GoodsReceiptNote::STATUS_DRAFT)
                ->update([
                    'status' => GoodsReceiptNote::STATUS_FINALIZED,
                    'grn_hash' => $hash,
                    'finalized_at' => now(),
                    'finalized_by' => $warehouseManager->id,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'grn' => ['GRN could not be finalized because it is no longer in draft state.'],
                ]);
            }

            return $lockedGrn->fresh(['lineItems', 'approvals']);
        });
    }

    /**
     * Buyer procurement representative accepts or disputes the commercial result of a finalized GRN.
     */
    public function recordCommercialDecision(GoodsReceiptNote $grn, User $buyerOfficer, string $decision, ?string $reason = null): GoodsReceiptNote
    {
        if (! $grn->isFinalized()) {
            throw ValidationException::withMessages([
                'grn' => ['Physical GRN must be finalized before commercial acceptance or dispute.'],
            ]);
        }

        if ($grn->commercial_status !== GoodsReceiptNote::COMMERCIAL_PENDING) {
            throw ValidationException::withMessages([
                'grn' => ['Commercial decision has already been recorded for this GRN.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($grn, $buyerOfficer, $decision, $reason): GoodsReceiptNote {
            $lockedGrn = GoodsReceiptNote::findOrFail($grn->id);

            if (! $lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'grn' => ['Physical GRN must be finalized before commercial acceptance or dispute.'],
                ]);
            }

            if ($lockedGrn->commercial_status !== GoodsReceiptNote::COMMERCIAL_PENDING) {
                throw ValidationException::withMessages([
                    'grn' => ['Commercial decision has already been recorded for this GRN.'],
                ]);
            }

            $status = $decision === 'accept'
                ? GoodsReceiptNote::COMMERCIAL_ACCEPTED
                : GoodsReceiptNote::COMMERCIAL_DISPUTED;

            $updated = GoodsReceiptNote::where('id', $lockedGrn->id)
                ->where('status', GoodsReceiptNote::STATUS_FINALIZED)
                ->where('commercial_status', GoodsReceiptNote::COMMERCIAL_PENDING)
                ->update([
                    'commercial_status' => $status,
                    'commercial_accepted_at' => $decision === 'accept' ? now() : null,
                    'commercial_accepted_by' => $decision === 'accept' ? $buyerOfficer->id : null,
                    'commercial_dispute_reason' => $decision === 'dispute' ? $reason : null,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'grn' => ['Commercial decision has already been recorded for this GRN.'],
                ]);
            }

            GrnApproval::create([
                'goods_receipt_note_id' => $lockedGrn->id,
                'approval_type' => GrnApproval::TYPE_COMMERCIAL_ACCEPTANCE,
                'approved_by' => $buyerOfficer->id,
                'role_at_approval' => 'procurement_officer',
                'remarks' => $reason ?: "Commercial decision: {$status}",
                'approved_at' => now(),
            ]);

            return $lockedGrn->fresh();
        });
    }

    /**
     * Step 1: Create a pending GRN supersession request (no state/inventory change until approved).
     */
    public function requestSupersession(
        GoodsReceiptNote $original,
        GoodsReceiptNote $replacement,
        User $requester,
        string $reason
    ): \App\Models\GrnSupersessionRequest {
        if ($requester->isSuspended()) {
            throw ValidationException::withMessages([
                'supersession' => ['Suspended users cannot request GRN supersession.'],
            ]);
        }
        if ((int) $original->id === (int) $replacement->id) {
            throw ValidationException::withMessages([
                'replacement_grn_id' => ['A GRN cannot supersede itself.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($original, $replacement, $requester, $reason): \App\Models\GrnSupersessionRequest {
            $lockedOriginal = GoodsReceiptNote::where('id', $original->id)->lockForUpdate()->firstOrFail();
            $lockedReplacement = GoodsReceiptNote::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOriginal->isFinalized()) {
                throw ValidationException::withMessages([
                    'original_grn_id' => ['Only an active finalized GRN can be superseded.'],
                ]);
            }
            if (! $lockedReplacement->isFinalized()) {
                throw ValidationException::withMessages([
                    'replacement_grn_id' => ['Replacement GRN must be finalized before requesting supersession.'],
                ]);
            }
            if ((int) $lockedOriginal->purchase_order_id !== (int) $lockedReplacement->purchase_order_id
                || (int) $lockedOriginal->warehouse_id !== (int) $lockedReplacement->warehouse_id) {
                throw ValidationException::withMessages([
                    'replacement_grn_id' => ['Replacement GRN must belong to the same Purchase Order and warehouse as the original GRN.'],
                ]);
            }
            if (\App\Models\GrnSupersessionRequest::where('original_grn_id', $lockedOriginal->id)
                ->where('status', \App\Models\GrnSupersessionRequest::STATUS_PENDING)
                ->exists()) {
                throw ValidationException::withMessages([
                    'supersession' => ['A pending supersession request already exists for this GRN.'],
                ]);
            }
            if (\App\Models\GrnSupersessionRequest::where('replacement_grn_id', $lockedReplacement->id)
                ->where('status', \App\Models\GrnSupersessionRequest::STATUS_PENDING)
                ->exists()) {
                throw ValidationException::withMessages([
                    'replacement_grn_id' => ['This replacement GRN is already referenced by another pending supersession request.'],
                ]);
            }
            if (Invoice::where('goods_receipt_note_id', $lockedOriginal->id)
                ->where('status', '!=', Invoice::STATUS_CANCELLED)
                ->exists()) {
                throw ValidationException::withMessages([
                    'supersession' => ['Cannot supersede a GRN that has active non-cancelled invoices.'],
                ]);
            }
            if (PurchaseOrderReturn::where('goods_receipt_note_id', $lockedOriginal->id)
                ->where('status', '!=', 'cancelled')
                ->exists()) {
                throw ValidationException::withMessages([
                    'supersession' => ['Cannot supersede a GRN that has active return records.'],
                ]);
            }

            return \App\Models\GrnSupersessionRequest::create([
                'request_number' => 'SUPR-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'original_grn_id' => $lockedOriginal->id,
                'replacement_grn_id' => $lockedReplacement->id,
                'status' => \App\Models\GrnSupersessionRequest::STATUS_PENDING,
                'reason' => trim($reason),
                'requested_by' => $requester->id,
                'requested_at' => now(),
            ]);
        });
    }

    /**
     * Steps 2 & 3: Independently approve and atomically execute a pending GRN supersession request.
     */
    public function approveSupersessionRequest(
        \App\Models\GrnSupersessionRequest $request,
        User $approver,
        ?string $decisionNotes = null
    ): GrnSupersession {
        if ((int) $approver->id === (int) $request->requested_by) {
            throw ValidationException::withMessages([
                'supersession' => ['Separation of duties violation: requester cannot approve their own supersession request.'],
            ]);
        }
        if ($approver->isSuspended()) {
            throw ValidationException::withMessages([
                'supersession' => ['Suspended users cannot approve GRN supersession requests.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($request, $approver, $decisionNotes): GrnSupersession {
            $lockedReq = \App\Models\GrnSupersessionRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            if (! $lockedReq->isPending()) {
                throw ValidationException::withMessages([
                    'supersession' => ["Supersession request #{$lockedReq->request_number} has already been processed ({$lockedReq->status})."],
                ]);
            }

            $requester = User::findOrFail($lockedReq->requested_by);
            if ($requester->isSuspended()) {
                throw ValidationException::withMessages([
                    'supersession' => ['The requesting user account is suspended; this request cannot be executed.'],
                ]);
            }

            $original = GoodsReceiptNote::with(['warehouse', 'purchaseOrder'])->findOrFail($lockedReq->original_grn_id);
            $replacement = GoodsReceiptNote::findOrFail($lockedReq->replacement_grn_id);

            if (! $requester->isAdmin() && ! $requester->can('supersede', $original)) {
                throw ValidationException::withMessages([
                    'supersession' => ['The requesting user no longer holds active warehouse governance authority for this GRN.'],
                ]);
            }

            if (! $approver->isAdmin()
                && ! $approver->can('commercialDecide', $original)
                && ! $approver->can('supersede', $original)) {
                throw ValidationException::withMessages([
                    'supersession' => ['Approver no longer holds active procurement or warehouse governance authority for this GRN.'],
                ]);
            }

            $supersession = $this->supersedeGrn($original, $replacement, $requester, $approver, $lockedReq->reason);

            $updated = \App\Models\GrnSupersessionRequest::where('id', $lockedReq->id)
                ->where('status', \App\Models\GrnSupersessionRequest::STATUS_PENDING)
                ->update([
                    'status' => \App\Models\GrnSupersessionRequest::STATUS_EXECUTED,
                    'reviewed_by' => $approver->id,
                    'reviewed_at' => now(),
                    'decision_notes' => $decisionNotes,
                    'grn_supersession_id' => $supersession->id,
                    'executed_at' => now(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'supersession' => ['Supersession request was already processed concurrently.'],
                ]);
            }

            return $supersession;
        });
    }

    /**
     * Step 2 (Reject): Reject a pending GRN supersession request with mandatory reason.
     */
    public function rejectSupersessionRequest(
        \App\Models\GrnSupersessionRequest $request,
        User $reviewer,
        string $decisionNotes
    ): \App\Models\GrnSupersessionRequest {
        if ($reviewer->isSuspended()) {
            throw ValidationException::withMessages([
                'supersession' => ['Suspended users cannot reject GRN supersession requests.'],
            ]);
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($request, $reviewer, $decisionNotes): \App\Models\GrnSupersessionRequest {
            $lockedReq = \App\Models\GrnSupersessionRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ((int) $reviewer->id === (int) $lockedReq->requested_by) {
                throw ValidationException::withMessages([
                    'supersession' => ['Separation of duties violation: requester cannot reject their own supersession request.'],
                ]);
            }

            $updated = \App\Models\GrnSupersessionRequest::where('id', $lockedReq->id)
                ->where('status', \App\Models\GrnSupersessionRequest::STATUS_PENDING)
                ->update([
                    'status' => \App\Models\GrnSupersessionRequest::STATUS_REJECTED,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'decision_notes' => trim($decisionNotes),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'supersession' => ['Supersession request is no longer pending.'],
                ]);
            }

            return $lockedReq->fresh();
        });
    }

    /**
     * Supersede a finalized GRN with a finalized replacement GRN using dual authorization and serialized cycle check.
     */
    public function supersedeGrn(
        GoodsReceiptNote $original,
        GoodsReceiptNote $replacement,
        User $primaryAuthorizer,
        User $secondaryAuthorizer,
        string $reason
    ): GrnSupersession {
        if ($primaryAuthorizer->id === $secondaryAuthorizer->id) {
            throw ValidationException::withMessages([
                'secondary_authorized_by' => ['Quantity-changing GRN supersessions require two distinct authorizers.'],
            ]);
        }

        if ((int) $original->id === (int) $replacement->id) {
            throw ValidationException::withMessages([
                'replacement_grn_id' => ['A GRN cannot supersede itself.'],
            ]);
        }

        $createSupersession = function () use ($original, $replacement, $primaryAuthorizer, $secondaryAuthorizer, $reason): GrnSupersession {
            $lockedOriginal = GoodsReceiptNote::where('id', $original->id)->lockForUpdate()->firstOrFail();
            $lockedReplacement = GoodsReceiptNote::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOriginal->isFinalized()) {
                throw ValidationException::withMessages([
                    'original_grn_id' => ['Only an active finalized GRN can be superseded.'],
                ]);
            }

            // Acyclic ancestry traversal: walk backward from original_grn_id; if replacement_grn_id is an ancestor, a cycle would form.
            $visited = [(int) $lockedReplacement->id];
            $currentId = (int) $lockedOriginal->id;
            while (true) {
                if (in_array($currentId, $visited, true)) {
                    throw ValidationException::withMessages([
                        'supersession' => ['Circular GRN supersession chain detected and rejected.'],
                    ]);
                }
                $visited[] = $currentId;
                $parentLink = GrnSupersession::where('replacement_grn_id', $currentId)->first();
                if (! $parentLink) {
                    break;
                }
                $currentId = (int) $parentLink->original_grn_id;
            }

            if (! $lockedReplacement->isFinalized()) {
                throw ValidationException::withMessages([
                    'replacement_grn_id' => ['Replacement GRN must be finalized before superseding the original GRN.'],
                ]);
            }

            if ((int) $lockedOriginal->purchase_order_id !== (int) $lockedReplacement->purchase_order_id
                || (int) $lockedOriginal->warehouse_id !== (int) $lockedReplacement->warehouse_id) {
                throw ValidationException::withMessages([
                    'replacement_grn_id' => ['Replacement GRN must belong to the same Purchase Order and warehouse as the original GRN.'],
                ]);
            }

            if (Invoice::where('goods_receipt_note_id', $lockedOriginal->id)
                ->where('status', '!=', Invoice::STATUS_CANCELLED)
                ->exists()) {
                throw ValidationException::withMessages([
                    'supersession' => ['Cannot supersede a GRN that has active non-cancelled invoices.'],
                ]);
            }

            if (PurchaseOrderReturn::where('goods_receipt_note_id', $lockedOriginal->id)
                ->where('status', '!=', 'cancelled')
                ->exists()) {
                throw ValidationException::withMessages([
                    'supersession' => ['Cannot supersede a GRN that has active return records.'],
                ]);
            }

            $supersession = GrnSupersession::create([
                'supersession_number' => 'SUP-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'original_grn_id' => $lockedOriginal->id,
                'replacement_grn_id' => $lockedReplacement->id,
                'reason' => $reason,
                'authorized_by' => $primaryAuthorizer->id,
                'secondary_authorized_by' => $secondaryAuthorizer->id,
                'effective_at' => now(),
            ]);

            GoodsReceiptNote::where('id', $lockedOriginal->id)->update([
                'status' => GoodsReceiptNote::STATUS_SUPERSEDED,
            ]);

            app(InventoryLedgerService::class)->reverseGrnStock($lockedOriginal, $primaryAuthorizer);

            return $supersession;
        };

        return \App\Support\SqliteSerializedWrite::run($createSupersession);
    }

    /**
     * Resolve the single active finalized GRN for a shipment receipt context.
     */
    public function resolveActiveGrnForShipment(Shipment $shipment): ?GoodsReceiptNote
    {
        return GoodsReceiptNote::where('shipment_id', $shipment->id)
            ->where('status', GoodsReceiptNote::STATUS_FINALIZED)
            ->whereNotIn('id', GrnSupersession::select('original_grn_id'))
            ->first();
    }
}

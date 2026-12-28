<?php

namespace App\Services;

use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\User;
use App\Models\WarehouseCompartment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReturnLifecycleService
{
    public function __construct(
        protected InventoryLedgerService $ledgerService,
        protected ProduceInventoryService $inventoryService
    ) {}

    /**
     * Step 1: Authorize a physical return linked to a specific GRN line item, Purchase Order, and Shipment.
     * Enforces per-line return limits atomically under row locking.
     *
     * @param  array<string, mixed>  $data
     */
    public function authorizeReturn(
        PurchaseOrder $order,
        GoodsReceiptNote $grn,
        User $actor,
        array $data,
        string $idempotencyKey
    ): PurchaseOrderReturn {
        return \App\Support\SqliteSerializedWrite::run(function () use ($order, $grn, $actor, $data, $idempotencyKey): PurchaseOrderReturn {
            $existing = PurchaseOrderReturn::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                $sameGrn = (int) $existing->goods_receipt_note_id === (int) $grn->id;
                $sameQty = abs((float) $existing->returned_quantity - (float) ($data['returned_quantity'] ?? 0)) < 0.0001;
                $sameLine = ! isset($data['grn_line_item_id']) || (int) $existing->grn_line_item_id === (int) $data['grn_line_item_id'];

                if (! $sameGrn || ! $sameQty || ! $sameLine) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => ['Idempotency key has already been used for a different return authorization.'],
                    ]);
                }

                return $existing;
            }

            $lockedGrn = GoodsReceiptNote::where('id', $grn->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedGrn->purchase_order_id !== (int) $order->id) {
                throw ValidationException::withMessages([
                    'goods_receipt_note_id' => ['GRN must belong to the specified Purchase Order.'],
                ]);
            }

            if (! $lockedGrn->isFinalized()) {
                throw ValidationException::withMessages([
                    'goods_receipt_note_id' => ['Returns can only be authorized against a finalized GRN.'],
                ]);
            }

            $grnLineId = $data['grn_line_item_id'] ?? null;
            if ($grnLineId !== null) {
                $lineItem = GrnLineItem::where('id', $grnLineId)
                    ->where('goods_receipt_note_id', $lockedGrn->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lineItem) {
                    throw ValidationException::withMessages([
                        'grn_line_item_id' => ['Selected GRN line item does not belong to the specified GRN.'],
                    ]);
                }
            } else {
                $lines = GrnLineItem::where('goods_receipt_note_id', $lockedGrn->id)->lockForUpdate()->get();
                if ($lines->isEmpty()) {
                    throw ValidationException::withMessages([
                        'goods_receipt_note_id' => ['Finalized GRN has no line items eligible for return.'],
                    ]);
                }

                if ($lines->count() > 1) {
                    throw ValidationException::withMessages([
                        'grn_line_item_id' => ['Multi-line GRNs require specifying the exact GRN line item being returned.'],
                    ]);
                }

                $lineItem = $lines->first();
            }

            $grnLineCount = GrnLineItem::where('goods_receipt_note_id', $lockedGrn->id)->count();
            $eligibleQty = round((float) $lineItem->accepted_quantity + (float) $lineItem->quarantined_quantity, 4);
            $lineReturned = (float) PurchaseOrderReturn::where('goods_receipt_note_id', $lockedGrn->id)
                ->where('grn_line_item_id', $lineItem->id)
                ->lockForUpdate()
                ->sum('returned_quantity');

            $qty = (float) ($data['returned_quantity'] ?? 0);

            if ($grnLineCount <= 1) {
                $legacyNullReturned = (float) PurchaseOrderReturn::where('goods_receipt_note_id', $lockedGrn->id)
                    ->whereNull('grn_line_item_id')
                    ->lockForUpdate()
                    ->sum('returned_quantity');

                if ($qty <= 0 || ($lineReturned + $legacyNullReturned + $qty) > $eligibleQty + 0.001) {
                    throw ValidationException::withMessages([
                        'returned_quantity' => ['Returned quantity exceeds the remaining returnable quantity on the selected GRN line.'],
                    ]);
                }
            } else {
                if ($qty <= 0 || ($lineReturned + $qty) > $eligibleQty + 0.001) {
                    throw ValidationException::withMessages([
                        'returned_quantity' => ['Returned quantity exceeds the remaining returnable quantity on the selected GRN line.'],
                    ]);
                }

                $totalGrnEligibleKg = (float) GrnLineItem::where('goods_receipt_note_id', $lockedGrn->id)
                    ->lockForUpdate()
                    ->get()
                    ->sum(fn (GrnLineItem $item): float => $this->inventoryService->toCanonicalKg(
                        (float) $item->accepted_quantity + (float) $item->quarantined_quantity,
                        (string) ($item->unit ?? $order->unit ?? 'kg')
                    ));
                $totalGrnReturnedKg = (float) PurchaseOrderReturn::where('goods_receipt_note_id', $lockedGrn->id)
                    ->lockForUpdate()
                    ->get()
                    ->sum(fn (PurchaseOrderReturn $ret): float => $this->inventoryService->toCanonicalKg(
                        (float) $ret->returned_quantity,
                        (string) ($ret->unit ?? $order->unit ?? 'kg')
                    ));
                $qtyKg = $this->inventoryService->toCanonicalKg($qty, (string) ($lineItem->unit ?? $order->unit ?? 'kg'));

                if (($totalGrnReturnedKg + $qtyKg) > $totalGrnEligibleKg + 0.01) {
                    throw ValidationException::withMessages([
                        'returned_quantity' => ['Returned quantity exceeds the remaining total returnable quantity across this GRN.'],
                    ]);
                }
            }

            $ownerType = $order->buyer_organization_id ? 'buyer_org' : 'user';
            $ownerId = $order->buyer_organization_id ?? $order->buyer_id;

            return PurchaseOrderReturn::create([
                'return_number' => 'RET-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'idempotency_key' => $idempotencyKey,
                'purchase_order_id' => $order->id,
                'shipment_id' => $lockedGrn->shipment_id,
                'goods_receipt_note_id' => $lockedGrn->id,
                'grn_line_item_id' => $lineItem->id,
                'produce_lot_id' => $lineItem->produce_lot_id ?? $order->produce_lot_id,
                'warehouse_id' => $lockedGrn->warehouse_id,
                'item_description' => $lineItem->item_description,
                'assigned_grade' => $lineItem->assigned_grade,
                'unit' => $lineItem->unit,
                'custody_owner_type' => $ownerType,
                'custody_owner_id' => $ownerId,
                'returned_quantity' => $qty,
                'status' => PurchaseOrderReturn::STATUS_AUTHORIZED,
                'return_reason' => $data['return_reason'],
                'requested_by' => $actor->id,
                'authorized_by' => $actor->id,
                'authorized_at' => now(),
            ]);
        });
    }

    /**
     * Step 2: Receive returned goods physically into a Warehouse Quarantine Zone compartment.
     */
    public function recordPhysicalReceipt(
        PurchaseOrderReturn $return,
        WarehouseCompartment $quarantineCompartment,
        User $actor,
        string $idempotencyKey,
        ?string $notes = null
    ): PurchaseOrderReturn {
        return \App\Support\SqliteSerializedWrite::run(function () use ($return, $quarantineCompartment, $actor, $idempotencyKey, $notes): PurchaseOrderReturn {
            $lockedReturn = PurchaseOrderReturn::where('id', $return->id)->lockForUpdate()->firstOrFail();

            if ($lockedReturn->receipt_idempotency_key === $idempotencyKey) {
                if ((int) $lockedReturn->quarantine_compartment_id !== (int) $quarantineCompartment->id) {
                    throw ValidationException::withMessages([
                        'quarantine_compartment_id' => ['Idempotent receipt retry must match the original quarantine compartment.'],
                    ]);
                }

                return $lockedReturn;
            }

            if ($lockedReturn->status !== PurchaseOrderReturn::STATUS_AUTHORIZED) {
                throw ValidationException::withMessages([
                    'return' => ['Physical return receipt can only be recorded on an authorized return.'],
                ]);
            }

            if ((int) $quarantineCompartment->warehouse_id !== (int) $lockedReturn->warehouse_id) {
                throw ValidationException::withMessages([
                    'quarantine_compartment_id' => ['Quarantine compartment must belong to the return warehouse.'],
                ]);
            }

            $this->ledgerService->recordReturnIntake(
                quarantineCompartment: $quarantineCompartment,
                produceLotId: $lockedReturn->produce_lot_id,
                commodityName: $lockedReturn->item_description,
                assignedGrade: $lockedReturn->assigned_grade,
                unit: $lockedReturn->unit,
                ownerType: $lockedReturn->custody_owner_type,
                ownerId: $lockedReturn->custody_owner_id,
                quantity: (float) $lockedReturn->returned_quantity,
                actor: $actor,
                returnId: $lockedReturn->id,
                idempotencyKey: "ret_rcpt:{$lockedReturn->id}:{$idempotencyKey}",
                notes: $notes
            );

            $lockedReturn->update([
                'quarantine_compartment_id' => $quarantineCompartment->id,
                'receipt_idempotency_key' => $idempotencyKey,
                'status' => PurchaseOrderReturn::STATUS_PHYSICALLY_RECEIVED,
                'received_by' => $actor->id,
                'received_at' => now(),
            ]);

            return $lockedReturn->fresh();
        });
    }

    /**
     * Step 3: QA inspection of physically quarantined returned goods (splits into accepted vs rejected quantities).
     *
     * @param  array<string, mixed>  $data
     */
    public function inspectReturn(PurchaseOrderReturn $return, User $qaAnalyst, array $data): PurchaseOrderReturn
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($return, $qaAnalyst, $data): PurchaseOrderReturn {
            $lockedReturn = PurchaseOrderReturn::where('id', $return->id)->lockForUpdate()->firstOrFail();

            if ($lockedReturn->status !== PurchaseOrderReturn::STATUS_PHYSICALLY_RECEIVED) {
                throw ValidationException::withMessages([
                    'return' => ['Return must be physically received into quarantine before inspection.'],
                ]);
            }

            $accepted = (float) ($data['accepted_quantity'] ?? 0);
            $rejected = (float) ($data['rejected_quantity'] ?? 0);

            if ($accepted < 0 || $rejected < 0 || abs(($accepted + $rejected) - (float) $lockedReturn->returned_quantity) > 0.001) {
                throw ValidationException::withMessages([
                    'accepted_quantity' => ['Accepted + Rejected quantities must equal returned quantity.'],
                ]);
            }

            $lockedReturn->update([
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $rejected,
                'inspection_notes' => $data['inspection_notes'] ?? null,
                'status' => $accepted > 0 ? PurchaseOrderReturn::STATUS_INSPECTED : PurchaseOrderReturn::STATUS_REJECTED,
                'inspected_by' => $qaAnalyst->id,
                'inspected_at' => now(),
            ]);

            return $lockedReturn->fresh();
        });
    }

    /**
     * Step 4: Post physical & commercial ledger movements ONLY after authorized QA inspection and manager release.
     */
    public function releaseToStorageOrReject(
        PurchaseOrderReturn $return,
        ?WarehouseCompartment $storageCompartment,
        ?WarehouseCompartment $rejectedCompartment,
        User $manager,
        string $idempotencyKey
    ): PurchaseOrderReturn {
        return \App\Support\SqliteSerializedWrite::run(function () use (
            $return,
            $storageCompartment,
            $rejectedCompartment,
            $manager,
            $idempotencyKey
        ): PurchaseOrderReturn {
            $lockedReturn = PurchaseOrderReturn::where('id', $return->id)->lockForUpdate()->firstOrFail();

            if ($lockedReturn->release_idempotency_key === $idempotencyKey) {
                if (
                    $storageCompartment !== null
                    && $lockedReturn->storage_compartment_id !== null
                    && (int) $lockedReturn->storage_compartment_id !== (int) $storageCompartment->id
                ) {
                    throw ValidationException::withMessages([
                        'storage_compartment_id' => ['Idempotent release retry must match the original storage compartment.'],
                    ]);
                }

                return $lockedReturn;
            }

            if ($lockedReturn->posted_to_ledger) {
                throw ValidationException::withMessages([
                    'idempotency_key' => ['This return has already been posted to the inventory ledger with a different idempotency key.'],
                ]);
            }

            if (! in_array($lockedReturn->status, [PurchaseOrderReturn::STATUS_INSPECTED, PurchaseOrderReturn::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'return' => ['Return must complete QA inspection before release or final rejection posting.'],
                ]);
            }

            if ($lockedReturn->inspected_by !== null && (int) $lockedReturn->inspected_by === (int) $manager->id) {
                throw ValidationException::withMessages([
                    'manager' => ['Return release or rejected-stock disposition must be approved by an independent manager different from the inspecting QA analyst.'],
                ]);
            }

            $quarantineComp = WarehouseCompartment::findOrFail($lockedReturn->quarantine_compartment_id);
            $acceptedQty = (float) $lockedReturn->accepted_quantity;
            $rejectedQty = (float) $lockedReturn->rejected_quantity;

            if ($acceptedQty > 0 && ($storageCompartment === null || $storageCompartment->is_quarantine_zone)) {
                throw ValidationException::withMessages([
                    'storage_compartment_id' => ['Accepted returned stock must be released into an active non-quarantine storage compartment.'],
                ]);
            }

            if ($acceptedQty > 0 && $storageCompartment !== null) {
                $this->ledgerService->releaseFromQuarantine(
                    quarantineCompartment: $quarantineComp,
                    storageCompartment: $storageCompartment,
                    produceLotId: $lockedReturn->produce_lot_id,
                    commodityName: $lockedReturn->item_description,
                    assignedGrade: $lockedReturn->assigned_grade,
                    unit: $lockedReturn->unit,
                    ownerType: $lockedReturn->custody_owner_type,
                    ownerId: $lockedReturn->custody_owner_id,
                    quantity: $acceptedQty,
                    actor: $manager,
                    idempotencyKey: $idempotencyKey.':acc',
                    notes: "Return release to storage (#{$lockedReturn->return_number})"
                );

                if ($lockedReturn->produce_lot_id !== null) {
                    $netPerUnit = $lockedReturn->grnLineItem?->purchaseOrderItem?->declared_net_weight_per_unit_kg;
                    $acceptedKg = $this->inventoryService->toCanonicalKg(
                        $acceptedQty,
                        $lockedReturn->unit,
                        $netPerUnit !== null ? (float) $netPerUnit : null
                    );
                    $this->inventoryService->releaseReturnedStockToCommercial($lockedReturn->produce_lot_id, $acceptedKg);
                }
            }

            if ($rejectedQty > 0) {
                $this->ledgerService->postReturnRejection(
                    quarantineCompartment: $quarantineComp,
                    rejectedCompartment: $rejectedCompartment,
                    produceLotId: $lockedReturn->produce_lot_id,
                    commodityName: $lockedReturn->item_description,
                    assignedGrade: $lockedReturn->assigned_grade,
                    unit: $lockedReturn->unit,
                    ownerType: $lockedReturn->custody_owner_type,
                    ownerId: $lockedReturn->custody_owner_id,
                    quantity: $rejectedQty,
                    actor: $manager,
                    returnId: $lockedReturn->id,
                    idempotencyKey: $idempotencyKey.':rej',
                    notes: "Rejected return disposal (#{$lockedReturn->return_number})"
                );
            }

            $lockedReturn->update([
                'storage_compartment_id' => $storageCompartment?->id,
                'release_idempotency_key' => $idempotencyKey,
                'posted_to_ledger' => true,
                'status' => $acceptedQty > 0
                    ? PurchaseOrderReturn::STATUS_RELEASED_TO_STORAGE
                    : PurchaseOrderReturn::STATUS_REJECTED,
                'released_by' => $manager->id,
                'released_at' => now(),
            ]);

            return $lockedReturn->fresh();
        });
    }
}

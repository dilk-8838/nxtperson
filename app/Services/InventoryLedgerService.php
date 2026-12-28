<?php

namespace App\Services;

use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\UnitConversionTransaction;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InventoryLedgerService
{
    /**
     * Post accepted and quarantined quantities from a finalized GRN into physical compartments.
     * Prevents duplicate posting via both idempotency_key and GrnLineItem::posted_to_ledger.
     */
    public function postGrnStock(
        GoodsReceiptNote $grn,
        WarehouseCompartment $storageCompartment,
        ?WarehouseCompartment $quarantineCompartment,
        User $actor,
        string $idempotencyKey
    ): void {
        if (! $grn->isFinalized()) {
            throw ValidationException::withMessages([
                'grn' => ['Only finalized GRNs can be posted to the physical inventory ledger.'],
            ]);
        }

        if ((int) $storageCompartment->warehouse_id !== (int) $grn->warehouse_id) {
            throw ValidationException::withMessages([
                'storage_compartment_id' => ['Storage compartment must belong to the GRN warehouse.'],
            ]);
        }

        if ($storageCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'storage_compartment_id' => ['Accepted stock cannot be posted directly into a quarantine compartment.'],
            ]);
        }

        if ($storageCompartment->status !== WarehouseCompartment::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'storage_compartment_id' => ['Storage compartment must be active.'],
            ]);
        }

        if ($quarantineCompartment && (int) $quarantineCompartment->warehouse_id !== (int) $grn->warehouse_id) {
            throw ValidationException::withMessages([
                'quarantine_compartment_id' => ['Quarantine compartment must belong to the GRN warehouse.'],
            ]);
        }

        if ($quarantineCompartment && $quarantineCompartment->status !== WarehouseCompartment::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'quarantine_compartment_id' => ['Quarantine compartment must be active.'],
            ]);
        }

        $this->runSerializedWrite(function () use ($grn, $storageCompartment, $quarantineCompartment, $actor, $idempotencyKey): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $po = $grn->purchaseOrder;
            $ownerType = $po->buyer_organization_id ? 'buyer_org' : 'user';
            $ownerId = $po->buyer_organization_id ?? $po->buyer_id;

            $items = $grn->lineItems()->where('posted_to_ledger', false)->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'grn' => ['All line items on this GRN have already been posted to the ledger.'],
                ]);
            }

            foreach ($items as $index => $item) {
                $acceptedMicro = InventoryLedgerEntry::toMicroUnits((float) $item->accepted_quantity);
                $quarantinedMicro = InventoryLedgerEntry::toMicroUnits((float) $item->quarantined_quantity);

                if ($acceptedMicro > 0) {
                    $this->assertCompartmentCompatible(
                        $storageCompartment,
                        (string) $item->item_description,
                        $item->assigned_grade,
                        $ownerType,
                        $ownerId ? (int) $ownerId : null,
                        'storage_compartment_id'
                    );

                    $this->postDoubleEntry(
                        txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                        idempotencyPrefix: "{$idempotencyKey}:line{$index}:acc",
                        creditAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_TRANSIT_INBOUND,
                        debitAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE,
                        warehouseId: $grn->warehouse_id,
                        sourceCompartment: null,
                        destCompartment: $storageCompartment,
                        produceLotId: $item->produce_lot_id,
                        commodityName: $item->item_description,
                        assignedGrade: $item->assigned_grade,
                        unit: $item->unit,
                        ownerType: $ownerType,
                        ownerId: $ownerId,
                        microUnits: $acceptedMicro,
                        refType: 'grn',
                        refId: $grn->id,
                        actor: $actor,
                        notes: "Accepted intake from GRN #{$grn->grn_number}"
                    );
                }

                if ($quarantinedMicro > 0) {
                    if (! $quarantineCompartment || ! $quarantineCompartment->is_quarantine_zone) {
                        throw ValidationException::withMessages([
                            'quarantine_compartment_id' => ['Quarantined quantities require a designated quarantine zone compartment.'],
                        ]);
                    }

                    if ((int) $quarantineCompartment->warehouse_id !== (int) $grn->warehouse_id) {
                        throw ValidationException::withMessages([
                            'quarantine_compartment_id' => ['Quarantine compartment must belong to the GRN warehouse.'],
                        ]);
                    }

                    $this->assertCompartmentCompatible(
                        $quarantineCompartment,
                        (string) $item->item_description,
                        $item->assigned_grade,
                        $ownerType,
                        $ownerId ? (int) $ownerId : null,
                        'quarantine_compartment_id'
                    );

                    $this->postDoubleEntry(
                        txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                        idempotencyPrefix: "{$idempotencyKey}:line{$index}:qua",
                        creditAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_TRANSIT_INBOUND,
                        debitAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE,
                        warehouseId: $grn->warehouse_id,
                        sourceCompartment: null,
                        destCompartment: $quarantineCompartment,
                        produceLotId: $item->produce_lot_id,
                        commodityName: $item->item_description,
                        assignedGrade: $item->assigned_grade,
                        unit: $item->unit,
                        ownerType: $ownerType,
                        ownerId: $ownerId,
                        microUnits: $quarantinedMicro,
                        refType: 'grn',
                        refId: $grn->id,
                        actor: $actor,
                        notes: "Quarantined intake from GRN #{$grn->grn_number}"
                    );
                }

                GrnLineItem::where('id', $item->id)->update(['posted_to_ledger' => true]);
            }
        });
    }

    /**
     * Post idempotent compensating reversal entries for all physical ledger postings of a superseded GRN.
     * Automatically blocks if any compartment balance is insufficient (e.g. stock already dispatched/sold).
     */
    public function reverseGrnStock(GoodsReceiptNote $originalGrn, User $actor): void
    {
        $this->runSerializedWrite(function () use ($originalGrn, $actor): void {
            $positiveEntries = InventoryLedgerEntry::where('reference_type', 'grn')
                ->where('reference_id', $originalGrn->id)
                ->where('quantity_micro_units', '>', 0)
                ->whereNotNull('compartment_id')
                ->orderBy('id')
                ->get();

            foreach ($positiveEntries as $entry) {
                $idempotencyPrefix = "grn_sup_rev:{$originalGrn->id}:{$entry->id}";
                if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyPrefix.':%')->exists()) {
                    continue;
                }

                $compartment = WarehouseCompartment::findOrFail($entry->compartment_id);

                $this->postDoubleEntry(
                    txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                    idempotencyPrefix: $idempotencyPrefix,
                    creditAccount: $entry->account_type,
                    debitAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_TRANSIT_INBOUND,
                    warehouseId: (int) $entry->warehouse_id,
                    sourceCompartment: $compartment,
                    destCompartment: null,
                    produceLotId: $entry->produce_lot_id,
                    commodityName: $entry->commodity_name,
                    assignedGrade: $entry->assigned_grade,
                    unit: $entry->canonical_unit,
                    ownerType: $entry->custody_owner_type,
                    ownerId: $entry->custody_owner_id,
                    microUnits: (int) $entry->quantity_micro_units,
                    refType: 'grn_supersession_reversal',
                    refId: $originalGrn->id,
                    actor: $actor,
                    notes: "Compensating reversal for superseded GRN #{$originalGrn->grn_number}"
                );
            }
        });
    }

    /**
     * Transfer stock between compartments within the same warehouse, preserving lot genealogy and co-mingling rules.
     */
    public function transferBetweenCompartments(
        WarehouseCompartment $fromCompartment,
        WarehouseCompartment $toCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        ?string $notes = null,
        ?string $idempotencyKey = null
    ): void {
        if ((int) $fromCompartment->warehouse_id !== (int) $toCompartment->warehouse_id) {
            throw ValidationException::withMessages([
                'to_compartment_id' => ['Intra-warehouse transfer requires both compartments in the same warehouse.'],
            ]);
        }

        if ($fromCompartment->status !== WarehouseCompartment::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'from_compartment_id' => ['Source compartment is not active.'],
            ]);
        }

        if ($toCompartment->status !== WarehouseCompartment::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'to_compartment_id' => ['Destination compartment is not active.'],
            ]);
        }

        if ($toCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'to_compartment_id' => ['Regular compartment transfer cannot move stock into a quarantine zone.'],
            ]);
        }

        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Transfer quantity must be positive.']]);
        }

        $this->runSerializedWrite(function () use (
            $fromCompartment,
            $toCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $notes,
            $idempotencyKey
        ): void {
            if ($idempotencyKey !== null && InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $this->assertCompartmentCompatible(
                $toCompartment,
                $commodityName,
                $assignedGrade,
                $ownerType,
                $ownerId,
                'to_compartment_id'
            );

            if ($fromCompartment->is_quarantine_zone) {
                throw ValidationException::withMessages([
                    'from_compartment_id' => ['Quarantined stock cannot be moved via regular compartment transfer; use QA-approved quarantine release.'],
                ]);
            }

            if (InventoryLedgerEntry::where('compartment_id', $fromCompartment->id)
                ->where('account_type', InventoryLedgerEntry::ACCOUNT_PHYSICAL_REJECTED)
                ->exists()) {
                throw ValidationException::withMessages([
                    'from_compartment_id' => ['Rejected stock cannot be moved via regular compartment transfer.'],
                ]);
            }

            $debitAccount = $toCompartment->is_quarantine_zone
                ? InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE
                : InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE;

            $creditAccount = $fromCompartment->is_quarantine_zone
                ? InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE
                : InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE;

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: $creditAccount,
                debitAccount: $debitAccount,
                warehouseId: $fromCompartment->warehouse_id,
                sourceCompartment: $fromCompartment,
                destCompartment: $toCompartment,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'transfer',
                refId: null,
                actor: $actor,
                notes: $notes ?? 'Compartment transfer'
            );
        });
    }

    /**
     * Dispatch physical stock outbound from an active non-quarantine storage compartment.
     */
    public function dispatchOutbound(
        WarehouseCompartment $fromCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        string $idempotencyKey,
        ?int $referenceId = null,
        ?string $notes = null
    ): void {
        if ($fromCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'compartment_id' => ['Quarantined stock cannot be dispatched outbound before release.'],
            ]);
        }

        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Outbound dispatch quantity must be positive.']]);
        }

        $this->runSerializedWrite(function () use (
            $fromCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $idempotencyKey,
            $referenceId,
            $notes
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $sourceBal = InventoryLotBalance::where([
                'warehouse_id' => $fromCompartment->warehouse_id,
                'compartment_id' => $fromCompartment->id,
                'produce_lot_id' => $produceLotId,
                'commodity_name' => $commodityName,
                'canonical_unit' => $unit,
                'custody_owner_type' => $ownerType,
                'custody_owner_id' => $ownerId,
            ])->first();

            if (! $sourceBal || (int) $sourceBal->balance_micro_units < $microUnits) {
                throw ValidationException::withMessages([
                    'quantity' => ['Insufficient lot balance in source compartment (cannot go negative).'],
                ]);
            }

            if ($sourceBal->is_quarantined) {
                throw ValidationException::withMessages([
                    'compartment_id' => ['Quarantined lot balance cannot be dispatched outbound before release.'],
                ]);
            }

            if ($assignedGrade !== null && $sourceBal->assigned_grade !== $assignedGrade) {
                throw ValidationException::withMessages([
                    'assigned_grade' => ['Source compartment stock grade does not match requested dispatch grade.'],
                ]);
            }

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE,
                debitAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_TRANSIT_OUTBOUND,
                warehouseId: $fromCompartment->warehouse_id,
                sourceCompartment: $fromCompartment,
                destCompartment: null,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'outbound_dispatch',
                refId: $referenceId,
                actor: $actor,
                notes: $notes ?? 'Outbound dispatch from storage compartment'
            );
        });
    }

    /**
     * Release inspected stock from a quarantine zone compartment into an approved storage compartment.
     */
    public function releaseFromQuarantine(
        WarehouseCompartment $quarantineCompartment,
        WarehouseCompartment $storageCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        string $idempotencyKey,
        ?string $notes = null,
        ?User $qaRecommender = null,
        ?string $adminOverrideReason = null
    ): void {
        if ((int) $quarantineCompartment->warehouse_id !== (int) $storageCompartment->warehouse_id) {
            throw ValidationException::withMessages([
                'storage_compartment_id' => ['Quarantine release requires both compartments in the same warehouse.'],
            ]);
        }

        if (! $quarantineCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'quarantine_compartment_id' => ['Source compartment must be a designated quarantine zone.'],
            ]);
        }

        if ($storageCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'storage_compartment_id' => ['Destination compartment must be an active non-quarantine storage compartment.'],
            ]);
        }

        if ($qaRecommender !== null) {
            $this->assertQaManagerSegregation($quarantineCompartment->warehouse_id, $qaRecommender, $actor, $adminOverrideReason);
            if ($actor->isAdmin() && $adminOverrideReason !== null && trim($adminOverrideReason) !== '') {
                $notes = trim(($notes ?? 'QA-approved release from quarantine to storage').' [ADMIN_OVERRIDE_REASON: '.trim($adminOverrideReason).']');
            }
        }

        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Release quantity must be positive.']]);
        }

        $this->runSerializedWrite(function () use (
            $quarantineCompartment,
            $storageCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $idempotencyKey,
            $notes
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $this->assertCompartmentCompatible(
                $storageCompartment,
                $commodityName,
                $assignedGrade,
                $ownerType,
                $ownerId,
                'storage_compartment_id'
            );

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE,
                debitAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE,
                warehouseId: $quarantineCompartment->warehouse_id,
                sourceCompartment: $quarantineCompartment,
                destCompartment: $storageCompartment,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'quarantine_release',
                refId: null,
                actor: $actor,
                notes: $notes ?? 'QA-approved release from quarantine to storage'
            );
        });
    }

    /**
     * Record physical shrinkage / spoilage / moisture loss from a compartment into logical shrinkage.
     */
    public function recordShrinkage(
        WarehouseCompartment $fromCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        string $idempotencyKey,
        string $reason
    ): void {
        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Shrinkage quantity must be positive.']]);
        }

        $this->runSerializedWrite(function () use (
            $fromCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $idempotencyKey,
            $reason
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $creditAccount = $fromCompartment->is_quarantine_zone
                ? InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE
                : InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE;

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: $creditAccount,
                debitAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_SHRINKAGE,
                warehouseId: $fromCompartment->warehouse_id,
                sourceCompartment: $fromCompartment,
                destCompartment: null,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'shrinkage',
                refId: null,
                actor: $actor,
                notes: $reason
            );
        });
    }

    /**
     * Post an immutable compensating reversal for a prior ledger transaction number.
     */
    public function reverseTransaction(
        string $transactionNumber,
        User $actor,
        string $reason,
        string $idempotencyKey
    ): void {
        $this->runSerializedWrite(function () use ($transactionNumber, $actor, $reason, $idempotencyKey): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $entries = InventoryLedgerEntry::where('transaction_number', $transactionNumber)->get();
            if ($entries->count() !== 2) {
                throw ValidationException::withMessages([
                    'transaction_number' => ['Reversal requires an exact double-entry transaction pair.'],
                ]);
            }

            if (InventoryLedgerEntry::whereIn('reversal_of_entry_id', $entries->pluck('id'))->exists()) {
                throw ValidationException::withMessages([
                    'transaction_number' => ['This ledger transaction has already been reversed.'],
                ]);
            }

            $originalCredit = $entries->firstWhere('entry_type', InventoryLedgerEntry::ENTRY_CREDIT);
            $originalDebit = $entries->firstWhere('entry_type', InventoryLedgerEntry::ENTRY_DEBIT);

            if (! $originalCredit || ! $originalDebit) {
                throw ValidationException::withMessages([
                    'transaction_number' => ['Invalid ledger transaction structure for reversal.'],
                ]);
            }

            // Reversing swaps debit & credit compartments:
            // Original Debit (which added stock to dest) becomes Credit (must have sufficient balance to remove)
            // Original Credit (which removed stock from source) becomes Debit (adds stock back to source)
            $sourceCompartment = $originalDebit->compartment_id
                ? WarehouseCompartment::findOrFail($originalDebit->compartment_id)
                : null;
            $destCompartment = $originalCredit->compartment_id
                ? WarehouseCompartment::findOrFail($originalCredit->compartment_id)
                : null;

            $microUnits = (int) $originalDebit->quantity_micro_units;
            $reversalTx = 'REV-'.date('Ymd').'-'.Str::upper(Str::random(6));

            if ($sourceCompartment !== null) {
                $sourceBal = InventoryLotBalance::where([
                    'warehouse_id' => $originalDebit->warehouse_id,
                    'compartment_id' => $sourceCompartment->id,
                    'produce_lot_id' => $originalDebit->produce_lot_id,
                    'commodity_name' => $originalDebit->commodity_name,
                    'canonical_unit' => $originalDebit->canonical_unit,
                    'custody_owner_type' => $originalDebit->custody_owner_type,
                    'custody_owner_id' => $originalDebit->custody_owner_id,
                ])->first();

                if (! $sourceBal || (int) $sourceBal->balance_micro_units < $microUnits) {
                    throw ValidationException::withMessages([
                        'transaction_number' => ['Cannot reverse transaction: target compartment balance is insufficient (stock already consumed/moved).'],
                    ]);
                }

                $sourceBal->decrement('balance_micro_units', $microUnits);
            }

            if ($destCompartment !== null) {
                $destBal = InventoryLotBalance::firstOrCreate([
                    'warehouse_id' => $originalCredit->warehouse_id,
                    'compartment_id' => $destCompartment->id,
                    'produce_lot_id' => $originalCredit->produce_lot_id,
                    'commodity_name' => $originalCredit->commodity_name,
                    'canonical_unit' => $originalCredit->canonical_unit,
                    'custody_owner_type' => $originalCredit->custody_owner_type,
                    'custody_owner_id' => $originalCredit->custody_owner_id,
                ], [
                    'assigned_grade' => $originalCredit->assigned_grade,
                    'balance_micro_units' => 0,
                    'is_quarantined' => (bool) $destCompartment->is_quarantine_zone,
                ]);

                $destBal->increment('balance_micro_units', $microUnits);
            }

            InventoryLedgerEntry::create([
                'transaction_number' => $reversalTx,
                'idempotency_key' => $idempotencyKey.':credit',
                'account_type' => $originalDebit->account_type,
                'warehouse_id' => $originalDebit->warehouse_id,
                'compartment_id' => $sourceCompartment?->id,
                'produce_lot_id' => $originalDebit->produce_lot_id,
                'commodity_name' => $originalDebit->commodity_name,
                'assigned_grade' => $originalDebit->assigned_grade,
                'canonical_unit' => $originalDebit->canonical_unit,
                'custody_owner_type' => $originalDebit->custody_owner_type,
                'custody_owner_id' => $originalDebit->custody_owner_id,
                'entry_type' => InventoryLedgerEntry::ENTRY_CREDIT,
                'quantity_micro_units' => $microUnits,
                'reference_type' => 'reversal',
                'reference_id' => $originalDebit->id,
                'reversal_of_entry_id' => $originalDebit->id,
                'created_by' => $actor->id,
                'notes' => "Reversal of {$transactionNumber}: {$reason}",
            ]);

            InventoryLedgerEntry::create([
                'transaction_number' => $reversalTx,
                'idempotency_key' => $idempotencyKey.':debit',
                'account_type' => $originalCredit->account_type,
                'warehouse_id' => $originalCredit->warehouse_id,
                'compartment_id' => $destCompartment?->id,
                'produce_lot_id' => $originalCredit->produce_lot_id,
                'commodity_name' => $originalCredit->commodity_name,
                'assigned_grade' => $originalCredit->assigned_grade,
                'canonical_unit' => $originalCredit->canonical_unit,
                'custody_owner_type' => $originalCredit->custody_owner_type,
                'custody_owner_id' => $originalCredit->custody_owner_id,
                'entry_type' => InventoryLedgerEntry::ENTRY_DEBIT,
                'quantity_micro_units' => $microUnits,
                'reference_type' => 'reversal',
                'reference_id' => $originalCredit->id,
                'reversal_of_entry_id' => $originalCredit->id,
                'created_by' => $actor->id,
                'notes' => "Reversal of {$transactionNumber}: {$reason}",
            ]);
        });
    }

    /**
     * Post an auditable unit conversion inside a compartment via logical_conversion_clearing.
     */
    public function postUnitConversion(
        WarehouseCompartment $compartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $sourceUnit,
        string $destinationUnit,
        string $ownerType,
        ?int $ownerId,
        float $sourceQuantity,
        float $destinationQuantity,
        User $actor,
        string $idempotencyKey,
        ?float $declaredNetWeightPerUnitKg = null
    ): UnitConversionTransaction {
        $sourceMicro = InventoryLedgerEntry::toMicroUnits($sourceQuantity);
        $destMicro = InventoryLedgerEntry::toMicroUnits($destinationQuantity);

        if ($sourceMicro <= 0 || $destMicro <= 0) {
            throw ValidationException::withMessages([
                'quantity' => ['Source and destination conversion quantities must be positive.'],
            ]);
        }

        $inventoryService = app(ProduceInventoryService::class);
        $sourceKg = $inventoryService->toCanonicalKg($sourceQuantity, $sourceUnit, $declaredNetWeightPerUnitKg);
        $destKg = $inventoryService->toCanonicalKg($destinationQuantity, $destinationUnit, $declaredNetWeightPerUnitKg);

        if (abs($sourceKg - $destKg) > 0.01) {
            throw ValidationException::withMessages([
                'destination_quantity' => ["Unit conversion violates canonical mass conservation ({$sourceKg} kg != {$destKg} kg)."],
            ]);
        }

        $conversion = null;

        $this->runSerializedWrite(function () use (
            &$conversion,
            $compartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $sourceUnit,
            $destinationUnit,
            $ownerType,
            $ownerId,
            $sourceMicro,
            $destMicro,
            $sourceQuantity,
            $destinationQuantity,
            $actor,
            $idempotencyKey
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                $existingEntry = InventoryLedgerEntry::where('idempotency_key', $idempotencyKey.':out:credit')->first();
                if ($existingEntry && $existingEntry->reference_id) {
                    $conversion = UnitConversionTransaction::findOrFail($existingEntry->reference_id);
                }

                return;
            }

            $ratio = round($destinationQuantity / $sourceQuantity, 6);
            $conversion = UnitConversionTransaction::create([
                'conversion_number' => 'CNV-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                'warehouse_id' => $compartment->warehouse_id,
                'compartment_id' => $compartment->id,
                'source_lot_id' => $produceLotId,
                'source_quantity_micro_units' => $sourceMicro,
                'source_unit' => $sourceUnit,
                'destination_quantity_micro_units' => $destMicro,
                'destination_unit' => $destinationUnit,
                'conversion_ratio' => $ratio,
                'approved_by' => $actor->id,
            ]);

            $physAccount = $compartment->is_quarantine_zone
                ? InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE
                : InventoryLedgerEntry::ACCOUNT_PHYSICAL_STORAGE;

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey.':out',
                creditAccount: $physAccount,
                debitAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_CONVERSION,
                warehouseId: $compartment->warehouse_id,
                sourceCompartment: $compartment,
                destCompartment: null,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $sourceUnit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $sourceMicro,
                refType: 'unit_conversion',
                refId: $conversion->id,
                actor: $actor,
                notes: "Unit conversion out ({$sourceQuantity} {$sourceUnit}) #{$conversion->conversion_number}"
            );

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey.':in',
                creditAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_CONVERSION,
                debitAccount: $physAccount,
                warehouseId: $compartment->warehouse_id,
                sourceCompartment: null,
                destCompartment: $compartment,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $destinationUnit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $destMicro,
                refType: 'unit_conversion',
                refId: $conversion->id,
                actor: $actor,
                notes: "Unit conversion in ({$destinationQuantity} {$destinationUnit}) #{$conversion->conversion_number}"
            );
        });

        return $conversion;
    }

    /**
     * Post physical receipt of authorized returned goods directly into a Quarantine compartment.
     */
    public function recordReturnIntake(
        WarehouseCompartment $quarantineCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        int $returnId,
        string $idempotencyKey,
        ?string $notes = null
    ): void {
        if (! $quarantineCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'quarantine_compartment_id' => ['Returned goods must physically enter a designated quarantine zone first.'],
            ]);
        }

        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            throw ValidationException::withMessages(['quantity' => ['Return quantity must be positive.']]);
        }

        $this->runSerializedWrite(function () use (
            $quarantineCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $returnId,
            $idempotencyKey,
            $notes
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $this->assertCompartmentCompatible(
                $quarantineCompartment,
                $commodityName,
                $assignedGrade,
                $ownerType,
                $ownerId,
                'quarantine_compartment_id'
            );

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: InventoryLedgerEntry::ACCOUNT_LOGICAL_TRANSIT_INBOUND,
                debitAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE,
                warehouseId: $quarantineCompartment->warehouse_id,
                sourceCompartment: null,
                destCompartment: $quarantineCompartment,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'return_receipt',
                refId: $returnId,
                actor: $actor,
                notes: $notes ?? "Return receipt intake #{$returnId}"
            );
        });
    }

    /**
     * Move rejected returned goods out of Quarantine into Rejected Bay / Disposal accounting.
     */
    public function postReturnRejection(
        WarehouseCompartment $quarantineCompartment,
        ?WarehouseCompartment $rejectedCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        float $quantity,
        User $actor,
        int $returnId,
        string $idempotencyKey,
        ?string $notes = null,
        ?User $qaRecommender = null,
        ?string $adminOverrideReason = null
    ): void {
        if (! $quarantineCompartment->is_quarantine_zone) {
            throw ValidationException::withMessages([
                'quarantine_compartment_id' => ['Return rejection must credit the holding quarantine compartment.'],
            ]);
        }

        if ($qaRecommender !== null) {
            $this->assertQaManagerSegregation($quarantineCompartment->warehouse_id, $qaRecommender, $actor, $adminOverrideReason);
            if ($actor->isAdmin() && $adminOverrideReason !== null && trim($adminOverrideReason) !== '') {
                $notes = trim(($notes ?? "Rejected return disposal #{$returnId}").' [ADMIN_OVERRIDE_REASON: '.trim($adminOverrideReason).']');
            }
        }

        if ($rejectedCompartment !== null) {
            if ((int) $rejectedCompartment->warehouse_id !== (int) $quarantineCompartment->warehouse_id) {
                throw ValidationException::withMessages([
                    'rejected_compartment_id' => ['Rejected compartment must belong to the same warehouse.'],
                ]);
            }

            if (! $rejectedCompartment->is_quarantine_zone) {
                throw ValidationException::withMessages([
                    'rejected_compartment_id' => ['Rejected returned goods cannot be placed into an active dispatchable storage compartment.'],
                ]);
            }
        }

        $microUnits = InventoryLedgerEntry::toMicroUnits($quantity);
        if ($microUnits <= 0) {
            return;
        }

        $this->runSerializedWrite(function () use (
            $quarantineCompartment,
            $rejectedCompartment,
            $produceLotId,
            $commodityName,
            $assignedGrade,
            $unit,
            $ownerType,
            $ownerId,
            $microUnits,
            $actor,
            $returnId,
            $idempotencyKey,
            $notes
        ): void {
            if (InventoryLedgerEntry::where('idempotency_key', 'like', $idempotencyKey.':%')->exists()) {
                return;
            }

            $this->postDoubleEntry(
                txNumber: 'TXN-'.date('Ymd').'-'.Str::upper(Str::random(6)),
                idempotencyPrefix: $idempotencyKey,
                creditAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_QUARANTINE,
                debitAccount: InventoryLedgerEntry::ACCOUNT_PHYSICAL_REJECTED,
                warehouseId: $quarantineCompartment->warehouse_id,
                sourceCompartment: $quarantineCompartment,
                destCompartment: $rejectedCompartment,
                produceLotId: $produceLotId,
                commodityName: $commodityName,
                assignedGrade: $assignedGrade,
                unit: $unit,
                ownerType: $ownerType,
                ownerId: $ownerId,
                microUnits: $microUnits,
                refType: 'return_rejection',
                refId: $returnId,
                actor: $actor,
                notes: $notes ?? "Rejected return disposal #{$returnId}"
            );
        });
    }

    /**
     * Enforce independent Quality Analyst recommendation and Warehouse Manager approval.
     */
    protected function assertQaManagerSegregation(
        int $warehouseId,
        User $qaRecommender,
        User $approver,
        ?string $adminOverrideReason = null
    ): void {
        if ((int) $qaRecommender->id === (int) $approver->id) {
            throw ValidationException::withMessages([
                'qa_analyst_id' => ['Quarantine release or rejection cannot be approved by the same user who recorded the QA recommendation.'],
            ]);
        }

        $warehouse = Warehouse::findOrFail($warehouseId);

        if (! $warehouse->hasActiveStaffMember($qaRecommender, [WarehouseStaffMembership::ROLE_QUALITY_ANALYST])) {
            throw ValidationException::withMessages([
                'qa_analyst_id' => ['QA recommendation must come from an active Quality Analyst assigned to this warehouse.'],
            ]);
        }

        $isWarehouseManager = $warehouse->hasActiveStaffMember($approver, [WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER]);
        if ($isWarehouseManager) {
            return;
        }

        if ($approver->isAdmin()) {
            if ($adminOverrideReason === null || trim($adminOverrideReason) === '') {
                throw ValidationException::withMessages([
                    'admin_override_reason' => ['Platform Admin quarantine override requires a recorded audit reason.'],
                ]);
            }

            return;
        }

        throw ValidationException::withMessages([
            'approver_id' => ['Only an independent Warehouse Manager or platform administrator may approve quarantine release or rejected-stock disposition.'],
        ]);
    }

    /**
     * NULL-safe co-mingling check: destination compartment must hold zero incompatible commodity/grade/owner stock.
     */
    protected function assertCompartmentCompatible(
        WarehouseCompartment $targetCompartment,
        string $commodityName,
        ?string $assignedGrade,
        string $ownerType,
        ?int $ownerId,
        string $errorKey
    ): void {
        $existingOther = InventoryLotBalance::where('compartment_id', $targetCompartment->id)
            ->where('balance_micro_units', '>', 0)
            ->where(function ($q) use ($commodityName, $assignedGrade, $ownerType, $ownerId): void {
                $q->where('commodity_name', '!=', $commodityName)
                    ->orWhere(function ($g) use ($assignedGrade): void {
                        if ($assignedGrade === null) {
                            $g->whereNotNull('assigned_grade');
                        } else {
                            $g->whereNull('assigned_grade')
                                ->orWhere('assigned_grade', '!=', $assignedGrade);
                        }
                    })
                    ->orWhere('custody_owner_type', '!=', $ownerType)
                    ->orWhere(function ($o) use ($ownerId): void {
                        if ($ownerId === null) {
                            $o->whereNotNull('custody_owner_id');
                        } else {
                            $o->whereNull('custody_owner_id')
                                ->orWhere('custody_owner_id', '!=', $ownerId);
                        }
                    });
            })
            ->exists();

        if ($existingOther) {
            throw ValidationException::withMessages([
                $errorKey => ['Co-mingling prohibited: target compartment holds incompatible commodity, grade, or ownership.'],
            ]);
        }
    }

    /**
     * Enforce stock-aware compartment deactivation (only empty compartments may be deactivated).
     */
    public function deactivateCompartment(WarehouseCompartment $compartment): WarehouseCompartment
    {
        $hasStock = InventoryLotBalance::where('compartment_id', $compartment->id)
            ->where('balance_micro_units', '>', 0)
            ->exists();

        if ($hasStock) {
            throw ValidationException::withMessages([
                'compartment' => ['Cannot deactivate a compartment that still holds physical stock. Transfer stock out first.'],
            ]);
        }

        $compartment->update(['status' => WarehouseCompartment::STATUS_DEACTIVATED]);

        return $compartment->fresh();
    }

    /**
     * Reconcile materialized InventoryLotBalance rows against immutable InventoryLedgerEntry sums.
     */
    public function reconcileAllBalances(): int
    {
        $mismatches = 0;
        $balances = InventoryLotBalance::all();

        foreach ($balances as $bal) {
            $debits = (int) InventoryLedgerEntry::where('warehouse_id', $bal->warehouse_id)
                ->where('compartment_id', $bal->compartment_id)
                ->where('produce_lot_id', $bal->produce_lot_id)
                ->where('commodity_name', $bal->commodity_name)
                ->where('canonical_unit', $bal->canonical_unit)
                ->where('custody_owner_type', $bal->custody_owner_type)
                ->where('custody_owner_id', $bal->custody_owner_id)
                ->where('entry_type', InventoryLedgerEntry::ENTRY_DEBIT)
                ->sum('quantity_micro_units');

            $credits = (int) InventoryLedgerEntry::where('warehouse_id', $bal->warehouse_id)
                ->where('compartment_id', $bal->compartment_id)
                ->where('produce_lot_id', $bal->produce_lot_id)
                ->where('commodity_name', $bal->commodity_name)
                ->where('canonical_unit', $bal->canonical_unit)
                ->where('custody_owner_type', $bal->custody_owner_type)
                ->where('custody_owner_id', $bal->custody_owner_id)
                ->where('entry_type', InventoryLedgerEntry::ENTRY_CREDIT)
                ->sum('quantity_micro_units');

            $actual = $debits - $credits;
            if ((int) $bal->balance_micro_units !== $actual) {
                $bal->update(['balance_micro_units' => $actual]);
                $mismatches++;
            }
        }

        return $mismatches;
    }

    /**
     * Detect commercial (ProduceLot available+reserved) vs physical (InventoryLotBalance) discrepancies without mutating history.
     *
     * @return array<int, array{produce_lot_id: int, lot_number: string, commercial_kg: float, physical_kg: float, delta_kg: float}>
     */
    public function reconcileCommercialVsPhysical(): array
    {
        $discrepancies = [];

        $lotIdsWithPhysical = InventoryLotBalance::whereNotNull('produce_lot_id')
            ->distinct()
            ->pluck('produce_lot_id');

        foreach ($lotIdsWithPhysical as $lotId) {
            $lot = ProduceLot::find($lotId);
            if (! $lot) {
                continue;
            }

            $physicalMicro = (int) InventoryLotBalance::where('produce_lot_id', $lotId)
                ->where('canonical_unit', 'kg')
                ->sum('balance_micro_units');

            $physicalKg = InventoryLedgerEntry::fromMicroUnits($physicalMicro);
            $commercialKg = round((float) $lot->available_quantity_kg + (float) $lot->reserved_quantity_kg, 4);
            $deltaKg = round($physicalKg - $commercialKg, 4);

            if (abs($deltaKg) > 0.001) {
                $discrepancies[] = [
                    'produce_lot_id' => $lot->id,
                    'lot_number' => $lot->lot_number,
                    'commercial_kg' => $commercialKg,
                    'physical_kg' => $physicalKg,
                    'delta_kg' => $deltaKg,
                ];
            }
        }

        return $discrepancies;
    }

    protected function postDoubleEntry(
        string $txNumber,
        ?string $idempotencyPrefix,
        string $creditAccount,
        string $debitAccount,
        int $warehouseId,
        ?WarehouseCompartment $sourceCompartment,
        ?WarehouseCompartment $destCompartment,
        ?int $produceLotId,
        string $commodityName,
        ?string $assignedGrade,
        string $unit,
        string $ownerType,
        ?int $ownerId,
        int $microUnits,
        ?string $refType,
        ?int $refId,
        User $actor,
        string $notes
    ): void {
        if ($sourceCompartment !== null) {
            $sourceBal = InventoryLotBalance::where([
                'warehouse_id' => $warehouseId,
                'compartment_id' => $sourceCompartment->id,
                'produce_lot_id' => $produceLotId,
                'commodity_name' => $commodityName,
                'canonical_unit' => $unit,
                'custody_owner_type' => $ownerType,
                'custody_owner_id' => $ownerId,
            ])->first();

            $available = $sourceBal ? (int) $sourceBal->balance_micro_units : 0;
            if ($available < $microUnits) {
                throw ValidationException::withMessages([
                    'quantity' => ['Insufficient lot balance in source compartment (cannot go negative).'],
                ]);
            }

            $sourceBal->decrement('balance_micro_units', $microUnits);
        }

        if ($destCompartment !== null) {
            $destBal = InventoryLotBalance::firstOrCreate([
                'warehouse_id' => $warehouseId,
                'compartment_id' => $destCompartment->id,
                'produce_lot_id' => $produceLotId,
                'commodity_name' => $commodityName,
                'canonical_unit' => $unit,
                'custody_owner_type' => $ownerType,
                'custody_owner_id' => $ownerId,
            ], [
                'assigned_grade' => $assignedGrade,
                'balance_micro_units' => 0,
                'is_quarantined' => (bool) $destCompartment->is_quarantine_zone,
            ]);

            $destBal->increment('balance_micro_units', $microUnits);
        }

        InventoryLedgerEntry::create([
            'transaction_number' => $txNumber,
            'idempotency_key' => $idempotencyPrefix ? $idempotencyPrefix.':credit' : null,
            'account_type' => $creditAccount,
            'warehouse_id' => $warehouseId,
            'compartment_id' => $sourceCompartment?->id,
            'produce_lot_id' => $produceLotId,
            'commodity_name' => $commodityName,
            'assigned_grade' => $assignedGrade,
            'canonical_unit' => $unit,
            'custody_owner_type' => $ownerType,
            'custody_owner_id' => $ownerId,
            'entry_type' => InventoryLedgerEntry::ENTRY_CREDIT,
            'quantity_micro_units' => $microUnits,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'created_by' => $actor->id,
            'notes' => $notes,
        ]);

        InventoryLedgerEntry::create([
            'transaction_number' => $txNumber,
            'idempotency_key' => $idempotencyPrefix ? $idempotencyPrefix.':debit' : null,
            'account_type' => $debitAccount,
            'warehouse_id' => $warehouseId,
            'compartment_id' => $destCompartment?->id,
            'produce_lot_id' => $produceLotId,
            'commodity_name' => $commodityName,
            'assigned_grade' => $assignedGrade,
            'canonical_unit' => $unit,
            'custody_owner_type' => $ownerType,
            'custody_owner_id' => $ownerId,
            'entry_type' => InventoryLedgerEntry::ENTRY_DEBIT,
            'quantity_micro_units' => $microUnits,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'created_by' => $actor->id,
            'notes' => $notes,
        ]);
    }

    protected function runSerializedWrite(callable $callback): void
    {
        \App\Support\SqliteSerializedWrite::run($callback);
    }
}

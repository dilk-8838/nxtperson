<?php

namespace App\Http\Controllers;

use App\Models\FpoGateEntry;
use App\Models\FpoGateEntryItem;
use App\Models\FpoInventoryPosting;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoOrganization;
use App\Notifications\InventoryPostedNotification;
use App\Services\ProduceInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FpoInventoryPostingController extends Controller
{
    /**
     * Idempotent posting of approved produce into inventory.
     */
    public function post(Request $request, FpoGateEntry $entry)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        $this->authorize('postInventory', $entry);

        // 1. Strict Idempotency Check: prevent duplicate active posting while allowing legitimate re-posting after reversal
        $activePosting = FpoInventoryPosting::where('fpo_gate_entry_id', $entry->id)
            ->where('status', FpoInventoryPosting::STATUS_POSTED)
            ->first();

        if ($activePosting) {
            return redirect()->route('fpo.gate-entries.show', $entry->id)
                ->with('info', "Inventory has already been posted for this gate entry (Ref #{$activePosting->posting_number}).");
        }

        // 2. Enforce that gate entry must be approved or partially accepted
        if (! in_array($entry->status, [FpoGateEntry::STATUS_APPROVED, FpoGateEntry::STATUS_PARTIALLY_ACCEPTED])) {
            throw ValidationException::withMessages([
                'inventory' => "Cannot post inventory: Gate entry status is '{$entry->getStatusLabel()}'. Only authorized approved or partially accepted deliveries can be posted.",
            ]);
        }

        $postingNumber = 'POST-'.date('Ymd').'-'.rand(1000, 9999);

        $posting = \App\Support\SqliteSerializedWrite::run(function () use ($entry, $postingNumber, $user) {
            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedEntry->status, [FpoGateEntry::STATUS_APPROVED, FpoGateEntry::STATUS_PARTIALLY_ACCEPTED], true)) {
                throw ValidationException::withMessages([
                    'inventory' => 'This entry has already been posted or its operational state has changed.',
                ]);
            }

            $latestApproval = $lockedEntry->latestApproval;
            if (! $latestApproval) {
                throw ValidationException::withMessages([
                    'inventory' => 'Cannot post inventory without an authorized quality approval sign-off.',
                ]);
            }

            $acceptedQtyKg = (float) $latestApproval->accepted_quantity;
            if ($acceptedQtyKg <= 0) {
                throw ValidationException::withMessages([
                    'inventory' => 'No accepted produce quantity available to post into inventory (Accepted: 0 kg).',
                ]);
            }

            $existingActive = FpoInventoryPosting::where('fpo_gate_entry_id', $lockedEntry->id)
                ->where('status', FpoInventoryPosting::STATUS_POSTED)
                ->exists();
            if ($existingActive) {
                throw ValidationException::withMessages([
                    'inventory' => 'An active inventory posting already exists for this gate entry.',
                ]);
            }

            $previousStatus = $lockedEntry->status;
            $reversedCount = FpoInventoryPosting::where('fpo_gate_entry_id', $lockedEntry->id)
                ->where('status', FpoInventoryPosting::STATUS_REVERSED)
                ->count();
            $cycle = $reversedCount + 1;
            $idempotencyKey = $cycle === 1
                ? "POST-GE-{$lockedEntry->id}"
                : "POST-GE-{$lockedEntry->id}-C{$cycle}";

            $lockedEntry->status = FpoGateEntry::STATUS_INVENTORY_POSTED;
            $lockedEntry->save();

            // Delegate commercial intake stock mutation to centralized ProduceInventoryService
            $stockBounds = app(ProduceInventoryService::class)->postIntakeStock(
                $lockedEntry->source_produce_lot_id,
                $lockedEntry->fpo_collective_listing_id,
                $acceptedQtyKg
            );
            $sourceBeforeKg = $stockBounds['before_kg'];
            $sourceAfterKg = $stockBounds['after_kg'];

            // Create Inventory Posting Record
            $postingRecord = FpoInventoryPosting::create([
                'posting_number' => $postingNumber,
                'fpo_organization_id' => $lockedEntry->fpo_organization_id,
                'fpo_gate_entry_id' => $lockedEntry->id,
                'fpo_gate_entry_item_id' => $lockedEntry->items()->first()?->id,
                'produce_lot_id' => $lockedEntry->source_produce_lot_id,
                'fpo_collective_listing_id' => $lockedEntry->fpo_collective_listing_id,
                'posted_quantity_kg' => $acceptedQtyKg,
                'source_stock_before_kg' => $sourceBeforeKg,
                'source_stock_after_kg' => $sourceAfterKg,
                'status' => FpoInventoryPosting::STATUS_POSTED,
                'posted_by' => $user->id,
                'posted_at' => now(),
                'idempotency_key' => $idempotencyKey,
            ]);

            // Update line items status
            foreach ($lockedEntry->items as $item) {
                $item->update(['status' => FpoGateEntryItem::STATUS_INVENTORY_POSTED]);
            }

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedEntry->fpo_organization_id,
                gateEntryId: $lockedEntry->id,
                entityType: 'inventory_posting',
                entityId: $postingRecord->id,
                action: 'posted',
                actor: $user,
                fromState: $previousStatus,
                toState: FpoGateEntry::STATUS_INVENTORY_POSTED,
                reason: "Inventory posted (cycle {$cycle}): {$acceptedQtyKg} kg made available for marketplace procurement.",
                metadata: [
                    'posting_number' => $postingNumber,
                    'cycle' => $cycle,
                    'stock_before_kg' => $sourceBeforeKg,
                    'stock_after_kg' => $sourceAfterKg,
                ]
            );

            DB::afterCommit(function () use ($lockedEntry, $postingRecord): void {
                if ($lockedEntry->farmer) {
                    $lockedEntry->farmer->notify(new InventoryPostedNotification($lockedEntry, $postingRecord));
                }
            });

            return $postingRecord;
        });

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', "Inventory posted successfully: {$posting->posted_quantity_kg} kg is now available in inventory (Ref: #{$posting->posting_number}).");
    }

    /**
     * Documented reversal/correction workflow: safely reverts posted stock.
     */
    public function reversal(Request $request, FpoGateEntry $entry, FpoInventoryPosting $posting)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        $this->authorize('postInventory', $entry);

        if ((int) $posting->fpo_gate_entry_id !== (int) $entry->id || (int) $posting->fpo_organization_id !== (int) $entry->fpo_organization_id) {
            abort(404);
        }

        $validated = $request->validate([
            'reversal_reason' => 'required|string|max:500',
        ]);

        if ($posting->status === FpoInventoryPosting::STATUS_REVERSED) {
            throw ValidationException::withMessages([
                'reversal' => 'This inventory posting has already been reversed.',
            ]);
        }

        $reversedQtyKg = (float) $posting->posted_quantity_kg;

        \App\Support\SqliteSerializedWrite::run(function () use ($posting, $entry, $reversedQtyKg, $validated, $user) {
            $lockedPosting = FpoInventoryPosting::where('id', $posting->id)->lockForUpdate()->firstOrFail();
            if ($lockedPosting->status === FpoInventoryPosting::STATUS_REVERSED) {
                throw ValidationException::withMessages([
                    'reversal' => 'This inventory posting has already been reversed.',
                ]);
            }

            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();
            if ($lockedEntry->status !== FpoGateEntry::STATUS_INVENTORY_POSTED) {
                throw ValidationException::withMessages([
                    'reversal' => "Cannot reverse inventory posting when gate entry is in '{$lockedEntry->status}' status.",
                ]);
            }

            // Revert stock from source via centralized ProduceInventoryService
            app(ProduceInventoryService::class)->reverseIntakeStock(
                $lockedPosting->produce_lot_id,
                $lockedPosting->fpo_collective_listing_id,
                $reversedQtyKg
            );

            $lockedPosting->update([
                'status' => FpoInventoryPosting::STATUS_REVERSED,
                'reversal_reason' => $validated['reversal_reason'],
                'reversed_by' => $user->id,
                'reversed_at' => now(),
            ]);

            $lockedEntry->status = FpoGateEntry::STATUS_APPROVED;
            $lockedEntry->save();

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedEntry->fpo_organization_id,
                gateEntryId: $lockedEntry->id,
                entityType: 'inventory_posting',
                entityId: $lockedPosting->id,
                action: 'reversed',
                actor: $user,
                fromState: FpoGateEntry::STATUS_INVENTORY_POSTED,
                toState: FpoGateEntry::STATUS_APPROVED,
                reason: "Inventory posting reversed: {$reversedQtyKg} kg deducted. Reason: {$validated['reversal_reason']}"
            );
        });

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', "Inventory posting #{$posting->posting_number} has been reversed. Stock has been adjusted.");
    }

    /**
     * Stock Reconciliation view comparing declared, measured, accepted, rejected, and posted stock.
     */
    public function reconciliation(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $this->authorize('viewAny', FpoGateEntry::class);

        $org = $user->isAdmin() ? FpoOrganization::first() : $user->primaryFpoOrganization();

        $query = FpoGateEntry::with(['fpoOrganization', 'sourceProduceLot', 'acceptedWeightment', 'latestApproval', 'inventoryPostings'])
            ->where('fpo_organization_id', $org?->id)
            ->orderBy('id', 'desc');

        if ($request->filled('crop')) {
            $query->where('crop_name', $request->input('crop'));
        }

        $entries = $query->paginate(15)->withQueryString();

        return view('pages.fpo-reconciliation', compact('entries', 'org', 'user'));
    }
}

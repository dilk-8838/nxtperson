<?php

namespace App\Http\Controllers;

use App\Models\FpoGateEntry;
use App\Models\FpoGateEntryItem;
use App\Models\FpoOperationalException;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoWeightment;
use App\Notifications\WeightDiscrepancyNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FpoWeightmentController extends Controller
{
    /**
     * Store new weighment record for a gate entry or line item.
     */
    public function store(Request $request, FpoGateEntry $entry)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        $this->authorize('recordWeightment', $entry);

        if (! in_array($entry->status, [
            FpoGateEntry::STATUS_REGISTERED,
            FpoGateEntry::STATUS_ENTERED,
            FpoGateEntry::STATUS_WEIGHED,
            FpoGateEntry::STATUS_SAMPLING_PENDING,
            FpoGateEntry::STATUS_ON_HOLD,
            FpoGateEntry::STATUS_QUARANTINED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot record weightment when gate entry is in '{$entry->status}' status.",
            ]);
        }

        $validated = $request->validate([
            'fpo_gate_entry_item_id' => 'nullable|exists:fpo_gate_entry_items,id',
            'gross_weight' => 'required|numeric|min:0.1|max:1000000',
            'tare_weight' => 'required|numeric|min:0|max:1000000',
            'unit' => 'required|string|in:kg,quintal,tonne',
            'weighbridge_reference' => 'nullable|string|max:100',
            'operator_name' => 'required|string|max:100',
            'measurement_method' => 'required|string|in:manual,automated_weighbridge',
            'notes' => 'nullable|string|max:1000',
        ]);

        if (! empty($validated['fpo_gate_entry_item_id'])) {
            $belongsToEntry = FpoGateEntryItem::where('id', $validated['fpo_gate_entry_item_id'])
                ->where('fpo_gate_entry_id', $entry->id)
                ->exists();
            if (! $belongsToEntry) {
                throw ValidationException::withMessages([
                    'fpo_gate_entry_item_id' => 'The selected gate entry line item does not belong to this gate entry.',
                ]);
            }
        }

        $gross = (float) $validated['gross_weight'];
        $tare = (float) $validated['tare_weight'];

        if ($gross < $tare) {
            throw ValidationException::withMessages([
                'gross_weight' => 'Gross weight must be greater than or equal to Tare weight.',
            ]);
        }

        $net = round($gross - $tare, 2);
        if ($net < 0) {
            throw ValidationException::withMessages([
                'gross_weight' => 'Calculated net weight cannot be negative.',
            ]);
        }

        // Validate operational limits in kg
        $grossInKg = FpoWeightment::convertToKg($gross, $validated['unit']);
        $minKg = (float) config('agritech.weighbridge.min_gross_weight_kg', 10.0);
        $maxKg = (float) config('agritech.weighbridge.max_gross_weight_kg', 60000.0);

        if ($grossInKg < $minKg || $grossInKg > $maxKg) {
            throw ValidationException::withMessages([
                'gross_weight' => "Gross weight of {$grossInKg} kg is outside acceptable operational limits ({$minKg} kg - {$maxKg} kg).",
            ]);
        }

        // Reconcile with declared delivery quantity
        $declaredInKg = FpoWeightment::convertToKg((float) $entry->declared_quantity, $entry->declared_unit);
        $netInKg = FpoWeightment::convertToKg($net, $validated['unit']);

        $discrepancyPercentage = 0;
        if ($declaredInKg > 0) {
            $discrepancyPercentage = round(abs($netInKg - $declaredInKg) / $declaredInKg * 100, 2);
        }

        $tolerancePercent = (float) config('agritech.weight_discrepancy_tolerance_percentage', 5.0);
        $hasDiscrepancy = $discrepancyPercentage > $tolerancePercent;

        $weightmentNumber = 'WM-'.date('Ymd').'-'.rand(1000, 9999);
        $isManual = ($validated['measurement_method'] === 'manual');

        $weightment = \App\Support\SqliteSerializedWrite::run(function () use (
            $entry,
            $validated,
            $gross,
            $tare,
            $net,
            $discrepancyPercentage,
            $hasDiscrepancy,
            $weightmentNumber,
            $isManual,
            $user
        ) {
            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedEntry->status, [
                FpoGateEntry::STATUS_REGISTERED,
                FpoGateEntry::STATUS_ENTERED,
                FpoGateEntry::STATUS_WEIGHED,
                FpoGateEntry::STATUS_SAMPLING_PENDING,
                FpoGateEntry::STATUS_ON_HOLD,
                FpoGateEntry::STATUS_QUARANTINED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot record weightment when gate entry is in '{$lockedEntry->status}' status.",
                ]);
            }
            $previousStatus = $lockedEntry->status;

            $seq = $lockedEntry->weightments()->count() + 1;

            $record = FpoWeightment::create([
                'weightment_number' => $weightmentNumber,
                'fpo_gate_entry_id' => $entry->id,
                'fpo_gate_entry_item_id' => $validated['fpo_gate_entry_item_id'] ?? null,
                'sequence_number' => $seq,
                'gross_weight' => $gross,
                'tare_weight' => $tare,
                'net_weight' => $net,
                'unit' => $validated['unit'],
                'weighbridge_reference' => $validated['weighbridge_reference'] ?? ($isManual ? 'Manual Certified Scale' : 'WB-Scale-01'),
                'operator_name' => $validated['operator_name'],
                'measurement_method' => $validated['measurement_method'],
                'is_manual_entry' => $isManual,
                'discrepancy_flag' => $hasDiscrepancy,
                'discrepancy_percentage' => $discrepancyPercentage,
                'discrepancy_reason' => $hasDiscrepancy ? "Variance of {$discrepancyPercentage}% exceeds allowable tolerance of ".config('agritech.weight_discrepancy_tolerance_percentage', 5.0).'%' : null,
                'discrepancy_resolved' => false,
                'is_accepted' => true,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
                'measured_at' => now(),
            ]);

            // Update line item measured quantity
            if (! empty($validated['fpo_gate_entry_item_id'])) {
                $item = FpoGateEntryItem::find($validated['fpo_gate_entry_item_id']);
                if ($item) {
                    $item->update([
                        'measured_net_quantity' => $net,
                        'status' => FpoGateEntryItem::STATUS_WEIGHED,
                    ]);
                }
            } else {
                // If single item, update the first line item
                $firstItem = $entry->items()->first();
                if ($firstItem) {
                    $firstItem->update([
                        'measured_net_quantity' => $net,
                        'status' => FpoGateEntryItem::STATUS_WEIGHED,
                    ]);
                }
            }

            // Update entry status
            $lockedEntry->status = FpoGateEntry::STATUS_WEIGHED;
            $lockedEntry->save();

            // If discrepancy exceeds tolerance, create operational exception
            if ($hasDiscrepancy) {
                FpoOperationalException::create([
                    'exception_number' => 'EXC-'.date('Ymd').'-'.rand(1000, 9999),
                    'fpo_organization_id' => $lockedEntry->fpo_organization_id,
                    'fpo_gate_entry_id' => $lockedEntry->id,
                    'fpo_gate_entry_item_id' => $validated['fpo_gate_entry_item_id'] ?? null,
                    'exception_type' => FpoOperationalException::TYPE_WEIGHT_DISCREPANCY,
                    'severity' => ($discrepancyPercentage > 15.0) ? FpoOperationalException::SEVERITY_CRITICAL : FpoOperationalException::SEVERITY_MEDIUM,
                    'title' => "Weight discrepancy of {$discrepancyPercentage}% on Entry #{$lockedEntry->entry_number}",
                    'description' => "Declared: {$lockedEntry->declared_quantity} {$lockedEntry->declared_unit}. Measured Net: {$net} {$validated['unit']}. Variance exceeds allowable tolerance.",
                    'status' => FpoOperationalException::STATUS_OPEN,
                    'created_by' => $user->id,
                ]);
            }

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedEntry->fpo_organization_id,
                gateEntryId: $lockedEntry->id,
                entityType: 'weightment',
                entityId: $record->id,
                action: 'created',
                actor: $user,
                fromState: $previousStatus,
                toState: FpoGateEntry::STATUS_WEIGHED,
                reason: "Gross: {$gross} {$validated['unit']}, Tare: {$tare} {$validated['unit']}, Net: {$net} {$validated['unit']}. Method: {$validated['measurement_method']}.",
                metadata: [
                    'discrepancy_flag' => $hasDiscrepancy,
                    'discrepancy_percentage' => $discrepancyPercentage,
                ]
            );

            return $record;
        });

        // Discrepancy notification if flagged
        if ($hasDiscrepancy && $entry->farmer) {
            $entry->farmer->notify(new WeightDiscrepancyNotification($entry, $weightment));
        }

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', "Weightment record #{$weightment->weightment_number} saved (Net Weight: {$weightment->net_weight} {$weightment->unit}).".($hasDiscrepancy ? ' NOTE: Discrepancy flagged and logged for review.' : ''));
    }

    /**
     * Reweighment: creates a traceable new measurement and supersedes prior one.
     */
    public function reweigh(Request $request, FpoGateEntry $entry)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        $this->authorize('recordWeightment', $entry);

        if (! in_array($entry->status, [
            FpoGateEntry::STATUS_REGISTERED,
            FpoGateEntry::STATUS_ENTERED,
            FpoGateEntry::STATUS_WEIGHED,
            FpoGateEntry::STATUS_SAMPLING_PENDING,
            FpoGateEntry::STATUS_ON_HOLD,
            FpoGateEntry::STATUS_QUARANTINED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => "Cannot record weightment when gate entry is in '{$entry->status}' status.",
            ]);
        }

        $validated = $request->validate([
            'original_weightment_id' => 'required|exists:fpo_weightments,id',
            'gross_weight' => 'required|numeric|min:0.1|max:1000000',
            'tare_weight' => 'required|numeric|min:0|max:1000000',
            'unit' => 'required|string|in:kg,quintal,tonne',
            'operator_name' => 'required|string|max:100',
            'reweighment_reason' => 'required|string|max:500',
            'weighbridge_reference' => 'nullable|string|max:100',
            'measurement_method' => 'required|string|in:manual,automated_weighbridge',
        ]);

        $prior = FpoWeightment::where('id', $validated['original_weightment_id'])
            ->where('fpo_gate_entry_id', $entry->id)
            ->firstOrFail();

        $gross = (float) $validated['gross_weight'];
        $tare = (float) $validated['tare_weight'];

        if ($gross < $tare) {
            throw ValidationException::withMessages([
                'gross_weight' => 'Gross weight must be greater than or equal to Tare weight.',
            ]);
        }

        $net = round($gross - $tare, 2);
        $grossInKg = FpoWeightment::convertToKg($gross, $validated['unit']);
        $minKg = (float) config('agritech.weighbridge.min_gross_weight_kg', 10.0);
        $maxKg = (float) config('agritech.weighbridge.max_gross_weight_kg', 60000.0);

        if ($grossInKg < $minKg || $grossInKg > $maxKg) {
            throw ValidationException::withMessages([
                'gross_weight' => "Gross weight of {$grossInKg} kg is outside acceptable operational limits ({$minKg} kg - {$maxKg} kg).",
            ]);
        }

        $declaredInKg = FpoWeightment::convertToKg((float) $entry->declared_quantity, $entry->declared_unit);
        $netInKg = FpoWeightment::convertToKg($net, $validated['unit']);
        $discrepancyPercentage = $declaredInKg > 0
            ? round(abs($netInKg - $declaredInKg) / $declaredInKg * 100, 2)
            : 0.0;
        $tolerancePercent = (float) config('agritech.weight_discrepancy_tolerance_percentage', 5.0);
        $hasDiscrepancy = $discrepancyPercentage > $tolerancePercent;

        $weightmentNumber = 'WM-'.date('Ymd').'-'.rand(1000, 9999);
        $isManual = ($validated['measurement_method'] === 'manual');

        $newWeightment = \App\Support\SqliteSerializedWrite::run(function () use ($prior, $entry, $validated, $gross, $tare, $net, $discrepancyPercentage, $hasDiscrepancy, $tolerancePercent, $weightmentNumber, $isManual, $user) {
            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedEntry->status, [
                FpoGateEntry::STATUS_REGISTERED,
                FpoGateEntry::STATUS_ENTERED,
                FpoGateEntry::STATUS_WEIGHED,
                FpoGateEntry::STATUS_SAMPLING_PENDING,
                FpoGateEntry::STATUS_ON_HOLD,
                FpoGateEntry::STATUS_QUARANTINED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot record weightment when gate entry is in '{$lockedEntry->status}' status.",
                ]);
            }

            $lockedPrior = FpoWeightment::where('id', $prior->id)->lockForUpdate()->firstOrFail();
            if (! $lockedPrior->is_accepted) {
                throw ValidationException::withMessages([
                    'original_weightment_id' => 'Cannot reweigh a measurement that has already been superseded.',
                ]);
            }

            // Mark prior measurement as superseded
            $lockedPrior->update(['is_accepted' => false]);

            $record = FpoWeightment::create([
                'weightment_number' => $weightmentNumber,
                'fpo_gate_entry_id' => $lockedEntry->id,
                'fpo_gate_entry_item_id' => $lockedPrior->fpo_gate_entry_item_id,
                'sequence_number' => $lockedPrior->sequence_number + 1,
                'gross_weight' => $gross,
                'tare_weight' => $tare,
                'net_weight' => $net,
                'unit' => $validated['unit'],
                'weighbridge_reference' => $validated['weighbridge_reference'] ?? $lockedPrior->weighbridge_reference,
                'operator_name' => $validated['operator_name'],
                'measurement_method' => $validated['measurement_method'],
                'is_manual_entry' => $isManual,
                'discrepancy_flag' => $hasDiscrepancy,
                'discrepancy_percentage' => $discrepancyPercentage,
                'discrepancy_reason' => $hasDiscrepancy ? "Variance of {$discrepancyPercentage}% exceeds allowable tolerance of {$tolerancePercent}%" : null,
                'discrepancy_resolved' => false,
                'is_accepted' => true,
                'reweighment_of_id' => $lockedPrior->id,
                'notes' => "Reweighment: {$validated['reweighment_reason']}",
                'created_by' => $user->id,
                'measured_at' => now(),
            ]);

            if ($hasDiscrepancy) {
                $hasOpenDisc = $lockedEntry->exceptions()
                    ->where('exception_type', FpoOperationalException::TYPE_WEIGHT_DISCREPANCY)
                    ->whereIn('status', [FpoOperationalException::STATUS_OPEN, 'under_review', FpoOperationalException::STATUS_REOPENED])
                    ->exists();

                if (! $hasOpenDisc) {
                    FpoOperationalException::create([
                        'exception_number' => 'EXC-'.date('Ymd').'-'.rand(1000, 9999),
                        'fpo_organization_id' => $lockedEntry->fpo_organization_id,
                        'fpo_gate_entry_id' => $lockedEntry->id,
                        'exception_type' => FpoOperationalException::TYPE_WEIGHT_DISCREPANCY,
                        'severity' => FpoOperationalException::SEVERITY_CRITICAL,
                        'title' => "Reweigh discrepancy of {$discrepancyPercentage}%",
                        'description' => "Measured {$net} {$validated['unit']} vs Declared {$lockedEntry->declared_quantity} {$lockedEntry->declared_unit}.",
                        'status' => FpoOperationalException::STATUS_OPEN,
                        'created_by' => $user->id,
                    ]);
                }
            }

            // Update item net weight
            if ($prior->fpo_gate_entry_item_id) {
                FpoGateEntryItem::where('id', $prior->fpo_gate_entry_item_id)->update([
                    'measured_net_quantity' => $net,
                ]);
            }

            FpoOperationAuditLog::log(
                fpoOrgId: $entry->fpo_organization_id,
                gateEntryId: $entry->id,
                entityType: 'weightment',
                entityId: $record->id,
                action: 'reweighed',
                actor: $user,
                fromState: "Seq {$prior->sequence_number}",
                toState: "Seq {$record->sequence_number}",
                reason: $validated['reweighment_reason'],
                metadata: [
                    'superseded_weightment_id' => $prior->id,
                    'prior_net' => "{$prior->net_weight} {$prior->unit}",
                    'new_net' => "{$net} {$validated['unit']}",
                ]
            );

            return $record;
        });

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', "Reweighment #{$newWeightment->weightment_number} completed. Prior measurement preserved in audit history.");
    }

    /**
     * Resolve weight discrepancy with authorized explanation or override.
     */
    public function resolveDiscrepancy(Request $request, FpoGateEntry $entry, FpoWeightment $weightment)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        if ($user->isSuspended()) {
            abort(403, 'Your account is suspended.');
        }

        $this->authorize('update', $entry);

        if ((int) $weightment->fpo_gate_entry_id !== (int) $entry->id) {
            abort(404);
        }

        $validated = $request->validate([
            'resolution_reason' => 'required|string|max:500',
        ]);

        \App\Support\SqliteSerializedWrite::run(function () use ($weightment, $entry, $validated, $user) {
            $lockedUser = \App\Models\User::whereKey($user->id)->firstOrFail();
            if (! $lockedUser->isActive()) {
                abort(403, 'Your account is not active.');
            }

            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();
            $orgApproved = \App\Models\FpoOrganization::where('id', $lockedEntry->fpo_organization_id)
                ->where('verification_status', \App\Models\FpoOrganization::STATUS_APPROVED)
                ->exists();
            if (! $orgApproved) {
                abort(403, 'FPO organization is not approved or is suspended.');
            }

            if (! $lockedUser->isAdmin()) {
                $isActiveAuthorized = $lockedUser->fpoOrganizations()
                    ->where('fpo_organizations.id', $lockedEntry->fpo_organization_id)
                    ->where('fpo_organizations.verification_status', \App\Models\FpoOrganization::STATUS_APPROVED)
                    ->wherePivotIn('role_in_fpo', \App\Policies\FpoGateEntryPolicy::OPERATOR_ROLES)
                    ->exists();

                if (! $isActiveAuthorized) {
                    abort(403, 'Unauthorized or suspended FPO membership for discrepancy resolution.');
                }
            }

            $lockedWeightment = FpoWeightment::where('id', $weightment->id)->lockForUpdate()->firstOrFail();
            if ((int) $lockedWeightment->fpo_gate_entry_id !== (int) $lockedEntry->id) {
                abort(404);
            }

            if (! $lockedWeightment->discrepancy_flag || ! $lockedWeightment->is_accepted) {
                throw ValidationException::withMessages([
                    'resolution_reason' => 'Only active weighment records with an open discrepancy can be resolved.',
                ]);
            }

            if ($lockedWeightment->discrepancy_resolved) {
                throw ValidationException::withMessages([
                    'resolution_reason' => 'This weight discrepancy has already been resolved.',
                ]);
            }

            if ((int) $lockedWeightment->created_by === (int) $lockedUser->id) {
                abort(403, 'Separation of duties: the weighment recorder cannot resolve their own weight discrepancy.');
            }

            $exceptions = $lockedEntry->exceptions()
                ->where('exception_type', FpoOperationalException::TYPE_WEIGHT_DISCREPANCY)
                ->whereIn('status', [FpoOperationalException::STATUS_OPEN, 'under_review', FpoOperationalException::STATUS_REOPENED])
                ->lockForUpdate()
                ->get();

            foreach ($exceptions as $exception) {
                if ((int) $exception->created_by === (int) $lockedUser->id) {
                    abort(403, 'Separation of duties: the exception creator cannot resolve their own discrepancy exception.');
                }
            }

            $lockedWeightment->update([
                'discrepancy_resolved' => true,
                'discrepancy_resolved_by' => $lockedUser->id,
                'discrepancy_resolution_notes' => $validated['resolution_reason'],
            ]);

            foreach ($exceptions as $exception) {
                $previousExceptionStatus = $exception->status;
                $exception->update([
                    'status' => FpoOperationalException::STATUS_RESOLVED,
                    'resolution_action' => 'Authorized discrepancy override approved.',
                    'resolution_reason' => $validated['resolution_reason'],
                    'resolved_by' => $lockedUser->id,
                    'resolved_at' => now(),
                ]);

                FpoOperationAuditLog::log(
                    fpoOrgId: $lockedEntry->fpo_organization_id,
                    gateEntryId: $lockedEntry->id,
                    entityType: 'exception',
                    entityId: $exception->id,
                    action: 'resolved',
                    actor: $lockedUser,
                    fromState: $previousExceptionStatus,
                    toState: FpoOperationalException::STATUS_RESOLVED,
                    reason: $validated['resolution_reason']
                );
            }

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedEntry->fpo_organization_id,
                gateEntryId: $lockedEntry->id,
                entityType: 'weightment',
                entityId: $lockedWeightment->id,
                action: 'discrepancy_resolved',
                actor: $lockedUser,
                fromState: 'discrepancy_open',
                toState: 'discrepancy_resolved',
                reason: $validated['resolution_reason']
            );
        });

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', 'Weight discrepancy has been resolved and approved.');
    }

    /**
     * Printable weighbridge slip.
     */
    public function printSlip(FpoGateEntry $entry, FpoWeightment $weightment)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $this->authorize('view', $entry);

        if ((int) $weightment->fpo_gate_entry_id !== (int) $entry->id) {
            abort(404);
        }

        $entry->load(['fpoOrganization', 'farmer', 'sourceProduceLot', 'purchaseOrder']);
        $weightment->load(['gateEntryItem', 'originalWeightment', 'resolver', 'creator']);

        return view('pages.fpo-weightment-slip', compact('entry', 'weightment', 'user'));
    }
}

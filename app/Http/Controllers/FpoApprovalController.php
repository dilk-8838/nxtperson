<?php

namespace App\Http\Controllers;

use App\Models\FpoGateEntry;
use App\Models\FpoOperationalException;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoQualityApproval;
use App\Models\FpoWeightment;
use App\Notifications\QualityDecisionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FpoApprovalController extends Controller
{
    /**
     * Authorized quality approval, partial acceptance, or rejection sign-off.
     */
    public function approve(Request $request, FpoGateEntry $entry)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        $this->authorize('approveQuality', $entry);

        if (! in_array($entry->status, [
            FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL,
            FpoGateEntry::STATUS_TESTING_IN_PROGRESS,
            FpoGateEntry::STATUS_ON_HOLD,
            FpoGateEntry::STATUS_QUARANTINED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => "Gate Entry #{$entry->entry_number} cannot be approved/decided from '{$entry->status}' status.",
            ]);
        }

        $validated = $request->validate([
            'decision' => 'required|string|in:approved,rejected,partially_accepted,quarantined',
            'assigned_grade' => 'nullable|string|in:Good,Intermediate,Bad,Grade A,Grade B,Commercial Grade',
            'accepted_quantity' => 'nullable|numeric|min:0|max:1000000',
            'rejected_quantity' => 'nullable|numeric|min:0|max:1000000',
            'quarantined_quantity' => 'nullable|numeric|min:0|max:1000000',
            'notes' => 'nullable|string|max:1000',
            'rejection_reason' => 'nullable|required_if:decision,rejected|string|max:1000',
            'signature_attestation' => 'nullable|string|max:500',
        ]);

        $approvalNumber = 'APR-'.date('Ymd').'-'.rand(1000, 9999);
        $userRoleInFpo = $user->fpoMemberships()
            ->where('fpo_organization_id', $entry->fpo_organization_id)
            ->value('role_in_fpo') ?? ($user->isAdmin() ? 'Platform Administrator' : 'Quality Officer');

        $signatureText = $validated['signature_attestation']
            ?? "Digitally attested and authorized by {$user->name} ({$userRoleInFpo}) on ".now()->toDayDateTimeString();

        $approval = \App\Support\SqliteSerializedWrite::run(function () use (
            $entry,
            $approvalNumber,
            $validated,
            $userRoleInFpo,
            $signatureText,
            $user
        ) {
            $lockedEntry = FpoGateEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();

            $unresolvedDiscrepancy = $lockedEntry->exceptions()
                ->where('exception_type', FpoOperationalException::TYPE_WEIGHT_DISCREPANCY)
                ->whereIn('status', ['open', 'under_review', FpoOperationalException::STATUS_REOPENED])
                ->exists()
                || $lockedEntry->weightments()
                    ->where('discrepancy_flag', true)
                    ->where('discrepancy_resolved', false)
                    ->exists();

            if ($unresolvedDiscrepancy && in_array($validated['decision'], [
                FpoQualityApproval::DECISION_APPROVED,
                FpoQualityApproval::DECISION_PARTIALLY_ACCEPTED,
            ], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Cannot approve delivery with an open weight discrepancy. The discrepancy must be resolved or overridden by an authorized officer first.',
                ]);
            }

            $acceptedWeightment = $lockedEntry->acceptedWeightment;
            $totalMeasuredKg = $acceptedWeightment
                ? FpoWeightment::convertToKg((float) $acceptedWeightment->net_weight, $acceptedWeightment->unit)
                : FpoWeightment::convertToKg((float) $lockedEntry->declared_quantity, $lockedEntry->declared_unit);

            $decision = $validated['decision'];
            $acceptedKg = 0.0;
            $rejectedKg = 0.0;
            $quarantinedKg = 0.0;

            if ($decision === FpoQualityApproval::DECISION_APPROVED) {
                $acceptedKg = $totalMeasuredKg;
                $rejectedKg = 0.0;
            } elseif ($decision === FpoQualityApproval::DECISION_REJECTED) {
                $acceptedKg = 0.0;
                $rejectedKg = $totalMeasuredKg;
            } elseif ($decision === FpoQualityApproval::DECISION_QUARANTINED) {
                $acceptedKg = 0.0;
                $quarantinedKg = $totalMeasuredKg;
            } elseif ($decision === FpoQualityApproval::DECISION_PARTIALLY_ACCEPTED) {
                $acceptedKg = (float) ($validated['accepted_quantity'] ?? 0);
                $rejectedKg = (float) ($validated['rejected_quantity'] ?? 0);
                $quarantinedKg = (float) ($validated['quarantined_quantity'] ?? 0);
                $totalSplitKg = round($acceptedKg + $rejectedKg + $quarantinedKg, 2);

                if ($totalSplitKg <= 0) {
                    throw ValidationException::withMessages([
                        'accepted_quantity' => 'For partial acceptance, please specify the accepted and rejected quantities.',
                    ]);
                }

                if ($totalSplitKg > $totalMeasuredKg + 0.01) {
                    throw ValidationException::withMessages([
                        'accepted_quantity' => "Accepted + Rejected + Quarantined ({$totalSplitKg} kg) cannot exceed measured net weight ({$totalMeasuredKg} kg).",
                    ]);
                }
            }
            if (! in_array($lockedEntry->status, [
                FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL,
                FpoGateEntry::STATUS_TESTING_IN_PROGRESS,
                FpoGateEntry::STATUS_ON_HOLD,
                FpoGateEntry::STATUS_QUARANTINED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => "Gate Entry #{$lockedEntry->entry_number} has already transitioned to '{$lockedEntry->status}'.",
                ]);
            }
            $previousStatus = $lockedEntry->status;

            $record = FpoQualityApproval::create([
                'approval_number' => $approvalNumber,
                'fpo_gate_entry_id' => $lockedEntry->id,
                'fpo_gate_entry_item_id' => null,
                'approver_id' => $user->id,
                'approver_name' => $user->name,
                'approver_role' => $userRoleInFpo,
                'decision' => $decision,
                'decision_at' => now(),
                'accepted_quantity' => $acceptedKg,
                'rejected_quantity' => $rejectedKg,
                'quarantined_quantity' => $quarantinedKg,
                'assigned_grade' => $validated['assigned_grade'] ?? 'Good',
                'notes' => $validated['notes'] ?? null,
                'rejection_reason' => $validated['rejection_reason'] ?? null,
                'signature_attestation' => $signatureText,
            ]);

            // Update Gate Entry Status
            $entryStatus = match ($decision) {
                FpoQualityApproval::DECISION_APPROVED => FpoGateEntry::STATUS_APPROVED,
                FpoQualityApproval::DECISION_REJECTED => FpoGateEntry::STATUS_REJECTED,
                FpoQualityApproval::DECISION_PARTIALLY_ACCEPTED => FpoGateEntry::STATUS_PARTIALLY_ACCEPTED,
                FpoQualityApproval::DECISION_QUARANTINED => FpoGateEntry::STATUS_QUARANTINED,
            };

            $lockedEntry->status = $entryStatus;
            $lockedEntry->save();

            // Update Line Items
            foreach ($lockedEntry->items as $item) {
                $item->update([
                    'accepted_quantity' => $acceptedKg,
                    'rejected_quantity' => $rejectedKg,
                    'quarantined_quantity' => $quarantinedKg,
                    'assigned_grade' => $record->assigned_grade,
                    'status' => $entryStatus,
                ]);
            }

            // If rejected, create an operational exception for audit & tracking
            if ($decision === FpoQualityApproval::DECISION_REJECTED) {
                FpoOperationalException::create([
                    'exception_number' => 'EXC-'.date('Ymd').'-'.rand(1000, 9999),
                    'fpo_organization_id' => $lockedEntry->fpo_organization_id,
                    'fpo_gate_entry_id' => $lockedEntry->id,
                    'exception_type' => FpoOperationalException::TYPE_QUALITY_FAILURE,
                    'severity' => FpoOperationalException::SEVERITY_CRITICAL,
                    'title' => "Delivery #{$lockedEntry->entry_number} rejected on quality inspection",
                    'description' => "Produce failed inspection criteria. Rejection Reason: {$record->rejection_reason}",
                    'status' => FpoOperationalException::STATUS_OPEN,
                    'created_by' => $user->id,
                ]);
            }

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedEntry->fpo_organization_id,
                gateEntryId: $lockedEntry->id,
                entityType: 'approval',
                entityId: $record->id,
                action: 'approved',
                actor: $user,
                fromState: $previousStatus,
                toState: $entryStatus,
                reason: "Quality sign-off: {$decision}. Accepted: {$acceptedKg} kg, Rejected: {$rejectedKg} kg. Grade: {$record->assigned_grade}.",
                metadata: [
                    'signature_attestation' => $signatureText,
                ]
            );

            DB::afterCommit(function () use ($lockedEntry, $record): void {
                if ($lockedEntry->farmer) {
                    $lockedEntry->farmer->notify(new QualityDecisionNotification($lockedEntry, $record));
                }
            });

            return $record;
        });

        return redirect()->route('fpo.gate-entries.show', $entry->id)
            ->with('success', "Quality decision recorded: {$approval->decision} (Ref: #{$approval->approval_number}).");
    }
}

<?php

namespace App\Services;

use App\Models\DeliveryEvidence;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\ProduceReservationVerification;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\WarehouseCompartment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProduceReservationVerificationService
{
    public function __construct(
        protected InventoryLedgerService $ledgerService
    ) {}

    /**
     * Independently verify reservation delivery evidence and fulfill only accepted quantities.
     *
     * @param  array<string, mixed>  $data
     */
    public function verifyDelivery(
        ProduceReservation $reservation,
        DeliveryEvidence $evidence,
        User $verifier,
        array $data,
        string $idempotencyKey
    ): ProduceReservationVerification {
        return DB::transaction(function () use ($reservation, $evidence, $verifier, $data, $idempotencyKey): ProduceReservationVerification {
            $existing = ProduceReservationVerification::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                if (
                    (int) $existing->produce_reservation_id !== (int) $reservation->id
                    || (int) $existing->delivery_evidence_id !== (int) $evidence->id
                ) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => ['Idempotency key has already been used for a different reservation verification.'],
                    ]);
                }

                return $existing;
            }

            $lockedRes = ProduceReservation::with('lot')->where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($lockedRes->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'reservation' => ["Only confirmed reservations can be verified (current status: {$lockedRes->status})."],
                ]);
            }

            if (
                $evidence->transaction_type !== ProduceReservation::class
                || (int) $evidence->transaction_id !== (int) $lockedRes->id
            ) {
                throw ValidationException::withMessages([
                    'delivery_evidence_id' => ['Delivery evidence does not belong to this ProduceReservation.'],
                ]);
            }

            $isBuyer = (int) $verifier->id === (int) $lockedRes->buyer_id;
            $isFarmer = $lockedRes->lot && (int) $verifier->id === (int) $lockedRes->lot->farmer_id;
            if (! $isBuyer && ! $isFarmer && ! $verifier->isAdmin()) {
                throw ValidationException::withMessages([
                    'verifier' => ['You are not authorized to verify delivery for this reservation.'],
                ]);
            }

            if ((int) $verifier->id === (int) $evidence->uploaded_by) {
                throw ValidationException::withMessages([
                    'verifier' => ['Separation of duties: the user who uploaded delivery evidence cannot verify it.'],
                ]);
            }

            $acceptedKg = round((float) ($data['accepted_quantity_kg'] ?? 0), 2);
            $rejectedKg = round((float) ($data['rejected_quantity_kg'] ?? 0), 2);
            $quarantinedKg = round((float) ($data['quarantined_quantity_kg'] ?? 0), 2);
            $totalStepKg = round($acceptedKg + $rejectedKg + $quarantinedKg, 2);

            if ($acceptedKg < 0 || $rejectedKg < 0 || $quarantinedKg < 0 || $totalStepKg <= 0) {
                throw ValidationException::withMessages([
                    'accepted_quantity_kg' => ['Verified quantities must be non-negative and sum to a positive weight.'],
                ]);
            }

            $alreadyVerifiedKg = round(
                (float) $lockedRes->accepted_quantity_kg
                + (float) $lockedRes->rejected_quantity_kg
                + (float) $lockedRes->quarantined_quantity_kg,
                2
            );

            if (($alreadyVerifiedKg + $totalStepKg) > ((float) $lockedRes->quantity_kg + 0.01)) {
                throw ValidationException::withMessages([
                    'accepted_quantity_kg' => ['Verified quantities exceed the remaining reserved quantity for this reservation.'],
                ]);
            }

            $outcome = match (true) {
                $acceptedKg > 0 && $rejectedKg == 0.0 && $quarantinedKg == 0.0 => ProduceReservationVerification::OUTCOME_ACCEPTED,
                $acceptedKg == 0.0 && $quarantinedKg > 0 => ProduceReservationVerification::OUTCOME_QUARANTINED,
                $acceptedKg == 0.0 && $rejectedKg > 0 => ProduceReservationVerification::OUTCOME_REJECTED,
                default => ProduceReservationVerification::OUTCOME_PARTIALLY_ACCEPTED,
            };

            $lot = ProduceLot::where('id', $lockedRes->produce_lot_id)->lockForUpdate()->firstOrFail();
            $linkedPo = PurchaseOrder::where('produce_reservation_id', $lockedRes->id)->lockForUpdate()->first();

            // Move only verified accepted quantity to sold_quantity_kg (without double-counting any linked PO dispatch).
            $releaseFromReserved = min((float) $lot->reserved_quantity_kg, $totalStepKg);
            $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $releaseFromReserved, 2));

            if ($acceptedKg > 0) {
                $alreadyMovedByPo = $linkedPo ? min((float) $linkedPo->dispatched_quantity, $acceptedKg) : 0.0;
                $netSoldIncrement = max(0.0, round($acceptedKg - $alreadyMovedByPo, 2));
                $lot->sold_quantity_kg = round((float) $lot->sold_quantity_kg + $netSoldIncrement, 2);
            }
            $lot->save();

            // If quarantined stock is routed to a quarantine compartment, record intake in the physical ledger.
            if ($quarantinedKg > 0 && ! empty($data['quarantine_compartment_id'])) {
                $quarComp = WarehouseCompartment::findOrFail((int) $data['quarantine_compartment_id']);
                $this->ledgerService->recordReturnIntake(
                    quarantineCompartment: $quarComp,
                    produceLotId: $lot->id,
                    commodityName: $lot->variety ?: $lot->crop_slug,
                    assignedGrade: $lot->approved_grade,
                    unit: 'kg',
                    ownerType: 'user',
                    ownerId: $lockedRes->buyer_id,
                    quantity: $quarantinedKg,
                    actor: $verifier,
                    returnId: $lockedRes->id,
                    idempotencyKey: "res_quar:{$lockedRes->id}:{$idempotencyKey}",
                    notes: "Quarantined reservation delivery #{$lockedRes->reservation_number}"
                );
            }

            $verification = ProduceReservationVerification::create([
                'produce_reservation_id' => $lockedRes->id,
                'delivery_evidence_id' => $evidence->id,
                'submitted_by' => $evidence->uploaded_by,
                'verified_by' => $verifier->id,
                'idempotency_key' => $idempotencyKey,
                'accepted_quantity_kg' => $acceptedKg,
                'rejected_quantity_kg' => $rejectedKg,
                'quarantined_quantity_kg' => $quarantinedKg,
                'verification_outcome' => $outcome,
                'notes' => $data['notes'] ?? null,
                'verified_at' => now(),
            ]);

            $newAccepted = round((float) $lockedRes->accepted_quantity_kg + $acceptedKg, 2);
            $newRejected = round((float) $lockedRes->rejected_quantity_kg + $rejectedKg, 2);
            $newQuarantined = round((float) $lockedRes->quarantined_quantity_kg + $quarantinedKg, 2);
            $newTotal = round($newAccepted + $newRejected + $newQuarantined, 2);

            $newStatus = $lockedRes->status;
            $fulfilledAt = $lockedRes->fulfilled_at;
            if ($newTotal + 0.01 >= (float) $lockedRes->quantity_kg) {
                if ($newAccepted > 0) {
                    $newStatus = 'fulfilled';
                    $fulfilledAt = now();
                } else {
                    $newStatus = 'cancelled';
                }
            }

            $lockedRes->update([
                'accepted_quantity_kg' => $newAccepted,
                'rejected_quantity_kg' => $newRejected,
                'quarantined_quantity_kg' => $newQuarantined,
                'status' => $newStatus,
                'fulfilled_at' => $fulfilledAt,
            ]);

            Log::info('audit.reservation.delivery_verified', [
                'reservation_id' => $lockedRes->id,
                'verification_id' => $verification->id,
                'submitted_by' => $evidence->uploaded_by,
                'verified_by' => $verifier->id,
                'accepted_kg' => $acceptedKg,
                'rejected_kg' => $rejectedKg,
                'quarantined_kg' => $quarantinedKg,
                'new_status' => $newStatus,
            ]);

            return $verification;
        });
    }
}

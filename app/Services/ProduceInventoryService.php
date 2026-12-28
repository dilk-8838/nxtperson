<?php

namespace App\Services;

use App\Models\FpoCollectiveListing;
use App\Models\FpoMemberAggregation;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProduceInventoryService
{
    public const KG_PER_QUINTAL = 100.0;

    public const KG_PER_MT = 1000.0;

    /**
     * Convert a quantity in a given unit into canonical kilograms.
     */
    public function toCanonicalKg(float $quantity, string $unit, ?float $declaredNetWeightPerUnitKg = null): float
    {
        $normalized = strtolower(trim($unit));

        return match ($normalized) {
            'kg', 'kilogram', 'kilograms' => round($quantity, 4),
            'qtl', 'quintal', 'quintals' => round($quantity * self::KG_PER_QUINTAL, 4),
            'mt', 'tonne', 'tonnes', 'metric_tonne', 'metric_tonnes' => round($quantity * self::KG_PER_MT, 4),
            'bag', 'bags', 'crate', 'crates', 'box', 'boxes', 'unit', 'units' => $this->convertPackageToKg($quantity, $normalized, $declaredNetWeightPerUnitKg),
            default => throw ValidationException::withMessages([
                'unit' => ["Unsupported unit of measure '{$unit}' for canonical kilogram conversion."],
            ]),
        };
    }

    protected function convertPackageToKg(float $quantity, string $unit, ?float $declaredNetWeightPerUnitKg): float
    {
        if ($declaredNetWeightPerUnitKg === null || $declaredNetWeightPerUnitKg <= 0) {
            throw ValidationException::withMessages([
                'declared_net_weight_per_unit_kg' => ["Package unit '{$unit}' requires a positive declared net weight per unit in kg."],
            ]);
        }

        return round($quantity * $declaredNetWeightPerUnitKg, 4);
    }

    /**
     * Build frozen conversion rules snapshot for a Purchase Order.
     *
     * @return array<string, mixed>
     */
    public function buildConversionSnapshot(string $unit, ?float $declaredNetWeightPerUnitKg = null): array
    {
        return [
            'canonical_unit' => 'kg',
            'kg_per_quintal' => self::KG_PER_QUINTAL,
            'kg_per_mt' => self::KG_PER_MT,
            'ordered_unit' => strtolower(trim($unit)),
            'declared_net_weight_per_unit_kg' => $declaredNetWeightPerUnitKg,
            'frozen_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Atomically reserve stock from a ProduceLot, Product, or FpoCollectiveListing.
     */
    public function reserveStock(?int $produceLotId, ?int $productId, ?int $fpoCollectiveListingId, float $quantity, string $errorKey = 'quantity'): void
    {
        if ($quantity <= 0) {
            return;
        }

        if ($produceLotId !== null) {
            $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->firstOrFail();
            if ((float) $lot->available_quantity_kg < $quantity) {
                throw ValidationException::withMessages([
                    $errorKey => ["Produce Lot #{$lot->lot_number} has insufficient available stock ({$lot->available_quantity_kg} kg available, {$quantity} kg required)."],
                ]);
            }

            $lot->available_quantity_kg = max(0, round((float) $lot->available_quantity_kg - $quantity, 2));
            $lot->reserved_quantity_kg = round((float) $lot->reserved_quantity_kg + $quantity, 2);
            $lot->status = $lot->available_quantity_kg <= 0.001
                ? ProduceLot::STATUS_SOLD_OUT
                : ProduceLot::STATUS_PARTIALLY_SOLD;

            if ($lot->available_quantity_kg <= 0.001) {
                $lot->available_quantity_kg = 0;
            }

            $lot->save();
        } elseif ($productId !== null) {
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();
            if ((float) $product->stock_quantity < $quantity) {
                throw ValidationException::withMessages([
                    $errorKey => ["Product '{$product->name}' has insufficient inventory ({$product->stock_quantity} available, {$quantity} requested)."],
                ]);
            }

            $product->stock_quantity = max(0, round((float) $product->stock_quantity - $quantity, 2));
            if ($product->stock_quantity <= 0) {
                $product->stock_quantity = 0;
                $product->is_available = false;
            }
            $product->save();
        } elseif ($fpoCollectiveListingId !== null) {
            $listing = FpoCollectiveListing::where('id', $fpoCollectiveListingId)->lockForUpdate()->firstOrFail();
            if ((float) $listing->available_quantity_kg < $quantity) {
                throw ValidationException::withMessages([
                    $errorKey => ["FPO Bulk Listing #{$listing->listing_number} has insufficient volume ({$listing->available_quantity_kg} kg available, {$quantity} kg required)."],
                ]);
            }

            $listing->available_quantity_kg = max(0, round((float) $listing->available_quantity_kg - $quantity, 2));
            $listing->reserved_quantity_kg = round((float) $listing->reserved_quantity_kg + $quantity, 2);
            $listing->status = $listing->available_quantity_kg <= 0.001
                ? FpoCollectiveListing::STATUS_SOLD_OUT
                : FpoCollectiveListing::STATUS_PARTIALLY_SOLD;

            if ($listing->available_quantity_kg <= 0.001) {
                $listing->available_quantity_kg = 0;
            }

            $listing->save();
        }
    }

    /**
     * Atomically release undispatched reserved stock back to available inventory.
     */
    public function releaseStock(?int $produceLotId, ?int $productId, ?int $fpoCollectiveListingId, float $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        if ($produceLotId !== null) {
            $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->first();
            if ($lot) {
                $releaseQty = min((float) $lot->reserved_quantity_kg, $quantity);
                if ($releaseQty <= 0) {
                    return;
                }
                $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $releaseQty, 2));
                $lot->available_quantity_kg = round((float) $lot->available_quantity_kg + $releaseQty, 2);
                $lot->status = ($lot->reserved_quantity_kg > 0.001 || $lot->sold_quantity_kg > 0.001)
                    ? ProduceLot::STATUS_PARTIALLY_SOLD
                    : ProduceLot::STATUS_INVENTORY_AVAILABLE;
                $lot->save();
            }
        } elseif ($productId !== null) {
            $product = Product::where('id', $productId)->lockForUpdate()->first();
            if ($product) {
                $product->stock_quantity = round((float) $product->stock_quantity + $quantity, 2);
                $product->is_available = true;
                $product->save();
            }
        } elseif ($fpoCollectiveListingId !== null) {
            $listing = FpoCollectiveListing::where('id', $fpoCollectiveListingId)->lockForUpdate()->first();
            if ($listing) {
                $releaseQty = min((float) $listing->reserved_quantity_kg, $quantity);
                if ($releaseQty <= 0) {
                    return;
                }
                $listing->reserved_quantity_kg = max(0, round((float) $listing->reserved_quantity_kg - $releaseQty, 2));
                $listing->available_quantity_kg = round((float) $listing->available_quantity_kg + $releaseQty, 2);
                $listing->status = ($listing->reserved_quantity_kg > 0.001 || $listing->sold_quantity_kg > 0.001)
                    ? FpoCollectiveListing::STATUS_PARTIALLY_SOLD
                    : FpoCollectiveListing::STATUS_PUBLISHED;
                $listing->save();
            }
        }
    }

    /**
     * Atomically post verified gate-entry intake into a ProduceLot or FpoCollectiveListing.
     *
     * @return array{before_kg: float, after_kg: float}
     */
    public function postIntakeStock(?int $produceLotId, ?int $fpoCollectiveListingId, float $acceptedQtyKg): array
    {
        $sourceBeforeKg = 0.0;
        $sourceAfterKg = 0.0;

        if ($produceLotId !== null) {
            $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->firstOrFail();
            $sourceBeforeKg = (float) $lot->available_quantity_kg;

            $lot->confirmed_quantity_kg = round((float) $lot->confirmed_quantity_kg + $acceptedQtyKg, 2);
            $lot->available_quantity_kg = round((float) $lot->available_quantity_kg + $acceptedQtyKg, 2);

            if (in_array($lot->status, [
                ProduceLot::STATUS_APPROVED_FOR_PROCUREMENT,
                ProduceLot::STATUS_PURCHASE_CONFIRMED,
                ProduceLot::STATUS_DRAFT,
                ProduceLot::STATUS_SUBMITTED,
            ], true)) {
                $lot->status = ProduceLot::STATUS_INVENTORY_AVAILABLE;
            }

            $lot->save();
            $sourceAfterKg = (float) $lot->available_quantity_kg;
        } elseif ($fpoCollectiveListingId !== null) {
            $collective = FpoCollectiveListing::where('id', $fpoCollectiveListingId)->lockForUpdate()->firstOrFail();
            $sourceBeforeKg = (float) $collective->available_quantity_kg;

            $collective->total_aggregated_quantity_kg = round((float) $collective->total_aggregated_quantity_kg + $acceptedQtyKg, 2);
            $collective->available_quantity_kg = round((float) $collective->available_quantity_kg + $acceptedQtyKg, 2);
            if ($collective->status === FpoCollectiveListing::STATUS_DRAFT) {
                $collective->status = FpoCollectiveListing::STATUS_PUBLISHED;
            }

            $collective->save();
            $sourceAfterKg = (float) $collective->available_quantity_kg;
        }

        return ['before_kg' => $sourceBeforeKg, 'after_kg' => $sourceAfterKg];
    }

    /**
     * Atomically reverse a previously posted intake from a ProduceLot or FpoCollectiveListing.
     */
    public function reverseIntakeStock(?int $produceLotId, ?int $fpoCollectiveListingId, float $reversedQtyKg): void
    {
        if ($produceLotId !== null) {
            $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->first();
            if ($lot) {
                if ((float) $lot->available_quantity_kg + 0.001 < $reversedQtyKg) {
                    throw ValidationException::withMessages([
                        'reversal' => 'Cannot reverse intake posting: posted stock has already been reserved or sold.',
                    ]);
                }
                $lot->available_quantity_kg = max(0, round((float) $lot->available_quantity_kg - $reversedQtyKg, 2));
                $lot->confirmed_quantity_kg = max(0, round((float) $lot->confirmed_quantity_kg - $reversedQtyKg, 2));
                $lot->save();
            }
        } elseif ($fpoCollectiveListingId !== null) {
            $collective = FpoCollectiveListing::where('id', $fpoCollectiveListingId)->lockForUpdate()->first();
            if ($collective) {
                if ((float) $collective->available_quantity_kg + 0.001 < $reversedQtyKg) {
                    throw ValidationException::withMessages([
                        'reversal' => 'Cannot reverse intake posting: collective stock has already been reserved or sold.',
                    ]);
                }
                $collective->available_quantity_kg = max(0, round((float) $collective->available_quantity_kg - $reversedQtyKg, 2));
                $collective->total_aggregated_quantity_kg = max(0, round((float) $collective->total_aggregated_quantity_kg - $reversedQtyKg, 2));
                $collective->save();
            }
        }
    }

    /**
     * Confirm procurement purchase quantity on a ProduceLot.
     */
    public function confirmPurchaseQuantity(ProduceLot $lot, float $confirmedKg, ?string $adminNotes = null): ProduceLot
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($lot, $confirmedKg, $adminNotes): ProduceLot {
            $locked = ProduceLot::where('id', $lot->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'confirmed_quantity_kg' => round($confirmedKg, 2),
                'status' => ProduceLot::STATUS_PURCHASE_CONFIRMED,
                'admin_notes' => $adminNotes ?? $locked->admin_notes,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Publish confirmed produce lot stock onto the commercial buyer marketplace.
     */
    public function publishProduceLot(ProduceLot $lot, float $salePricePerKg): ProduceLot
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($lot, $salePricePerKg): ProduceLot {
            $locked = ProduceLot::where('id', $lot->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ProduceLot::STATUS_PURCHASE_CONFIRMED, ProduceLot::STATUS_APPROVED_FOR_PROCUREMENT], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Lot must have approved procurement and confirmed purchase before stock publication.',
                ]);
            }

            $confirmedKg = (float) ($locked->confirmed_quantity_kg ?: $locked->quantity_in_kg);
            $reservedKg = (float) $locked->reserved_quantity_kg;
            $soldKg = (float) $locked->sold_quantity_kg;
            $aggregatedKg = (float) $locked->aggregated_quantity_kg;
            $availableKg = max(0.0, round($confirmedKg - $reservedKg - $soldKg - $aggregatedKg, 2));

            $computedStatus = $availableKg <= 0.001 && ($reservedKg > 0.001 || $soldKg > 0.001)
                ? ProduceLot::STATUS_SOLD_OUT
                : (($reservedKg > 0.001 || $soldKg > 0.001)
                    ? ProduceLot::STATUS_PARTIALLY_SOLD
                    : ProduceLot::STATUS_INVENTORY_AVAILABLE);

            $locked->update([
                'confirmed_quantity_kg' => $confirmedKg,
                'available_quantity_kg' => $availableKg,
                'reserved_quantity_kg' => $reservedKg,
                'sold_quantity_kg' => $soldKg,
                'buyer_sale_price_per_kg' => $salePricePerKg,
                'status' => $computedStatus,
                'published_at' => $locked->published_at ?? now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Transition a ProduceReservation and keep linked ProduceLot stock & PurchaseOrder consistent idempotently.
     */
    public function transitionReservationStatus(ProduceReservation $reservation, string $newStatus): ProduceReservation
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($reservation, $newStatus): ProduceReservation {
            $lockedRes = ProduceReservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();
            if ($lockedRes->status === $newStatus) {
                return $lockedRes;
            }

            if ($lockedRes->status === 'cancelled' && in_array($newStatus, ['confirmed', 'fulfilled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cancelled reservations cannot be reactivated or fulfilled without re-reserving stock.',
                ]);
            }

            $lot = ProduceLot::where('id', $lockedRes->produce_lot_id)->lockForUpdate()->firstOrFail();
            $linkedPo = PurchaseOrder::where('produce_reservation_id', $lockedRes->id)->lockForUpdate()->first();
            $qty = (float) $lockedRes->quantity_kg;

            if ($lockedRes->status === 'confirmed' && $newStatus === 'cancelled') {
                $poAlreadyTerminated = $linkedPo && in_array($linkedPo->status, [
                    PurchaseOrder::STATUS_CANCELLED,
                    PurchaseOrder::STATUS_REJECTED,
                    PurchaseOrder::STATUS_EXPIRED,
                ], true);

                if (! $poAlreadyTerminated) {
                    $undispatchedQty = $linkedPo
                        ? max(0.0, min($qty, round((float) $linkedPo->quantity - (float) $linkedPo->dispatched_quantity, 2)))
                        : $qty;
                    $releaseQty = min((float) $lot->reserved_quantity_kg, $undispatchedQty);

                    if ($releaseQty > 0) {
                        $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $releaseQty, 2));
                        $lot->available_quantity_kg = round((float) $lot->available_quantity_kg + $releaseQty, 2);
                        if ($lot->status === ProduceLot::STATUS_SOLD_OUT && $lot->available_quantity_kg > 0) {
                            $lot->status = ProduceLot::STATUS_PARTIALLY_SOLD;
                        }
                        $lot->save();
                    }

                    if ($linkedPo && $linkedPo->canBeCancelled()) {
                        $linkedPo->update([
                            'status' => PurchaseOrder::STATUS_CANCELLED,
                            'cancellation_reason' => 'Linked reservation cancelled by administrator.',
                        ]);
                    }
                }
            } elseif ($lockedRes->status === 'confirmed' && $newStatus === 'fulfilled') {
                $hasVerifiedEvidence = $lockedRes->verifications()->where('accepted_quantity_kg', '>', 0)->exists();
                $hasFullPoDispatch = $linkedPo && ((float) $linkedPo->dispatched_quantity + 0.01 >= (float) $lockedRes->quantity_kg);

                if (! $hasVerifiedEvidence && ! $hasFullPoDispatch) {
                    throw ValidationException::withMessages([
                        'status' => 'ProduceReservation cannot be fulfilled without verified delivery evidence or complete linked PO dispatch.',
                    ]);
                }

                $alreadyMoved = $linkedPo ? min($qty, (float) $linkedPo->dispatched_quantity) : 0.0;
                $remainingToMove = max(0.0, round($qty - $alreadyMoved, 2));
                $moveQty = min((float) $lot->reserved_quantity_kg, $remainingToMove);
                if ($moveQty > 0) {
                    $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $moveQty, 2));
                    $lot->sold_quantity_kg = round((float) $lot->sold_quantity_kg + $moveQty, 2);
                    $lot->save();
                }
            }

            $lockedRes->update(['status' => $newStatus]);

            return $lockedRes->fresh();
        });
    }

    /**
     * Commit an individual farmer's ProduceLot volume into an FPO collective listing.
     */
    public function commitLotToCollective(int $produceLotId, float $commitKg): ProduceLot
    {
        $lockedLot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->firstOrFail();

        $effectiveAvailableKg = ($lockedLot->available_quantity_kg > 0)
            ? (float) $lockedLot->available_quantity_kg
            : ((float) $lockedLot->quantity_in_kg - ((float) $lockedLot->reserved_quantity_kg + (float) $lockedLot->sold_quantity_kg + (float) $lockedLot->aggregated_quantity_kg));

        if ($effectiveAvailableKg < $commitKg) {
            throw ValidationException::withMessages([
                'contributions' => "Lot #{$lockedLot->lot_number} only has ".number_format($effectiveAvailableKg, 1).' kg uncommitted stock. Cannot aggregate '.number_format($commitKg, 1).' kg.',
            ]);
        }

        if ($lockedLot->available_quantity_kg > 0) {
            $lockedLot->available_quantity_kg = max(0, round((float) $lockedLot->available_quantity_kg - $commitKg, 2));
            if ($lockedLot->available_quantity_kg <= 0.001) {
                $lockedLot->available_quantity_kg = 0;
            }
        }

        $lockedLot->aggregated_quantity_kg = round((float) $lockedLot->aggregated_quantity_kg + $commitKg, 2);
        $lockedLot->reserved_quantity_kg = round((float) $lockedLot->reserved_quantity_kg + $commitKg, 2);
        $lockedLot->save();

        return $lockedLot;
    }

    /**
     * Restore commercial availability only after authorized physical return quarantine release.
     */
    public function releaseReturnedStockToCommercial(int $produceLotId, float $acceptedKg): void
    {
        if ($acceptedKg <= 0) {
            return;
        }

        $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->first();
        if (! $lot) {
            return;
        }

        $restorableKg = min((float) $lot->sold_quantity_kg, $acceptedKg);
        if ($restorableKg <= 0) {
            return;
        }

        $lot->sold_quantity_kg = max(0, round((float) $lot->sold_quantity_kg - $restorableKg, 2));
        $lot->available_quantity_kg = round((float) $lot->available_quantity_kg + $restorableKg, 2);
        if ($lot->status === ProduceLot::STATUS_SOLD_OUT && $lot->available_quantity_kg > 0) {
            $lot->status = ProduceLot::STATUS_PARTIALLY_SOLD;
        }
        $lot->save();
    }

    /**
     * Move dispatched reservation quantity into sold_quantity_kg when physical outbound dispatch occurs.
     */
    public function recordPhysicalDispatchCompletion(?int $produceLotId, ?int $fpoCollectiveListingId, float $dispatchedKg): void
    {
        if ($dispatchedKg <= 0) {
            return;
        }

        if ($produceLotId !== null) {
            $lot = ProduceLot::where('id', $produceLotId)->lockForUpdate()->first();
            if ($lot) {
                $moveQty = min((float) $lot->reserved_quantity_kg, $dispatchedKg);
                $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $moveQty, 2));
                $lot->sold_quantity_kg = round((float) $lot->sold_quantity_kg + $moveQty, 2);
                $lot->save();
            }
        } elseif ($fpoCollectiveListingId !== null) {
            $listing = FpoCollectiveListing::where('id', $fpoCollectiveListingId)->lockForUpdate()->first();
            if ($listing) {
                $moveQty = min((float) $listing->reserved_quantity_kg, $dispatchedKg);
                $listing->reserved_quantity_kg = max(0, round((float) $listing->reserved_quantity_kg - $moveQty, 2));
                $listing->sold_quantity_kg = round((float) $listing->sold_quantity_kg + $moveQty, 2);
                $listing->save();
            }
        }
    }

    /**
     * Atomically update a ProduceLot's quantity and attributes while enforcing locked committed-stock invariants.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateLotQuantity(ProduceLot $lot, array $validated, float $quantityInKg): ProduceLot
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($lot, $validated, $quantityInKg): ProduceLot {
            $lockedLot = ProduceLot::where('id', $lot->id)->lockForUpdate()->firstOrFail();
            $committedKg = round((float) $lockedLot->reserved_quantity_kg + (float) $lockedLot->sold_quantity_kg + (float) $lockedLot->aggregated_quantity_kg, 2);

            if ($quantityInKg < $committedKg) {
                throw ValidationException::withMessages([
                    'quantity' => 'Cannot reduce total quantity below currently committed/reserved stock ('.number_format($committedKg, 1).' kg).',
                ]);
            }

            $lockedLot->variety = $validated['variety'];
            $lockedLot->quantity = $validated['quantity'];
            $lockedLot->unit = $validated['unit'];
            $lockedLot->quantity_in_kg = $quantityInKg;
            $lockedLot->district = $validated['district'];
            $lockedLot->taluka = $validated['taluka'] ?? null;
            $lockedLot->pincode = $validated['pincode'];
            $lockedLot->harvest_date = $validated['harvest_date'];
            $lockedLot->expected_price_per_kg = $validated['expected_price_per_kg'] ?? null;
            $lockedLot->description = $validated['description'] ?? null;
            $lockedLot->farming_method = $validated['farming_method'];

            if (in_array($lockedLot->status, [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD, ProduceLot::STATUS_SOLD_OUT], true)) {
                $lockedLot->available_quantity_kg = max(0, round($quantityInKg - $committedKg, 2));
                $lockedLot->status = ($lockedLot->available_quantity_kg <= 0.001)
                    ? ProduceLot::STATUS_SOLD_OUT
                    : ((float) $lockedLot->reserved_quantity_kg > 0 || (float) $lockedLot->sold_quantity_kg > 0
                        ? ProduceLot::STATUS_PARTIALLY_SOLD
                        : ProduceLot::STATUS_INVENTORY_AVAILABLE);
            }

            $lockedLot->save();

            return $lockedLot->fresh();
        });
    }

    /**
     * Atomically withdraw an uncommitted ProduceLot without consuming reserved or aggregated stock.
     */
    public function withdrawProduceLot(ProduceLot $lot): ProduceLot
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($lot): ProduceLot {
            $lockedLot = ProduceLot::where('id', $lot->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedLot->reserved_quantity_kg > 0.001 || (float) $lockedLot->aggregated_quantity_kg > 0.001) {
                throw ValidationException::withMessages([
                    'lot' => 'Cannot withdraw Produce Lot with active buyer reservations or FPO collective commitments.',
                ]);
            }

            $lockedLot->available_quantity_kg = 0;
            $lockedLot->status = ProduceLot::STATUS_CANCELLED;
            $lockedLot->save();

            return $lockedLot->fresh();
        });
    }

    /**
     * Atomically withdraw an FPO collective listing and release uncommitted member aggregations.
     */
    public function withdrawCollectiveListing(FpoCollectiveListing $listing): FpoCollectiveListing
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($listing): FpoCollectiveListing {
            $lockedListing = FpoCollectiveListing::where('id', $listing->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedListing->reserved_quantity_kg > 0.001) {
                throw ValidationException::withMessages([
                    'listing' => 'Cannot withdraw collective listing while buyer reservations are active.',
                ]);
            }

            foreach ($lockedListing->memberAggregations()->lockForUpdate()->get() as $agg) {
                if ($agg->status === FpoMemberAggregation::STATUS_POOLED) {
                    $lot = ProduceLot::where('id', $agg->produce_lot_id)->lockForUpdate()->first();
                    if ($lot) {
                        $releasedKg = (float) $agg->committed_quantity_kg;
                        $actualAggRelease = min((float) $lot->aggregated_quantity_kg, $releasedKg);
                        $actualResRelease = min((float) $lot->reserved_quantity_kg, $releasedKg);

                        $lot->aggregated_quantity_kg = max(0, round((float) $lot->aggregated_quantity_kg - $actualAggRelease, 2));
                        $lot->reserved_quantity_kg = max(0, round((float) $lot->reserved_quantity_kg - $actualResRelease, 2));
                        $lot->available_quantity_kg = round((float) $lot->available_quantity_kg + $actualAggRelease, 2);

                        if (in_array($lot->status, [ProduceLot::STATUS_PARTIALLY_SOLD, ProduceLot::STATUS_SOLD_OUT], true) && $lot->available_quantity_kg > 0) {
                            $lot->status = ProduceLot::STATUS_INVENTORY_AVAILABLE;
                        }
                        $lot->save();
                    }

                    $agg->status = FpoMemberAggregation::STATUS_RELEASED;
                    $agg->save();
                }
            }

            $lockedListing->available_quantity_kg = 0;
            $lockedListing->status = FpoCollectiveListing::STATUS_WITHDRAWN;
            $lockedListing->save();

            return $lockedListing->fresh();
        });
    }
}

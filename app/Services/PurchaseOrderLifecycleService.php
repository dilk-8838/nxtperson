<?php

namespace App\Services;

use App\Models\BuyerOrganization;
use App\Models\CommodityQualitySpec;
use App\Models\GoodsReceiptNote;
use App\Models\ProduceReservation;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderStatusLog;
use App\Models\Shipment;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\PurchaseOrderStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderLifecycleService
{
    public function __construct(
        protected ProduceInventoryService $inventoryService
    ) {}

    /**
     * Create a direct multi-item Purchase Order in pending_confirmation status,
     * reserving stock atomically and freezing quality specs & unit conversions.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createDirectOrder(User $buyer, array $data, array $items): PurchaseOrder
    {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => ['A purchase order must contain at least one line item.'],
            ]);
        }

        if (! empty($data['buyer_organization_id'])) {
            $buyerOrg = BuyerOrganization::findOrFail($data['buyer_organization_id']);
            if (! $buyerOrg->isActive()) {
                throw ValidationException::withMessages([
                    'buyer_organization_id' => ['Suspended or deactivated buyer organizations cannot create new purchase orders.'],
                ]);
            }
        }

        if (! empty($data['warehouse_id'])) {
            $warehouse = Warehouse::findOrFail($data['warehouse_id']);
            if ($warehouse->status !== 'active') {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Selected destination warehouse is not active.'],
                ]);
            }
            if (! $buyer->isAdmin()
                && $warehouse->operator_buyer_org_id !== null
                && (int) $warehouse->operator_buyer_org_id !== (int) ($data['buyer_organization_id'] ?? 0)
                && ! $buyer->associatedWarehouses()->where('warehouses.id', $warehouse->id)->exists()) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Selected warehouse belongs to an unrelated buyer organization.'],
                ]);
            }
        }

        if (! empty($data['dispatch_warehouse_id'])) {
            $dispatchWarehouse = Warehouse::findOrFail($data['dispatch_warehouse_id']);
            if ($dispatchWarehouse->status !== 'active') {
                throw ValidationException::withMessages([
                    'dispatch_warehouse_id' => ['Selected dispatch warehouse is not active.'],
                ]);
            }
        }

        return \App\Support\SqliteSerializedWrite::run(function () use ($buyer, $data, $items): PurchaseOrder {
            $spec = ! empty($data['quality_spec_id'])
                ? CommodityQualitySpec::findOrFail($data['quality_spec_id'])
                : null;

            $subtotal = 0.0;
            $totalQty = 0.0;
            $primaryItem = $items[0];
            $preparedLines = [];

            foreach ($items as $line) {
                $qty = (float) $line['ordered_quantity'];
                $unit = $line['unit'] ?? 'kg';
                $netPerUnit = isset($line['declared_net_weight_per_unit_kg']) ? (float) $line['declared_net_weight_per_unit_kg'] : null;
                $canonicalKg = $this->inventoryService->toCanonicalKg($qty, $unit, $netPerUnit);

                $reserveQty = ($line['produce_lot_id'] ?? null) !== null || ($line['fpo_collective_listing_id'] ?? null) !== null
                    ? $canonicalKg
                    : $qty;

                $this->inventoryService->reserveStock(
                    $line['produce_lot_id'] ?? null,
                    $line['product_id'] ?? null,
                    $line['fpo_collective_listing_id'] ?? null,
                    $reserveQty,
                    (string) ($data['error_key'] ?? 'quantity')
                );

                $lineTotal = round($qty * (float) $line['unit_price'], 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $totalQty = round($totalQty + $qty, 2);

                $preparedLines[] = [
                    'item_type' => $line['item_type'] ?? 'produce',
                    'produce_lot_id' => $line['produce_lot_id'] ?? null,
                    'product_id' => $line['product_id'] ?? null,
                    'fpo_collective_listing_id' => $line['fpo_collective_listing_id'] ?? null,
                    'item_description' => $line['item_description'],
                    'ordered_quantity' => $qty,
                    'dispatched_quantity' => 0,
                    'accepted_quantity' => 0,
                    'unit' => $unit,
                    'canonical_weight_kg' => $canonicalKg,
                    'declared_net_weight_per_unit_kg' => $netPerUnit,
                    'unit_price' => (float) $line['unit_price'],
                    'line_total' => $lineTotal,
                ];
            }

            $gst = $this->productOrderGst($buyer, $data, $preparedLines);
            $taxAmount = $gst !== null ? $gst['tax_paise'] / 100 : (float) ($data['tax_amount'] ?? 0);
            $additionalCharges = (float) ($data['additional_charges'] ?? 0);
            $totalAmount = round($subtotal + $taxAmount + $additionalCharges, 2);

            $po = PurchaseOrder::create([
                'po_number' => 'PO-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                'quotation_id' => $data['quotation_id'] ?? null,
                'rfq_id' => $data['rfq_id'] ?? null,
                'buyer_id' => $buyer->id,
                'buyer_organization_id' => $data['buyer_organization_id'] ?? null,
                'seller_user_id' => $data['seller_user_id'],
                'seller_type' => $data['seller_type'] ?? 'farmer',
                'supplier_organization_id' => $data['supplier_organization_id'] ?? null,
                'fpo_organization_id' => $data['fpo_organization_id'] ?? null,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'dispatch_warehouse_id' => $data['dispatch_warehouse_id'] ?? null,
                'quality_spec_id' => $spec?->id,
                'quality_spec_snapshot' => $spec?->toFrozenSnapshot(),
                'conversion_rules_snapshot' => $this->inventoryService->buildConversionSnapshot(
                    $primaryItem['unit'] ?? 'kg',
                    isset($primaryItem['declared_net_weight_per_unit_kg']) ? (float) $primaryItem['declared_net_weight_per_unit_kg'] : null
                ),
                'item_type' => $primaryItem['item_type'] ?? 'produce',
                'produce_lot_id' => $primaryItem['produce_lot_id'] ?? null,
                'product_id' => $primaryItem['product_id'] ?? null,
                'fpo_collective_listing_id' => $primaryItem['fpo_collective_listing_id'] ?? null,
                'item_description' => count($preparedLines) > 1
                    ? $primaryItem['item_description'].' (+'.(count($preparedLines) - 1).' more)'
                    : $primaryItem['item_description'],
                'quantity' => $totalQty,
                'dispatched_quantity' => 0,
                'unit' => $primaryItem['unit'] ?? 'kg',
                'unit_price' => (float) $primaryItem['unit_price'],
                'subtotal' => $subtotal,
                'additional_charges' => $additionalCharges,
                'tax_amount' => $taxAmount,
                'hsn_code' => $gst['hsn'] ?? null,
                'gst_rate_bps' => $gst['rate_bps'] ?? null,
                'gst_supply_type' => $gst['supply_type'] ?? null,
                'total_amount' => $totalAmount,
                'delivery_address' => $data['delivery_address'],
                'delivery_district' => $data['delivery_district'],
                'estimated_delivery_date' => $data['estimated_delivery_date'] ?? null,
                'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
                'payment_terms' => $data['payment_terms'] ?? 'Standard Commercial Terms',
                'advance_percentage' => (float) ($data['advance_percentage'] ?? 0),
                'expires_at' => now()->addDays(7),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedLines as $lineData) {
                $po->items()->create($lineData);
            }

            PurchaseOrderStatusLog::create([
                'purchase_order_id' => $po->id,
                'from_status' => 'created',
                'to_status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'actor_id' => $buyer->id,
                'notes' => 'Direct Purchase Order issued; awaiting seller acceptance.',
            ]);

            return $po->fresh(['items']);
        });
    }

    /**
     * Calculate GST for a direct order of catalogue products. Quotations keep the seller's agreed tax, and
     * produce lines have no catalogue classification, so both return null.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{tax_paise: int, hsn: ?string, rate_bps: ?int, supply_type: ?string}|null
     */
    private function productOrderGst(User $buyer, array $data, array $lines): ?array
    {
        if (! empty($data['quotation_id']) || collect($lines)->contains(fn (array $line): bool => $line['product_id'] === null)) {
            return null;
        }

        $gst = app(GstService::class);
        $gst->assertTransactionsAllowed('items');
        $products = Product::findMany(array_column($lines, 'product_id'))->keyBy('id');
        $sellerState = SupplierOrganization::find($data['supplier_organization_id'] ?? null)?->state
            ?? User::find($data['seller_user_id'])?->state;
        $buyerState = BuyerOrganization::find($data['buyer_organization_id'] ?? null)?->state ?? $buyer->state;
        $supplyType = $gst->supplyType($sellerState, $buyerState);

        $taxPaise = 0;
        $classifications = [];
        foreach ($lines as $line) {
            $product = $products[$line['product_id']];
            $classification = $gst->classify($product)
                ?? throw ValidationException::withMessages(['items' => [__('messages.farmer_app.gst_unclassified', ['product' => $product->name])]]);
            $taxPaise += $gst->taxPaise((int) round($line['line_total'] * 100), $classification['rate_bps'], $supplyType);
            $classifications[] = $classification;
        }

        // One header rate is only truthful when every line shares it.
        $uniform = count(array_unique($classifications, SORT_REGULAR)) === 1 ? $classifications[0] : null;

        return [
            'tax_paise' => $taxPaise,
            'hsn' => $uniform['hsn'] ?? null,
            'rate_bps' => $uniform['rate_bps'] ?? null,
            'supply_type' => $supplyType,
        ];
    }

    /**
     * Seller accepts a pending Purchase Order, confirming the contract.
     */
    public function acceptOrder(PurchaseOrder $order, User $seller, ?string $notes = null): PurchaseOrder
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($order, $seller, $notes): PurchaseOrder {
            $updated = PurchaseOrder::where('id', $order->id)
                ->where('status', PurchaseOrder::STATUS_PENDING_CONFIRMATION)
                ->update([
                    'status' => PurchaseOrder::STATUS_CONFIRMED,
                    'seller_accepted_at' => now(),
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'order' => ['Only pending confirmation orders can be accepted by the seller.'],
                ]);
            }

            PurchaseOrderStatusLog::create([
                'purchase_order_id' => $order->id,
                'from_status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'to_status' => PurchaseOrder::STATUS_CONFIRMED,
                'actor_id' => $seller->id,
                'notes' => $notes ?: 'Seller accepted and confirmed the Purchase Order.',
            ]);

            return $order->fresh();
        });
    }

    /**
     * Seller rejects a pending Purchase Order and releases all undispatched reserved stock.
     */
    public function rejectOrder(PurchaseOrder $order, User $seller, string $reason): PurchaseOrder
    {
        return $this->terminateAndReleaseStock(
            $order,
            $seller,
            PurchaseOrder::STATUS_REJECTED,
            $reason,
            [PurchaseOrder::STATUS_PENDING_CONFIRMATION]
        );
    }

    /**
     * Expire an unaccepted Purchase Order after SLA timeout and release stock.
     */
    public function expireOrder(PurchaseOrder $order, User $systemActor): PurchaseOrder
    {
        return $this->terminateAndReleaseStock(
            $order,
            $systemActor,
            PurchaseOrder::STATUS_EXPIRED,
            'Purchase Order expired after 7-day seller acceptance SLA.',
            [PurchaseOrder::STATUS_PENDING_CONFIRMATION]
        );
    }

    /**
     * Cancel an order before dispatch (or release only remaining undispatched stock).
     */
    public function cancelOrder(PurchaseOrder $order, User $actor, string $reason): PurchaseOrder
    {
        return $this->terminateAndReleaseStock(
            $order,
            $actor,
            PurchaseOrder::STATUS_CANCELLED,
            $reason,
            [PurchaseOrder::STATUS_PENDING_CONFIRMATION, PurchaseOrder::STATUS_CONFIRMED]
        );
    }

    /**
     * Atomically transition PO to a terminal cancelled/rejected/expired state and release only undispatched stock.
     *
     * @param  array<int, string>  $allowedFromStatuses
     */
    protected function terminateAndReleaseStock(
        PurchaseOrder $order,
        User $actor,
        string $targetStatus,
        string $reason,
        array $allowedFromStatuses
    ): PurchaseOrder {
        $previousStatus = $order->status;

        \App\Support\SqliteSerializedWrite::run(function () use ($order, $actor, $targetStatus, $reason, $allowedFromStatuses, $previousStatus): void {
            $updateData = [
                'status' => $targetStatus,
            ];

            if ($targetStatus === PurchaseOrder::STATUS_REJECTED) {
                $updateData['seller_rejected_at'] = now();
                $updateData['seller_rejection_reason'] = $reason;
            } else {
                $updateData['cancellation_reason'] = $reason;
            }

            $affected = PurchaseOrder::where('id', $order->id)
                ->whereIn('status', $allowedFromStatuses)
                ->update($updateData);

            if ($affected === 0) {
                throw ValidationException::withMessages([
                    'order' => ['This purchase order cannot be transitioned from its current state.'],
                ]);
            }

            $linkedReservation = $order->produce_reservation_id
                ? ProduceReservation::where('id', $order->produce_reservation_id)->lockForUpdate()->first()
                : null;

            $reservationAlreadyReleased = $linkedReservation && in_array($linkedReservation->status, ['cancelled', 'fulfilled'], true);

            if (! $reservationAlreadyReleased) {
                $items = $order->items()->get();
                if ($items->isNotEmpty()) {
                    foreach ($items as $item) {
                        $remaining = $item->remainingDispatchableQuantity();
                        if ($remaining > 0) {
                            $releaseQty = ($item->produce_lot_id !== null || $item->fpo_collective_listing_id !== null)
                                ? $this->inventoryService->toCanonicalKg(
                                    $remaining,
                                    $item->unit ?? 'kg',
                                    $item->declared_net_weight_per_unit_kg !== null ? (float) $item->declared_net_weight_per_unit_kg : null
                                )
                                : $remaining;

                            $this->inventoryService->releaseStock(
                                $item->produce_lot_id,
                                $item->product_id,
                                $item->fpo_collective_listing_id,
                                $releaseQty
                            );
                        }
                    }
                } else {
                    $remaining = max(0.0, round((float) $order->quantity - (float) $order->dispatched_quantity, 2));
                    if ($remaining > 0) {
                        $releaseQty = ($order->produce_lot_id !== null || $order->fpo_collective_listing_id !== null)
                            ? $this->inventoryService->toCanonicalKg(
                                $remaining,
                                $order->unit ?? 'kg',
                                isset($order->conversion_rules_snapshot['declared_net_weight_per_unit_kg'])
                                    ? (float) $order->conversion_rules_snapshot['declared_net_weight_per_unit_kg']
                                    : null
                            )
                            : $remaining;

                        $this->inventoryService->releaseStock(
                            $order->produce_lot_id,
                            $order->product_id,
                            $order->fpo_collective_listing_id,
                            $releaseQty
                        );
                    }
                }
            }

            if ($linkedReservation && $linkedReservation->status !== 'cancelled') {
                $linkedReservation->update(['status' => 'cancelled']);
            }

            PurchaseOrderStatusLog::create([
                'purchase_order_id' => $order->id,
                'from_status' => $previousStatus,
                'to_status' => $targetStatus,
                'actor_id' => $actor->id,
                'notes' => "Order {$targetStatus} by {$actor->name}. Reason: {$reason}",
            ]);
        });

        $recipient = ($actor->id === $order->buyer_id) ? $order->sellerUser : $order->buyer;
        if ($recipient && $recipient->id !== $actor->id) {
            $recipient->notify(new PurchaseOrderStatusNotification($order->fresh(), $previousStatus));
        }

        return $order->fresh();
    }

    public function isStructuredOrder(PurchaseOrder $order): bool
    {
        return $order->warehouse_id !== null
            || $order->dispatch_warehouse_id !== null
            || $order->buyer_organization_id !== null
            || $order->items()->exists()
            || $order->produce_reservation_id !== null
            || $order->quotation_id !== null;
    }

    /**
     * Enforce that a structured Purchase Order has dispatched all ordered quantity,
     * has zero in-transit shipments, and has finalized active GRNs covering the full order
     * before transitioning to STATUS_DELIVERED.
     */
    public function assertEligibleForFullDelivery(PurchaseOrder $order, string $errorKey = 'status'): void
    {
        if (! $this->isStructuredOrder($order)) {
            return;
        }

        $order->loadMissing(['items', 'shipments', 'goodsReceiptNotes.lineItems']);

        if ($order->items->isNotEmpty()) {
            foreach ($order->items as $item) {
                if ((float) $item->dispatched_quantity + 0.001 < (float) $item->ordered_quantity) {
                    throw ValidationException::withMessages([
                        $errorKey => ['Structured Purchase Orders cannot be marked delivered while ordered item quantities remain undispatched.'],
                    ]);
                }
            }
        } elseif ((float) $order->dispatched_quantity + 0.001 < (float) $order->quantity) {
            throw ValidationException::withMessages([
                $errorKey => ['Structured Purchase Orders cannot be marked delivered while ordered quantity remains undispatched.'],
            ]);
        }

        $activeShipments = $order->shipments->where('status', '!=', Shipment::STATUS_CANCELLED);
        if ($activeShipments->isEmpty()) {
            throw ValidationException::withMessages([
                $errorKey => ['Structured Purchase Orders require at least one arrived Shipment and finalized GRN before delivery confirmation.'],
            ]);
        }

        $hasUnarrivedShipment = $activeShipments->contains(
            fn (Shipment $shipment): bool => ! in_array($shipment->status, [
                Shipment::STATUS_ARRIVED_AT_GATE,
                Shipment::STATUS_DELIVERED,
            ], true)
        );
        if ($hasUnarrivedShipment) {
            throw ValidationException::withMessages([
                $errorKey => ['Structured Purchase Orders cannot be marked delivered while shipments are still in transit or unarrived.'],
            ]);
        }

        $finalizedGrns = $order->goodsReceiptNotes
            ->where('status', GoodsReceiptNote::STATUS_FINALIZED)
            ->filter(fn (GoodsReceiptNote $grn): bool => ! $grn->isSuperseded());

        if ($finalizedGrns->isEmpty()) {
            throw ValidationException::withMessages([
                $errorKey => ['Structured Purchase Orders require a finalized GRN before delivery confirmation.'],
            ]);
        }

        foreach ($activeShipments as $shipment) {
            $hasShipmentGrn = $finalizedGrns->contains(
                fn (GoodsReceiptNote $grn): bool => (int) $grn->shipment_id === (int) $shipment->id
            );

            if (! $hasShipmentGrn) {
                throw ValidationException::withMessages([
                    $errorKey => ["Shipment #{$shipment->shipment_number} must have a finalized GRN before the order can be marked delivered."],
                ]);
            }
        }

        $allGrnLines = $finalizedGrns->flatMap->lineItems;

        if ($order->items->isNotEmpty()) {
            foreach ($order->items as $item) {
                $itemOrderedKg = $this->inventoryService->toCanonicalKg(
                    (float) $item->ordered_quantity,
                    (string) ($item->unit ?? $order->unit ?? 'kg'),
                    $item->declared_net_weight_per_unit_kg !== null ? (float) $item->declared_net_weight_per_unit_kg : null
                );

                $itemAcceptedKg = (float) $allGrnLines
                    ->where('purchase_order_item_id', $item->id)
                    ->sum(fn ($line): float => $this->inventoryService->toCanonicalKg(
                        (float) $line->accepted_quantity,
                        (string) ($line->unit ?? $item->unit ?? $order->unit ?? 'kg'),
                        $line->declared_net_weight_per_unit_kg !== null
                            ? (float) $line->declared_net_weight_per_unit_kg
                            : ($item->declared_net_weight_per_unit_kg !== null ? (float) $item->declared_net_weight_per_unit_kg : null)
                    ));

                if ($itemAcceptedKg + 0.01 < $itemOrderedKg) {
                    throw ValidationException::withMessages([
                        $errorKey => ["Finalized GRN accepted quantities do not yet cover ordered quantity for '{$item->item_description}'."],
                    ]);
                }
            }

            return;
        }

        $orderedCanonicalKg = $this->inventoryService->toCanonicalKg((float) $order->quantity, (string) ($order->unit ?? 'kg'));
        $acceptedCanonicalKg = (float) $allGrnLines->sum(fn ($line): float => $this->inventoryService->toCanonicalKg(
            (float) $line->accepted_quantity,
            (string) ($line->unit ?? $order->unit ?? 'kg'),
            $line->declared_net_weight_per_unit_kg !== null ? (float) $line->declared_net_weight_per_unit_kg : null
        ));

        if ($acceptedCanonicalKg + 0.01 < $orderedCanonicalKg) {
            throw ValidationException::withMessages([
                $errorKey => ['Finalized GRN accepted quantities do not yet cover the full ordered quantity for delivery confirmation.'],
            ]);
        }
    }
}

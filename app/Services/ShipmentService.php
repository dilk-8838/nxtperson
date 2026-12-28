<?php

namespace App\Services;

use App\Models\InventoryLotBalance;
use App\Models\LogisticsOrganization;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderStatusLog;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected ProduceInventoryService $inventoryService,
        protected InventoryLedgerService $ledgerService
    ) {}

    /**
     * Create and dispatch a partial or full shipment against a confirmed Purchase Order.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createAndDispatch(PurchaseOrder $order, User $actor, array $data, array $items): Shipment
    {
        $allowedPoStatuses = [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
        ];

        if (! in_array($order->status, $allowedPoStatuses, true)) {
            throw ValidationException::withMessages([
                'order' => ['Shipments can only be dispatched for confirmed or active orders.'],
            ]);
        }

        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => ['A shipment must include at least one item.'],
            ]);
        }

        $idempotencyKey = ! empty($data['idempotency_key']) ? (string) $data['idempotency_key'] : null;
        $payloadHash = $idempotencyKey !== null ? $this->computeDispatchPayloadHash($order, $data, $items) : null;

        try {
            return \App\Support\SqliteSerializedWrite::run(function () use ($order, $actor, $data, $items, $idempotencyKey, $payloadHash, $allowedPoStatuses): Shipment {
                $lockedOrder = PurchaseOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

                if (! in_array($lockedOrder->status, $allowedPoStatuses, true)) {
                    throw ValidationException::withMessages([
                        'order' => ['Shipments can only be dispatched for confirmed or active orders.'],
                    ]);
                }

                if ($idempotencyKey !== null) {
                    $existing = Shipment::where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        $sameOrder = (int) $existing->purchase_order_id === (int) $lockedOrder->id;
                        $samePayload = $existing->idempotency_payload_hash === null
                            || hash_equals($existing->idempotency_payload_hash, (string) $payloadHash);

                        if (! $sameOrder || ! $samePayload) {
                            throw ValidationException::withMessages([
                                'idempotency_key' => ['Idempotency key has already been used for a different shipment request.'],
                            ]);
                        }

                        return $existing->fresh(['items']);
                    }
                }

                if ($lockedOrder->warehouse_id !== null && isset($data['warehouse_id']) && $data['warehouse_id'] !== '' && (int) $data['warehouse_id'] !== (int) $lockedOrder->warehouse_id) {
                    throw ValidationException::withMessages([
                        'warehouse_id' => ['Shipment destination warehouse must match the Purchase Order destination warehouse.'],
                    ]);
                }

                if ($lockedOrder->dispatch_warehouse_id !== null && isset($data['source_warehouse_id']) && $data['source_warehouse_id'] !== '' && (int) $data['source_warehouse_id'] !== (int) $lockedOrder->dispatch_warehouse_id) {
                    throw ValidationException::withMessages([
                        'source_warehouse_id' => ['Shipment origin warehouse must match the Purchase Order dispatch warehouse.'],
                    ]);
                }

                $targetWarehouseId = $lockedOrder->warehouse_id ?? (! empty($data['warehouse_id']) ? (int) $data['warehouse_id'] : null);
                if ($targetWarehouseId !== null && $lockedOrder->warehouse_id === null) {
                    $targetWarehouse = Warehouse::findOrFail($targetWarehouseId);
                    if ($targetWarehouse->status !== 'active') {
                        throw ValidationException::withMessages([
                            'warehouse_id' => ['Selected destination warehouse is not active.'],
                        ]);
                    }
                    if (! $actor->isAdmin()
                        && $targetWarehouse->operator_buyer_org_id !== null
                        && (int) $targetWarehouse->operator_buyer_org_id !== (int) $lockedOrder->buyer_organization_id
                        && ! $actor->associatedWarehouses()->where('warehouses.id', $targetWarehouse->id)->exists()) {
                        throw ValidationException::withMessages([
                            'warehouse_id' => ['Destination warehouse belongs to an unrelated buyer organization.'],
                        ]);
                    }
                }

                if (! empty($data['logistics_organization_id'])) {
                    $logisticsOrg = LogisticsOrganization::findOrFail($data['logistics_organization_id']);
                    $isVerified = ($logisticsOrg->verification_status ?? null) === LogisticsOrganization::VERIFICATION_VERIFIED;
                    $isActive = ($logisticsOrg->status ?? null) === LogisticsOrganization::STATUS_ACTIVE;
                    if (! $isVerified || ! $isActive) {
                        throw ValidationException::withMessages([
                            'logistics_organization_id' => ['Selected logistics organization must be active and verified.'],
                        ]);
                    }
                }

                $shipment = Shipment::create([
                    'shipment_number' => 'SHP-'.date('Ymd').'-'.Str::upper(Str::random(5)),
                    'idempotency_key' => $idempotencyKey,
                    'idempotency_payload_hash' => $payloadHash,
                    'purchase_order_id' => $lockedOrder->id,
                    'warehouse_id' => $lockedOrder->warehouse_id ?? ($data['warehouse_id'] ?? null),
                    'logistics_organization_id' => $data['logistics_organization_id'] ?? null,
                    'transporter_name' => $data['transporter_name'],
                    'vehicle_number' => $data['vehicle_number'],
                    'driver_name' => $data['driver_name'],
                    'driver_phone' => $data['driver_phone'],
                    'eway_bill_number' => $data['eway_bill_number'] ?? null,
                    'lr_number' => $data['lr_number'] ?? null,
                    'scheduled_receipt_at' => $data['scheduled_receipt_at'] ?? null,
                    'dispatched_at' => now(),
                    'status' => Shipment::STATUS_DISPATCHED,
                    'dispatch_authorized_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]);

                $totalShipmentQty = 0.0;

                foreach ($items as $lineIndex => $line) {
                    $qty = (float) $line['dispatched_quantity'];
                    if ($qty <= 0) {
                        throw ValidationException::withMessages([
                            'items' => ['Dispatched quantity must be greater than zero.'],
                        ]);
                    }

                    $poItemId = $line['purchase_order_item_id'] ?? null;
                    $unit = $line['unit'] ?? $lockedOrder->unit ?? 'kg';
                    $description = $line['item_description'] ?? $lockedOrder->item_description;
                    $netPerUnit = null;
                    $poItem = null;

                    if ($poItemId !== null) {
                        $poItem = PurchaseOrderItem::where('id', $poItemId)
                            ->where('purchase_order_id', $lockedOrder->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $remaining = $poItem->remainingDispatchableQuantity();
                        if ($qty > $remaining + 0.0001) {
                            throw ValidationException::withMessages([
                                'items' => ["Dispatched quantity ({$qty}) exceeds remaining dispatchable quantity ({$remaining}) for {$poItem->item_description}."],
                            ]);
                        }

                        $poItem->increment('dispatched_quantity', $qty);
                        $unit = $poItem->unit;
                        $description = $poItem->item_description;
                        $netPerUnit = $poItem->declared_net_weight_per_unit_kg !== null
                            ? (float) $poItem->declared_net_weight_per_unit_kg
                            : null;
                    } else {
                        $remainingHeader = max(0.0, round((float) $lockedOrder->quantity - (float) $lockedOrder->dispatched_quantity, 2));
                        if ($qty > $remainingHeader + 0.0001) {
                            throw ValidationException::withMessages([
                                'items' => ["Dispatched quantity ({$qty}) exceeds remaining order quantity ({$remainingHeader})."],
                            ]);
                        }
                    }

                    $canonicalKg = $this->inventoryService->toCanonicalKg($qty, $unit, $netPerUnit);

                    $shipment->items()->create([
                        'purchase_order_item_id' => $poItemId,
                        'item_description' => $description,
                        'dispatched_quantity' => $qty,
                        'unit' => $unit,
                        'canonical_weight_kg' => $canonicalKg,
                    ]);

                    // Validate physical warehouse source compartment when physical outbound is mandatory or supplied.
                    // Explicit origin (`dispatch_warehouse_id` on PO or `source_warehouse_id` on dispatch)
                    // unconditionally enforces compartment + ledger outbound even when warehouse balance is zero.
                    $produceLotId = $poItem?->produce_lot_id ?? $lockedOrder->produce_lot_id;
                    $explicitOriginWarehouseId = isset($data['source_warehouse_id']) && $data['source_warehouse_id'] !== ''
                        ? (int) $data['source_warehouse_id']
                        : ($lockedOrder->dispatch_warehouse_id !== null ? (int) $lockedOrder->dispatch_warehouse_id : null);
                    $expectedWarehouseId = $explicitOriginWarehouseId ?? ($shipment->warehouse_id !== null ? (int) $shipment->warehouse_id : null);
                    $sourceCompartmentId = $line['source_compartment_id'] ?? ($data['source_compartment_id'] ?? null);

                    $requiresPhysicalOutbound = ! empty($data['require_source_compartment']) || $explicitOriginWarehouseId !== null;
                    if (! $requiresPhysicalOutbound && $expectedWarehouseId !== null) {
                        $requiresPhysicalOutbound = InventoryLotBalance::where('warehouse_id', $expectedWarehouseId)
                            ->where('balance_micro_units', '>', 0)
                            ->when($produceLotId !== null, fn ($q) => $q->where('produce_lot_id', $produceLotId))
                            ->exists();
                    }

                    if ($requiresPhysicalOutbound && $sourceCompartmentId === null) {
                        throw ValidationException::withMessages([
                            'source_compartment_id' => ['A valid source warehouse compartment is required to dispatch stored warehouse inventory.'],
                        ]);
                    }

                    if ($sourceCompartmentId !== null) {
                        $sourceCompartment = WarehouseCompartment::with('warehouse')->findOrFail($sourceCompartmentId);
                        if ($expectedWarehouseId === null || (int) $sourceCompartment->warehouse_id !== $expectedWarehouseId) {
                            throw ValidationException::withMessages([
                                'source_compartment_id' => ['Source compartment must belong to the authorized dispatch warehouse.'],
                            ]);
                        }

                        $warehouse = $sourceCompartment->warehouse;
                        $isAuthorizedOnWarehouse = $actor->isAdmin()
                            || $actor->can('operate', $warehouse)
                            || $actor->can('manageStaff', $warehouse)
                            || ((int) ($lockedOrder->dispatch_warehouse_id ?? $lockedOrder->warehouse_id) === (int) $warehouse->id
                                && (int) $lockedOrder->seller_user_id === (int) $actor->id);

                        if (! $isAuthorizedOnWarehouse) {
                            throw new AuthorizationException('Actor is not authorized to dispatch stock from the selected warehouse compartment.');
                        }

                        $buyerOwnerType = $lockedOrder->buyer_organization_id ? 'buyer_org' : 'user';
                        $buyerOwnerId = $lockedOrder->buyer_organization_id ?? $lockedOrder->buyer_id;

                        $hasBuyerStock = InventoryLotBalance::where([
                            'warehouse_id' => $sourceCompartment->warehouse_id,
                            'compartment_id' => $sourceCompartment->id,
                            'produce_lot_id' => $produceLotId,
                            'commodity_name' => $description,
                            'canonical_unit' => $unit,
                            'custody_owner_type' => $buyerOwnerType,
                            'custody_owner_id' => $buyerOwnerId,
                        ])->where('balance_micro_units', '>', 0)->exists();

                        $ownerType = $buyerOwnerType;
                        $ownerId = $buyerOwnerId;

                        if (! $hasBuyerStock && $lockedOrder->fpo_organization_id) {
                            $hasFpoStock = InventoryLotBalance::where([
                                'warehouse_id' => $sourceCompartment->warehouse_id,
                                'compartment_id' => $sourceCompartment->id,
                                'produce_lot_id' => $produceLotId,
                                'commodity_name' => $description,
                                'canonical_unit' => $unit,
                                'custody_owner_type' => 'fpo_org',
                                'custody_owner_id' => $lockedOrder->fpo_organization_id,
                            ])->where('balance_micro_units', '>', 0)->exists();
                            if ($hasFpoStock) {
                                $ownerType = 'fpo_org';
                                $ownerId = $lockedOrder->fpo_organization_id;
                            }
                        } elseif (! $hasBuyerStock && $lockedOrder->seller_user_id) {
                            $hasSellerStock = InventoryLotBalance::where([
                                'warehouse_id' => $sourceCompartment->warehouse_id,
                                'compartment_id' => $sourceCompartment->id,
                                'produce_lot_id' => $produceLotId,
                                'commodity_name' => $description,
                                'canonical_unit' => $unit,
                                'custody_owner_type' => 'user',
                                'custody_owner_id' => $lockedOrder->seller_user_id,
                            ])->where('balance_micro_units', '>', 0)->exists();
                            if ($hasSellerStock) {
                                $ownerType = 'user';
                                $ownerId = $lockedOrder->seller_user_id;
                            }
                        }

                        $this->ledgerService->dispatchOutbound(
                            fromCompartment: $sourceCompartment,
                            produceLotId: $produceLotId,
                            commodityName: $description,
                            assignedGrade: $line['assigned_grade'] ?? null,
                            unit: $unit,
                            ownerType: $ownerType,
                            ownerId: $ownerId,
                            quantity: $qty,
                            actor: $actor,
                            idempotencyKey: "shp_disp:{$shipment->id}:{$lineIndex}",
                            referenceId: $shipment->id,
                            notes: "Outbound dispatch for Shipment #{$shipment->shipment_number}"
                        );
                    }

                    $this->inventoryService->recordPhysicalDispatchCompletion(
                        $produceLotId,
                        $poItem?->fpo_collective_listing_id ?? $lockedOrder->fpo_collective_listing_id,
                        $canonicalKg
                    );

                    $totalShipmentQty = round($totalShipmentQty + $qty, 2);
                }

                $previousStatus = $lockedOrder->status;
                $lockedOrder->dispatched_quantity = round((float) $lockedOrder->dispatched_quantity + $totalShipmentQty, 2);
                $lockedOrder->status = PurchaseOrder::STATUS_DISPATCHED;
                $lockedOrder->save();

                if ($previousStatus !== PurchaseOrder::STATUS_DISPATCHED) {
                    PurchaseOrderStatusLog::create([
                        'purchase_order_id' => $lockedOrder->id,
                        'from_status' => $previousStatus,
                        'to_status' => PurchaseOrder::STATUS_DISPATCHED,
                        'actor_id' => $actor->id,
                        'notes' => "Shipment #{$shipment->shipment_number} dispatched ({$totalShipmentQty} units).",
                    ]);
                }

                return $shipment->fresh(['items']);
            });
        } catch (QueryException $e) {
            if ($idempotencyKey !== null && (string) $e->getCode() === '23000') {
                $existing = Shipment::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    $sameOrder = (int) $existing->purchase_order_id === (int) $order->id;
                    $samePayload = $existing->idempotency_payload_hash === null
                        || hash_equals($existing->idempotency_payload_hash, (string) $payloadHash);

                    if (! $sameOrder || ! $samePayload) {
                        throw ValidationException::withMessages([
                            'idempotency_key' => ['Idempotency key has already been used for a different shipment request.'],
                        ]);
                    }

                    return $existing->fresh(['items']);
                }
            }

            throw $e;
        }
    }

    /**
     * Build a deterministic SHA-256 hash of a normalized dispatch request payload.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function computeDispatchPayloadHash(PurchaseOrder $order, array $data, array $items): string
    {
        $normalizedItems = array_map(function (array $line) use ($order): array {
            return [
                'purchase_order_item_id' => isset($line['purchase_order_item_id']) && $line['purchase_order_item_id'] !== ''
                    ? (int) $line['purchase_order_item_id']
                    : null,
                'dispatched_quantity' => round((float) ($line['dispatched_quantity'] ?? 0), 4),
                'unit' => (string) ($line['unit'] ?? $order->unit ?? 'kg'),
                'item_description' => (string) ($line['item_description'] ?? $order->item_description ?? ''),
                'source_compartment_id' => isset($line['source_compartment_id']) && $line['source_compartment_id'] !== ''
                    ? (int) $line['source_compartment_id']
                    : null,
                'assigned_grade' => isset($line['assigned_grade']) && $line['assigned_grade'] !== ''
                    ? (string) $line['assigned_grade']
                    : null,
            ];
        }, $items);

        usort($normalizedItems, function (array $a, array $b): int {
            return [$a['purchase_order_item_id'], $a['item_description'], $a['unit'], $a['source_compartment_id'], $a['assigned_grade'], $a['dispatched_quantity']]
                <=> [$b['purchase_order_item_id'], $b['item_description'], $b['unit'], $b['source_compartment_id'], $b['assigned_grade'], $b['dispatched_quantity']];
        });

        $normalized = [
            'purchase_order_id' => (int) $order->id,
            'warehouse_id' => isset($data['warehouse_id']) && $data['warehouse_id'] !== ''
                ? (int) $data['warehouse_id']
                : ($order->warehouse_id !== null ? (int) $order->warehouse_id : null),
            'source_warehouse_id' => isset($data['source_warehouse_id']) && $data['source_warehouse_id'] !== ''
                ? (int) $data['source_warehouse_id']
                : ($order->dispatch_warehouse_id !== null ? (int) $order->dispatch_warehouse_id : null),
            'source_compartment_id' => isset($data['source_compartment_id']) && $data['source_compartment_id'] !== ''
                ? (int) $data['source_compartment_id']
                : null,
            'require_source_compartment' => ! empty($data['require_source_compartment']),
            'logistics_organization_id' => isset($data['logistics_organization_id']) && $data['logistics_organization_id'] !== ''
                ? (int) $data['logistics_organization_id']
                : null,
            'transporter_name' => trim((string) ($data['transporter_name'] ?? '')),
            'vehicle_number' => trim((string) ($data['vehicle_number'] ?? '')),
            'driver_name' => trim((string) ($data['driver_name'] ?? '')),
            'driver_phone' => trim((string) ($data['driver_phone'] ?? '')),
            'eway_bill_number' => isset($data['eway_bill_number']) && $data['eway_bill_number'] !== ''
                ? trim((string) $data['eway_bill_number'])
                : null,
            'lr_number' => isset($data['lr_number']) && $data['lr_number'] !== ''
                ? trim((string) $data['lr_number'])
                : null,
            'scheduled_receipt_at' => isset($data['scheduled_receipt_at']) && $data['scheduled_receipt_at'] !== ''
                ? trim((string) $data['scheduled_receipt_at'])
                : null,
            'notes' => isset($data['notes']) && $data['notes'] !== ''
                ? trim((string) $data['notes'])
                : null,
            'items' => $normalizedItems,
        ];

        return hash('sha256', (string) json_encode($normalized, JSON_THROW_ON_ERROR));
    }

    public function markArrivedAtGate(Shipment $shipment, User $actor): Shipment
    {
        return \App\Support\SqliteSerializedWrite::run(function () use ($shipment): Shipment {
            $locked = Shipment::where('id', $shipment->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Shipment::STATUS_DISPATCHED, Shipment::STATUS_IN_TRANSIT], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Only dispatched or in-transit shipments can be marked arrived at gate.'],
                ]);
            }

            $locked->update([
                'status' => Shipment::STATUS_ARRIVED_AT_GATE,
                'arrived_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}

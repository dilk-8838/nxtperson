<?php

namespace App\Services\Dashboard;

use App\Contracts\DashboardMetricsProvider;
use App\Models\BuyerMember;
use App\Models\GoodsReceiptNote;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\LogisticsMember;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\UnitConversionTransaction;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Authorized, database-backed KPI & operational query service for the
 * Warehouse Operations Centre (DASH-002).
 *
 * Strictly scoped to the authorized warehouse. Never aggregates incompatible
 * inventory units and never exposes unapproved financial KPIs.
 */
class WarehouseMetricsProvider implements DashboardMetricsProvider
{
    public const VALID_TABS = [
        'overview',
        'inventory',
        'inbound',
        'outbound',
        'quality',
        'facility',
        'team',
    ];

    /**
     * @param  array<string, mixed>  $scope  Must include 'warehouse' (Warehouse) or 'warehouse_id' (int).
     */
    public function metricsFor(
        User $actor,
        array $scope = [],
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null
    ): array {
        $warehouse = $scope['warehouse'] ?? null;
        if (! $warehouse instanceof Warehouse) {
            $warehouseId = (int) ($scope['warehouse_id'] ?? 0);
            $warehouse = Warehouse::findOrFail($warehouseId);
        }

        if (! $actor->can('view', $warehouse)) {
            abort(403, 'Unauthorized to view metrics for this warehouse.');
        }

        $wid = $warehouse->id;

        $balanceQuery = InventoryLotBalance::query()
            ->where('warehouse_id', $wid)
            ->where('balance_micro_units', '>', 0);

        $activeLots = (clone $balanceQuery)->count();
        $availableLotRows = (clone $balanceQuery)->where('is_quarantined', false)->count();
        $quarantinedLotRows = (clone $balanceQuery)->where('is_quarantined', true)->count();

        $distinctUnits = (clone $balanceQuery)
            ->select('canonical_unit')
            ->distinct()
            ->pluck('canonical_unit')
            ->filter()
            ->values();

        // Only calculate utilization when capacity is defined and ALL active balances are in 'kg'.
        $utilizationPct = null;
        $utilizationNote = 'Capacity not configured';
        $totalCapacityKg = (float) ($warehouse->total_capacity_kg ?? 0);

        if ($totalCapacityKg > 0) {
            if ($activeLots === 0) {
                $utilizationPct = 0.0;
                $utilizationNote = '0.0% of '.number_format($totalCapacityKg, 0).' kg';
            } elseif ($distinctUnits->count() === 1 && strtolower((string) $distinctUnits->first()) === 'kg') {
                $totalMicro = (int) (clone $balanceQuery)->sum('balance_micro_units');
                $totalKg = InventoryLedgerEntry::fromMicroUnits($totalMicro);
                $utilizationPct = round(($totalKg / $totalCapacityKg) * 100, 1);
                $utilizationNote = number_format($totalKg, 1).' / '.number_format($totalCapacityKg, 0).' kg';
            } else {
                $utilizationPct = null;
                $utilizationNote = 'Mixed units ('.$distinctUnits->implode(', ').') — not aggregated';
            }
        }

        $compartmentsCount = $warehouse->compartments()->count();
        $quarantineZonesCount = $warehouse->compartments()->where('is_quarantine_zone', true)->count();
        $activeStaffCount = $warehouse->staffMemberships()
            ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
            ->count();

        $incomingShipments = Shipment::query()
            ->where('warehouse_id', $wid)
            ->whereIn('status', [
                Shipment::STATUS_DISPATCHED,
                Shipment::STATUS_IN_TRANSIT,
                Shipment::STATUS_ARRIVED_AT_GATE,
            ])
            ->count();

        $pendingGrns = GoodsReceiptNote::query()
            ->where('warehouse_id', $wid)
            ->where('status', GoodsReceiptNote::STATUS_DRAFT)
            ->count();

        // DASH-F015: Lot-level active reservations referencing lots currently held in this facility.
        // Reservations do not carry warehouse_id, so this is strictly surfaced separately without
        // deducting from compartment-level physical balance rows.
        $lotIdsInFacility = (clone $balanceQuery)
            ->whereNotNull('produce_lot_id')
            ->distinct()
            ->pluck('produce_lot_id');

        $activeReservationsCount = $lotIdsInFacility->isNotEmpty()
            ? ProduceReservation::query()
                ->whereIn('produce_lot_id', $lotIdsInFacility)
                ->whereIn('status', ['requested', 'confirmed'])
                ->count()
            : 0;

        // DASH-F017: Outbound POs explicitly dispatched from this facility via dispatch_warehouse_id.
        $outboundOrdersCount = PurchaseOrder::query()
            ->where('dispatch_warehouse_id', $wid)
            ->whereIn('status', [
                PurchaseOrder::STATUS_CONFIRMED,
                PurchaseOrder::STATUS_PROCESSING,
                PurchaseOrder::STATUS_READY_FOR_DISPATCH,
                PurchaseOrder::STATUS_DISPATCHED,
            ])
            ->count();

        $movementQuery = InventoryLedgerEntry::query()->where('warehouse_id', $wid);
        if ($from) {
            $movementQuery->where('created_at', '>=', $from);
        }
        if ($to) {
            $movementQuery->where('created_at', '<=', $to);
        }
        $ledgerEntriesCount = $movementQuery->count();

        return [
            [
                'key' => 'active_lots',
                'label' => 'Active Lot Balances',
                'value' => $activeLots,
                'source' => 'inventory_lot_balances',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND balance_micro_units > 0',
                'ca_approved' => true,
            ],
            [
                'key' => 'available_balances',
                'label' => 'Non-Quarantined Balance Rows',
                'value' => $availableLotRows,
                'source' => 'inventory_lot_balances',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND balance_micro_units > 0 AND is_quarantined = 0 (physical rows; lot-level reservations shown separately)',
                'ca_approved' => true,
            ],
            [
                'key' => 'quarantined_balances',
                'label' => 'Quarantined Balance Rows',
                'value' => $quarantinedLotRows,
                'source' => 'inventory_lot_balances',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND balance_micro_units > 0 AND is_quarantined = 1',
                'ca_approved' => true,
            ],
            [
                'key' => 'active_reservations',
                'label' => 'Linked Active Reservations',
                'value' => $activeReservationsCount,
                'source' => 'produce_reservations',
                'calculation' => 'COUNT(*) WHERE produce_lot_id IN (facility lot IDs) AND status IN (requested, confirmed) — lot-level scope',
                'ca_approved' => true,
            ],
            [
                'key' => 'outbound_orders',
                'label' => 'Outbound POs',
                'value' => $outboundOrdersCount,
                'source' => 'purchase_orders',
                'calculation' => 'COUNT(*) WHERE dispatch_warehouse_id = :id AND status IN (confirmed, processing, ready_for_dispatch, dispatched)',
                'ca_approved' => true,
            ],
            [
                'key' => 'incoming_shipments',
                'label' => 'Incoming Consignments',
                'value' => $incomingShipments,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND status IN (dispatched, in_transit, arrived_at_gate)',
                'ca_approved' => true,
            ],
            [
                'key' => 'pending_grns',
                'label' => 'Pending GRNs',
                'value' => $pendingGrns,
                'source' => 'goods_receipt_notes',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND status = draft',
                'ca_approved' => true,
            ],
            [
                'key' => 'storage_compartments',
                'label' => 'Compartments',
                'value' => $compartmentsCount,
                'source' => 'warehouse_compartments',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id',
                'ca_approved' => true,
            ],
            [
                'key' => 'quarantine_zones',
                'label' => 'Quarantine Zones',
                'value' => $quarantineZonesCount,
                'source' => 'warehouse_compartments',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND is_quarantine_zone = 1',
                'ca_approved' => true,
            ],
            [
                'key' => 'active_staff',
                'label' => 'Active Facility Staff',
                'value' => $activeStaffCount,
                'source' => 'warehouse_staff_memberships',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id AND status = active',
                'ca_approved' => true,
            ],
            [
                'key' => 'ledger_entries',
                'label' => 'Ledger Entries',
                'value' => $ledgerEntriesCount,
                'source' => 'inventory_ledger_entries',
                'calculation' => 'COUNT(*) WHERE warehouse_id = :id (optional date range)',
                'ca_approved' => true,
            ],
            [
                'key' => 'storage_utilization',
                'label' => 'Storage Utilization',
                'value' => $utilizationPct !== null ? number_format($utilizationPct, 1) : '—',
                'unit' => $utilizationPct !== null ? '%' : null,
                'subtitle' => $utilizationNote,
                'source' => 'warehouses.total_capacity_kg + inventory_lot_balances',
                'calculation' => 'SUM(kg balances) / total_capacity_kg * 100 (only when all balances are kg and capacity > 0)',
                'ca_approved' => true,
            ],
        ];
    }

    /**
     * Return ONLY warehouses the given actor is authorized to view.
     *
     * @return Collection<int, Warehouse>
     */
    public function authorizedWarehousesFor(User $user): Collection
    {
        if ($user->isSuspended()) {
            return new Collection;
        }

        if ($user->isAdmin()) {
            return Warehouse::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
        }

        $buyerOrgIds = BuyerMember::query()
            ->where('user_id', $user->id)
            ->where('status', BuyerMember::STATUS_ACTIVE)
            ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
            ->pluck('buyer_organization_id');

        $logisticsOrgIds = LogisticsMember::query()
            ->where('user_id', $user->id)
            ->where('status', LogisticsMember::STATUS_ACTIVE)
            ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
            ->pluck('logistics_organization_id');

        $staffWarehouseIds = WarehouseStaffMembership::query()
            ->where('user_id', $user->id)
            ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
            ->pluck('warehouse_id');

        return Warehouse::query()
            ->where(function ($q) use ($buyerOrgIds, $logisticsOrgIds, $staffWarehouseIds): void {
                $q->whereIn('id', $staffWarehouseIds);
                if ($buyerOrgIds->isNotEmpty()) {
                    $q->orWhereIn('owner_buyer_org_id', $buyerOrgIds)
                        ->orWhereIn('operator_buyer_org_id', $buyerOrgIds);
                }
                if ($logisticsOrgIds->isNotEmpty()) {
                    $q->orWhereIn('owner_logistics_org_id', $logisticsOrgIds)
                        ->orWhereIn('operator_logistics_org_id', $logisticsOrgIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'status']);
    }

    /**
     * Build scoped operational payload for the selected Warehouse Operations Centre tab.
     *
     * @return array<string, mixed>
     */
    public function viewData(Warehouse $warehouse, User $actor, Request $request): array
    {
        $requestedTab = (string) $request->query('tab', 'overview');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'overview';

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $metricsList = $this->metricsFor($actor, ['warehouse' => $warehouse]);
        $metrics = collect($metricsList)->keyBy('key');

        $data = [
            'activeTab' => $activeTab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'metrics' => $metrics,
            'authorizedWarehouses' => $this->authorizedWarehousesFor($actor),
            'canOperate' => $actor->can('operate', $warehouse),
            'canManageStaff' => $actor->can('manageStaff', $warehouse),
            'pendingShipments' => new Collection,
            'pendingGrns' => new Collection,
            'recentLedger' => new Collection,
            'lotDistribution' => [],
            'paginatedBalances' => null,
            'paginatedLedger' => null,
            'paginatedShipments' => null,
            'paginatedGrns' => null,
            'paginatedOutbound' => null,
            'quarantinedBalances' => new Collection,
            'recentConversions' => new Collection,
            'qaCandidates' => new Collection,
            'filteredStaff' => $warehouse->staffMemberships,
        ];

        if ($activeTab === 'overview') {
            $data['pendingShipments'] = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'logisticsOrganization:id,name'])
                ->where('warehouse_id', $warehouse->id)
                ->whereIn('status', [
                    Shipment::STATUS_DISPATCHED,
                    Shipment::STATUS_IN_TRANSIT,
                    Shipment::STATUS_ARRIVED_AT_GATE,
                ])
                ->latest('id')
                ->limit(5)
                ->get();

            $data['pendingGrns'] = GoodsReceiptNote::query()
                ->with(['shipment:id,shipment_number', 'purchaseOrder:id,po_number'])
                ->where('warehouse_id', $warehouse->id)
                ->where('status', GoodsReceiptNote::STATUS_DRAFT)
                ->latest('id')
                ->limit(5)
                ->get();

            $data['recentLedger'] = InventoryLedgerEntry::query()
                ->with(['compartment:id,code,name'])
                ->where('warehouse_id', $warehouse->id)
                ->latest('id')
                ->limit(6)
                ->get();

            $data['lotDistribution'] = InventoryLotBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('balance_micro_units', '>', 0)
                ->selectRaw('is_quarantined, COUNT(*) as row_count')
                ->groupBy('is_quarantined')
                ->get()
                ->map(fn ($r) => [
                    'label' => $r->is_quarantined ? 'Quarantined' : 'Available Storage',
                    'count' => (int) $r->row_count,
                    'color' => $r->is_quarantined ? '#d97706' : '#059669',
                ])
                ->values()
                ->all();
        }

        if ($activeTab === 'inventory') {
            $balQ = InventoryLotBalance::query()
                ->with(['compartment:id,code,name,is_quarantine_zone', 'produceLot:id,lot_number'])
                ->where('warehouse_id', $warehouse->id)
                ->where('balance_micro_units', '>', 0);

            if ($search !== '') {
                $balQ->where(function ($sub) use ($search): void {
                    $sub->where('commodity_name', 'like', "%{$search}%")
                        ->orWhere('assigned_grade', 'like', "%{$search}%");
                });
            }
            if ($statusFilter === 'available') {
                $balQ->where('is_quarantined', false);
            } elseif ($statusFilter === 'quarantined') {
                $balQ->where('is_quarantined', true);
            }

            $data['paginatedBalances'] = $balQ->orderByDesc('id')->paginate(15, ['*'], 'balances_page')->withQueryString();

            $ledQ = InventoryLedgerEntry::query()
                ->with(['compartment:id,code,name'])
                ->where('warehouse_id', $warehouse->id);

            if ($search !== '') {
                $ledQ->where(function ($sub) use ($search): void {
                    $sub->where('commodity_name', 'like', "%{$search}%")
                        ->orWhere('transaction_number', 'like', "%{$search}%");
                });
            }

            $data['paginatedLedger'] = $ledQ->orderByDesc('id')->paginate(15, ['*'], 'ledger_page')->withQueryString();
        }

        if ($activeTab === 'inbound') {
            $shipQ = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'logisticsOrganization:id,name'])
                ->where('warehouse_id', $warehouse->id);

            if ($search !== '') {
                $shipQ->where(function ($sub) use ($search): void {
                    $sub->where('shipment_number', 'like', "%{$search}%")
                        ->orWhere('vehicle_number', 'like', "%{$search}%")
                        ->orWhere('transporter_name', 'like', "%{$search}%");
                });
            }
            if ($statusFilter !== '') {
                $shipQ->where('status', $statusFilter);
            }

            $data['paginatedShipments'] = $shipQ->orderByDesc('id')->paginate(15, ['*'], 'shipments_page')->withQueryString();

            $grnQ = GoodsReceiptNote::query()
                ->with(['shipment:id,shipment_number', 'purchaseOrder:id,po_number'])
                ->where('warehouse_id', $warehouse->id);

            if ($search !== '') {
                $grnQ->where('grn_number', 'like', "%{$search}%");
            }
            if ($statusFilter !== '') {
                $grnQ->where('status', $statusFilter);
            }

            $data['paginatedGrns'] = $grnQ->orderByDesc('id')->paginate(15, ['*'], 'grns_page')->withQueryString();
        }

        if ($activeTab === 'outbound') {
            $outQ = PurchaseOrder::query()
                ->with(['shipments:id,purchase_order_id,shipment_number,status,vehicle_number'])
                ->where('dispatch_warehouse_id', $warehouse->id);

            if ($search !== '') {
                $outQ->where('po_number', 'like', "%{$search}%");
            }
            if ($statusFilter !== '') {
                $outQ->where('status', $statusFilter);
            }

            $data['paginatedOutbound'] = $outQ->orderByDesc('id')->paginate(15, ['*'], 'outbound_page')->withQueryString();
        }

        if ($activeTab === 'quality') {
            $data['quarantinedBalances'] = InventoryLotBalance::query()
                ->with(['compartment:id,code,name', 'produceLot:id,lot_number'])
                ->where('warehouse_id', $warehouse->id)
                ->where('balance_micro_units', '>', 0)
                ->where('is_quarantined', true)
                ->orderByDesc('id')
                ->get();

            $data['recentConversions'] = UnitConversionTransaction::query()
                ->where('warehouse_id', $warehouse->id)
                ->orderByDesc('id')
                ->limit(15)
                ->get();

            $data['qaCandidates'] = $warehouse->staffMemberships
                ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
                ->filter(fn ($m) => $m->user !== null)
                ->values();
        }

        if ($activeTab === 'team') {
            $staff = $warehouse->staffMemberships;
            if ($statusFilter !== '') {
                $staff = $staff->where('status', $statusFilter);
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $staff = $staff->filter(function ($m) use ($needle): bool {
                    return str_contains(mb_strtolower((string) $m->user?->name), $needle)
                        || str_contains(mb_strtolower((string) $m->user?->email), $needle)
                        || str_contains(mb_strtolower((string) $m->role_in_facility), $needle);
                });
            }
            $data['filteredStaff'] = $staff->values();
        }

        return $data;
    }
}

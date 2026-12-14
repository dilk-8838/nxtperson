<?php

namespace App\Services\Dashboard;

use App\Contracts\DashboardMetricsProvider;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\Shipment;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Authorized, database-backed KPI & operational query service for the
 * Logistics Operations Centre (DASH-003).
 *
 * Strictly scoped to logistics_organization_id. Never fabricates GPS tracking,
 * on-time delivery %, or financial/freight metrics (NOT CA APPROVED).
 */
class LogisticsMetricsProvider implements DashboardMetricsProvider
{
    public const VALID_TABS = [
        'overview',
        'shipments',
        'deliveries',
        'exceptions',
        'team',
    ];

    /**
     * @param  array<string, mixed>  $scope  Must include 'organization' (LogisticsOrganization) or 'organization_id' (int).
     */
    public function metricsFor(
        User $actor,
        array $scope = [],
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null
    ): array {
        $organization = $scope['organization'] ?? null;
        if (! $organization instanceof LogisticsOrganization) {
            $orgId = (int) ($scope['organization_id'] ?? 0);
            $organization = LogisticsOrganization::findOrFail($orgId);
        }

        if (! $actor->can('view', $organization)) {
            abort(403, 'Unauthorized to view metrics for this logistics organization.');
        }

        $base = Shipment::query()->where('logistics_organization_id', $organization->id);
        if ($from) {
            $base->where('created_at', '>=', $from);
        }
        if ($to) {
            $base->where('created_at', '<=', $to);
        }

        $activeShipments = (clone $base)->whereIn('status', [
            Shipment::STATUS_DRAFT,
            Shipment::STATUS_DISPATCH_AUTHORIZED,
            Shipment::STATUS_DISPATCHED,
            Shipment::STATUS_IN_TRANSIT,
            Shipment::STATUS_ARRIVED_AT_GATE,
        ])->count();

        $awaitingDispatch = (clone $base)->whereIn('status', [
            Shipment::STATUS_DRAFT,
            Shipment::STATUS_DISPATCH_AUTHORIZED,
        ])->count();

        $inTransit = (clone $base)->whereIn('status', [
            Shipment::STATUS_DISPATCHED,
            Shipment::STATUS_IN_TRANSIT,
        ])->count();

        $arrivedAtGate = (clone $base)->where('status', Shipment::STATUS_ARRIVED_AT_GATE)->count();
        $completedDeliveries = (clone $base)->where('status', Shipment::STATUS_DELIVERED)->count();
        $cancelledShipments = (clone $base)->where('status', Shipment::STATUS_CANCELLED)->count();

        $pendingEvidence = (clone $base)
            ->whereIn('status', [Shipment::STATUS_ARRIVED_AT_GATE, Shipment::STATUS_DELIVERED])
            ->whereNull('delivery_evidence_path')
            ->count();

        $activeStaff = $organization->members()
            ->where('status', LogisticsMember::STATUS_ACTIVE)
            ->count();

        return [
            [
                'key' => 'active_shipments',
                'label' => 'Active Shipments',
                'value' => $activeShipments,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status IN (draft, dispatch_authorized, dispatched, in_transit, arrived_at_gate)',
                'ca_approved' => true,
            ],
            [
                'key' => 'awaiting_dispatch',
                'label' => 'Awaiting Dispatch',
                'value' => $awaitingDispatch,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status IN (draft, dispatch_authorized)',
                'ca_approved' => true,
            ],
            [
                'key' => 'in_transit',
                'label' => 'In Transit',
                'value' => $inTransit,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status IN (dispatched, in_transit)',
                'ca_approved' => true,
            ],
            [
                'key' => 'arrived_at_gate',
                'label' => 'Arrived at Gate',
                'value' => $arrivedAtGate,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status = arrived_at_gate',
                'ca_approved' => true,
            ],
            [
                'key' => 'completed_deliveries',
                'label' => 'Completed Deliveries',
                'value' => $completedDeliveries,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status = delivered',
                'ca_approved' => true,
            ],
            [
                'key' => 'cancelled_shipments',
                'label' => 'Cancelled',
                'value' => $cancelledShipments,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status = cancelled',
                'ca_approved' => true,
            ],
            [
                'key' => 'pending_evidence',
                'label' => 'Pending Evidence',
                'value' => $pendingEvidence,
                'source' => 'shipments',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status IN (arrived_at_gate, delivered) AND delivery_evidence_path IS NULL',
                'ca_approved' => true,
            ],
            [
                'key' => 'active_staff',
                'label' => 'Active Team Members',
                'value' => $activeStaff,
                'source' => 'logistics_members',
                'calculation' => 'COUNT(*) WHERE logistics_organization_id = :id AND status = active',
                'ca_approved' => true,
            ],
        ];
    }

    /**
     * Return ONLY logistics organizations the actor is authorized to view.
     *
     * @return Collection<int, LogisticsOrganization>
     */
    public function authorizedOrganizationsFor(User $user): Collection
    {
        if ($user->isSuspended()) {
            return new Collection;
        }

        if ($user->isAdmin()) {
            return LogisticsOrganization::query()->orderBy('name')->get();
        }

        $orgIds = LogisticsMember::query()
            ->where('user_id', $user->id)
            ->where('status', LogisticsMember::STATUS_ACTIVE)
            ->pluck('logistics_organization_id');

        return LogisticsOrganization::query()
            ->whereIn('id', $orgIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Build scoped operational payload for the selected Logistics Operations Centre tab.
     *
     * @return array<string, mixed>
     */
    public function viewData(LogisticsOrganization $organization, User $actor, Request $request): array
    {
        $requestedTab = (string) $request->query('tab', 'overview');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'overview';
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $metrics = collect($this->metricsFor($actor, ['organization' => $organization]))->keyBy('key');

        $data = [
            'activeTab' => $activeTab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'metrics' => $metrics,
            'authorizedOrganizations' => $this->authorizedOrganizationsFor($actor),
            'canManageMembers' => $actor->can('manageMembers', $organization),
            'statusDistribution' => [],
            'recentShipments' => new Collection,
            'exceptionShipments' => new Collection,
            'paginatedShipments' => null,
            'paginatedDeliveries' => null,
            'paginatedExceptions' => null,
            'filteredMembers' => $organization->members,
        ];

        if ($activeTab === 'overview') {
            $statusPalette = [
                Shipment::STATUS_DRAFT => ['Draft', '#94a3b8'],
                Shipment::STATUS_DISPATCH_AUTHORIZED => ['Authorized', '#64748b'],
                Shipment::STATUS_DISPATCHED => ['Dispatched', '#0284c7'],
                Shipment::STATUS_IN_TRANSIT => ['In Transit', '#0c365b'],
                Shipment::STATUS_ARRIVED_AT_GATE => ['Arrived at Gate', '#d97706'],
                Shipment::STATUS_DELIVERED => ['Delivered', '#059669'],
                Shipment::STATUS_CANCELLED => ['Cancelled', '#e11d48'],
            ];

            $data['statusDistribution'] = Shipment::query()
                ->where('logistics_organization_id', $organization->id)
                ->selectRaw('status, COUNT(*) as row_count')
                ->groupBy('status')
                ->get()
                ->map(function ($r) use ($statusPalette): array {
                    [$label, $color] = $statusPalette[$r->status] ?? [ucfirst(str_replace('_', ' ', (string) $r->status)), '#64748b'];

                    return ['label' => $label, 'count' => (int) $r->row_count, 'color' => $color];
                })
                ->values()
                ->all();

            $data['recentShipments'] = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name'])
                ->where('logistics_organization_id', $organization->id)
                ->latest('updated_at')
                ->limit(6)
                ->get();

            $data['exceptionShipments'] = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name'])
                ->where('logistics_organization_id', $organization->id)
                ->where(function ($q): void {
                    $q->where('status', Shipment::STATUS_CANCELLED)
                        ->orWhere(function ($sub): void {
                            $sub->whereIn('status', [Shipment::STATUS_ARRIVED_AT_GATE, Shipment::STATUS_DELIVERED])
                                ->whereNull('delivery_evidence_path');
                        });
                })
                ->latest('updated_at')
                ->limit(5)
                ->get();
        }

        if ($activeTab === 'shipments') {
            $shipQ = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name', 'goodsReceiptNote:id,grn_number,status'])
                ->where('logistics_organization_id', $organization->id);

            if ($search !== '') {
                $shipQ->where(function ($sub) use ($search): void {
                    $sub->where('shipment_number', 'like', "%{$search}%")
                        ->orWhere('vehicle_number', 'like', "%{$search}%")
                        ->orWhere('driver_name', 'like', "%{$search}%")
                        ->orWhere('transporter_name', 'like', "%{$search}%");
                });
            }
            if ($statusFilter !== '') {
                $shipQ->where('status', $statusFilter);
            }

            $data['paginatedShipments'] = $shipQ->orderByDesc('id')->paginate(15, ['*'], 'shipments_page')->withQueryString();
        }

        if ($activeTab === 'deliveries') {
            $delQ = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name', 'goodsReceiptNote:id,grn_number,status'])
                ->where('logistics_organization_id', $organization->id)
                ->whereIn('status', [Shipment::STATUS_ARRIVED_AT_GATE, Shipment::STATUS_DELIVERED]);

            if ($statusFilter === 'missing_evidence') {
                $delQ->whereNull('delivery_evidence_path');
            } elseif ($statusFilter === 'with_evidence') {
                $delQ->whereNotNull('delivery_evidence_path');
            }

            $data['paginatedDeliveries'] = $delQ->orderByDesc('id')->paginate(15, ['*'], 'deliveries_page')->withQueryString();
        }

        if ($activeTab === 'exceptions') {
            $excQ = Shipment::query()
                ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name'])
                ->where('logistics_organization_id', $organization->id)
                ->where(function ($q): void {
                    $q->where('status', Shipment::STATUS_CANCELLED)
                        ->orWhere(function ($sub): void {
                            $sub->whereIn('status', [Shipment::STATUS_ARRIVED_AT_GATE, Shipment::STATUS_DELIVERED])
                                ->whereNull('delivery_evidence_path');
                        });
                });

            $data['paginatedExceptions'] = $excQ->orderByDesc('updated_at')->paginate(15, ['*'], 'exceptions_page')->withQueryString();
        }

        if ($activeTab === 'team') {
            $members = $organization->members;
            if ($statusFilter !== '') {
                $members = $members->where('status', $statusFilter);
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $members = $members->filter(function ($m) use ($needle): bool {
                    return str_contains(mb_strtolower((string) $m->user?->name), $needle)
                        || str_contains(mb_strtolower((string) $m->user?->email), $needle)
                        || str_contains(mb_strtolower((string) $m->role_in_org), $needle);
                });
            }
            $data['filteredMembers'] = $members->values();
        }

        return $data;
    }
}

<?php

namespace App\Services\Dashboard;

use App\Contracts\DashboardMetricsProvider;
use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\Dispute;
use App\Models\GoodsReceiptNote;
use App\Models\Invoice;
use App\Models\ProcurementRequirement;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Shipment;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Authorized, database-backed KPI & operational query service for the
 * Buyer / Exporter Operations Centre (DASH-006).
 *
 * Strictly scoped to the authenticated buyer user and active BuyerOrganization.
 * Excludes unapproved financial metrics (NOT CA APPROVED).
 */
class BuyerMetricsProvider implements DashboardMetricsProvider
{
    public const VALID_TABS = [
        'overview',
        'procurement',
        'orders',
        'deliveries',
        'commercial',
        'team',
    ];

    /**
     * @return Collection<int, BuyerOrganization>
     */
    public function authorizedOrganizationsFor(User $user): Collection
    {
        if ($user->isSuspended()) {
            return new Collection;
        }

        if ($user->isAdmin()) {
            return BuyerOrganization::query()->orderBy('name')->get();
        }

        $orgIds = BuyerMember::query()
            ->where('user_id', $user->id)
            ->where('status', BuyerMember::STATUS_ACTIVE)
            ->pluck('buyer_organization_id');

        return BuyerOrganization::query()
            ->whereIn('id', $orgIds)
            ->where('status', BuyerOrganization::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    public function metricsFor(
        User $actor,
        array $scope = [],
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null
    ): array {
        $org = $scope['organization'] ?? null;
        $orgId = ($org instanceof BuyerOrganization && $org->isActive()) ? $org->id : null;

        $poBase = PurchaseOrder::query()->where(function ($q) use ($actor, $orgId): void {
            $q->where(function ($personal) use ($actor): void {
                $personal->where('buyer_id', $actor->id)
                    ->whereNull('buyer_organization_id');
            });
            if ($orgId !== null) {
                $q->orWhere('buyer_organization_id', $orgId);
            }
        });
        $poIds = (clone $poBase)->pluck('id');

        $reqCount = ProcurementRequirement::query()
            ->where('buyer_id', $actor->id)
            ->whereIn('status', [ProcurementRequirement::STATUS_OPEN, ProcurementRequirement::STATUS_RFQ_CREATED])
            ->count();

        $rfqIds = Rfq::query()->where('buyer_id', $actor->id)->pluck('id');
        $openRfqsCount = Rfq::query()
            ->where('buyer_id', $actor->id)
            ->whereIn('status', [Rfq::STATUS_OPEN, Rfq::STATUS_QUOTATIONS_RECEIVED, Rfq::STATUS_PARTIALLY_ACCEPTED])
            ->count();

        $receivedQuotations = $rfqIds->isNotEmpty()
            ? Quotation::query()->whereIn('rfq_id', $rfqIds)->count()
            : 0;

        $pendingReservations = ProduceReservation::query()
            ->where('buyer_id', $actor->id)
            ->whereIn('status', ['requested', 'confirmed'])
            ->count();

        $activeOrders = (clone $poBase)->whereIn('status', [
            PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
        ])->count();

        $pendingDeliveries = $poIds->isNotEmpty()
            ? Shipment::query()
                ->whereIn('purchase_order_id', $poIds)
                ->whereIn('status', [Shipment::STATUS_DISPATCHED, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_ARRIVED_AT_GATE])
                ->count()
            : 0;

        $pendingGrns = $poIds->isNotEmpty()
            ? GoodsReceiptNote::query()
                ->whereIn('purchase_order_id', $poIds)
                ->where('status', GoodsReceiptNote::STATUS_DRAFT)
                ->count()
            : 0;

        $openDisputes = $poIds->isNotEmpty()
            ? Dispute::query()
                ->whereIn('purchase_order_id', $poIds)
                ->whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW, Dispute::STATUS_ESCALATED])
                ->count()
            : 0;

        $activeMembers = $org instanceof BuyerOrganization
            ? $org->members()->where('status', BuyerMember::STATUS_ACTIVE)->count()
            : 0;

        return [
            ['key' => 'active_requirements', 'label' => 'Active Requirements', 'value' => $reqCount, 'source' => 'procurement_requirements', 'calculation' => 'COUNT(*) WHERE buyer_id = :uid AND status IN (open, rfq_created)', 'ca_approved' => true],
            ['key' => 'open_rfqs', 'label' => 'Open RFQs', 'value' => $openRfqsCount, 'source' => 'rfqs', 'calculation' => 'COUNT(*) WHERE buyer_id = :uid AND status IN (open, quotations_received, partially_accepted)', 'ca_approved' => true],
            ['key' => 'received_quotations', 'label' => 'Received Quotations', 'value' => $receivedQuotations, 'source' => 'quotations', 'calculation' => 'COUNT(*) WHERE rfq_id IN (buyer rfqs)', 'ca_approved' => true],
            ['key' => 'pending_reservations', 'label' => 'Active Reservations', 'value' => $pendingReservations, 'source' => 'produce_reservations', 'calculation' => 'COUNT(*) WHERE buyer_id = :uid AND status IN (requested, confirmed)', 'ca_approved' => true],
            ['key' => 'active_orders', 'label' => 'Active Purchase Orders', 'value' => $activeOrders, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) non-terminal POs for buyer/org', 'ca_approved' => true],
            ['key' => 'pending_deliveries', 'label' => 'Pending Deliveries', 'value' => $pendingDeliveries, 'source' => 'shipments', 'calculation' => 'COUNT(*) WHERE purchase_order_id IN (buyer POs) AND status IN (dispatched, in_transit, arrived_at_gate)', 'ca_approved' => true],
            ['key' => 'pending_grns', 'label' => 'Pending GRNs', 'value' => $pendingGrns, 'source' => 'goods_receipt_notes', 'calculation' => 'COUNT(*) WHERE purchase_order_id IN (buyer POs) AND status = draft', 'ca_approved' => true],
            ['key' => 'open_disputes', 'label' => 'Open Disputes', 'value' => $openDisputes, 'source' => 'disputes', 'calculation' => 'COUNT(*) WHERE purchase_order_id IN (buyer POs) AND status IN (open, under_review, escalated)', 'ca_approved' => true],
            ['key' => 'active_members', 'label' => 'Active Team Members', 'value' => $activeMembers, 'source' => 'buyer_members', 'calculation' => 'COUNT(*) WHERE buyer_organization_id = :org AND status = active', 'ca_approved' => true],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(User $buyer, Request $request): array
    {
        $authorizedOrgs = $this->authorizedOrganizationsFor($buyer);
        $requestedOrgId = $request->query('org');
        $organization = null;

        if ($requestedOrgId !== null && $requestedOrgId !== '') {
            $organization = $authorizedOrgs->firstWhere('id', (int) $requestedOrgId);
            if (! $organization) {
                abort(403, 'Unauthorized to access the requested buyer organization.');
            }
        } else {
            $organization = $authorizedOrgs->first();
        }

        if ($organization) {
            $organization->load(['members.user']);
        }

        $requestedTab = (string) $request->query('tab', 'overview');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'overview';
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $metrics = collect($this->metricsFor($buyer, ['organization' => $organization]))->keyBy('key');

        $poScope = PurchaseOrder::query()->where(function ($q) use ($buyer, $organization): void {
            $q->where(function ($personal) use ($buyer): void {
                $personal->where('buyer_id', $buyer->id)
                    ->whereNull('buyer_organization_id');
            });
            if ($organization) {
                $q->orWhere('buyer_organization_id', $organization->id);
            }
        });
        $poIds = (clone $poScope)->pluck('id');

        $data = [
            'activeTab' => $activeTab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'organization' => $organization,
            'authorizedOrganizations' => $authorizedOrgs,
            'canManageMembers' => $organization ? $buyer->can('manageMembers', $organization) : false,
            'metrics' => $metrics,
            'poStatusDistribution' => [],
            'recentOrders' => new Collection,
            'pendingGrns' => new Collection,
            'paginatedRequirements' => null,
            'paginatedRfqs' => null,
            'paginatedOrders' => null,
            'paginatedShipments' => null,
            'paginatedGrns' => null,
            'paginatedInvoices' => null,
            'paginatedDisputes' => null,
            'paginatedReservations' => null,
            'filteredMembers' => $organization ? $organization->members : new Collection,
        ];

        if ($activeTab === 'overview') {
            $palette = [
                PurchaseOrder::STATUS_PENDING_CONFIRMATION => ['Pending', '#d97706'],
                PurchaseOrder::STATUS_CONFIRMED => ['Confirmed', '#0284c7'],
                PurchaseOrder::STATUS_PROCESSING => ['Processing', '#0c365b'],
                PurchaseOrder::STATUS_READY_FOR_DISPATCH => ['Ready', '#6366f1'],
                PurchaseOrder::STATUS_DISPATCHED => ['Dispatched', '#0ea5e9'],
                PurchaseOrder::STATUS_DELIVERED => ['Delivered', '#059669'],
                PurchaseOrder::STATUS_CANCELLED => ['Cancelled', '#e11d48'],
            ];
            $data['poStatusDistribution'] = (clone $poScope)
                ->selectRaw('status, COUNT(*) as row_count')
                ->groupBy('status')
                ->get()
                ->map(function ($r) use ($palette): array {
                    [$label, $color] = $palette[$r->status] ?? [ucfirst(str_replace('_', ' ', (string) $r->status)), '#64748b'];

                    return ['label' => $label, 'count' => (int) $r->row_count, 'color' => $color];
                })
                ->values()
                ->all();

            $data['recentOrders'] = (clone $poScope)->latest('updated_at')->limit(6)->get();
            $data['pendingGrns'] = $poIds->isNotEmpty()
                ? GoodsReceiptNote::query()
                    ->with(['purchaseOrder:id,po_number', 'shipment:id,shipment_number'])
                    ->whereIn('purchase_order_id', $poIds)
                    ->where('status', GoodsReceiptNote::STATUS_DRAFT)
                    ->latest('id')
                    ->limit(5)
                    ->get()
                : new Collection;
        }

        if ($activeTab === 'procurement') {
            $reqQ = ProcurementRequirement::query()->where('buyer_id', $buyer->id);
            if ($search !== '') {
                $reqQ->where(fn ($sub) => $sub->where('title', 'like', "%{$search}%")->orWhere('requirement_number', 'like', "%{$search}%"));
            }
            $data['paginatedRequirements'] = $reqQ->latest('id')->paginate(10, ['*'], 'req_page')->withQueryString();

            $rfqQ = Rfq::query()->withCount('quotations')->where('buyer_id', $buyer->id);
            if ($search !== '') {
                $rfqQ->where(fn ($sub) => $sub->where('title', 'like', "%{$search}%")->orWhere('rfq_number', 'like', "%{$search}%"));
            }
            $data['paginatedRfqs'] = $rfqQ->latest('id')->paginate(10, ['*'], 'rfq_page')->withQueryString();

            $data['paginatedReservations'] = ProduceReservation::query()
                ->with(['lot:id,lot_number,variety,crop_slug'])
                ->where('buyer_id', $buyer->id)
                ->latest('id')
                ->paginate(10, ['*'], 'res_page')
                ->withQueryString();
        }

        if ($activeTab === 'orders') {
            $ordQ = clone $poScope;
            if ($search !== '') {
                $ordQ->where(fn ($sub) => $sub->where('po_number', 'like', "%{$search}%")->orWhere('item_description', 'like', "%{$search}%"));
            }
            if ($statusFilter !== '') {
                $ordQ->where('status', $statusFilter);
            }
            $data['paginatedOrders'] = $ordQ->latest('id')->paginate(15, ['*'], 'orders_page')->withQueryString();
        }

        if ($activeTab === 'deliveries') {
            $data['paginatedShipments'] = $poIds->isNotEmpty()
                ? Shipment::query()
                    ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name'])
                    ->whereIn('purchase_order_id', $poIds)
                    ->latest('id')
                    ->paginate(10, ['*'], 'ship_page')
                    ->withQueryString()
                : Shipment::query()->whereRaw('1 = 0')->paginate(10);

            $data['paginatedGrns'] = $poIds->isNotEmpty()
                ? GoodsReceiptNote::query()
                    ->with(['purchaseOrder:id,po_number', 'shipment:id,shipment_number'])
                    ->whereIn('purchase_order_id', $poIds)
                    ->latest('id')
                    ->paginate(10, ['*'], 'grn_page')
                    ->withQueryString()
                : GoodsReceiptNote::query()->whereRaw('1 = 0')->paginate(10);
        }

        if ($activeTab === 'commercial') {
            $data['paginatedInvoices'] = $poIds->isNotEmpty()
                ? Invoice::query()
                    ->whereIn('purchase_order_id', $poIds)
                    ->latest('id')
                    ->paginate(10, ['*'], 'inv_page')
                    ->withQueryString()
                : Invoice::query()->whereRaw('1 = 0')->paginate(10);

            $data['paginatedDisputes'] = $poIds->isNotEmpty()
                ? Dispute::query()
                    ->with(['purchaseOrder:id,po_number'])
                    ->whereIn('purchase_order_id', $poIds)
                    ->latest('id')
                    ->paginate(10, ['*'], 'disp_page')
                    ->withQueryString()
                : Dispute::query()->whereRaw('1 = 0')->paginate(10);
        }

        if ($activeTab === 'team' && $organization) {
            $members = $organization->members;
            if ($statusFilter !== '') {
                $members = $members->where('status', $statusFilter);
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $members = $members->filter(fn ($m) => str_contains(mb_strtolower((string) $m->user?->name), $needle)
                    || str_contains(mb_strtolower((string) $m->user?->email), $needle));
            }
            $data['filteredMembers'] = $members->values();
        }

        return $data;
    }
}

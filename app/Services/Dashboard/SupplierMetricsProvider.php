<?php

namespace App\Services\Dashboard;

use App\Contracts\DashboardMetricsProvider;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Shared, authorized, database-backed KPI & operational query service for
 * BOTH Supplier Operations Centre (DASH-007) AND Distributor Operations Centre (DASH-005).
 *
 * Strictly scoped to the authenticated user's active SupplierOrganization.
 * Does NOT broaden permissions or invent distributor territories/commissions.
 */
class SupplierMetricsProvider implements DashboardMetricsProvider
{
    public const VALID_TABS = [
        'overview',
        'catalogue',
        'orders',
        'shipments',
        'commercial',
        'team',
    ];

    /**
     * @param  array<string, mixed>  $scope  Must include 'organization' (SupplierOrganization).
     */
    public function metricsFor(
        User $actor,
        array $scope = [],
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null
    ): array {
        $org = $scope['organization'] ?? null;
        if (! $org instanceof SupplierOrganization) {
            $org = $actor->primarySupplierOrganization();
        }

        $orgId = $org?->id;

        $productQuery = Product::query();
        if ($orgId !== null) {
            $productQuery->where('supplier_organization_id', $orgId);
        } else {
            $productQuery->whereRaw('1 = 0');
        }
        $activeProducts = (clone $productQuery)->where('is_active', true)->count();
        $availableProducts = (clone $productQuery)->where('is_active', true)->where('is_available', true)->count();

        $poQuery = PurchaseOrder::query()->where(function ($q) use ($actor, $orgId): void {
            $q->where('seller_user_id', $actor->id);
            if ($orgId !== null) {
                $q->orWhere('supplier_organization_id', $orgId);
            }
        });
        $poIds = (clone $poQuery)->pluck('id');

        $incomingOrders = (clone $poQuery)->count();
        $pendingOrders = (clone $poQuery)->where('status', PurchaseOrder::STATUS_PENDING_CONFIRMATION)->count();
        $awaitingFulfilment = (clone $poQuery)->whereIn('status', [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
        ])->count();
        $dispatchedOrders = (clone $poQuery)->where('status', PurchaseOrder::STATUS_DISPATCHED)->count();
        $completedOrders = (clone $poQuery)->where('status', PurchaseOrder::STATUS_DELIVERED)->count();

        $openDisputes = $poIds->isNotEmpty()
            ? Dispute::query()
                ->whereIn('purchase_order_id', $poIds)
                ->whereIn('status', [Dispute::STATUS_OPEN, Dispute::STATUS_UNDER_REVIEW, Dispute::STATUS_ESCALATED])
                ->count()
            : 0;

        $activeTeam = $org
            ? $org->supplierMembers()->where('status', SupplierMember::STATUS_ACTIVE)->count()
            : 0;

        return [
            ['key' => 'active_products', 'label' => 'Active Products', 'value' => $activeProducts, 'source' => 'products', 'calculation' => 'COUNT(*) WHERE supplier_organization_id = :org AND is_active = 1', 'ca_approved' => true],
            ['key' => 'available_products', 'label' => 'Available Listings', 'value' => $availableProducts, 'source' => 'products', 'calculation' => 'COUNT(*) WHERE supplier_organization_id = :org AND is_active = 1 AND is_available = 1', 'ca_approved' => true],
            ['key' => 'incoming_orders', 'label' => 'Total Orders', 'value' => $incomingOrders, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) WHERE seller_user_id = :uid OR supplier_organization_id = :org', 'ca_approved' => true],
            ['key' => 'pending_orders', 'label' => 'Pending Confirmation', 'value' => $pendingOrders, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) WHERE status = pending_confirmation', 'ca_approved' => true],
            ['key' => 'awaiting_fulfilment', 'label' => 'Awaiting Fulfilment', 'value' => $awaitingFulfilment, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) WHERE status IN (confirmed, processing, ready_for_dispatch)', 'ca_approved' => true],
            ['key' => 'dispatched_orders', 'label' => 'Dispatched', 'value' => $dispatchedOrders, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) WHERE status = dispatched', 'ca_approved' => true],
            ['key' => 'completed_orders', 'label' => 'Completed Deliveries', 'value' => $completedOrders, 'source' => 'purchase_orders', 'calculation' => 'COUNT(*) WHERE status = delivered', 'ca_approved' => true],
            ['key' => 'open_disputes', 'label' => 'Open Disputes', 'value' => $openDisputes, 'source' => 'disputes', 'calculation' => 'COUNT(*) WHERE purchase_order_id IN (seller POs) AND status IN (open, under_review, escalated)', 'ca_approved' => true],
            ['key' => 'active_team', 'label' => 'Active Team Members', 'value' => $activeTeam, 'source' => 'supplier_members', 'calculation' => 'COUNT(*) WHERE supplier_organization_id = :org AND status = active', 'ca_approved' => true],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(User $user, SupplierOrganization $organization, Request $request, string $mode = 'supplier'): array
    {
        $requestedTab = (string) $request->query('tab', 'overview');
        $activeTab = in_array($requestedTab, self::VALID_TABS, true) ? $requestedTab : 'overview';
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $metrics = collect($this->metricsFor($user, ['organization' => $organization]))->keyBy('key');

        $poScope = PurchaseOrder::query()->where(function ($q) use ($user, $organization): void {
            $q->where('seller_user_id', $user->id)
                ->orWhere('supplier_organization_id', $organization->id);
        });
        $poIds = (clone $poScope)->pluck('id');

        $data = [
            'mode' => $mode === 'distributor' ? 'distributor' : 'supplier',
            'activeTab' => $activeTab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'metrics' => $metrics,
            'statusDistribution' => [],
            'recentOrders' => new Collection,
            'paginatedProducts' => null,
            'paginatedOrders' => null,
            'paginatedShipments' => null,
            'paginatedInvoices' => null,
            'paginatedDisputes' => null,
            'filteredMembers' => $organization->supplierMembers()->with('user')->orderBy('id')->get(),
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

            $data['statusDistribution'] = (clone $poScope)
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
        }

        if ($activeTab === 'catalogue') {
            $prodQ = Product::query()->where('supplier_organization_id', $organization->id);
            if ($search !== '') {
                $prodQ->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")->orWhere('brand_name', 'like', "%{$search}%"));
            }
            if ($statusFilter === 'available') {
                $prodQ->where('is_active', true)->where('is_available', true);
            } elseif ($statusFilter === 'inactive') {
                $prodQ->where('is_active', false);
            }
            $data['paginatedProducts'] = $prodQ->latest('id')->paginate(15, ['*'], 'prod_page')->withQueryString();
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

        if ($activeTab === 'shipments') {
            $data['paginatedShipments'] = $poIds->isNotEmpty()
                ? Shipment::query()
                    ->with(['purchaseOrder:id,po_number', 'warehouse:id,code,name'])
                    ->whereIn('purchase_order_id', $poIds)
                    ->latest('id')
                    ->paginate(15, ['*'], 'ship_page')
                    ->withQueryString()
                : Shipment::query()->whereRaw('1 = 0')->paginate(15);
        }

        if ($activeTab === 'commercial') {
            $data['paginatedInvoices'] = $poIds->isNotEmpty()
                ? Invoice::query()->whereIn('purchase_order_id', $poIds)->latest('id')->paginate(10, ['*'], 'inv_page')->withQueryString()
                : Invoice::query()->whereRaw('1 = 0')->paginate(10);

            $data['paginatedDisputes'] = $poIds->isNotEmpty()
                ? Dispute::query()->with(['purchaseOrder:id,po_number'])->whereIn('purchase_order_id', $poIds)->latest('id')->paginate(10, ['*'], 'disp_page')->withQueryString()
                : Dispute::query()->whereRaw('1 = 0')->paginate(10);
        }

        if ($activeTab === 'team') {
            $members = $data['filteredMembers'];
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

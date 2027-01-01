@extends('layouts.dashboard')

@php
    $mode = $dashboard['mode'] ?? 'supplier';
    $isDistributor = $mode === 'distributor';
    $titlePrefix = $isDistributor ? 'Distributor' : 'Supplier';
    $routeName = $isDistributor ? 'distributor.dashboard' : 'supplier.dashboard';
    $activeTab = $dashboard['activeTab'] ?? 'overview';
    $metrics = $dashboard['metrics'] ?? collect();
    $search = $dashboard['search'] ?? '';
    $statusFilter = $dashboard['statusFilter'] ?? '';

    $tabs = [
        ['key' => 'overview',   'label' => 'Overview',          'icon' => 'home'],
        ['key' => 'catalogue',  'label' => $isDistributor ? 'Catalogue & Stock' : 'Product Catalogue', 'icon' => 'store'],
        ['key' => 'orders',     'label' => $isDistributor ? 'Distribution Orders' : 'Sales & Orders',  'icon' => 'file-text'],
        ['key' => 'shipments',  'label' => 'Dispatches',        'icon' => 'truck'],
        ['key' => 'commercial', 'label' => 'Commercial',        'icon' => 'briefcase'],
        ['key' => 'team',       'label' => 'Org & Team',        'icon' => 'users'],
    ];
    $tabRoute = fn (string $tab) => route($routeName, ['tab' => $tab]);
@endphp

@section('title', $organization->name . ' — ' . $titlePrefix . ' Operations Centre')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $organization->district }}, {{ $organization->state }}</p>
@endsection

@section('sidebar-extra')
    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-500">
            {{ $isDistributor ? 'Distribution Centre' : 'Supply Centre' }}
        </p>
        @foreach($tabs as $t)
            @php $isTabActive = $activeTab === $t['key']; @endphp
            <a href="{{ $tabRoute($t['key']) }}"
               title="{{ $t['label'] }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30',
                   'bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]' => $isTabActive,
                   'text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]' => ! $isTabActive,
               ])>
                @if($isTabActive)
                    <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-emerald-600"></span>
                @endif
                <x-icon :name="$t['icon']" @class(['w-4 h-4 shrink-0', 'text-[#0c365b]' => $isTabActive, 'text-slate-500 group-hover:text-[#0c365b]' => ! $isTabActive]) />
                <span class="dash-sidebar-text truncate">{{ $t['label'] }}</span>
            </a>
        @endforeach
    </div>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$organization->name"
        :status="'Org Verification: ' . ucfirst((string) ($organization->verification_status ?? 'pending'))"
        :status-tone="$organization->verification_status ?? 'pending'"
        :context="$titlePrefix . ' Operations Centre • ' . $organization->district . ', ' . $organization->state"
        :breadcrumbs="[
            ['label' => $titlePrefix],
            ['label' => $organization->name],
        ]">
        <x-slot:actions>
            <a href="{{ route('supplier.products.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Manage Catalogue
            </a>
            <a href="{{ route('supplier.products.create') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                Add Product
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    @if($isDistributor)
        <x-dashboard.alert-banner
            variant="info"
            title="Organization Verification vs Contract Status:"
            message="This badge reflects organization verification only—it is not an NxtPerson Verified Distributor contract badge. Territory assignments, reseller tiers, and commissions require separate owner approval." />
    @endif

    <nav aria-label="{{ $titlePrefix }} Sections" class="flex items-center gap-1 border-b border-[#e3e5e8] overflow-x-auto pb-px -mb-1">
        @foreach($tabs as $t)
            @php $isTabActive = $activeTab === $t['key']; @endphp
            <a href="{{ $tabRoute($t['key']) }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'inline-flex items-center gap-1.5 px-3 py-2 text-[12px] whitespace-nowrap border-b-2 transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded-t-md',
                   'border-[#0c365b] text-[#0c365b] font-semibold' => $isTabActive,
                   'border-transparent text-slate-500 font-medium hover:text-[#0c365b] hover:border-slate-300' => ! $isTabActive,
               ])>
                <x-icon :name="$t['icon']" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>{{ $t['label'] }}</span>
            </a>
        @endforeach
    </nav>

    @if($activeTab === 'overview')
        @php
            $mProd = $metrics->get('active_products');
            $mAvail = $metrics->get('available_products');
            $mTotal = $metrics->get('incoming_orders');
            $mPend = $metrics->get('pending_orders');
            $mFulf = $metrics->get('awaiting_fulfilment');
            $mDisp = $metrics->get('dispatched_orders');
            $mDone = $metrics->get('completed_orders');
            $mIssues = $metrics->get('open_disputes');
            $mTeam = $metrics->get('active_team');
            $dist = $dashboard['statusDistribution'] ?? [];
            $distTotal = array_sum(array_column($dist, 'count'));
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            @if($isDistributor)
                <x-dashboard.kpi-card label="Pending Confirmation" :value="$mPend['value'] ?? 0" subtitle="Distribution orders needing action" icon="file-text" tone="amber" :href="$tabRoute('orders')" :calculation="$mPend['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Dispatched Orders" :value="$mDisp['value'] ?? 0" subtitle="{{ $mDone['value'] ?? 0 }} completed deliveries" icon="truck" tone="blue" :href="$tabRoute('shipments')" :calculation="$mDisp['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Awaiting Fulfilment" :value="$mFulf['value'] ?? 0" subtitle="Confirmed / processing / ready" icon="package" tone="default" :href="$tabRoute('orders')" :calculation="$mFulf['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Active Products" :value="$mProd['value'] ?? 0" subtitle="{{ $mAvail['value'] ?? 0 }} available catalogue listings" icon="store" tone="emerald" :href="$tabRoute('catalogue')" :calculation="$mProd['calculation'] ?? null" />
            @else
                <x-dashboard.kpi-card label="Active Products" :value="$mProd['value'] ?? 0" subtitle="{{ $mAvail['value'] ?? 0 }} available listings" icon="store" tone="emerald" :href="$tabRoute('catalogue')" :calculation="$mProd['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Pending Confirmation" :value="$mPend['value'] ?? 0" subtitle="Orders requiring action" icon="file-text" tone="amber" :href="$tabRoute('orders')" :calculation="$mPend['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Awaiting Fulfilment" :value="$mFulf['value'] ?? 0" subtitle="Confirmed / processing / ready" icon="package" tone="blue" :href="$tabRoute('orders')" :calculation="$mFulf['calculation'] ?? null" />
                <x-dashboard.kpi-card label="Dispatched Orders" :value="$mDisp['value'] ?? 0" subtitle="{{ $mDone['value'] ?? 0 }} completed deliveries" icon="truck" tone="default" :href="$tabRoute('shipments')" :calculation="$mDisp['calculation'] ?? null" />
            @endif
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ $tabRoute('orders') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <span class="text-[11px] font-medium text-slate-500">Total Orders</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mTotal['value'] ?? 0 }}</span>
            </a>
            <a href="{{ route($routeName, ['tab' => 'orders', 'status' => 'delivered']) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-emerald-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <span class="text-[11px] font-medium text-slate-500">Completed</span>
                <span class="text-[14px] font-bold text-emerald-700 tabular-nums">{{ $mDone['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('commercial') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-rose-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <span class="text-[11px] font-medium text-slate-500">Open Disputes</span>
                <span class="text-[14px] font-bold text-rose-700 tabular-nums">{{ $mIssues['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('team') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <span class="text-[11px] font-medium text-slate-500">Active Team</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mTeam['value'] ?? 0 }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
            <div class="xl:col-span-2 space-y-4">
                <x-dashboard.chart-card
                    title="{{ $isDistributor ? 'Distribution Order Status' : 'Order Fulfilment Distribution' }}"
                    subtitle="Breakdown of purchase orders assigned to {{ $organization->name }}"
                    empty-title="No incoming orders yet"
                    empty-message="Orders placed against your catalogue or quotations will appear here.">
                    @if($distTotal > 0)
                        <div class="space-y-3">
                            <svg viewBox="0 0 100 6" preserveAspectRatio="none" class="w-full h-4 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Order status distribution">
                                @php $offset = 0; @endphp
                                @foreach($dist as $seg)
                                    @php $pct = ($seg['count'] / $distTotal) * 100; @endphp
                                    <rect x="{{ $offset }}" y="0" width="{{ $pct }}" height="6" fill="{{ $seg['color'] }}"/>
                                    @php $offset += $pct; @endphp
                                @endforeach
                            </svg>
                            <div class="flex flex-wrap items-center gap-4 text-[11.5px]">
                                @foreach($dist as $seg)
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $seg['color'] }}"></span>
                                        <span class="font-medium text-slate-700">{{ $seg['label'] }}</span>
                                        <span class="font-bold text-[#0c365b] tabular-nums">{{ $seg['count'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-dashboard.chart-card>

                <x-dashboard.quick-actions title="{{ $titlePrefix }} Quick Actions">
                    @if($isDistributor)
                        <a href="{{ $tabRoute('orders') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="file-text" class="w-4 h-4 text-sky-700 shrink-0" aria-hidden="true" />
                            <span class="truncate">Review Distribution Orders</span>
                        </a>
                        <a href="{{ $tabRoute('shipments') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="truck" class="w-4 h-4 text-emerald-700 shrink-0" aria-hidden="true" />
                            <span class="truncate">Track Dispatches</span>
                        </a>
                        <a href="{{ route('supplier.products.create') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="store" class="w-4 h-4 text-[#0c365b] shrink-0" aria-hidden="true" />
                            <span class="truncate">Add Catalogue Product</span>
                        </a>
                    @else
                        <a href="{{ route('supplier.products.create') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="store" class="w-4 h-4 text-emerald-700 shrink-0" aria-hidden="true" />
                            <span class="truncate">Add Catalogue Product</span>
                        </a>
                        <a href="{{ $tabRoute('orders') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="file-text" class="w-4 h-4 text-sky-700 shrink-0" aria-hidden="true" />
                            <span class="truncate">Manage Orders</span>
                        </a>
                        <a href="{{ $tabRoute('team') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <x-icon name="users" class="w-4 h-4 text-[#0c365b] shrink-0" aria-hidden="true" />
                            <span class="truncate">Organization & Team</span>
                        </a>
                    @endif
                </x-dashboard.quick-actions>
            </div>

            <div class="space-y-4">
                <x-dashboard.activity-feed title="Recent Orders" empty-title="No recent orders" empty-message="Incoming orders will appear here chronologically.">
                    @foreach($dashboard['recentOrders'] as $po)
                        <div class="px-4 py-2.5 space-y-0.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $po->po_number }}</span>
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($po->status))" :status="$po->status" :dot="false" />
                            </div>
                            <p class="text-[10.5px] text-slate-500 truncate">{{ $po->item_description }} • {{ $po->updated_at?->diffForHumans() }}</p>
                        </div>
                    @endforeach
                </x-dashboard.activity-feed>

                <div class="bg-[#f8f9fb] border border-[#e3e5e8] rounded-xl px-4 py-3 text-[11px] text-slate-500 leading-relaxed space-y-1.5">
                    @if($isDistributor)
                        <p><strong class="text-slate-700">Architecture Note:</strong> Distributor workspace reuses existing Supplier models, routes, and permissions. Org verification shown above does not represent an NxtPerson Verified Distributor contract. Territory management, reseller tiers, and commissions require separate owner approval.</p>
                    @endif
                    <p><strong class="text-slate-700">Catalogue vs Inventory:</strong> Product stock counts represent catalogue availability, not authoritative warehouse ledger stock. Financial records are <span class="font-semibold">NOT CA APPROVED</span>.</p>
                </div>
            </div>
        </div>
    @endif

    @if($activeTab === 'catalogue')
        @php $products = $dashboard['paginatedProducts']; @endphp
        <x-dashboard.data-table title="{{ $isDistributor ? 'Distribution Catalogue' : 'Product Catalogue' }}" subtitle="Org-scoped catalogue listings. Catalogue stock is distinct from warehouse ledger inventory." :headers="['Product', 'Category', 'Catalogue Stock', 'Status', 'Action']" empty-title="No products listed" empty-message="Create a product listing to begin managing your catalogue.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route($routeName) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="catalogue">
                    <label for="catalogue-search" class="sr-only">Search product or brand</label>
                    <input id="catalogue-search" type="text" name="q" value="{{ $search }}" placeholder="Search product or brand..." class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold cursor-pointer hover:bg-[#092946] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">Filter</button>
                    @if($search !== '')
                        <a href="{{ $tabRoute('catalogue') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($products as $prod)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $prod->name }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $prod->category_slug }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-700">{{ $prod->stock_quantity ?? 0 }} {{ $prod->unit }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="$prod->is_available ? 'Available' : 'Unavailable'" :status="$prod->is_available ? 'active' : 'warning'" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('supplier.products.edit', $prod->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">Edit</a></td>
                </tr>
            @endforeach
            @if($products->hasPages())
                <x-slot:footer><span>Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}</span><div>{{ $products->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'orders')
        @php $orders = $dashboard['paginatedOrders']; @endphp
        <x-dashboard.data-table title="{{ $isDistributor ? 'Distribution Orders' : 'Incoming Purchase Orders' }}" :headers="['PO #', 'Item', 'Quantity', 'Status', 'Updated']" empty-title="No orders found" empty-message="No orders match your current filter.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route($routeName) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="orders">
                    <label for="orders-search" class="sr-only">Search PO number or item</label>
                    <input id="orders-search" type="text" name="q" value="{{ $search }}" placeholder="Search PO # or item..." class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <label for="orders-status" class="sr-only">Filter by order status</label>
                    <select id="orders-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                        <option value="">All Statuses</option>
                        @foreach(['pending_confirmation','confirmed','processing','ready_for_dispatch','dispatched','delivered','cancelled'] as $st)
                            <option value="{{ $st }}" @selected($statusFilter === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold cursor-pointer hover:bg-[#092946] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">Filter</button>
                    @if($search !== '' || $statusFilter !== '')
                        <a href="{{ $tabRoute('orders') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($orders as $po)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $po->po_number }}</td>
                    <td class="px-4 py-2.5 text-slate-700">{{ $po->item_description }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $po->quantity }} {{ $po->unit }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($po->status))" :status="$po->status" /></td>
                    <td class="px-4 py-2.5 text-[11px] text-slate-500 whitespace-nowrap">{{ $po->updated_at?->format('d M Y') }}</td>
                </tr>
            @endforeach
            @if($orders->hasPages())
                <x-slot:footer><span>Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span><div>{{ $orders->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'shipments')
        @php $shipments = $dashboard['paginatedShipments']; @endphp
        <x-dashboard.data-table title="Dispatches & Shipments" :headers="['Shipment #', 'PO #', 'Destination', 'Status', 'Action']" empty-title="No dispatches yet" empty-message="Shipments dispatched for your orders will appear here.">
            @foreach($shipments as $ship)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->warehouse?->name ?? 'Direct' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">View</a></td>
                </tr>
            @endforeach
            @if(method_exists($shipments, 'hasPages') && $shipments->hasPages())
                <x-slot:footer><span>Showing {{ $shipments->firstItem() }}–{{ $shipments->lastItem() }} of {{ $shipments->total() }}</span><div>{{ $shipments->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'commercial')
        @php
            $invoices = $dashboard['paginatedInvoices'];
            $disputes = $dashboard['paginatedDisputes'];
        @endphp
        <x-dashboard.alert-banner variant="info" title="Commercial Records Notice:" message="Invoices and disputes reflect existing records only. Financial workflows remain NOT CA APPROVED." />
        <x-dashboard.data-table title="Invoices" :headers="['Invoice #', 'Status', 'Created']" empty-title="No invoices found" empty-message="Invoices linked to your sales orders will appear here.">
            <x-slot:toolbar>
                <a href="{{ route('invoices.index') }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">Open Full Invoices</a>
            </x-slot:toolbar>
            @foreach($invoices as $inv)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $inv->invoice_number ?? ('#' . $inv->id) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($inv->status ?? 'issued')" :status="$inv->status ?? 'issued'" /></td>
                    <td class="px-4 py-2.5 text-[11px] text-slate-500 whitespace-nowrap">{{ $inv->created_at?->format('d M Y') }}</td>
                </tr>
            @endforeach
            @if(method_exists($invoices, 'hasPages') && $invoices->hasPages())
                <x-slot:footer><span>Showing {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} of {{ $invoices->total() }}</span><div>{{ $invoices->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>

        <x-dashboard.data-table title="Disputes" :headers="['Dispute #', 'PO #', 'Status', 'Level']" empty-title="No disputes" empty-message="No disputes have been raised on your orders." empty-icon="shield-check">
            @foreach($disputes as $d)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $d->dispute_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $d->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($d->status))" :status="$d->status" /></td>
                    <td class="px-4 py-2.5 text-slate-600 tabular-nums">Level {{ $d->current_level }}</td>
                </tr>
            @endforeach
            @if(method_exists($disputes, 'hasPages') && $disputes->hasPages())
                <x-slot:footer><span>Showing {{ $disputes->firstItem() }}–{{ $disputes->lastItem() }} of {{ $disputes->total() }}</span><div>{{ $disputes->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'team')
        <x-dashboard.data-table title="{{ $titlePrefix }} Team Members" subtitle="Active and historical staff memberships. Deactivation revokes access while preserving audit history." :headers="['Member', 'Email', 'Role', 'Status', 'Lifecycle']" empty-title="No matching team members" empty-message="No memberships match your current filter." empty-icon="users">
            <x-slot:toolbar>
                <form method="GET" action="{{ route($routeName) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="team">
                    <label for="team-search" class="sr-only">Search team member name or email</label>
                    <input id="team-search" type="text" name="q" value="{{ $search }}" placeholder="Search name or email..." class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold cursor-pointer hover:bg-[#092946] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">Filter</button>
                    @if($search !== '')
                        <a href="{{ $tabRoute('team') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($dashboard['filteredMembers'] as $member)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $member->user?->name ?? 'Unknown' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $member->user?->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 capitalize text-slate-700">{{ str_replace('_', ' ', $member->role_in_org) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($member->status)" :status="$member->status" /></td>
                    <td class="px-4 py-2.5">
                        @if(! $member->is_primary_contact)
                            <form action="{{ route('supplier.members.status', $member->id) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="{{ $member->status === 'active' ? 'inactive' : 'active' }}">
                                <button type="submit" class="text-[11.5px] font-semibold {{ $member->status === 'active' ? 'text-rose-700' : 'text-emerald-700' }} hover:underline cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30 rounded">
                                    {{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }}
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] text-slate-500">Primary contact</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 sm:p-5 space-y-4">
            <div>
                <h2 class="text-[13px] font-semibold text-[#0c365b]">Assign Team Member</h2>
                <p class="text-[11.5px] text-slate-500 mt-0.5">All fields are required. Existing inactive memberships must be reactivated above rather than re-added.</p>
            </div>
            <form action="{{ route('supplier.members.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-[12px]">
                @csrf
                <div class="space-y-1">
                    <label for="member-name" class="block text-[11px] font-medium text-slate-700">Full Name</label>
                    <input id="member-name" type="text" name="name" value="{{ old('name') }}" placeholder="Full Name" required
                           @error('name') aria-invalid="true" aria-describedby="member-name-error" @enderror
                           class="w-full h-9 rounded-lg border {{ $errors->has('name') ? 'border-rose-500' : 'border-[#d6d9de]' }} bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    @error('name')
                        <p id="member-name-error" class="text-[11px] text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1">
                    <label for="member-email" class="block text-[11px] font-medium text-slate-700">Work Email</label>
                    <input id="member-email" type="email" name="email" value="{{ old('email') }}" placeholder="name@organization.com" required
                           @error('email') aria-invalid="true" aria-describedby="member-email-error" @enderror
                           class="w-full h-9 rounded-lg border {{ $errors->has('email') ? 'border-rose-500' : 'border-[#d6d9de]' }} bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    @error('email')
                        <p id="member-email-error" class="text-[11px] text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1">
                    <label for="member-phone" class="block text-[11px] font-medium text-slate-700">Phone Number</label>
                    <input id="member-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="10-digit mobile number" minlength="10" maxlength="20" required
                           @error('phone') aria-invalid="true" aria-describedby="member-phone-error" @enderror
                           class="w-full h-9 rounded-lg border {{ $errors->has('phone') ? 'border-rose-500' : 'border-[#d6d9de]' }} bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    @error('phone')
                        <p id="member-phone-error" class="text-[11px] text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1">
                    <label for="member-role" class="block text-[11px] font-medium text-slate-700">Organization Role</label>
                    <select id="member-role" name="role_in_org" required
                            @error('role_in_org') aria-invalid="true" aria-describedby="member-role-error" @enderror
                            class="w-full h-9 rounded-lg border {{ $errors->has('role_in_org') ? 'border-rose-500' : 'border-[#d6d9de]' }} bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                        <option value="manager" @selected(old('role_in_org') === 'manager')>Manager</option>
                        <option value="sales_rep" @selected(old('role_in_org') === 'sales_rep')>Sales Rep</option>
                        <option value="operations" @selected(old('role_in_org') === 'operations')>Operations</option>
                    </select>
                    @error('role_in_org')
                        <p id="member-role-error" class="text-[11px] text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex justify-end pt-1">
                    <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 text-white font-semibold hover:bg-emerald-800 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40">Add Member</button>
                </div>
            </form>
        </section>
    @endif
@endsection

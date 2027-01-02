@extends('layouts.dashboard')

@section('title', $warehouse->name . ' — Warehouse Operations Centre')

@php
    $dashUser = \Illuminate\Support\Facades\Auth::user();
    $activeTab = $dashboard['activeTab'] ?? 'overview';
    $metrics = $dashboard['metrics'] ?? collect();
    $authorizedWarehouses = $dashboard['authorizedWarehouses'] ?? collect();
    $canOperate = (bool) ($dashboard['canOperate'] ?? false);
    $canManageStaff = (bool) ($dashboard['canManageStaff'] ?? false);
    $search = $dashboard['search'] ?? '';
    $statusFilter = $dashboard['statusFilter'] ?? '';

    $warehouseTabs = [
        ['key' => 'overview',  'label' => 'Overview',            'icon' => 'home'],
        ['key' => 'inventory', 'label' => 'Inventory & Ledger',  'icon' => 'package'],
        ['key' => 'inbound',   'label' => 'Inbound & GRNs',      'icon' => 'truck'],
        ['key' => 'outbound',  'label' => 'Outbound POs',        'icon' => 'trending-up'],
        ['key' => 'quality',   'label' => 'Quality & Exceptions','icon' => 'shield-alert'],
        ['key' => 'facility',  'label' => 'Facility & Zones',    'icon' => 'building'],
        ['key' => 'team',      'label' => 'Team & Access',       'icon' => 'users'],
    ];

    $operatorOrgName = $warehouse->operatorBuyerOrganization?->name
        ?? $warehouse->operatorLogisticsOrganization?->name
        ?? 'Not assigned';
    $ownerOrgName = $warehouse->ownerBuyerOrganization?->name
        ?? $warehouse->ownerLogisticsOrganization?->name
        ?? 'Not assigned';
@endphp

@section('sidebar-context')
    @if($authorizedWarehouses->count() > 1)
        <label for="wh-facility-switcher" class="sr-only">Switch Authorized Facility</label>
        <select id="wh-facility-switcher"
                onchange="if (this.value) window.location.href = this.value;"
                class="w-full rounded-lg border border-[#d6d9de] bg-white px-2 py-1.5 text-[11.5px] font-semibold text-[#0c365b] shadow-[0_1px_1px_rgba(0,0,0,0.03)] focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
            @foreach($authorizedWarehouses as $whOption)
                <option value="{{ route('enterprise.warehouses.show', ['warehouse' => $whOption->id, 'tab' => $activeTab]) }}"
                        @selected((int) $whOption->id === (int) $warehouse->id)>
                    {{ $whOption->name }} ({{ $whOption->code }})
                </option>
            @endforeach
        </select>
    @else
        <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $warehouse->name }}">{{ $warehouse->name }}</p>
        <p class="text-[10.5px] font-mono text-slate-500 truncate">{{ $warehouse->code }}</p>
    @endif
@endsection

@section('sidebar-extra')
    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-500">
            Warehouse Centre
        </p>
        @foreach($warehouseTabs as $whTab)
            @php $isTabActive = $activeTab === $whTab['key']; @endphp
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => $whTab['key']]) }}"
               title="{{ $whTab['label'] }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30',
                   'bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]' => $isTabActive,
                   'text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]' => ! $isTabActive,
               ])>
                @if($isTabActive)
                    <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-emerald-600"></span>
                @endif
                <x-icon :name="$whTab['icon']" @class(['w-4 h-4 shrink-0', 'text-[#0c365b]' => $isTabActive, 'text-slate-500 group-hover:text-[#0c365b]' => ! $isTabActive]) />
                <span class="dash-sidebar-text truncate">{{ $whTab['label'] }}</span>
            </a>
        @endforeach
    </div>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$warehouse->name"
        :status="ucfirst((string) $warehouse->status)"
        :status-tone="$warehouse->status"
        :context="'Facility Code: ' . $warehouse->code . ' • ' . $warehouse->district . ', ' . $warehouse->state"
        :breadcrumbs="[
            ['label' => 'Enterprise Portal', 'url' => route('enterprise.index')],
            ['label' => 'Warehouses'],
            ['label' => $warehouse->code],
        ]">
        <x-slot:actions>
            <a href="{{ route('enterprise.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors">
                All Facilities
            </a>
            @if($canOperate)
                <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory']) }}#transfer-stock"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors">
                    <x-icon name="truck" class="w-3.5 h-3.5" />
                    <span>Transfer Stock</span>
                </a>
            @elseif($canManageStaff)
                <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'facility']) }}#add-compartment"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors">
                    <x-icon name="building" class="w-3.5 h-3.5" />
                    <span>Add Zone</span>
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <!-- Horizontal Section Tabs (mobile/tablet only — desktop uses sidebar) -->
    <nav aria-label="Warehouse Sections" class="lg:hidden flex items-center gap-1 border-b border-[#e3e5e8] overflow-x-auto pb-px -mb-1">
        @foreach($warehouseTabs as $whTab)
            @php $isTabActive = $activeTab === $whTab['key']; @endphp
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => $whTab['key']]) }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'inline-flex items-center gap-1.5 px-3 py-2 text-[12px] whitespace-nowrap border-b-2 transition-colors shrink-0',
                   'border-[#0c365b] text-[#0c365b] font-semibold' => $isTabActive,
                   'border-transparent text-slate-500 font-medium hover:text-[#0c365b] hover:border-slate-300' => ! $isTabActive,
               ])>
                <x-icon :name="$whTab['icon']" class="w-3.5 h-3.5 shrink-0" />
                <span>{{ $whTab['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- ===================================================================== --}}
    {{-- TAB 1: OVERVIEW                                                        --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'overview')
        @php
            $mActiveLots = $metrics->get('active_lots');
            $mAvailable = $metrics->get('available_balances');
            $mQuarantined = $metrics->get('quarantined_balances');
            $mIncoming = $metrics->get('incoming_shipments');
            $mPendingGrns = $metrics->get('pending_grns');
            $mCompartments = $metrics->get('storage_compartments');
            $mZones = $metrics->get('quarantine_zones');
            $mStaff = $metrics->get('active_staff');
            $mUtil = $metrics->get('storage_utilization');
            $mLedger = $metrics->get('ledger_entries');
            $lotDist = $dashboard['lotDistribution'] ?? [];
            $distTotal = array_sum(array_column($lotDist, 'count'));
        @endphp

        <!-- Primary KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <x-dashboard.kpi-card
                label="Active Lot Balances"
                :value="$mActiveLots['value'] ?? 0"
                subtitle="Non-zero stored lots"
                icon="package"
                tone="emerald"
                :href="route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory'])"
                :calculation="$mActiveLots['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="Incoming Consignments"
                :value="$mIncoming['value'] ?? 0"
                subtitle="Dispatched / in transit / at gate"
                icon="truck"
                tone="blue"
                :href="route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inbound'])"
                :calculation="$mIncoming['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="Pending GRNs"
                :value="$mPendingGrns['value'] ?? 0"
                subtitle="Draft receipts awaiting finalization"
                icon="file-text"
                tone="amber"
                :href="route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inbound'])"
                :calculation="$mPendingGrns['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="Storage Utilization"
                :value="$mUtil['value'] ?? '—'"
                :unit="$mUtil['unit'] ?? null"
                :subtitle="$mUtil['subtitle'] ?? 'Capacity not configured'"
                icon="building"
                tone="default"
                :href="route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'facility'])"
                :calculation="$mUtil['calculation'] ?? null" />
        </div>

        <!-- Secondary Operational Strip -->
        @php
            $mReservations = $metrics->get('active_reservations');
            $mOutbound = $metrics->get('outbound_orders');
        @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory', 'status' => 'available']) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-emerald-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mAvailable['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Non-Quarantined Rows</span>
                <span class="text-[14px] font-bold text-emerald-700 tabular-nums">{{ $mAvailable['value'] ?? 0 }}</span>
            </a>
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory']) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-amber-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mReservations['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Linked Reservations</span>
                <span class="text-[14px] font-bold text-amber-700 tabular-nums">{{ $mReservations['value'] ?? 0 }}</span>
            </a>
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'outbound']) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mOutbound['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Outbound POs</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mOutbound['value'] ?? 0 }}</span>
            </a>
            <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'team']) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                <span class="text-[11px] font-medium text-slate-500">Active Staff</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mStaff['value'] ?? 0 }}</span>
            </a>
        </div>

        <!-- Main Operations Grid (2/3 + 1/3 Shopify layout) -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
            <div class="xl:col-span-2 space-y-4">
                <!-- Stock Distribution Visualization (SVG, real DB counts only) -->
                <x-dashboard.chart-card
                    title="Inventory Status Distribution"
                    subtitle="Proportion of active lot-balance rows by storage vs quarantine status"
                    empty-title="No active stock in this facility"
                    empty-message="Once goods receipt notes are finalized and posted to the ledger, storage distribution will appear here.">
                    @if($distTotal > 0)
                        <div class="space-y-3">
                            <svg viewBox="0 0 100 6" preserveAspectRatio="none" class="w-full h-4 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Inventory distribution bar">
                                @php $offset = 0; @endphp
                                @foreach($lotDist as $seg)
                                    @php $pct = ($seg['count'] / $distTotal) * 100; @endphp
                                    <rect x="{{ $offset }}" y="0" width="{{ $pct }}" height="6" fill="{{ $seg['color'] }}"/>
                                    @php $offset += $pct; @endphp
                                @endforeach
                            </svg>
                            <div class="flex flex-wrap items-center gap-4 text-[11.5px]">
                                @foreach($lotDist as $seg)
                                    <div class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $seg['color'] }}"></span>
                                        <span class="font-medium text-slate-700">{{ $seg['label'] }}</span>
                                        <span class="font-bold text-[#0c365b] tabular-nums">{{ $seg['count'] }}</span>
                                        <span class="text-slate-500 tabular-nums">({{ number_format(($seg['count'] / $distTotal) * 100, 1) }}%)</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-dashboard.chart-card>

                <!-- Pending Inbound Operations Queue -->
                <x-dashboard.task-queue
                    title="Pending Inbound & Receipts"
                    subtitle="Shipments en route and draft GRNs requiring physical receipt or finalization"
                    empty-title="No pending inbound operations"
                    empty-message="Incoming shipments and draft GRNs assigned to this facility will appear here.">
                    @foreach($dashboard['pendingShipments'] as $ship)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-[#f9fafb]">
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#0c365b] truncate">Shipment {{ $ship->shipment_number }}</p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    PO {{ $ship->purchaseOrder?->po_number ?? '—' }}
                                    @if($ship->vehicle_number) • {{ $ship->vehicle_number }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" />
                                <a href="{{ route('shipments.show', $ship->id) }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline">Open</a>
                            </div>
                        </div>
                    @endforeach
                    @foreach($dashboard['pendingGrns'] as $grn)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-[#f9fafb]">
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#0c365b] truncate">GRN {{ $grn->grn_number }}</p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    PO {{ $grn->purchaseOrder?->po_number ?? '—' }}
                                    @if($grn->shipment) • Shipment {{ $grn->shipment->shipment_number }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-dashboard.status-badge label="Draft" status="draft" />
                                <a href="{{ route('grns.show', $grn->id) }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline">Review</a>
                            </div>
                        </div>
                    @endforeach
                </x-dashboard.task-queue>

                <!-- Quick Actions -->
                <x-dashboard.quick-actions title="Warehouse Quick Actions" subtitle="Role-authorized workflows">
                    <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="package" class="w-4 h-4 text-emerald-700 shrink-0" />
                        <span class="truncate">Browse Inventory & Ledger</span>
                    </a>
                    <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inbound']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="truck" class="w-4 h-4 text-sky-700 shrink-0" />
                        <span class="truncate">Inbound Shipments & GRNs</span>
                    </a>
                    <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'quality']) }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="shield-alert" class="w-4 h-4 text-amber-700 shrink-0" />
                        <span class="truncate">Quarantine & Exceptions</span>
                    </a>
                    @if($canManageStaff)
                        <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'facility']) }}#add-compartment"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                            <x-icon name="building" class="w-4 h-4 text-[#0c365b] shrink-0" />
                            <span class="truncate">Configure Zones</span>
                        </a>
                        <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'team']) }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                            <x-icon name="users" class="w-4 h-4 text-[#0c365b] shrink-0" />
                            <span class="truncate">Manage Facility Team</span>
                        </a>
                    @endif
                </x-dashboard.quick-actions>
            </div>

            <!-- Right Rail: Recent Ledger Activity + Facility Card -->
            <div class="space-y-4">
                <x-dashboard.activity-feed
                    title="Recent Ledger Movements"
                    :subtitle="($mLedger['value'] ?? 0) . ' total recorded entries'"
                    empty-title="No movements logged yet"
                    empty-message="GRN postings, transfers, shrinkage, and conversions will appear here in append-only order.">
                    <x-slot:actions>
                        <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'inventory']) }}#ledger-section"
                           class="text-[11px] font-semibold text-[#0c365b] hover:underline">View all</a>
                    </x-slot:actions>
                    @foreach($dashboard['recentLedger'] as $entry)
                        <div class="px-4 py-2.5 space-y-0.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11.5px] font-semibold text-[#0c365b] truncate">{{ $entry->commodity_name }}</span>
                                <span class="text-[11px] font-bold tabular-nums {{ $entry->entry_type === 'debit' ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $entry->entry_type === 'debit' ? '+' : '-' }}{{ number_format(\App\Models\InventoryLedgerEntry::fromMicroUnits((int) $entry->quantity_micro_units), 2) }} {{ $entry->canonical_unit }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500">
                                <span class="truncate">{{ str_replace('_', ' ', $entry->account_type) }}</span>
                                <span class="shrink-0">{{ $entry->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </x-dashboard.activity-feed>

                <!-- Facility Summary Card -->
                <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Facility Profile</h2>
                        <a href="{{ route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'facility']) }}"
                           class="text-[11px] font-semibold text-[#0c365b] hover:underline">Details</a>
                    </div>
                    <dl class="space-y-2 text-[12px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Operator Org</dt>
                            <dd class="font-medium text-slate-800 text-right truncate">{{ $operatorOrgName }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Owner Org</dt>
                            <dd class="font-medium text-slate-800 text-right truncate">{{ $ownerOrgName }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Capacity</dt>
                            <dd class="font-medium text-slate-800 tabular-nums">{{ $warehouse->total_capacity_kg ? number_format((float) $warehouse->total_capacity_kg, 0) . ' kg' : 'Not set' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Location</dt>
                            <dd class="font-medium text-slate-800 text-right">{{ $warehouse->district }}, {{ $warehouse->state }}</dd>
                        </div>
                    </dl>
                </section>

                <!-- Scope Transparency Notice -->
                <div class="bg-[#f8f9fb] border border-[#e3e5e8] rounded-xl px-4 py-3 text-[11px] text-slate-500 leading-relaxed">
                    <strong class="text-slate-700">Financial Metrics Scope:</strong> Inventory valuation and financial KPIs are excluded pending owner / CA approval (<span class="font-semibold">NOT CA APPROVED</span>).
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: INVENTORY & LEDGER                                              --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'inventory')
        @php
            $paginatedBalances = $dashboard['paginatedBalances'];
            $paginatedLedger = $dashboard['paginatedLedger'];
        @endphp

        <x-dashboard.data-table
            title="Active Inventory Lot Balances"
            subtitle="Canonical unit quantities stored in this facility. Balances update exclusively via the append-only ledger."
            :headers="['Commodity / Grade', 'Lot #', 'Compartment', 'Balance', 'Status']"
            empty-title="No matching lot balances"
            empty-message="No physical stock matches your current search or filter in this facility.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('enterprise.warehouses.show', $warehouse->id) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="inventory">
                    <label for="wh-inv-search" class="sr-only">Search commodity or grade</label>
                    <input id="wh-inv-search" type="text" name="q" value="{{ $search }}" placeholder="Search commodity or grade..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <label for="wh-inv-status" class="sr-only">Filter balances by status</label>
                    <select id="wh-inv-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px] focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                        <option value="">All Statuses</option>
                        <option value="available" @selected($statusFilter === 'available')>Available</option>
                        <option value="quarantined" @selected($statusFilter === 'quarantined')>Quarantined</option>
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                    <a href="{{ route('enterprise.warehouses.export', ['warehouse' => $warehouse->id, 'type' => 'balances']) }}" class="h-8 inline-flex items-center px-3 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9]">Export CSV</a>
                </form>
            </x-slot:toolbar>
            @foreach($paginatedBalances as $bal)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">
                        {{ $bal->commodity_name }}
                        <span class="block text-[10.5px] font-normal text-slate-500">Grade: {{ $bal->assigned_grade ?: 'Standard' }}</span>
                    </td>
                    <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">{{ $bal->produceLot?->lot_number ?? ('#' . $bal->produce_lot_id) }}</td>
                    <td class="px-4 py-2.5 text-slate-700">{{ $bal->compartment?->code ?? '—' }} <span class="text-slate-500">{{ $bal->compartment?->name ? '• ' . $bal->compartment->name : '' }}</span></td>
                    <td class="px-4 py-2.5 font-semibold text-[#0c365b] tabular-nums">{{ number_format($bal->balanceDecimal(), 4) }} <span class="font-normal text-slate-500">{{ $bal->canonical_unit }}</span></td>
                    <td class="px-4 py-2.5">
                        <x-dashboard.status-badge :label="$bal->is_quarantined ? 'Quarantined' : 'Available'" :status="$bal->is_quarantined ? 'quarantine' : 'active'" />
                    </td>
                </tr>
            @endforeach
            @if($paginatedBalances->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedBalances->firstItem() }}–{{ $paginatedBalances->lastItem() }} of {{ $paginatedBalances->total() }}</span>
                    <div>{{ $paginatedBalances->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>

        @if($canOperate && $balances->isNotEmpty())
            <section id="transfer-stock" class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                <div>
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Transfer Stock Between Compartments</h2>
                    <p class="text-[11px] text-slate-500">Creates balanced debit/credit entries inside the append-only inventory ledger.</p>
                </div>
                <form action="{{ route('enterprise.warehouses.transfer', $warehouse->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-[12px]">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="wh-trf-{{ \Illuminate\Support\Str::uuid() }}">
                    <label for="wh-transfer-balance" class="sr-only">Source Balance</label>
                    <select id="wh-transfer-balance" name="balance_id" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <option value="">Select Source Balance</option>
                        @foreach($balances->filter(fn ($b) => !$b->is_quarantined && ($b->compartment?->status ?? 'active') === 'active') as $bal)
                            <option value="{{ $bal->id }}">{{ $bal->commodity_name }} ({{ number_format($bal->balanceDecimal(), 2) }} {{ $bal->canonical_unit }}) — {{ $bal->compartment?->code }}</option>
                        @endforeach
                    </select>
                    <label for="wh-transfer-dest" class="sr-only">Destination Compartment</label>
                    <select id="wh-transfer-dest" name="to_compartment_id" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <option value="">Select Destination Compartment</option>
                        @foreach($warehouse->compartments->filter(fn ($c) => !$c->is_quarantine_zone && ($c->status ?? 'active') === 'active') as $comp)
                            <option value="{{ $comp->id }}">{{ $comp->code }} — {{ $comp->name }}</option>
                        @endforeach
                    </select>
                    <label for="wh-transfer-qty" class="sr-only">Transfer Quantity</label>
                    <input id="wh-transfer-qty" type="number" step="0.01" min="0.01" name="quantity" placeholder="Quantity" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] text-white font-semibold hover:bg-[#092946] cursor-pointer">Post Transfer</button>
                </form>
            </section>
        @endif

        <div id="ledger-section">
            <x-dashboard.data-table
                title="Append-Only Inventory Ledger"
                subtitle="Immutable transaction history recorded for this warehouse."
                :headers="['Txn #', 'Type', 'Account', 'Commodity', 'Compartment', 'Quantity', 'Recorded At']"
                empty-title="No ledger entries yet"
                empty-message="Inventory ledger records will appear here once GRNs or stock movements are posted.">
                @foreach($paginatedLedger as $entry)
                    <tr class="hover:bg-[#f6f7f9] transition-colors">
                        <td class="px-4 py-2 font-mono text-[11px] text-slate-600">{{ $entry->transaction_number }}</td>
                        <td class="px-4 py-2">
                            <x-dashboard.status-badge :label="ucfirst($entry->entry_type)" :status="$entry->entry_type === 'debit' ? 'active' : 'danger'" :dot="false" />
                        </td>
                        <td class="px-4 py-2 text-[11px] text-slate-600">{{ str_replace('_', ' ', $entry->account_type) }}</td>
                        <td class="px-4 py-2 font-medium text-[#0c365b]">{{ $entry->commodity_name }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $entry->compartment?->code ?? '—' }}</td>
                        <td class="px-4 py-2 font-semibold tabular-nums {{ $entry->entry_type === 'debit' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format(\App\Models\InventoryLedgerEntry::fromMicroUnits((int) $entry->quantity_micro_units), 4) }} {{ $entry->canonical_unit }}
                        </td>
                        <td class="px-4 py-2 text-[11px] text-slate-500 whitespace-nowrap">{{ $entry->created_at?->format('d M Y, H:i') }}</td>
                    </tr>
                @endforeach
                @if($paginatedLedger->hasPages())
                    <x-slot:footer>
                        <span>Showing {{ $paginatedLedger->firstItem() }}–{{ $paginatedLedger->lastItem() }} of {{ $paginatedLedger->total() }}</span>
                        <div>{{ $paginatedLedger->links() }}</div>
                    </x-slot:footer>
                @endif
            </x-dashboard.data-table>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: INBOUND & GRNs                                                  --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'inbound')
        @php
            $paginatedShipments = $dashboard['paginatedShipments'];
            $paginatedGrns = $dashboard['paginatedGrns'];
        @endphp

        <x-dashboard.data-table
            title="Incoming Consignments & Shipments"
            subtitle="Shipments routed to this warehouse."
            :headers="['Shipment #', 'Purchase Order', 'Vehicle / Transporter', 'Status', 'Action']"
            empty-title="No incoming shipments"
            empty-message="Shipments assigned to this warehouse will appear here.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('enterprise.warehouses.show', $warehouse->id) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="inbound">
                    <label for="wh-inb-search" class="sr-only">Search shipment or vehicle</label>
                    <input id="wh-inb-search" type="text" name="q" value="{{ $search }}" placeholder="Search shipment or vehicle..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Search</button>
                    <a href="{{ route('enterprise.warehouses.export', ['warehouse' => $warehouse->id, 'type' => 'shipments']) }}" class="h-8 inline-flex items-center px-3 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9]">Export Shipments</a>
                    <a href="{{ route('enterprise.warehouses.export', ['warehouse' => $warehouse->id, 'type' => 'grns']) }}" class="h-8 inline-flex items-center px-3 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9]">Export GRNs</a>
                </form>
            </x-slot:toolbar>
            @foreach($paginatedShipments as $ship)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->vehicle_number ?: '—' }} <span class="text-slate-500">{{ $ship->transporter_name ? '• ' . $ship->transporter_name : '' }}</span></td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">View</a></td>
                </tr>
            @endforeach
            @if($paginatedShipments->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedShipments->firstItem() }}–{{ $paginatedShipments->lastItem() }} of {{ $paginatedShipments->total() }}</span>
                    <div>{{ $paginatedShipments->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>

        <x-dashboard.data-table
            title="Goods Receipt Notes (GRNs)"
            subtitle="Weighment, quality inspection, and receipt records for this facility."
            :headers="['GRN #', 'Purchase Order', 'Shipment #', 'Physical Status', 'Commercial Status', 'Action']"
            empty-title="No goods receipt notes"
            empty-message="GRNs created for shipments arriving at this warehouse will appear here.">
            @foreach($paginatedGrns as $grn)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $grn->grn_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $grn->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $grn->shipment?->shipment_number ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($grn->status)" :status="$grn->status" /></td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($grn->commercial_status)" :status="$grn->commercial_status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('grns.show', $grn->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Open GRN</a></td>
                </tr>
            @endforeach
            @if($paginatedGrns->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedGrns->firstItem() }}–{{ $paginatedGrns->lastItem() }} of {{ $paginatedGrns->total() }}</span>
                    <div>{{ $paginatedGrns->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3B: OUTBOUND DISPATCHES (DASH-F017)                                --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'outbound')
        @php $paginatedOutbound = $dashboard['paginatedOutbound']; @endphp

        <x-dashboard.data-table
            title="Outbound Dispatch Orders"
            subtitle="Purchase orders referencing this facility via dispatch_warehouse_id and their linked shipments."
            :headers="['PO #', 'Status', 'Linked Shipments', 'Action']"
            empty-title="No outbound dispatch orders"
            empty-message="Purchase orders assigned to dispatch from this warehouse will appear here.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('enterprise.warehouses.show', $warehouse->id) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="outbound">
                    <label for="wh-out-search" class="sr-only">Search outbound PO number</label>
                    <input id="wh-out-search" type="text" name="q" value="{{ $search }}" placeholder="Search PO #..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                </form>
            </x-slot:toolbar>
            @foreach($paginatedOutbound as $po)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $po->po_number }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($po->status))" :status="$po->status" /></td>
                    <td class="px-4 py-2.5 text-slate-600 tabular-nums">{{ $po->shipments->count() }}</td>
                    <td class="px-4 py-2.5">
                        @if($po->shipments->isNotEmpty())
                            <a href="{{ route('shipments.show', $po->shipments->first()->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">View Shipment</a>
                        @else
                            <span class="text-[11px] text-slate-500">No shipment yet</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            @if($paginatedOutbound->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedOutbound->firstItem() }}–{{ $paginatedOutbound->lastItem() }} of {{ $paginatedOutbound->total() }}</span>
                    <div>{{ $paginatedOutbound->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 4: QUALITY & EXCEPTIONS                                            --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'quality')
        @php
            $quarantinedBalances = $dashboard['quarantinedBalances'];
            $recentConversions = $dashboard['recentConversions'];
            $qaCandidates = $dashboard['qaCandidates'];
        @endphp

        <x-dashboard.alert-banner
            variant="info"
            title="Authorization Policy Note (P00-048):"
            message="Shrinkage and unit-conversion role permissions are pending final owner review. Existing server-side authorization and QA separation of duties remain strictly enforced." />

        <x-dashboard.data-table
            title="Quarantined Stock Balances"
            subtitle="Stock isolated from ordinary commercial availability pending independent QA recommendation and manager approval."
            :headers="['Commodity / Grade', 'Lot #', 'Quarantine Zone', 'Quantity', 'Status']"
            empty-title="No stock in quarantine"
            empty-message="All active stock balances are currently outside quarantine zones."
            empty-icon="shield-check">
            @foreach($quarantinedBalances as $bal)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $bal->commodity_name }} <span class="text-slate-500">({{ $bal->assigned_grade ?: 'Std' }})</span></td>
                    <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">{{ $bal->produceLot?->lot_number ?? ('#' . $bal->produce_lot_id) }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $bal->compartment?->code ?? '—' }}</td>
                    <td class="px-4 py-2.5 font-semibold text-amber-800 tabular-nums">{{ number_format($bal->balanceDecimal(), 4) }} {{ $bal->canonical_unit }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge label="Quarantined" status="quarantine" /></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        @if($canManageStaff && $balances->isNotEmpty())
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @if($quarantinedBalances->isNotEmpty())
                    <section class="bg-white border border-[#e3e5e8] rounded-xl p-4 space-y-3">
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Release Stock From Quarantine</h2>
                        <p class="text-[11px] text-slate-500">Requires an independent QA Analyst recommendation distinct from the approving manager.</p>
                        <form action="{{ route('enterprise.warehouses.quarantine-release', $warehouse->id) }}" method="POST" class="space-y-2.5 text-[12px]">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="wh-qr-{{ \Illuminate\Support\Str::uuid() }}">
                            <label for="wh-qr-balance" class="sr-only">Quarantined Balance</label>
                            <select id="wh-qr-balance" name="balance_id" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                <option value="">Select Quarantined Balance</option>
                                @foreach($quarantinedBalances as $qb)
                                    <option value="{{ $qb->id }}">{{ $qb->commodity_name }} ({{ number_format($qb->balanceDecimal(), 2) }} {{ $qb->canonical_unit }})</option>
                                @endforeach
                            </select>
                            <div class="grid grid-cols-2 gap-2">
                                <label for="wh-qr-zone" class="sr-only">Target Storage Zone</label>
                                <select id="wh-qr-zone" name="storage_compartment_id" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                    <option value="">Target Storage Zone</option>
                                    @foreach($warehouse->compartments->filter(fn ($sc) => !$sc->is_quarantine_zone && ($sc->status ?? 'active') === 'active') as $sc)
                                        <option value="{{ $sc->id }}">{{ $sc->code }} — {{ $sc->name }}</option>
                                    @endforeach
                                </select>
                                <label for="wh-qr-analyst" class="sr-only">Recommending QA Analyst</label>
                                <select id="wh-qr-analyst" name="qa_analyst_id" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                                    <option value="">Recommending QA Analyst</option>
                                    @foreach($qaCandidates->filter(fn ($qa) => $qa->user !== null && ($qa->role_in_facility ?? null) === 'quality_analyst' && (int) $qa->user->id !== (int) auth()->id()) as $qa)
                                        <option value="{{ $qa->user->id }}">{{ $qa->user->name }} ({{ str_replace('_', ' ', $qa->role_in_facility) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <label for="wh-qr-qty" class="sr-only">Release Quantity</label>
                            <input id="wh-qr-qty" type="number" step="0.01" min="0.01" name="quantity" placeholder="Release Quantity" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                            <label for="wh-qr-notes" class="sr-only">Inspection or release notes</label>
                            <input id="wh-qr-notes" type="text" name="notes" placeholder="Inspection / release notes (optional)" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                            <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 text-white font-semibold hover:bg-emerald-800 cursor-pointer">Approve Release</button>
                        </form>
                    </section>
                @endif

                <section class="bg-white border border-[#e3e5e8] rounded-xl p-4 space-y-3">
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Record Shrinkage</h2>
                    <form action="{{ route('enterprise.warehouses.shrinkage', $warehouse->id) }}" method="POST" class="space-y-2.5 text-[12px]">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="wh-shr-{{ \Illuminate\Support\Str::uuid() }}">
                        <label for="wh-shr-balance" class="sr-only">Balance for shrinkage</label>
                        <select id="wh-shr-balance" name="balance_id" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                            <option value="">Select Balance</option>
                            @foreach($balances as $bal)
                                <option value="{{ $bal->id }}">{{ $bal->commodity_name }} ({{ number_format($bal->balanceDecimal(), 2) }} {{ $bal->canonical_unit }})</option>
                            @endforeach
                        </select>
                        <label for="wh-shr-qty" class="sr-only">Shrinkage Quantity</label>
                        <input id="wh-shr-qty" type="number" step="0.01" min="0.01" name="quantity" placeholder="Shrinkage Quantity" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <label for="wh-shr-reason" class="sr-only">Reason for shrinkage</label>
                        <input id="wh-shr-reason" type="text" name="reason" placeholder="Reason (moisture loss, damage, spillage...)" required class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <button type="submit" class="h-9 px-4 rounded-lg bg-rose-700 text-white font-semibold hover:bg-rose-800 cursor-pointer">Record Shrinkage</button>
                    </form>
                </section>
            </div>
        @endif

        <x-dashboard.data-table
            title="Recent Unit Conversion Transactions"
            subtitle="Historical unit conversions posted in this warehouse."
            :headers="['Conversion #', 'Source Qty', 'Destination Qty', 'Ratio', 'Recorded At']"
            empty-title="No unit conversions recorded"
            empty-message="Unit conversion transactions will appear here once posted.">
            @foreach($recentConversions as $conv)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2 font-mono text-[11px] text-[#0c365b]">{{ $conv->conversion_number }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ number_format(\App\Models\InventoryLedgerEntry::fromMicroUnits((int) $conv->source_quantity_micro_units), 4) }} {{ $conv->source_unit }}</td>
                    <td class="px-4 py-2 tabular-nums font-semibold">{{ number_format(\App\Models\InventoryLedgerEntry::fromMicroUnits((int) $conv->destination_quantity_micro_units), 4) }} {{ $conv->destination_unit }}</td>
                    <td class="px-4 py-2 font-mono text-[11px] text-slate-600">{{ $conv->conversion_ratio }}</td>
                    <td class="px-4 py-2 text-[11px] text-slate-500">{{ $conv->created_at?->format('d M Y, H:i') }}</td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 5: FACILITY & ZONES                                                --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'facility')
        <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4">
            <h2 class="text-[13px] font-semibold text-[#0c365b] mb-3">Facility Metadata & Capacity</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-[12px]">
                <div>
                    <dt class="text-[11px] text-slate-500">Address</dt>
                    <dd class="font-medium text-slate-800 mt-0.5">{{ $warehouse->address }}, {{ $warehouse->district }}, {{ $warehouse->state }} {{ $warehouse->pincode }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500">Total Capacity</dt>
                    <dd class="font-semibold text-[#0c365b] mt-0.5 tabular-nums">{{ $warehouse->total_capacity_kg ? number_format((float) $warehouse->total_capacity_kg, 0) . ' kg' : 'Not configured' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500">Owner Organization</dt>
                    <dd class="font-medium text-slate-800 mt-0.5">{{ $ownerOrgName }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] text-slate-500">Operator Organization</dt>
                    <dd class="font-medium text-slate-800 mt-0.5">{{ $operatorOrgName }}</dd>
                </div>
            </dl>
        </section>

        <x-dashboard.data-table
            title="Compartments & Quarantine Zones"
            subtitle="Hierarchical physical storage structure within this facility."
            :headers="['Code / Name', 'Type', 'Capacity', 'Zone Type', 'Status']"
            empty-title="No compartments configured"
            empty-message="Add chambers, zones, racks, or bins below to begin structuring this warehouse.">
            @foreach($warehouse->compartments as $comp)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $comp->code }} <span class="text-slate-500 font-normal">— {{ $comp->name }}</span></td>
                    <td class="px-4 py-2.5 capitalize text-slate-600">{{ $comp->type }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $comp->capacity_kg ? number_format((float) $comp->capacity_kg, 0) . ' kg' : '—' }}</td>
                    <td class="px-4 py-2.5">
                        <x-dashboard.status-badge :label="$comp->is_quarantine_zone ? 'Quarantine' : 'Standard Storage'" :status="$comp->is_quarantine_zone ? 'quarantine' : 'info'" />
                    </td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst((string) ($comp->status ?? 'active'))" :status="$comp->status ?? 'active'" :dot="false" /></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        @if($canManageStaff)
            <section id="add-compartment" class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                <div>
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Add Compartment / Quarantine Zone</h2>
                    <p class="text-[11px] text-slate-500">Quarantine zones automatically isolate stock from ordinary commercial availability.</p>
                </div>
                <form action="{{ route('enterprise.compartments.store', $warehouse->id) }}" method="POST" class="space-y-3 text-[12px]">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <label for="wh-comp-code" class="sr-only">Compartment Code</label>
                        <input id="wh-comp-code" type="text" name="code" placeholder="Code (e.g. BAY-A1)" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <label for="wh-comp-name" class="sr-only">Compartment Name</label>
                        <input id="wh-comp-name" type="text" name="name" placeholder="Compartment Name" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                        <label for="wh-comp-type" class="sr-only">Compartment Type</label>
                        <select id="wh-comp-type" name="type" class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                            <option value="bin">Bin</option>
                            <option value="rack">Rack</option>
                            <option value="zone">Zone</option>
                            <option value="chamber">Chamber</option>
                        </select>
                        <label for="wh-comp-cap" class="sr-only">Capacity in kilograms</label>
                        <input id="wh-comp-cap" type="number" step="0.01" min="0.1" name="capacity_kg" placeholder="Capacity (kg, optional)" class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5">
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_quarantine_zone" value="1" class="rounded border-slate-300 text-[#0c365b]">
                            <span>Designate as Quarantine Zone</span>
                        </label>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] text-white font-semibold hover:bg-[#092946] cursor-pointer">Add Compartment</button>
                    </div>
                </form>
            </section>
        @endif
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 6: TEAM & ACCESS                                                   --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'team')
        @php $filteredStaff = $dashboard['filteredStaff']; @endphp

        <x-dashboard.data-table
            title="Warehouse Staff Memberships"
            subtitle="Active and historical staff assignments. Deactivation immediately revokes access while preserving audit attribution."
            :headers="['Staff Member', 'Email', 'Facility Role', 'Status', 'Lifecycle Action']"
            empty-title="No matching staff members"
            empty-message="No warehouse memberships match your current filter."
            empty-icon="users">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('enterprise.warehouses.show', $warehouse->id) }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="team">
                    <label for="wh-team-search" class="sr-only">Search staff name, email, or role</label>
                    <input id="wh-team-search" type="text" name="q" value="{{ $search }}" placeholder="Search name, email, role..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <label for="wh-team-status" class="sr-only">Filter staff by status</label>
                    <select id="wh-team-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px]">
                        <option value="">All Statuses</option>
                        <option value="active" @selected($statusFilter === 'active')>Active</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Inactive</option>
                        <option value="suspended" @selected($statusFilter === 'suspended')>Suspended</option>
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                    <a href="{{ route('enterprise.warehouses.export', ['warehouse' => $warehouse->id, 'type' => 'balances']) }}" class="h-8 inline-flex items-center px-3 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9]">Export Balances CSV</a>
                </form>
            </x-slot:toolbar>
            @foreach($filteredStaff as $staff)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $staff->user?->name ?? 'Unknown User' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $staff->user?->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-700 capitalize">{{ str_replace('_', ' ', $staff->role_in_facility) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($staff->status)" :status="$staff->status" /></td>
                    <td class="px-4 py-2.5">
                        @if($canManageStaff)
                            @if($staff->status === 'active')
                                <form action="{{ route('enterprise.staff.status', [$warehouse->id, $staff->id]) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="inactive">
                                    <button type="submit"
                                            onclick="return confirm('Deactivate this staff member? Their historical records remain preserved.');"
                                            class="text-[11.5px] font-semibold text-rose-700 hover:underline cursor-pointer">
                                        Deactivate
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('enterprise.staff.status', [$warehouse->id, $staff->id]) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="text-[11.5px] font-semibold text-emerald-700 hover:underline cursor-pointer">
                                        Reactivate
                                    </button>
                                </form>
                            @endif
                        @else
                            <span class="text-[11px] text-slate-500">Read-only</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        @if($canManageStaff)
            <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                <div>
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Assign Warehouse Staff</h2>
                    <p class="text-[11px] text-slate-500">Existing inactive memberships require explicit reactivation above.</p>
                </div>
                <form action="{{ route('enterprise.staff.store', $warehouse->id) }}" method="POST" class="flex flex-col sm:flex-row gap-3 text-[12px]">
                    @csrf
                    <label for="wh-staff-email" class="sr-only">Staff User Email</label>
                    <input id="wh-staff-email" type="email" name="email" placeholder="Staff User Email" required class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 flex-1 min-w-0">
                    <label for="wh-staff-role" class="sr-only">Facility Role</label>
                    <select id="wh-staff-role" name="role_in_facility" class="h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 sm:w-52">
                        @foreach(\App\Models\WarehouseStaffMembership::ALLOWED_ROLES as $role)
                            <option value="{{ $role }}">{{ str_replace('_', ' ', ucfirst($role)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 text-white font-semibold hover:bg-emerald-800 cursor-pointer shrink-0">Assign Staff</button>
                </form>
            </section>
        @endif
    @endif
@endsection

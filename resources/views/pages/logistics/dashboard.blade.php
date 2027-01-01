@extends('layouts.dashboard')

@section('title', $organization->name . ' — Logistics Operations Centre')

@php
    $activeTab = $dashboard['activeTab'] ?? 'overview';
    $metrics = $dashboard['metrics'] ?? collect();
    $authorizedOrganizations = $dashboard['authorizedOrganizations'] ?? collect();
    $canManageMembers = (bool) ($dashboard['canManageMembers'] ?? false);
    $search = $dashboard['search'] ?? '';
    $statusFilter = $dashboard['statusFilter'] ?? '';

    $logisticsTabs = [
        ['key' => 'overview',   'label' => 'Overview',          'icon' => 'home'],
        ['key' => 'shipments',  'label' => 'Shipments',         'icon' => 'truck'],
        ['key' => 'deliveries', 'label' => 'Deliveries',        'icon' => 'check-circle'],
        ['key' => 'exceptions', 'label' => 'Exceptions',        'icon' => 'alert-triangle'],
        ['key' => 'team',       'label' => 'Org & Team',        'icon' => 'users'],
    ];

    $tabRoute = fn (string $tab) => route('logistics.dashboard', array_filter([
        'org' => $authorizedOrganizations->count() > 1 ? $organization->id : null,
        'tab' => $tab,
    ]));
@endphp

@section('sidebar-context')
    @if($authorizedOrganizations->count() > 1)
        <label for="log-org-switcher" class="sr-only">Switch Logistics Organization</label>
        <select id="log-org-switcher"
                onchange="if (this.value) window.location.href = this.value;"
                class="w-full rounded-lg border border-[#d6d9de] bg-white px-2 py-1.5 text-[11.5px] font-semibold text-[#0c365b] shadow-[0_1px_1px_rgba(0,0,0,0.03)] focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
            @foreach($authorizedOrganizations as $orgOption)
                <option value="{{ route('logistics.dashboard', ['org' => $orgOption->id, 'tab' => $activeTab]) }}"
                        @selected((int) $orgOption->id === (int) $organization->id)>
                    {{ $orgOption->name }}
                </option>
            @endforeach
        </select>
    @else
        <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
        <p class="text-[10.5px] text-slate-500 truncate">{{ $organization->district }}, {{ $organization->state }}</p>
    @endif
@endsection

@section('sidebar-extra')
    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-500">
            Transport Centre
        </p>
        @foreach($logisticsTabs as $lt)
            @php $isTabActive = $activeTab === $lt['key']; @endphp
            <a href="{{ $tabRoute($lt['key']) }}"
               title="{{ $lt['label'] }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30',
                   'bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]' => $isTabActive,
                   'text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]' => ! $isTabActive,
               ])>
                @if($isTabActive)
                    <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-emerald-600"></span>
                @endif
                <x-icon :name="$lt['icon']" @class(['w-4 h-4 shrink-0', 'text-[#0c365b]' => $isTabActive, 'text-slate-500 group-hover:text-[#0c365b]' => ! $isTabActive]) />
                <span class="dash-sidebar-text truncate">{{ $lt['label'] }}</span>
            </a>
        @endforeach
    </div>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$organization->name"
        :status="ucfirst((string) $organization->status)"
        :status-tone="$organization->status"
        :context="'Logistics Operations Centre • ' . $organization->district . ', ' . $organization->state"
        :breadcrumbs="[
            ['label' => 'Logistics'],
            ['label' => $organization->name],
        ]">
        <x-slot:actions>
            <a href="{{ route('logistics.export', $organization->id) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors">
                Export Shipments CSV
            </a>
            <a href="{{ $tabRoute('shipments') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors">
                <x-icon name="truck" class="w-3.5 h-3.5" />
                <span>All Shipments</span>
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <!-- Horizontal Section Tabs (mobile/tablet only — desktop uses sidebar) -->
    <nav aria-label="Logistics Sections" class="lg:hidden flex items-center gap-1 border-b border-[#e3e5e8] overflow-x-auto pb-px -mb-1">
        @foreach($logisticsTabs as $lt)
            @php $isTabActive = $activeTab === $lt['key']; @endphp
            <a href="{{ $tabRoute($lt['key']) }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'inline-flex items-center gap-1.5 px-3 py-2 text-[12px] whitespace-nowrap border-b-2 transition-colors shrink-0',
                   'border-[#0c365b] text-[#0c365b] font-semibold' => $isTabActive,
                   'border-transparent text-slate-500 font-medium hover:text-[#0c365b] hover:border-slate-300' => ! $isTabActive,
               ])>
                <x-icon :name="$lt['icon']" class="w-3.5 h-3.5 shrink-0" />
                <span>{{ $lt['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- ===================================================================== --}}
    {{-- TAB 1: OVERVIEW                                                        --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'overview')
        @php
            $mActive = $metrics->get('active_shipments');
            $mInTransit = $metrics->get('in_transit');
            $mArrived = $metrics->get('arrived_at_gate');
            $mDelivered = $metrics->get('completed_deliveries');
            $mAwaiting = $metrics->get('awaiting_dispatch');
            $mEvidence = $metrics->get('pending_evidence');
            $mCancelled = $metrics->get('cancelled_shipments');
            $mStaff = $metrics->get('active_staff');
            $statusDist = $dashboard['statusDistribution'] ?? [];
            $distTotal = array_sum(array_column($statusDist, 'count'));
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <x-dashboard.kpi-card
                label="Active Shipments"
                :value="$mActive['value'] ?? 0"
                subtitle="Open consignments assigned"
                icon="truck"
                tone="default"
                :href="$tabRoute('shipments')"
                :calculation="$mActive['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="In Transit"
                :value="$mInTransit['value'] ?? 0"
                subtitle="Dispatched or currently moving"
                icon="trending-up"
                tone="blue"
                :href="route('logistics.dashboard', ['tab' => 'shipments', 'status' => 'in_transit', 'org' => $organization->id])"
                :calculation="$mInTransit['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="Arrived at Gate"
                :value="$mArrived['value'] ?? 0"
                subtitle="Awaiting gate receipt / evidence"
                icon="building"
                tone="amber"
                :href="route('logistics.dashboard', ['tab' => 'shipments', 'status' => 'arrived_at_gate', 'org' => $organization->id])"
                :calculation="$mArrived['calculation'] ?? null" />
            <x-dashboard.kpi-card
                label="Completed Deliveries"
                :value="$mDelivered['value'] ?? 0"
                subtitle="Delivered consignments"
                icon="check-circle"
                tone="emerald"
                :href="$tabRoute('deliveries')"
                :calculation="$mDelivered['calculation'] ?? null" />
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('logistics.dashboard', ['tab' => 'shipments', 'status' => 'dispatch_authorized', 'org' => $organization->id]) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mAwaiting['calculation'] ?? '' }} (links to Dispatch Authorized)">
                <span class="text-[11px] font-medium text-slate-500">Awaiting Dispatch</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mAwaiting['value'] ?? 0 }}</span>
            </a>
            <a href="{{ route('logistics.dashboard', ['tab' => 'deliveries', 'status' => 'missing_evidence', 'org' => $organization->id]) }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-amber-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mEvidence['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Pending Evidence</span>
                <span class="text-[14px] font-bold text-amber-700 tabular-nums">{{ $mEvidence['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('exceptions') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-rose-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mCancelled['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Cancelled</span>
                <span class="text-[14px] font-bold text-rose-700 tabular-nums">{{ $mCancelled['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('team') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mStaff['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Active Team Members</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mStaff['value'] ?? 0 }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
            <div class="xl:col-span-2 space-y-4">
                <x-dashboard.chart-card
                    title="Shipment Status Distribution"
                    subtitle="Breakdown of consignments assigned to this logistics organization (recorded status events)"
                    empty-title="No shipments assigned yet"
                    empty-message="Once shipments are assigned to this logistics organization, status distribution will appear here.">
                    @if($distTotal > 0)
                        <div class="space-y-3">
                            <svg viewBox="0 0 100 6" preserveAspectRatio="none" class="w-full h-4 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Shipment status distribution bar">
                                @php $offset = 0; @endphp
                                @foreach($statusDist as $seg)
                                    @php $pct = ($seg['count'] / $distTotal) * 100; @endphp
                                    <rect x="{{ $offset }}" y="0" width="{{ $pct }}" height="6" fill="{{ $seg['color'] }}"/>
                                    @php $offset += $pct; @endphp
                                @endforeach
                            </svg>
                            <div class="flex flex-wrap items-center gap-4 text-[11.5px]">
                                @foreach($statusDist as $seg)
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

                <x-dashboard.task-queue
                    title="Operational Exceptions & Attention Needed"
                    subtitle="Cancelled consignments or arrived/delivered shipments missing proof of delivery"
                    empty-title="No active exceptions"
                    empty-message="No cancelled shipments or missing delivery evidence records require attention.">
                    @foreach($dashboard['exceptionShipments'] as $ship)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-[#f9fafb]">
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#0c365b] truncate">Shipment {{ $ship->shipment_number }}</p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    PO {{ $ship->purchaseOrder?->po_number ?? '—' }}
                                    • {{ $ship->status === 'cancelled' ? 'Cancelled consignment' : 'Missing delivery evidence' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" />
                                <a href="{{ route('shipments.show', $ship->id) }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline">Open</a>
                            </div>
                        </div>
                    @endforeach
                </x-dashboard.task-queue>

                <x-dashboard.quick-actions title="Transport Quick Actions" subtitle="Status-event workflows">
                    <a href="{{ $tabRoute('shipments') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="truck" class="w-4 h-4 text-sky-700 shrink-0" />
                        <span class="truncate">Browse Shipments</span>
                    </a>
                    <a href="{{ $tabRoute('deliveries') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-700 shrink-0" />
                        <span class="truncate">Deliveries & Evidence</span>
                    </a>
                    <a href="{{ $tabRoute('team') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b] transition-colors">
                        <x-icon name="users" class="w-4 h-4 text-[#0c365b] shrink-0" />
                        <span class="truncate">Organization & Team</span>
                    </a>
                </x-dashboard.quick-actions>
            </div>

            <div class="space-y-4">
                <x-dashboard.activity-feed
                    title="Recent Shipment Updates"
                    subtitle="Recorded status events (not live GPS)"
                    empty-title="No shipment activity yet"
                    empty-message="Recorded consignment status changes will appear here chronologically.">
                    @foreach($dashboard['recentShipments'] as $ship)
                        <div class="px-4 py-2.5 space-y-0.5">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline truncate">{{ $ship->shipment_number }}</a>
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" :dot="false" />
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500">
                                <span class="truncate">{{ $ship->warehouse?->code ?? 'Direct' }} {{ $ship->vehicle_number ? '• ' . $ship->vehicle_number : '' }}</span>
                                <span class="shrink-0">{{ $ship->updated_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </x-dashboard.activity-feed>

                <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                    <h2 class="text-[13px] font-semibold text-[#0c365b]">Organization Profile</h2>
                    <dl class="space-y-2 text-[12px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Verification</dt>
                            <dd><x-dashboard.status-badge :label="ucfirst($organization->verification_status)" :status="$organization->verification_status" :dot="false" /></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Contact</dt>
                            <dd class="font-medium text-slate-800 text-right truncate">{{ $organization->contact_email ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Location</dt>
                            <dd class="font-medium text-slate-800 text-right">{{ $organization->district }}, {{ $organization->state }}</dd>
                        </div>
                    </dl>
                </section>

                <div class="bg-[#f8f9fb] border border-[#e3e5e8] rounded-xl px-4 py-3 text-[11px] text-slate-500 leading-relaxed space-y-1.5">
                    <p><strong class="text-slate-700">Tracking Scope:</strong> Milestones reflect recorded status events only. Live GPS, fleet/driver models, and route planning require separate owner approval.</p>
                    <p><strong class="text-slate-700">Financial Scope:</strong> Freight billing, commissions, and revenue KPIs are excluded (<span class="font-semibold">NOT CA APPROVED</span>).</p>
                </div>
            </div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 2: SHIPMENTS                                                       --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'shipments')
        @php $paginatedShipments = $dashboard['paginatedShipments']; @endphp

        <x-dashboard.data-table
            title="All Authorized Shipments"
            subtitle="Consignments assigned to {{ $organization->name }}."
            :headers="['Shipment #', 'PO #', 'Destination', 'Vehicle / Driver', 'Status', 'Updated', 'Action']"
            empty-title="No matching shipments"
            empty-message="No consignments match your current search or status filter.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('logistics.dashboard') }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="shipments">
                    @if($authorizedOrganizations->count() > 1)
                        <input type="hidden" name="org" value="{{ $organization->id }}">
                    @endif
                    <label for="log-shipments-search" class="sr-only">Search shipment, vehicle, or driver</label>
                    <input id="log-shipments-search" type="text" name="q" value="{{ $search }}" placeholder="Search shipment, vehicle, driver..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-52 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <label for="log-shipments-status" class="sr-only">Filter shipments by status</label>
                    <select id="log-shipments-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px]">
                        <option value="">All Statuses</option>
                        @foreach(['draft','dispatch_authorized','dispatched','in_transit','arrived_at_gate','delivered','cancelled'] as $st)
                            <option value="{{ $st }}" @selected($statusFilter === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                    @if($search !== '' || $statusFilter !== '')
                        <a href="{{ $tabRoute('shipments') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9]">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($paginatedShipments as $ship)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->warehouse?->name ?? 'Direct Delivery' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->vehicle_number ?: '—' }} <span class="text-slate-500">{{ $ship->driver_name ? '• ' . $ship->driver_name : '' }}</span></td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5 text-[11px] text-slate-500 whitespace-nowrap">{{ $ship->updated_at?->format('d M Y, H:i') }}</td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Track / View</a></td>
                </tr>
            @endforeach
            @if($paginatedShipments->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedShipments->firstItem() }}–{{ $paginatedShipments->lastItem() }} of {{ $paginatedShipments->total() }}</span>
                    <div>{{ $paginatedShipments->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: DELIVERIES & EVIDENCE                                           --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'deliveries')
        @php $paginatedDeliveries = $dashboard['paginatedDeliveries']; @endphp

        <x-dashboard.data-table
            title="Delivery Confirmations & Proof of Delivery"
            subtitle="Arrived and delivered shipments with linked GRN and evidence status."
            :headers="['Shipment #', 'Destination', 'GRN #', 'Status', 'Evidence', 'Action']"
            empty-title="No delivery records"
            empty-message="Shipments reaching arrived_at_gate or delivered status will appear here.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('logistics.dashboard') }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="deliveries">
                    @if($authorizedOrganizations->count() > 1)
                        <input type="hidden" name="org" value="{{ $organization->id }}">
                    @endif
                    <label for="log-deliveries-status" class="sr-only">Filter deliveries by evidence status</label>
                    <select id="log-deliveries-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px]">
                        <option value="">All Deliveries</option>
                        <option value="missing_evidence" @selected($statusFilter === 'missing_evidence')>Missing Evidence</option>
                        <option value="with_evidence" @selected($statusFilter === 'with_evidence')>Evidence Attached</option>
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                    @if($statusFilter !== '')
                        <a href="{{ $tabRoute('deliveries') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9]">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($paginatedDeliveries as $ship)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->warehouse?->name ?? 'Direct' }}</td>
                    <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">{{ $ship->goodsReceiptNote?->grn_number ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="$ship->delivery_evidence_path ? 'Attached' : 'Missing'" :status="$ship->delivery_evidence_path ? 'active' : 'warning'" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Manage</a></td>
                </tr>
            @endforeach
            @if($paginatedDeliveries->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedDeliveries->firstItem() }}–{{ $paginatedDeliveries->lastItem() }} of {{ $paginatedDeliveries->total() }}</span>
                    <div>{{ $paginatedDeliveries->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 4: EXCEPTIONS                                                      --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'exceptions')
        @php $paginatedExceptions = $dashboard['paginatedExceptions']; @endphp

        <x-dashboard.data-table
            title="Shipment Exceptions"
            subtitle="Cancelled consignments and arrived/delivered shipments missing delivery evidence."
            :headers="['Shipment #', 'PO #', 'Destination', 'Exception Reason', 'Status', 'Action']"
            empty-title="No shipment exceptions"
            empty-message="All assigned consignments are free of recorded exceptions."
            empty-icon="shield-check">
            @foreach($paginatedExceptions as $ship)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->warehouse?->name ?? 'Direct' }}</td>
                    <td class="px-4 py-2.5 text-slate-700">{{ $ship->status === 'cancelled' ? 'Cancelled consignment' : 'Delivery evidence missing' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Review</a></td>
                </tr>
            @endforeach
            @if(method_exists($paginatedExceptions, 'hasPages') && $paginatedExceptions->hasPages())
                <x-slot:footer>
                    <span>Showing {{ $paginatedExceptions->firstItem() }}–{{ $paginatedExceptions->lastItem() }} of {{ $paginatedExceptions->total() }}</span>
                    <div>{{ $paginatedExceptions->links() }}</div>
                </x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 5: ORGANIZATION & TEAM                                             --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'team')
        @php $filteredMembers = $dashboard['filteredMembers']; @endphp

        <x-dashboard.data-table
            title="Logistics Organization Members"
            subtitle="Active and historical staff memberships. Deactivation immediately revokes operational access while preserving audit history."
            :headers="['Member', 'Email', 'Org Role', 'Status', 'Lifecycle Action']"
            empty-title="No matching team members"
            empty-message="No logistics memberships match your current filter."
            empty-icon="users">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('logistics.dashboard') }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="team">
                    @if($authorizedOrganizations->count() > 1)
                        <input type="hidden" name="org" value="{{ $organization->id }}">
                    @endif
                    <label for="log-team-search" class="sr-only">Search team member name, email, or role</label>
                    <input id="log-team-search" type="text" name="q" value="{{ $search }}" placeholder="Search name, email, role..."
                           class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                    <label for="log-team-status" class="sr-only">Filter team members by status</label>
                    <select id="log-team-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px]">
                        <option value="">All Statuses</option>
                        <option value="active" @selected($statusFilter === 'active')>Active</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Inactive</option>
                        <option value="suspended" @selected($statusFilter === 'suspended')>Suspended</option>
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer">Filter</button>
                    @if($search !== '' || $statusFilter !== '')
                        <a href="{{ $tabRoute('team') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9]">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($filteredMembers as $member)
                <tr class="hover:bg-[#f6f7f9] transition-colors">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $member->user?->name ?? 'Unknown User' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $member->user?->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-700 capitalize">{{ str_replace('_', ' ', $member->role_in_org) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($member->status)" :status="$member->status" /></td>
                    <td class="px-4 py-2.5">
                        @if($canManageMembers && ! $member->is_primary_contact)
                            @if($member->status === 'active')
                                <form action="{{ route('enterprise.logistics-orgs.members.status', [$organization->id, $member->id]) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="inactive">
                                    <button type="submit"
                                            onclick="return confirm('Deactivate this team member? Historical attribution remains preserved.');"
                                            class="text-[11.5px] font-semibold text-rose-700 hover:underline cursor-pointer">
                                        Deactivate
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('enterprise.logistics-orgs.members.status', [$organization->id, $member->id]) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="text-[11.5px] font-semibold text-emerald-700 hover:underline cursor-pointer">
                                        Reactivate
                                    </button>
                                </form>
                            @endif
                        @elseif($member->is_primary_contact)
                            <span class="text-[11px] font-medium text-slate-500">Primary contact</span>
                        @else
                            <span class="text-[11px] text-slate-500">Read-only</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif
@endsection

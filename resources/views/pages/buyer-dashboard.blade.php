@extends('layouts.dashboard')

@section('title', 'Buyer / Exporter Operations Centre — NxtPerson')

@php
    $activeTab = $dashboard['activeTab'] ?? 'overview';
    $metrics = $dashboard['metrics'] ?? collect();
    $organization = $dashboard['organization'] ?? null;
    $authorizedOrganizations = $dashboard['authorizedOrganizations'] ?? collect();
    $canManageMembers = (bool) ($dashboard['canManageMembers'] ?? false);
    $search = $dashboard['search'] ?? '';
    $statusFilter = $dashboard['statusFilter'] ?? '';

    $buyerTabs = [
        ['key' => 'overview',    'label' => 'Overview',          'icon' => 'home'],
        ['key' => 'procurement', 'label' => 'Procurement',       'icon' => 'shopping-cart'],
        ['key' => 'orders',      'label' => 'Purchase Orders',   'icon' => 'file-text'],
        ['key' => 'deliveries',  'label' => 'Deliveries & GRNs', 'icon' => 'truck'],
        ['key' => 'commercial',  'label' => 'Commercial',        'icon' => 'briefcase'],
        ['key' => 'team',        'label' => 'Org & Team',        'icon' => 'users'],
    ];

    $tabRoute = fn (string $tab) => route('buyer.dashboard', array_filter([
        'org' => ($organization && $authorizedOrganizations->count() > 1) ? $organization->id : null,
        'tab' => $tab,
    ]));
@endphp

@section('sidebar-context')
    @if($authorizedOrganizations->count() > 1)
        <label for="buyer-org-switcher" class="sr-only">Switch Buyer Organization</label>
        <select id="buyer-org-switcher"
                onchange="if (this.value) window.location.href = this.value;"
                class="w-full rounded-lg border border-[#d6d9de] bg-white px-2 py-1.5 text-[11.5px] font-semibold text-[#0c365b] shadow-[0_1px_1px_rgba(0,0,0,0.03)] focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
            @foreach($authorizedOrganizations as $orgOpt)
                <option value="{{ route('buyer.dashboard', ['org' => $orgOpt->id, 'tab' => $activeTab]) }}"
                        @selected($organization && (int) $orgOpt->id === (int) $organization->id)>
                    {{ $orgOpt->name }}
                </option>
            @endforeach
        </select>
    @elseif($organization)
        <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
        <p class="text-[10.5px] text-slate-500 truncate">{{ $organization->district }}, {{ $organization->state }}</p>
    @else
        <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $buyer->name }}</p>
        <p class="text-[10.5px] text-slate-500 truncate">Individual Buyer Account</p>
    @endif
@endsection

@section('sidebar-extra')
    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-500">
            Procurement Centre
        </p>
        @foreach($buyerTabs as $bt)
            @php $isTabActive = $activeTab === $bt['key']; @endphp
            <a href="{{ $tabRoute($bt['key']) }}"
               title="{{ $bt['label'] }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30',
                   'bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]' => $isTabActive,
                   'text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]' => ! $isTabActive,
               ])>
                @if($isTabActive)
                    <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-emerald-600"></span>
                @endif
                <x-icon :name="$bt['icon']" @class(['w-4 h-4 shrink-0', 'text-[#0c365b]' => $isTabActive, 'text-slate-500 group-hover:text-[#0c365b]' => ! $isTabActive]) />
                <span class="dash-sidebar-text truncate">{{ $bt['label'] }}</span>
            </a>
        @endforeach
    </div>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$organization ? $organization->name : 'Buyer / Exporter Operations Centre'"
        :status="$organization ? ucfirst((string) $organization->status) : 'Active'"
        :status-tone="$organization ? $organization->status : 'active'"
        :context="'Procurement & Sourcing • ' . ($organization ? $organization->district . ', ' . $organization->state : ($buyer->district ?: 'Gujarat'))"
        :breadcrumbs="[
            ['label' => 'Buyer / Exporter'],
            ['label' => 'Operations Centre'],
        ]">
        <x-slot:actions>
            <a href="{{ route('buyer.marketplace') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors">
                Browse Marketplace
            </a>
            @if(\Illuminate\Support\Facades\Route::has('buyer.requirements.create'))
                <a href="{{ route('buyer.requirements.create') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors">
                    New Requirement
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <nav aria-label="Buyer Sections" class="lg:hidden flex items-center gap-1 border-b border-[#e3e5e8] overflow-x-auto pb-px -mb-1">
        @foreach($buyerTabs as $bt)
            @php $isTabActive = $activeTab === $bt['key']; @endphp
            <a href="{{ $tabRoute($bt['key']) }}"
               @if($isTabActive) aria-current="page" @endif
               @class([
                   'inline-flex items-center gap-1.5 px-3 py-2 text-[12px] whitespace-nowrap border-b-2 transition-colors shrink-0',
                   'border-[#0c365b] text-[#0c365b] font-semibold' => $isTabActive,
                   'border-transparent text-slate-500 font-medium hover:text-[#0c365b] hover:border-slate-300' => ! $isTabActive,
               ])>
                <x-icon :name="$bt['icon']" class="w-3.5 h-3.5 shrink-0" />
                <span>{{ $bt['label'] }}</span>
            </a>
        @endforeach
    </nav>

    @if($activeTab === 'overview')
        @php
            $mReq = $metrics->get('active_requirements');
            $mRfq = $metrics->get('open_rfqs');
            $mQuotes = $metrics->get('received_quotations');
            $mRes = $metrics->get('pending_reservations');
            $mOrders = $metrics->get('active_orders');
            $mDel = $metrics->get('pending_deliveries');
            $mGrns = $metrics->get('pending_grns');
            $mDisp = $metrics->get('open_disputes');
            $poDist = $dashboard['poStatusDistribution'] ?? [];
            $distTotal = array_sum(array_column($poDist, 'count'));
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <x-dashboard.kpi-card label="Active Purchase Orders" :value="$mOrders['value'] ?? 0" subtitle="Open procurement commitments" icon="file-text" tone="default" :href="$tabRoute('orders')" :calculation="$mOrders['calculation'] ?? null" />
            <x-dashboard.kpi-card label="Open RFQs" :value="$mRfq['value'] ?? 0" subtitle="Active requests for quotation" icon="shopping-cart" tone="blue" :href="$tabRoute('procurement')" :calculation="$mRfq['calculation'] ?? null" />
            <x-dashboard.kpi-card label="Pending Deliveries" :value="$mDel['value'] ?? 0" subtitle="Dispatched / in transit / at gate" icon="truck" tone="amber" :href="$tabRoute('deliveries')" :calculation="$mDel['calculation'] ?? null" />
            <x-dashboard.kpi-card label="Active Reservations" :value="$mRes['value'] ?? 0" subtitle="Confirmed or requested lots" icon="package" tone="emerald" :href="$tabRoute('procurement')" :calculation="$mRes['calculation'] ?? null" />
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ $tabRoute('procurement') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-[#0c365b]/30 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mReq['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Active Requirements</span>
                <span class="text-[14px] font-bold text-[#0c365b] tabular-nums">{{ $mReq['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('procurement') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-emerald-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mQuotes['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Received Quotations</span>
                <span class="text-[14px] font-bold text-emerald-700 tabular-nums">{{ $mQuotes['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('deliveries') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-amber-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mGrns['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Pending GRNs</span>
                <span class="text-[14px] font-bold text-amber-700 tabular-nums">{{ $mGrns['value'] ?? 0 }}</span>
            </a>
            <a href="{{ $tabRoute('commercial') }}" class="bg-white border border-[#e3e5e8] rounded-xl px-4 py-2.5 flex items-center justify-between hover:border-rose-300 hover:bg-[#f9fafb] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30" title="{{ $mDisp['calculation'] ?? '' }}">
                <span class="text-[11px] font-medium text-slate-500">Open Disputes</span>
                <span class="text-[14px] font-bold text-rose-700 tabular-nums">{{ $mDisp['value'] ?? 0 }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
            <div class="xl:col-span-2 space-y-4">
                <x-dashboard.chart-card
                    title="Purchase Order Status Distribution"
                    subtitle="Breakdown of purchase orders across sourcing and fulfilment states"
                    empty-title="No purchase orders yet"
                    empty-message="Create a procurement requirement or accept a quotation to initiate purchase orders.">
                    @if($distTotal > 0)
                        <div class="space-y-3">
                            <svg viewBox="0 0 100 6" preserveAspectRatio="none" class="w-full h-4 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Purchase order status distribution">
                                @php $offset = 0; @endphp
                                @foreach($poDist as $seg)
                                    @php $pct = ($seg['count'] / $distTotal) * 100; @endphp
                                    <rect x="{{ $offset }}" y="0" width="{{ $pct }}" height="6" fill="{{ $seg['color'] }}"/>
                                    @php $offset += $pct; @endphp
                                @endforeach
                            </svg>
                            <div class="flex flex-wrap items-center gap-4 text-[11.5px]">
                                @foreach($poDist as $seg)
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

                <x-dashboard.task-queue
                    title="Pending Inspections & GRNs"
                    subtitle="Draft goods receipt notes linked to your purchase orders"
                    empty-title="No pending inspections"
                    empty-message="Draft GRNs awaiting finalization or commercial acceptance will appear here.">
                    @foreach($dashboard['pendingGrns'] as $grn)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-[#f9fafb]">
                            <div class="min-w-0">
                                <p class="text-[12px] font-semibold text-[#0c365b] truncate">GRN {{ $grn->grn_number }}</p>
                                <p class="text-[11px] text-slate-500 truncate">PO {{ $grn->purchaseOrder?->po_number ?? '—' }}</p>
                            </div>
                            <a href="{{ route('grns.show', $grn->id) }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline shrink-0">Review</a>
                        </div>
                    @endforeach
                </x-dashboard.task-queue>

                <x-dashboard.quick-actions title="Procurement Quick Actions">
                    <a href="{{ route('buyer.marketplace') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b]">
                        <x-icon name="shopping-cart" class="w-4 h-4 text-emerald-700 shrink-0" />
                        <span class="truncate">Source Produce</span>
                    </a>
                    <a href="{{ $tabRoute('orders') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b]">
                        <x-icon name="file-text" class="w-4 h-4 text-sky-700 shrink-0" />
                        <span class="truncate">Manage Purchase Orders</span>
                    </a>
                    <a href="{{ $tabRoute('commercial') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg border border-[#e3e5e8] bg-[#f9fafb] hover:bg-white hover:border-[#0c365b]/30 text-[12px] font-semibold text-[#0c365b]">
                        <x-icon name="briefcase" class="w-4 h-4 text-amber-700 shrink-0" />
                        <span class="truncate">Invoices & Disputes</span>
                    </a>
                </x-dashboard.quick-actions>
            </div>

            <div class="space-y-4">
                <x-dashboard.activity-feed title="Recent Purchase Orders" empty-title="No orders yet" empty-message="Recent purchase order updates will appear here.">
                    @foreach($dashboard['recentOrders'] as $po)
                        <div class="px-4 py-2.5 space-y-0.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $po->po_number }}</span>
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($po->status))" :status="$po->status" :dot="false" />
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500">
                                <span class="truncate">{{ $po->item_description }}</span>
                                <span class="shrink-0">{{ $po->updated_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </x-dashboard.activity-feed>

                <!-- Consignment Tracking Lookup (restored existing backend workflow) -->
                <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Consignment Tracking</h2>
                        <p class="text-[11px] text-slate-500">Look up an order or reservation reference number.</p>
                    </div>
                    <form method="GET" action="{{ route('buyer.dashboard') }}" class="flex gap-2">
                        <input type="hidden" name="tab" value="overview">
                        @if($organization && $authorizedOrganizations->count() > 1)
                            <input type="hidden" name="org" value="{{ $organization->id }}">
                        @endif
                        <label for="buyer-track-id" class="sr-only">Order or reservation reference number</label>
                        <input id="buyer-track-id" type="text" name="track_id" value="{{ request('track_id') }}" placeholder="e.g. PO-2026-GJ-1001"
                               class="h-8 flex-1 min-w-0 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                        <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer shrink-0">Track</button>
                    </form>
                    @if(isset($trackedOrder) && $trackedOrder)
                        <div class="rounded-lg bg-[#f8f9fb] border border-[#e3e5e8] p-3 text-[11.5px] space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-[#0c365b]">{{ $trackedOrder->po_number ?? '' }}</span>
                                <x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst((string) ($trackedOrder->status ?? 'pending')))" :status="$trackedOrder->status ?? 'default'" :dot="false" />
                            </div>
                            <p class="text-slate-700">{{ $trackedOrder->item_description ?? '' }}</p>
                            @if(!empty($trackedOrder->notes))
                                <p class="text-slate-500 leading-relaxed">{{ $trackedOrder->notes }}</p>
                            @endif
                        </div>
                    @elseif(request('track_id'))
                        <p class="text-[11px] text-slate-500">No matching order or reservation found for "{{ request('track_id') }}".</p>
                    @endif
                </section>

                <div class="bg-[#f8f9fb] border border-[#e3e5e8] rounded-xl px-4 py-3 text-[11px] text-slate-500 leading-relaxed space-y-2">
                    <p><strong class="text-slate-700">Procurement Summary (NOT CA APPROVED):</strong></p>
                    <dl class="space-y-1 text-[11.5px]">
                        <div class="flex justify-between gap-2">
                            <dt>Total Committed Cost</dt>
                            <dd class="font-semibold text-[#0c365b] tabular-nums">₹{{ number_format((float) ($totalCost ?? 0), 2) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt>Monthly Procurement</dt>
                            <dd class="font-semibold text-[#0c365b] tabular-nums">₹{{ number_format((float) ($monthlyProcurementAmount ?? 0), 2) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt>Total Sales / Export</dt>
                            <dd class="text-slate-500">Unavailable (buyer ledger not modeled)</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt>30-Day Spend Growth</dt>
                            <dd class="font-medium {{ $growthPercent === null ? 'text-slate-500' : 'text-[#0c365b]' }} tabular-nums">
                                {{ $growthPercent !== null ? ($growthPercent > 0 ? '+' : '') . number_format((float) $growthPercent, 1) . '%' : 'Insufficient prior data' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt>Pending Inspection</dt>
                            <dd class="font-semibold text-[#0c365b] tabular-nums">{{ $pendingInspectionCount ?? 0 }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt>Avg Supplier Quality (Platform)</dt>
                            <dd class="font-medium {{ $avgQualityScore === null ? 'text-slate-500' : 'text-[#0c365b]' }} tabular-nums">
                                {{ $avgQualityScore !== null ? number_format((float) $avgQualityScore, 1) . ' / 5.0' : 'No ratings yet' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Schedule a Meeting (restored existing authorized BuyerMeeting workflow) -->
                <section class="bg-white border border-[#e3e5e8] rounded-xl shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 space-y-3">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[#0c365b]">Schedule a Meeting</h2>
                        <p class="text-[11px] text-slate-500">Coordinate supplier or FPO sourcing calls.</p>
                    </div>
                    <form method="POST" action="{{ route('buyer.meetings.store') }}" class="space-y-2 text-[12px]">
                        @csrf
                        <div>
                            <label for="buyer-meeting-title" class="sr-only">Meeting subject</label>
                            <input id="buyer-meeting-title" type="text" name="title" placeholder="Meeting subject" required class="h-8 w-full rounded-lg border border-[#d6d9de] bg-white px-2.5 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                        </div>
                        <div>
                            <label for="buyer-meeting-supplier" class="sr-only">Supplier or FPO name</label>
                            <input id="buyer-meeting-supplier" type="text" name="supplier_name" placeholder="Supplier or FPO name" required class="h-8 w-full rounded-lg border border-[#d6d9de] bg-white px-2.5 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                        </div>
                        <div>
                            <label for="buyer-meeting-type" class="sr-only">Meeting type</label>
                            <select id="buyer-meeting-type" name="meeting_type" required class="h-8 w-full rounded-lg border border-[#d6d9de] bg-white px-2.5 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                                <option value="virtual">Virtual Call</option>
                                <option value="in_person">In Person</option>
                                <option value="field_visit">Field Visit</option>
                            </select>
                        </div>
                        <div>
                            <label for="buyer-meeting-at" class="sr-only">Meeting date and time</label>
                            <input id="buyer-meeting-at" type="datetime-local" name="scheduled_at" required class="h-8 w-full rounded-lg border border-[#d6d9de] bg-white px-2.5 focus:outline-none focus:ring-2 focus:ring-[#0c365b]/30">
                        </div>
                        <button type="submit" class="h-8 w-full rounded-lg bg-[#0c365b] text-white font-semibold hover:bg-[#092946] cursor-pointer">Schedule Meeting</button>
                    </form>
                    @if(isset($meetings) && $meetings->isNotEmpty())
                        <div class="divide-y divide-[#f0f1f3] pt-1">
                            @foreach($meetings->take(3) as $meeting)
                                <div class="py-1.5 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="truncate font-medium text-slate-700">{{ $meeting->title }}</span>
                                    <span class="text-slate-500 shrink-0">{{ $meeting->scheduled_at?->format('d M') }}</span>
                                    @if($meeting->status === \App\Models\BuyerMeeting::STATUS_CANCELLED)
                                        <span class="text-slate-500 shrink-0">Cancelled</span>
                                    @else
                                        <form action="{{ route('buyer.meetings.cancel', $meeting->id) }}" method="POST" onsubmit="return confirm('Cancel this meeting?')" class="shrink-0">
                                            @csrf
                                            <button type="submit" class="font-semibold text-rose-700 hover:underline cursor-pointer">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
    @endif

    @if($activeTab === 'procurement')
        <x-dashboard.data-table title="Procurement Requirements" :headers="['Req #', 'Title', 'Target Qty', 'Status']" empty-title="No requirements posted" empty-message="Post a procurement requirement to invite supplier quotations.">
            @foreach($dashboard['paginatedRequirements'] as $req)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $req->requirement_number }}</td>
                    <td class="px-4 py-2.5 font-medium text-slate-800">{{ $req->title }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $req->target_quantity }} {{ $req->unit }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($req->status))" :status="$req->status" /></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        <x-dashboard.data-table title="Requests for Quotation (RFQs)" :headers="['RFQ #', 'Title', 'Quotations', 'Status']" empty-title="No RFQs created" empty-message="RFQs issued to suppliers will appear here.">
            @foreach($dashboard['paginatedRfqs'] as $rfq)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $rfq->rfq_number }}</td>
                    <td class="px-4 py-2.5 font-medium text-slate-800">{{ $rfq->title }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $rfq->quotations_count }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($rfq->status))" :status="$rfq->status" /></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        <x-dashboard.data-table title="Produce Lot Reservations" :headers="['Reservation #', 'Lot #', 'Quantity (kg)', 'Status']" empty-title="No reservations yet" empty-message="Lots you reserve from the marketplace will appear here.">
            @foreach($dashboard['paginatedReservations'] as $res)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $res->reservation_number }}</td>
                    <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">{{ $res->lot?->lot_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-700">{{ number_format((float) $res->quantity_kg, 2) }} kg</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($res->status)" :status="$res->status" /></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'orders')
        @php $orders = $dashboard['paginatedOrders']; @endphp
        <x-dashboard.data-table title="Purchase Orders" :headers="['PO #', 'Item', 'Quantity', 'Status', 'Updated']" empty-title="No purchase orders found" empty-message="No purchase orders match your current search or filter.">
            <x-slot:toolbar>
                <form method="GET" action="{{ route('buyer.dashboard') }}" class="flex items-center flex-wrap gap-2">
                    <input type="hidden" name="tab" value="orders">
                    @if($organization && $authorizedOrganizations->count() > 1)
                        <input type="hidden" name="org" value="{{ $organization->id }}">
                    @endif
                    <label for="buyer-orders-search" class="sr-only">Search PO number or item</label>
                    <input id="buyer-orders-search" type="text" name="q" value="{{ $search }}" placeholder="Search PO # or item..." class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2.5 text-[12px] w-48 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <label for="buyer-orders-status" class="sr-only">Filter orders by status</label>
                    <select id="buyer-orders-status" name="status" class="h-8 rounded-lg border border-[#d6d9de] bg-white px-2 text-[12px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                        <option value="">All Statuses</option>
                        @foreach(['pending_confirmation','confirmed','processing','ready_for_dispatch','dispatched','delivered','rejected','expired','cancelled'] as $st)
                            <option value="{{ $st }}" @selected($statusFilter === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold cursor-pointer">Filter</button>
                    @if($search !== '' || $statusFilter !== '')
                        <a href="{{ $tabRoute('orders') }}" class="h-8 inline-flex items-center px-2.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-medium text-slate-600 hover:bg-[#f6f7f9]">Reset</a>
                    @endif
                </form>
            </x-slot:toolbar>
            @foreach($orders as $po)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold text-[#0c365b]">{{ $po->po_number }}</td>
                    <td class="px-4 py-2.5 text-slate-700">{{ $po->item_description }}</td>
                    <td class="px-4 py-2.5 tabular-nums text-slate-600">{{ $po->quantity }} {{ $po->unit }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($po->status))" :status="$po->status" /></td>
                    <td class="px-4 py-2.5 text-[11px] text-slate-500">{{ $po->updated_at?->format('d M Y') }}</td>
                </tr>
            @endforeach
            @if($orders->hasPages())
                <x-slot:footer><span>Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span><div>{{ $orders->links() }}</div></x-slot:footer>
            @endif
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'deliveries')
        <x-dashboard.data-table title="Incoming Shipments" :headers="['Shipment #', 'PO #', 'Destination', 'Status', 'Action']" empty-title="No shipments yet" empty-message="Consignments dispatched against your purchase orders will appear here.">
            @foreach($dashboard['paginatedShipments'] as $ship)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $ship->shipment_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $ship->warehouse?->name ?? 'Direct' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($ship->status))" :status="$ship->status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('shipments.show', $ship->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Track</a></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        <x-dashboard.data-table title="Goods Receipt Notes (GRNs)" :headers="['GRN #', 'PO #', 'Physical Status', 'Commercial Status', 'Action']" empty-title="No GRNs yet" empty-message="Goods receipt notes for your deliveries will appear here.">
            @foreach($dashboard['paginatedGrns'] as $grn)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $grn->grn_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $grn->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($grn->status)" :status="$grn->status" /></td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($grn->commercial_status)" :status="$grn->commercial_status" /></td>
                    <td class="px-4 py-2.5"><a href="{{ route('grns.show', $grn->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Open</a></td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'commercial')
        <x-dashboard.alert-banner variant="info" title="Commercial Records Notice:" message="Invoices, adjustments, and disputes display existing records only. Financial workflows remain NOT CA APPROVED." />

        <x-dashboard.data-table title="Invoices" :headers="['Invoice #', 'Status', 'Created']" empty-title="No invoices found" empty-message="Invoices linked to your purchase orders will appear here.">
            <x-slot:toolbar>
                <a href="{{ route('invoices.index') }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Open Full Invoices</a>
            </x-slot:toolbar>
            @foreach($dashboard['paginatedInvoices'] as $inv)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $inv->invoice_number ?? ('#' . $inv->id) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($inv->status ?? 'issued')" :status="$inv->status ?? 'issued'" /></td>
                    <td class="px-4 py-2.5 text-[11px] text-slate-500">{{ $inv->created_at?->format('d M Y') }}</td>
                </tr>
            @endforeach
        </x-dashboard.data-table>

        <x-dashboard.data-table title="Disputes" :headers="['Dispute #', 'PO #', 'Status', 'Level']" empty-title="No disputes" empty-message="No disputes have been raised on your purchase orders." empty-icon="shield-check">
            @foreach($dashboard['paginatedDisputes'] as $d)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-mono text-[11.5px] text-[#0c365b]">{{ $d->dispute_number }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $d->purchaseOrder?->po_number ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="str_replace('_', ' ', ucfirst($d->status))" :status="$d->status" /></td>
                    <td class="px-4 py-2.5 text-slate-600">Level {{ $d->current_level }}</td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif

    @if($activeTab === 'team')
        <x-dashboard.data-table title="Organization Team Members" :headers="['Member', 'Email', 'Role', 'Status', 'Lifecycle']" empty-title="No organization members" empty-message="Associate a buyer organization in Enterprise Portal to manage team access." empty-icon="users">
            @foreach($dashboard['filteredMembers'] as $member)
                <tr class="hover:bg-[#f6f7f9]">
                    <td class="px-4 py-2.5 font-medium text-[#0c365b]">{{ $member->user?->name ?? 'Unknown' }}</td>
                    <td class="px-4 py-2.5 text-slate-600">{{ $member->user?->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 capitalize text-slate-700">{{ str_replace('_', ' ', $member->role_in_org) }}</td>
                    <td class="px-4 py-2.5"><x-dashboard.status-badge :label="ucfirst($member->status)" :status="$member->status" /></td>
                    <td class="px-4 py-2.5">
                        @if($organization && $canManageMembers && ! $member->is_primary_contact)
                            <form action="{{ route('enterprise.buyer-orgs.members.status', [$organization->id, $member->id]) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="{{ $member->status === 'active' ? 'inactive' : 'active' }}">
                                <button type="submit" class="text-[11.5px] font-semibold {{ $member->status === 'active' ? 'text-rose-700' : 'text-emerald-700' }} hover:underline cursor-pointer">
                                    {{ $member->status === 'active' ? 'Deactivate' : 'Reactivate' }}
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] text-slate-500">{{ $member->is_primary_contact ? 'Primary contact' : 'Read-only' }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-dashboard.data-table>
    @endif
@endsection

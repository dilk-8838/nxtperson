@extends('layouts.dashboard')

@section('title', 'Admin Command Center — Agronomic Triage & Catalog Oversight • NxtPerson')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Admin Console</p>
    <p class="text-[10.5px] text-slate-600 truncate">Platform Oversight</p>
@endsection

@section('sidebar-extra')
    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-600">
            Triage &amp; Operations
        </p>
        <a href="{{ route('admin.index') }}" aria-current="page" class="group relative flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] bg-white text-[#0c365b] font-semibold shadow-[0_1px_2px_rgba(16,24,40,0.06)] ring-1 ring-[#e3e5e8]">
            <span class="hidden lg:block absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r-full bg-[#0c365b]" aria-hidden="true"></span>
            <x-icon name="bar-chart" class="w-4 h-4 shrink-0 text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Overview</span>
        </a>
        <a href="{{ route('admin.suppliers') }}" class="group flex items-center justify-between px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <span class="flex items-center gap-2.5 min-w-0"><x-icon name="building" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" /><span class="dash-sidebar-text truncate">Suppliers</span></span>
            @if(($stats['pending_suppliers_count'] ?? 0) > 0)<span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold tabular-nums">{{ $stats['pending_suppliers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.fpos') }}" class="group flex items-center justify-between px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <span class="flex items-center gap-2.5 min-w-0"><x-icon name="handshake" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" /><span class="dash-sidebar-text truncate">FPOs</span></span>
            @if(($stats['pending_fpos_count'] ?? 0) > 0)<span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold tabular-nums">{{ $stats['pending_fpos_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.buyers') }}" class="group flex items-center justify-between px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <span class="flex items-center gap-2.5 min-w-0"><x-icon name="shopping-cart" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" /><span class="dash-sidebar-text truncate">Buyers</span></span>
            @if(($stats['pending_buyers_count'] ?? 0) > 0)<span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold tabular-nums">{{ $stats['pending_buyers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.farmers') }}" class="group flex items-center justify-between px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <span class="flex items-center gap-2.5 min-w-0"><x-icon name="users" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" /><span class="dash-sidebar-text truncate">Farmers</span></span>
            @if(($stats['pending_farmers_count'] ?? 0) > 0)<span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold tabular-nums">{{ $stats['pending_farmers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.produce.index') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="crop" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Quality &amp; Lots</span>
        </a>
        <a href="{{ route('admin.gate-operations.index') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="truck" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Gate Operations</span>
        </a>
    </div>

    <div class="space-y-0.5 pb-2 border-b border-[#e3e5e8]/80">
        <p class="dash-sidebar-text px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-[0.07em] text-slate-600">
            Oversight &amp; Governance
        </p>
        <a href="{{ route('admin.users') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="users" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Users</span>
        </a>
        <a href="{{ route('admin.products') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="box" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Catalog</span>
        </a>
        <a href="{{ route('admin.distributors') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="map-pin" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Distributors</span>
        </a>
        <a href="{{ route('admin.ratings.index') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-slate-600 font-medium hover:bg-white/70 hover:text-[#0c365b]">
            <x-icon name="shield-check" class="w-4 h-4 shrink-0 text-slate-500 group-hover:text-[#0c365b]" />
            <span class="dash-sidebar-text truncate">Rating Moderation</span>
        </a>
        <a href="{{ route('policies.index') }}" class="group flex items-center gap-2.5 px-2.5 h-8 rounded-lg text-[12.5px] text-amber-800 font-medium hover:bg-amber-50">
            <x-icon name="file-text" class="w-4 h-4 shrink-0 text-amber-700" />
            <span class="dash-sidebar-text truncate">Policy Drafts</span>
        </a>
    </div>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Admin Command Center"
        status="Admin Authority"
        status-tone="active"
        :breadcrumbs="[
            ['label' => 'Operations'],
            ['label' => 'Admin Command Center'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.enterprise.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Enterprise Ops
            </a>
            <a href="{{ route('disputes.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                Disputes
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>
    <p class="text-[12px] text-slate-600 -mt-2">Agronomic Operations & Platform Oversight — verification queues, agronomic triage, and catalog management.</p>

    @if(config('app.demo_mode', false) && ! app()->isProduction())
        <x-dashboard.alert-banner
            variant="warning"
            :title="__('messages.simulated_tag') . ':'"
            message="You are viewing the administrative triage console in demonstration mode." />
    @endif

    {{-- Mobile/Tablet sub-navigation strip (desktop uses sidebar) --}}
    <nav aria-label="Admin Sections" class="lg:hidden flex items-center gap-1.5 overflow-x-auto pb-1">
        <a href="{{ route('admin.suppliers') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">
            Suppliers
            @if(($stats['pending_suppliers_count'] ?? 0) > 0)<span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] tabular-nums">{{ $stats['pending_suppliers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.fpos') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">
            FPOs
            @if(($stats['pending_fpos_count'] ?? 0) > 0)<span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] tabular-nums">{{ $stats['pending_fpos_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.buyers') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">
            Buyers
            @if(($stats['pending_buyers_count'] ?? 0) > 0)<span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] tabular-nums">{{ $stats['pending_buyers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.farmers') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">
            Farmers
            @if(($stats['pending_farmers_count'] ?? 0) > 0)<span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] tabular-nums">{{ $stats['pending_farmers_count'] }}</span>@endif
        </a>
        <a href="{{ route('admin.users') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Users</a>
        <a href="{{ route('admin.produce.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Quality &amp; Lots</a>
        <a href="{{ route('admin.products') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Catalog</a>
        <a href="{{ route('admin.gate-operations.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Gate Ops</a>
        <a href="{{ route('admin.ratings.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Ratings</a>
        <a href="{{ route('admin.distributors') }}" class="px-3 py-1.5 rounded-lg bg-white border border-[#d6d9de] text-[11.5px] font-semibold text-slate-700 whitespace-nowrap shrink-0">Distributors</a>
        <a href="{{ route('policies.index') }}" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-[11.5px] font-semibold text-amber-900 whitespace-nowrap shrink-0">Policy Drafts</a>
    </nav>

    {{-- TASK-FIRST PRIORITY: Pending Verification Queues --}}
    @php
        $pendingSuppliers = $stats['pending_suppliers_count'] ?? 0;
        $pendingFpos = $stats['pending_fpos_count'] ?? 0;
        $pendingBuyers = $stats['pending_buyers_count'] ?? 0;
        $pendingFarmers = $stats['pending_farmers_count'] ?? 0;
    @endphp
    @if($pendingSuppliers > 0 || $pendingFpos > 0 || $pendingBuyers > 0 || $pendingFarmers > 0)
        <section aria-label="Pending verification queues" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3.5">
            @if($pendingSuppliers > 0)
                <div class="bg-amber-50/90 border border-amber-300 rounded-xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-[13px] text-amber-950">Supplier Verification Queue</h2>
                        <p class="text-[11.5px] text-amber-800 mt-0.5 tabular-nums">{{ $pendingSuppliers }} application(s) awaiting dealer license review.</p>
                    </div>
                    <a href="{{ route('admin.suppliers', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-white font-semibold text-[11.5px] shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-700/40">
                        Review
                    </a>
                </div>
            @endif
            @if($pendingFpos > 0)
                <div class="bg-teal-50/90 border border-teal-300 rounded-xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-[13px] text-teal-950">FPO Verification Queue</h2>
                        <p class="text-[11.5px] text-teal-800 mt-0.5 tabular-nums">{{ $pendingFpos }} application(s) awaiting CIN verification.</p>
                    </div>
                    <a href="{{ route('admin.fpos', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white font-semibold text-[11.5px] shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700/40">
                        Review
                    </a>
                </div>
            @endif
            @if($pendingBuyers > 0)
                <div class="bg-blue-50/90 border border-blue-300 rounded-xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-[13px] text-blue-950">Buyer Verification Queue</h2>
                        <p class="text-[11.5px] text-blue-800 mt-0.5 tabular-nums">{{ $pendingBuyers }} application(s) awaiting trade review.</p>
                    </div>
                    <a href="{{ route('admin.buyers', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold text-[11.5px] shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                        Review
                    </a>
                </div>
            @endif
            @if($pendingFarmers > 0)
                <div class="bg-emerald-50/90 border border-emerald-300 rounded-xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-[13px] text-emerald-950">Farmer Verification Queue</h2>
                        <p class="text-[11.5px] text-emerald-800 mt-0.5 tabular-nums">{{ $pendingFarmers }} application(s) waiting before they can trade.</p>
                    </div>
                    <a href="{{ route('admin.farmers', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold text-[11.5px] shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                        Review
                    </a>
                </div>
            @endif
        </section>
    @endif

    {{-- Operational Queue KPIs (3 cols) + Network Counts (3 cols) --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
        <x-dashboard.kpi-card label="Suppliers" :value="$stats['suppliers_count'] ?? 0" :subtitle="$pendingSuppliers . ' pending review'" icon="building" tone="amber" :href="route('admin.suppliers')" />
        <x-dashboard.kpi-card label="FPOs & Coops" :value="$stats['fpos_count'] ?? 0" :subtitle="$pendingFpos . ' pending review'" icon="handshake" tone="emerald" :href="route('admin.fpos')" />
        <x-dashboard.kpi-card label="Buyer Enterprises" :value="$stats['buyers_count'] ?? 0" :subtitle="$pendingBuyers . ' pending review'" icon="shopping-cart" tone="blue" :href="route('admin.buyers')" />
        <x-dashboard.kpi-card label="Enrolled Farmers" :value="$stats['farmers_count'] ?? 0" :subtitle="$pendingFarmers . ' pending review'" icon="users" tone="default" :href="route('admin.farmers')" />
        <x-dashboard.kpi-card label="Total Advisories" :value="$stats['advisories_count'] ?? 0" :subtitle="($stats['escalated_advisories_count'] ?? 0) . ' escalated'" icon="microscope" tone="amber" />
        <x-dashboard.kpi-card label="Input Catalog" :value="$stats['products_count'] ?? 0" :subtitle="($stats['distributors_count'] ?? 0) . ' dealerships'" icon="box" tone="default" :href="route('admin.products')" />
    </div>

    {{-- Farmer Crop Advisory Triage Queue --}}
    <x-dashboard.data-table
        title="Farmer Crop Advisory Triage Queue"
        subtitle="Review diagnostic evaluations, assign agronomist recommendations, and resolve escalation tickets."
        :headers="['Ticket #', 'Farmer & Location', 'Crop & Issue', 'AI Diagnosis', 'Status', 'Triage Action']"
        empty-title="No advisory tickets found"
        empty-message="Farmer advisory submissions will appear here for review."
        empty-icon="microscope">
        @foreach($recentAdvisories as $adv)
            <tr class="hover:bg-[#f6f7f9]">
                <td class="px-4 py-2.5 font-mono text-[11.5px] font-semibold whitespace-nowrap">
                    <a href="{{ route('advisory.show', $adv->ticket_number) }}" class="text-[#0c365b] hover:underline">{{ $adv->ticket_number }}</a>
                    <div class="text-[10.5px] text-slate-600 font-normal tabular-nums">{{ $adv->created_at->format('d M, H:i') }}</div>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <div class="font-medium text-slate-900">{{ $adv->farmer_name }}</div>
                    <div class="text-[10.5px] text-slate-500">{{ $adv->farmer_district }} ({{ $adv->farmer_phone }})</div>
                </td>
                <td class="px-4 py-2.5">
                    <div class="font-medium text-slate-800">{{ $adv->crop->en_name ?? 'Field Crop' }}</div>
                    <div class="text-[11px] text-slate-500 max-w-xs truncate" title="{{ $adv->issue_description }}">{{ $adv->issue_description }}</div>
                </td>
                <td class="px-4 py-2.5">
                    @if($adv->ai_diagnosis_title)
                        <div class="font-medium text-emerald-900">{{ $adv->ai_diagnosis_title }}</div>
                        <div class="text-[10.5px] text-emerald-700 font-mono tabular-nums">{{ $adv->ai_confidence }}</div>
                    @else
                        <span class="text-slate-600 italic">Processing</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <x-dashboard.status-badge
                        :label="$adv->status === 'escalated' ? 'Escalated' : ($adv->status === 'resolved' ? 'Resolved' : 'AI Analyzed')"
                        :status="$adv->status === 'escalated' ? 'warning' : ($adv->status === 'resolved' ? 'active' : 'pending')" />
                </td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                    <button type="button" onclick="openTriageModal('triage-modal-{{ $adv->id }}', this)"
                            class="px-2.5 py-1 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[#0c365b] font-semibold text-[11.5px] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                        Update Status
                    </button>
                </td>
            </tr>
        @endforeach

        @if($recentAdvisories->hasPages())
            <x-slot:footer>
                <span>Showing {{ $recentAdvisories->firstItem() }}–{{ $recentAdvisories->lastItem() }} of {{ $recentAdvisories->total() }}</span>
                <div>{{ $recentAdvisories->links() }}</div>
            </x-slot:footer>
        @endif
    </x-dashboard.data-table>

    {{-- Accessible Triage Modals (outside <table> for valid HTML) --}}
    @foreach($recentAdvisories as $adv)
        <div id="triage-modal-{{ $adv->id }}" role="dialog" aria-modal="true" aria-labelledby="triage-modal-title-{{ $adv->id }}"
             onclick="if(event.target === this) closeTriageModal('triage-modal-{{ $adv->id }}')"
             class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 text-left">
            <div class="bg-white rounded-2xl border border-[#e3e5e8] p-5 sm:p-6 max-w-lg w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#e3e5e8]">
                    <h3 id="triage-modal-title-{{ $adv->id }}" class="font-semibold text-[#0c365b] text-[14px]">
                        Triage Ticket: <span class="font-mono">{{ $adv->ticket_number }}</span>
                    </h3>
                    <button type="button" onclick="closeTriageModal('triage-modal-{{ $adv->id }}')" aria-label="Close triage dialog"
                            class="text-slate-500 hover:text-slate-900 text-2xl leading-none font-bold px-1 rounded cursor-pointer">&times;</button>
                </div>

                <div class="text-[12px] text-slate-600 bg-[#f8f9fb] p-3 rounded-lg border border-[#e3e5e8] space-y-0.5">
                    <p><strong class="text-slate-800">Farmer:</strong> {{ $adv->farmer_name }} ({{ $adv->farmer_district }})</p>
                    <p><strong class="text-slate-800">Crop:</strong> {{ $adv->crop->en_name ?? 'Crop' }}</p>
                    <p><strong class="text-slate-800">Diagnosed Issue:</strong> {{ $adv->ai_diagnosis_title ?? 'Under Review' }}</p>
                </div>

                <form action="{{ route('admin.advisories.status', $adv->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="triage-status-{{ $adv->id }}" class="block text-[11.5px] font-semibold text-slate-700 mb-1">Update Status</label>
                        <select id="triage-status-{{ $adv->id }}" name="status" class="w-full h-9 text-[12px] rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            <option value="ai_analyzed" @selected($adv->status === 'ai_analyzed')>AI Analyzed</option>
                            <option value="escalated" @selected($adv->status === 'escalated')>Escalated to University Agronomist</option>
                            <option value="resolved" @selected($adv->status === 'resolved')>Resolved (Remedy Dispatched)</option>
                        </select>
                    </div>
                    <div>
                        <label for="triage-notes-{{ $adv->id }}" class="block text-[11.5px] font-semibold text-slate-700 mb-1">Agronomist Recommendation / Response Notes</label>
                        <textarea id="triage-notes-{{ $adv->id }}" name="agronomist_notes" rows="3" placeholder="Enter expert guidance, chemical dosages, or irrigation instructions..." class="w-full text-[12px] rounded-lg border border-[#d6d9de] p-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">{{ $adv->agronomist_notes }}</textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" onclick="closeTriageModal('triage-modal-{{ $adv->id }}')" class="h-9 px-3.5 rounded-lg border border-[#d6d9de] text-slate-700 text-[12px] font-semibold hover:bg-[#f6f7f9] cursor-pointer">Cancel</button>
                        <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold text-[12px] cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Bottom Split: Routine Catalog/Stockists vs Governance/Enterprise --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <section class="bg-white rounded-xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 flex flex-col justify-between">
            <div>
                <h2 class="text-[14px] font-semibold text-[#0c365b] flex items-center gap-2">
                    <x-icon name="box" class="w-4 h-4 text-emerald-700" aria-hidden="true" />
                    <span>Routine Operations &amp; Catalog</span>
                </h2>
                <p class="text-[12px] text-slate-500 mt-1">Manage certified inputs, bio-nutrients, seed cultivars, and distributor records.</p>
            </div>
            <div class="pt-3 border-t border-[#e3e5e8] flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.products') }}" class="px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold">Manage Catalog</a>
                <a href="{{ route('admin.distributors') }}" class="px-3.5 py-2 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[#0c365b] text-[12px] font-semibold">Manage Stockists</a>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-[#e3e5e8] p-4 sm:p-5 space-y-3 flex flex-col justify-between">
            <div>
                <h2 class="text-[14px] font-semibold text-[#0c365b] flex items-center gap-2">
                    <x-icon name="shield-alert" class="w-4 h-4 text-amber-700" aria-hidden="true" />
                    <span>Governance &amp; Sensitive Admin</span>
                </h2>
                <p class="text-[12px] text-slate-500 mt-1">Enterprise oversight, active disputes, user permissions, and unpublished policy drafts.</p>
            </div>
            <div class="pt-3 border-t border-[#e3e5e8] flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.enterprise.index') }}" class="px-3.5 py-2 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[12px] font-semibold">Enterprise Oversight</a>
                <a href="{{ route('disputes.index') }}" class="px-3.5 py-2 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[#0c365b] text-[12px] font-semibold">Disputes</a>
                <a href="{{ route('policies.index') }}" class="px-3.5 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-[12px] font-semibold">Policy Drafts</a>
            </div>
        </section>
    </div>

    <script>
        let _activeTriageTrigger = null;
        function openTriageModal(id, trigger) {
            const modal = document.getElementById(id);
            if (!modal) return;
            _activeTriageTrigger = trigger || null;
            modal.classList.remove('hidden');
            const firstInput = modal.querySelector('select, textarea, input, button');
            if (firstInput) firstInput.focus();
        }
        function closeTriageModal(id) {
            const modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.add('hidden');
            if (_activeTriageTrigger) { _activeTriageTrigger.focus(); _activeTriageTrigger = null; }
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="triage-modal-"]:not(.hidden)').forEach(function (m) {
                    closeTriageModal(m.id);
                });
            }
        });
    </script>
@endsection

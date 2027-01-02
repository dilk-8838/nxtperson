@extends('layouts.dashboard')

@section('title', 'Enterprise Organizations & Warehouses — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Enterprise Portal</p>
    <p class="text-[10.5px] text-slate-500 truncate">Organizations &amp; Facilities</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Enterprise Supply Chain Portal"
        context="Manage corporate buyer organizations, 3PL logistics entities, and warehouse facilities"
        :breadcrumbs="[
            ['label' => 'Enterprise Portal'],
        ]">
        <x-slot:actions>
            <a href="{{ route('orders.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Purchase Orders
            </a>
            <a href="{{ route('invoices.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white text-[12px] font-semibold text-slate-700 hover:bg-[#f6f7f9] shadow-[0_1px_1px_rgba(0,0,0,0.03)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                Invoices
            </a>
            <a href="{{ route('disputes.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0c365b] text-[12px] font-semibold text-white hover:bg-[#092946] shadow-[0_1px_2px_rgba(12,54,91,0.2)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">
                Disputes
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.alert-banner
        variant="info"
        title="Financial & Compliance Boundary:"
        message="Organization memberships govern access scoping only. Financial settlement, tax, and accounting workflows remain NOT CA APPROVED." />

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <x-dashboard.kpi-card label="Buyer Organizations" :value="$buyerOrgs->count()" subtitle="Active corporate memberships" icon="shopping-cart" tone="blue" href="#buyer-orgs" />
        <x-dashboard.kpi-card label="Logistics / 3PL Orgs" :value="$logisticsOrgs->count()" subtitle="Active transport memberships" icon="truck" tone="default" href="#logistics-orgs" />
        <x-dashboard.kpi-card label="Warehouse Facilities" :value="$allWarehouses->count()" subtitle="Linked storage locations" icon="package" tone="emerald" href="#warehouses-section" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
        {{-- Buyer Organizations --}}
        <section id="buyer-orgs" class="bg-white rounded-xl border border-[#e3e5e8] shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#0c365b]">Your Buyer Organizations ({{ $buyerOrgs->count() }})</h2>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Corporate procurement entities linked to your account.</p>
                </div>
                @if(auth()->user()->hasRole('buyer'))
                <a href="{{ route('buyer.dashboard') }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline whitespace-nowrap shrink-0">Open Buyer Dashboard</a>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse($buyerOrgs as $org)
                    <article class="p-3.5 rounded-lg bg-[#f8f9fb] border border-[#e3e5e8] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a @if(auth()->user()->hasRole('buyer')) href="{{ route('buyer.dashboard', ['org' => $org->id]) }}" @endif class="font-semibold text-[13px] text-[#0c365b] hover:underline truncate block">
                                {{ $org->name }}
                            </a>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Role: <span class="capitalize font-medium text-slate-700">{{ str_replace('_', ' ', (string) $org->pivot->role_in_org) }}</span>
                                &bull; Status: <span class="capitalize">{{ $org->status }}</span>
                                &bull; {{ $org->district }}
                            </p>
                        </div>
                        <x-dashboard.status-badge :label="'Org: ' . ucfirst((string) ($org->verification_status ?? 'pending'))" :status="$org->verification_status ?? 'pending'" />
                    </article>
                @empty
                    <div class="p-4 rounded-lg bg-[#f9fafb] border border-dashed border-[#d6d9de] text-center text-[12px] text-slate-500">
                        No active buyer organization memberships yet.
                    </div>
                @endforelse
            </div>

            <form action="{{ route('enterprise.buyer-orgs.store') }}" method="POST" class="pt-4 border-t border-[#e3e5e8] space-y-3">
                @csrf
                <h3 class="text-[11.5px] font-semibold uppercase tracking-[0.04em] text-slate-600">Create Buyer Organization</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[12px]">
                    <div class="space-y-1">
                        <label for="buyer-org-name" class="block text-[11px] font-medium text-slate-700">Company Name <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Company Name" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="buyer-org-type" class="block text-[11px] font-medium text-slate-700">Buyer Type <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-type" type="text" name="buyer_type" value="{{ old('buyer_type', 'processor') }}" required placeholder="processor / exporter" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="buyer-org-email" class="block text-[11px] font-medium text-slate-700">Corporate Email <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-email" type="email" name="contact_email" value="{{ old('contact_email') }}" required placeholder="procurement@company.com" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="buyer-org-phone" class="block text-[11px] font-medium text-slate-700">Phone <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-phone" type="text" name="contact_phone" value="{{ old('contact_phone') }}" required placeholder="Phone" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 font-mono tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="buyer-org-address" class="block text-[11px] font-medium text-slate-700">Operating Address <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-address" type="text" name="operating_address" value="{{ old('operating_address') }}" required placeholder="Address" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="buyer-org-district" class="block text-[11px] font-medium text-slate-700">District <span class="text-rose-700">*</span></label>
                        <input id="buyer-org-district" type="text" name="district" value="{{ old('district') }}" required placeholder="District" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                </div>
                <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 text-white text-[12px] font-semibold hover:bg-emerald-800 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40">Create Buyer Org</button>
            </form>
        </section>

        {{-- 3PL Logistics Organizations --}}
        <section id="logistics-orgs" class="bg-white rounded-xl border border-[#e3e5e8] shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-semibold text-[#0c365b]">Your 3PL Logistics Organizations ({{ $logisticsOrgs->count() }})</h2>
                    <p class="text-[11.5px] text-slate-500 mt-0.5">Transport and fulfilment entities linked to your account.</p>
                </div>
                <a href="{{ route('logistics.dashboard') }}" class="text-[11.5px] font-semibold text-[#0c365b] hover:underline whitespace-nowrap shrink-0">Open Logistics Dashboard</a>
            </div>

            <div class="space-y-2.5">
                @forelse($logisticsOrgs as $org)
                    <article class="p-3.5 rounded-lg bg-[#f8f9fb] border border-[#e3e5e8] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('logistics.dashboard', ['org' => $org->id]) }}" class="font-semibold text-[13px] text-[#0c365b] hover:underline truncate block">
                                {{ $org->name }}
                            </a>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Role: <span class="capitalize font-medium text-slate-700">{{ str_replace('_', ' ', (string) $org->pivot->role_in_org) }}</span>
                                &bull; Status: <span class="capitalize">{{ $org->status }}</span>
                                &bull; {{ $org->district }}
                            </p>
                        </div>
                        <x-dashboard.status-badge :label="'Org: ' . ucfirst((string) ($org->verification_status ?? 'pending'))" :status="$org->verification_status ?? 'pending'" />
                    </article>
                @empty
                    <div class="p-4 rounded-lg bg-[#f9fafb] border border-dashed border-[#d6d9de] text-center text-[12px] text-slate-500">
                        No active logistics organization memberships yet.
                    </div>
                @endforelse
            </div>

            <form action="{{ route('enterprise.logistics-orgs.store') }}" method="POST" class="pt-4 border-t border-[#e3e5e8] space-y-3">
                @csrf
                <h3 class="text-[11.5px] font-semibold uppercase tracking-[0.04em] text-slate-600">Create Logistics / 3PL Organization</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[12px]">
                    <div class="space-y-1">
                        <label for="log-org-name" class="block text-[11px] font-medium text-slate-700">3PL Company Name <span class="text-rose-700">*</span></label>
                        <input id="log-org-name" type="text" name="name" value="{{ old('name') }}" required placeholder="3PL Company Name" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="log-org-gst" class="block text-[11px] font-medium text-slate-700">GSTIN (Optional)</label>
                        <input id="log-org-gst" type="text" name="gst_number" value="{{ old('gst_number') }}" placeholder="GSTIN" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 font-mono uppercase focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="log-org-email" class="block text-[11px] font-medium text-slate-700">Operations Email <span class="text-rose-700">*</span></label>
                        <input id="log-org-email" type="email" name="contact_email" value="{{ old('contact_email') }}" required placeholder="ops@logistics.com" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="log-org-phone" class="block text-[11px] font-medium text-slate-700">Phone <span class="text-rose-700">*</span></label>
                        <input id="log-org-phone" type="text" name="contact_phone" value="{{ old('contact_phone') }}" required placeholder="Phone" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 font-mono tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="log-org-address" class="block text-[11px] font-medium text-slate-700">Hub Address <span class="text-rose-700">*</span></label>
                        <input id="log-org-address" type="text" name="operating_address" value="{{ old('operating_address') }}" required placeholder="Hub Address" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="log-org-district" class="block text-[11px] font-medium text-slate-700">District <span class="text-rose-700">*</span></label>
                        <input id="log-org-district" type="text" name="district" value="{{ old('district') }}" required placeholder="District" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                </div>
                <button type="submit" class="h-9 px-4 rounded-lg bg-[#0c365b] text-white text-[12px] font-semibold hover:bg-[#092946] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/40">Create Logistics Org</button>
            </form>
        </section>
    </div>

    {{-- Associated Warehouse Facilities --}}
    <section id="warehouses-section" class="bg-white rounded-xl border border-[#e3e5e8] shadow-[0_1px_2px_rgba(16,24,40,0.03)] p-4 sm:p-5 space-y-4">
        <div>
            <h2 class="text-[14px] font-semibold text-[#0c365b]">Associated Warehouse Facilities ({{ $allWarehouses->count() }})</h2>
            <p class="text-[11.5px] text-slate-500 mt-0.5">Select a facility to manage stock ledgers, compartments, transfers, quarantine, and staff.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($allWarehouses as $wh)
                <a href="{{ route('enterprise.warehouses.show', $wh->id) }}" class="block p-3.5 rounded-lg bg-[#f8f9fb] border border-[#e3e5e8] hover:border-[#0c365b]/40 hover:bg-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-[13px] text-[#0c365b] truncate">{{ $wh->name }} <span class="font-mono text-[11px] font-normal text-slate-500">({{ $wh->code }})</span></span>
                        <x-dashboard.status-badge :label="ucfirst((string) ($wh->status ?? 'pending'))" :status="$wh->status ?? 'pending'" />
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-1">{{ $wh->address }}, {{ $wh->district }}</p>
                </a>
            @empty
                <div class="md:col-span-2 p-5 rounded-lg bg-[#f9fafb] border border-dashed border-[#d6d9de] text-center text-[12px] text-slate-500">
                    No warehouses linked yet.
                </div>
            @endforelse
        </div>

        @php
            $updatableBuyerOrgs = $buyerOrgs->filter(fn ($org) => auth()->user()?->can('update', $org));
            $updatableLogisticsOrgs = $logisticsOrgs->filter(fn ($org) => auth()->user()?->can('update', $org));
        @endphp
        @if($updatableBuyerOrgs->isNotEmpty() || $updatableLogisticsOrgs->isNotEmpty())
            @php
                $defaultOwnerType = $updatableBuyerOrgs->isNotEmpty() ? 'buyer' : 'logistics';
                $defaultOwnerId = $updatableBuyerOrgs->first()?->id ?? $updatableLogisticsOrgs->first()?->id;
            @endphp
            <form action="{{ route('enterprise.warehouses.store') }}" method="POST" class="pt-4 border-t border-[#e3e5e8] space-y-3" id="register-warehouse-form">
                @csrf
                <h3 class="text-[11.5px] font-semibold uppercase tracking-[0.04em] text-slate-600">Register Warehouse Facility</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-[12px]">
                    <div class="space-y-1">
                        <label for="wh-name" class="block text-[11px] font-medium text-slate-700">Warehouse Name <span class="text-rose-700">*</span></label>
                        <input id="wh-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Warehouse Name" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="wh-address" class="block text-[11px] font-medium text-slate-700">Facility Address <span class="text-rose-700">*</span></label>
                        <input id="wh-address" type="text" name="address" value="{{ old('address') }}" required placeholder="Facility Address" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="wh-district" class="block text-[11px] font-medium text-slate-700">District <span class="text-rose-700">*</span></label>
                        <input id="wh-district" type="text" name="district" value="{{ old('district') }}" required placeholder="District" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                    <div class="space-y-1">
                        <label for="wh-owner-select" class="block text-[11px] font-medium text-slate-700">Owner Organization <span class="text-rose-700">*</span></label>
                        <input type="hidden" name="owner_type" id="wh-owner-type" value="{{ old('owner_type', $defaultOwnerType) }}">
                        <select id="wh-owner-select" name="owner_id" required
                                onchange="document.getElementById('wh-owner-type').value = this.selectedOptions[0].dataset.orgType"
                                class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            @if($buyerOrgs->isNotEmpty())
                                <optgroup label="Buyer Organizations">
                                    @foreach($buyerOrgs as $org)
                                        <option value="{{ $org->id }}" data-org-type="buyer" @selected((string) old('owner_id', $defaultOwnerId) === (string) $org->id && old('owner_type', $defaultOwnerType) === 'buyer')>{{ $org->name }} (#{{ $org->id }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($logisticsOrgs->isNotEmpty())
                                <optgroup label="Logistics Organizations">
                                    @foreach($logisticsOrgs as $org)
                                        <option value="{{ $org->id }}" data-org-type="logistics" @selected((string) old('owner_id', $defaultOwnerId) === (string) $org->id && old('owner_type', $defaultOwnerType) === 'logistics')>{{ $org->name }} (#{{ $org->id }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="wh-operator-select" class="block text-[11px] font-medium text-slate-700">Operator Organization <span class="text-rose-700">*</span></label>
                        <input type="hidden" name="operator_type" id="wh-operator-type" value="{{ old('operator_type', $defaultOwnerType) }}">
                        <select id="wh-operator-select" name="operator_id" required
                                onchange="document.getElementById('wh-operator-type').value = this.selectedOptions[0].dataset.orgType"
                                class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                            @if($buyerOrgs->isNotEmpty())
                                <optgroup label="Buyer Organizations">
                                    @foreach($buyerOrgs as $org)
                                        <option value="{{ $org->id }}" data-org-type="buyer" @selected((string) old('operator_id', $defaultOwnerId) === (string) $org->id && old('operator_type', $defaultOwnerType) === 'buyer')>{{ $org->name }} (#{{ $org->id }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($logisticsOrgs->isNotEmpty())
                                <optgroup label="Logistics Organizations">
                                    @foreach($logisticsOrgs as $org)
                                        <option value="{{ $org->id }}" data-org-type="logistics" @selected((string) old('operator_id', $defaultOwnerId) === (string) $org->id && old('operator_type', $defaultOwnerType) === 'logistics')>{{ $org->name }} (#{{ $org->id }})</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="wh-capacity" class="block text-[11px] font-medium text-slate-700">Total Capacity (kg)</label>
                        <input id="wh-capacity" type="number" step="0.01" min="1" name="total_capacity_kg" value="{{ old('total_capacity_kg') }}" placeholder="Capacity (kg)" class="w-full h-9 rounded-lg border border-[#d6d9de] bg-white px-2.5 tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0c365b]/30">
                    </div>
                </div>
                <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-700 text-white text-[12px] font-semibold hover:bg-emerald-800 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700/40">Create Warehouse</button>
            </form>
            <script>
                (function () {
                    const form = document.getElementById('register-warehouse-form');
                    if (!form) return;
                    function syncOrgTypes() {
                        const oSel = document.getElementById('wh-owner-select');
                        const oTyp = document.getElementById('wh-owner-type');
                        const pSel = document.getElementById('wh-operator-select');
                        const pTyp = document.getElementById('wh-operator-type');
                        if (oSel && oTyp && oSel.selectedOptions[0]) oTyp.value = oSel.selectedOptions[0].dataset.orgType || oTyp.value;
                        if (pSel && pTyp && pSel.selectedOptions[0]) pTyp.value = pSel.selectedOptions[0].dataset.orgType || pTyp.value;
                    }
                    document.addEventListener('DOMContentLoaded', syncOrgTypes);
                    window.addEventListener('pageshow', syncOrgTypes);
                    form.addEventListener('submit', syncOrgTypes);
                })();
            </script>
        @endif
    </section>
@endsection

@extends('layouts.dashboard')

@section('title', 'FPO Gate Operations & Procurement Centre — NxtPerson Agritech')

@section('sidebar-context')
    @if($organization)
        <p class="text-[12px] font-semibold text-[#0c365b] truncate" title="{{ $organization->name }}">{{ $organization->name }}</p>
        <p class="text-[10.5px] text-slate-500 truncate">Gate &amp; Yard Operations</p>
    @endif
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="FPO Gate Operations"
        status="Procurement Centre"
        status-tone="active"
        :context="($organization?->name ?? 'FPO Yard') . ' • Gate registration, weighment, quality lab & stock posting'"
        :breadcrumbs="[
            ['label' => 'FPO', 'url' => route('fpo.dashboard')],
            ['label' => 'Gate Operations'],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.reconciliation') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-[#0c365b]">
                <x-icon name="bar-chart" class="w-3.5 h-3.5" />
                <span>Reconciliation</span>
            </a>
            <a href="{{ route('fpo.exceptions.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[12px] font-semibold text-rose-800 tabular-nums">
                <x-icon name="info" class="w-3.5 h-3.5" />
                <span>Exceptions ({{ $stats['open_exceptions'] }})</span>
            </a>
            <a href="{{ route('fpo.gate-exits.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                <x-icon name="truck" class="w-3.5 h-3.5" />
                <span>Gate Exits</span>
            </a>
            <a href="{{ route('fpo.gate-entries.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-[12px] font-bold">
                + Register Delivery
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- 6-Stage Live Pipeline Strip --}}
    <section aria-label="Gate pipeline metrics" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-slate-500 font-bold block">Entries Today</span>
            <span class="text-2xl font-extrabold text-[#0c365b] tabular-nums mt-0.5 block">{{ number_format($stats['entries_today']) }}</span>
            <span class="text-[10.5px] text-slate-500 tabular-nums">Total: {{ number_format($stats['total_entries']) }}</span>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-sky-700 font-bold block">Vehicles Inside</span>
            <span class="text-2xl font-extrabold text-sky-800 tabular-nums mt-0.5 block">{{ number_format($stats['vehicles_inside']) }}</span>
            <span class="text-[10.5px] text-slate-500">Active on yard</span>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-amber-700 font-bold block">Needs Weighment</span>
            <span class="text-2xl font-extrabold text-amber-800 tabular-nums mt-0.5 block">{{ number_format($stats['awaiting_weightment']) }}</span>
            <span class="text-[10.5px] text-slate-500">At weighbridge</span>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-amber-800 font-bold block">Needs Approval</span>
            <span class="text-2xl font-extrabold text-amber-900 tabular-nums mt-0.5 block">{{ number_format($stats['awaiting_approval']) }}</span>
            <span class="text-[10.5px] text-slate-500">Lab tests done</span>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-[#15803d] font-bold block">Accepted</span>
            <span class="text-2xl font-extrabold text-[#14532d] tabular-nums mt-0.5 block">{{ number_format($stats['accepted_deliveries']) }}</span>
            <span class="text-[10.5px] text-slate-500 tabular-nums">Rejected: {{ number_format($stats['rejected_deliveries']) }}</span>
        </div>
        <div class="bg-white rounded-xl border border-[#e3e5e8] p-3.5">
            <span class="text-[10.5px] uppercase tracking-wider text-teal-700 font-bold block">Awaiting Exit</span>
            <span class="text-2xl font-extrabold text-teal-800 tabular-nums mt-0.5 block">{{ number_format($stats['awaiting_exit']) }}</span>
            <span class="text-[10.5px] text-slate-500">Pending gate pass</span>
        </div>
    </section>

    {{-- Accessible Filter Bar --}}
    <section aria-label="Filter gate entries" class="bg-white rounded-xl border border-[#e3e5e8] p-4 sm:p-5">
        <form method="GET" action="{{ route('fpo.gate-entries.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-3 items-end">
            <div class="xl:col-span-2">
                <label for="gate-search" class="block text-xs font-semibold text-slate-700 mb-1">Search Entry / Vehicle / Farmer</label>
                <input id="gate-search" type="text" name="search" value="{{ request('search') }}" placeholder="e.g. GE-20261027, GJ-03-AB, Patel..." class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-[#15803d]">
            </div>
            <div>
                <label for="gate-status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select id="gate-status" name="status" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-[#15803d]">
                    <option value="">All States</option>
                    <option value="registered" @selected(request('status') === 'registered')>Registered</option>
                    <option value="entered" @selected(request('status') === 'entered')>Vehicle Entered</option>
                    <option value="weighed" @selected(request('status') === 'weighed')>Weighed</option>
                    <option value="sampling_pending" @selected(request('status') === 'sampling_pending')>Sampling Pending</option>
                    <option value="testing_in_progress" @selected(request('status') === 'testing_in_progress')>Testing in Progress</option>
                    <option value="quality_pending_approval" @selected(request('status') === 'quality_pending_approval')>Pending Approval</option>
                    <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                    <option value="partially_accepted" @selected(request('status') === 'partially_accepted')>Partially Accepted</option>
                    <option value="inventory_posted" @selected(request('status') === 'inventory_posted')>Inventory Posted</option>
                    <option value="quarantined" @selected(request('status') === 'quarantined')>Quarantined</option>
                    <option value="on_hold" @selected(request('status') === 'on_hold')>On Hold</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    <option value="exit_authorized" @selected(request('status') === 'exit_authorized')>Exit Authorized</option>
                    <option value="exited" @selected(request('status') === 'exited')>Gate Exited</option>
                </select>
            </div>
            <div>
                <label for="gate-crop" class="block text-xs font-semibold text-slate-700 mb-1">Crop</label>
                <select id="gate-crop" name="crop" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-[#15803d]">
                    <option value="">All Crops</option>
                    @foreach($crops as $crop)
                        <option value="{{ $crop->name }}" @selected(request('crop') === $crop->name)>{{ $crop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gate-date-from" class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                <input id="gate-date-from" type="date" name="date_from" value="{{ request('date_from') }}" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-[#15803d]">
            </div>
            <div>
                <label for="gate-date-to" class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                <input id="gate-date-to" type="date" name="date_to" value="{{ request('date_to') }}" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg px-3 py-2 text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-[#15803d]">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold py-2 px-3 rounded-lg text-xs cursor-pointer transition-colors">Filter</button>
                @if(request()->hasAny(['search', 'status', 'crop', 'date_from', 'date_to', 'delivering_party_type']))
                    <a href="{{ route('fpo.gate-entries.index') }}" class="border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2 px-3 rounded-lg text-xs">Reset</a>
                @endif
            </div>
        </form>
    </section>

    {{-- Gate Entries Register (Desktop Table + Mobile Cards) --}}
    <section class="bg-white rounded-xl border border-[#e3e5e8] overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#e3e5e8] flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm sm:text-base font-bold text-[#0c365b]">
                Gate Entries Register
                <span class="text-xs font-normal text-slate-500 tabular-nums">({{ $entries->total() }} recorded deliveries)</span>
            </h2>
            <span class="text-xs text-slate-500">Sorted by newest first</span>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <caption class="sr-only">FPO gate entries and weighment register</caption>
                <thead class="bg-[#f8f9fb] text-slate-500 uppercase text-[10px] tracking-wider font-bold border-b border-[#e3e5e8]">
                    <tr>
                        <th scope="col" class="py-3 px-4">Entry Ref</th>
                        <th scope="col" class="py-3 px-4">Date &amp; Time</th>
                        <th scope="col" class="py-3 px-4">Delivering Party</th>
                        <th scope="col" class="py-3 px-4">Vehicle</th>
                        <th scope="col" class="py-3 px-4">Produce</th>
                        <th scope="col" class="py-3 px-4 text-right">Declared</th>
                        <th scope="col" class="py-3 px-4 text-right">Net Weight</th>
                        <th scope="col" class="py-3 px-4">Status</th>
                        <th scope="col" class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($entries as $entry)
                        <tr class="hover:bg-[#f6f7f9] transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-[#14532d]">
                                <a href="{{ route('fpo.gate-entries.show', $entry->id) }}" class="hover:underline">{{ $entry->entry_number }}</a>
                                <span class="block text-[10px] font-sans font-normal text-slate-500">{{ $entry->gate_point }}</span>
                            </td>
                            <td class="py-3 px-4 text-slate-700 tabular-nums whitespace-nowrap">
                                <div>{{ $entry->entry_date_time->format('d M Y') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $entry->entry_date_time->format('H:i A') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-900">{{ $entry->delivering_party_name }}</div>
                                <div class="text-[10px] text-slate-500 capitalize">{{ str_replace('_', ' ', $entry->delivering_party_type) }}</div>
                            </td>
                            <td class="py-3 px-4">
                                @if($entry->vehicle_number)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[11px] border border-slate-200">{{ $entry->vehicle_number }}</span>
                                @else
                                    <span class="text-slate-500 italic">Walk-in</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-medium text-slate-800">
                                <div>{{ $entry->crop_name }}</div>
                                @if($entry->variety)<div class="text-[10px] text-slate-500">{{ $entry->variety }}</div>@endif
                            </td>
                            <td class="py-3 px-4 text-right font-mono tabular-nums text-slate-700">{{ number_format((float)$entry->declared_quantity, 1) }} {{ $entry->declared_unit }}</td>
                            <td class="py-3 px-4 text-right font-mono tabular-nums">
                                @if($entry->acceptedWeightment)
                                    <span class="text-[#0c365b] font-bold">{{ number_format((float)$entry->acceptedWeightment->net_weight, 1) }} {{ $entry->acceptedWeightment->unit }}</span>
                                    @if($entry->acceptedWeightment->discrepancy_flag)
                                        <span class="block text-[10px] text-rose-700 font-sans font-bold">Discrepancy</span>
                                    @endif
                                @else
                                    <span class="text-slate-500 italic">Pending</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $entry->getStatusBadgeClass() }}">
                                    {{ $entry->getStatusLabel() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('fpo.gate-entries.show', $entry->id) }}" class="text-xs font-bold text-[#14532d] hover:underline">Manage</a>
                                <a href="{{ route('fpo.reports.show', $entry->id) }}" class="text-xs font-semibold text-slate-600 hover:underline">Report</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-500">
                                <p class="font-semibold text-slate-800">No gate entry records found.</p>
                                <p class="text-xs text-slate-500 mt-1">Register an incoming delivery or adjust filter criteria.</p>
                                <a href="{{ route('fpo.gate-entries.create') }}" class="inline-flex mt-3 px-4 py-2 rounded-lg text-xs font-bold bg-[#14532d] text-white hover:bg-[#0d3b20]">+ Register First Delivery</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Entry Cards --}}
        <div class="md:hidden divide-y divide-[#e3e5e8]">
            @forelse($entries as $entry)
                <article class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('fpo.gate-entries.show', $entry->id) }}" class="font-mono text-xs font-bold text-[#14532d] hover:underline">{{ $entry->entry_number }}</a>
                            <h3 class="text-sm font-bold text-slate-900">{{ $entry->delivering_party_name }}</h3>
                            <p class="text-[11px] text-slate-500">{{ $entry->crop_name }} · {{ $entry->entry_date_time->format('d M Y, H:i') }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border shrink-0 {{ $entry->getStatusBadgeClass() }}">
                            {{ $entry->getStatusLabel() }}
                        </span>
                    </div>
                    <dl class="grid grid-cols-2 gap-2 text-xs bg-[#f8f9fb] rounded-lg p-2.5 border border-[#e3e5e8]">
                        <div><dt class="text-[10px] text-slate-500">Declared</dt><dd class="font-mono font-bold tabular-nums">{{ number_format((float)$entry->declared_quantity, 1) }} {{ $entry->declared_unit }}</dd></div>
                        <div><dt class="text-[10px] text-slate-500">Measured Net</dt><dd class="font-mono font-bold tabular-nums text-[#0c365b]">{{ $entry->acceptedWeightment ? number_format((float)$entry->acceptedWeightment->net_weight, 1).' '.$entry->acceptedWeightment->unit : 'Pending' }}</dd></div>
                    </dl>
                    <div class="flex items-center justify-end gap-3 text-xs font-bold">
                        <a href="{{ route('fpo.reports.show', $entry->id) }}" class="text-slate-600 hover:underline">Report</a>
                        <a href="{{ route('fpo.gate-entries.show', $entry->id) }}" class="text-[#14532d] hover:underline">Manage →</a>
                    </div>
                </article>
            @empty
                <p class="py-8 px-4 text-center text-sm text-slate-500">No gate entry records found.</p>
            @endforelse
        </div>

        @if($entries->hasPages())
            <div class="px-4 py-3 border-t border-[#e3e5e8] bg-[#f8f9fb]">
                {{ $entries->links() }}
            </div>
        @endif
    </section>
@endsection

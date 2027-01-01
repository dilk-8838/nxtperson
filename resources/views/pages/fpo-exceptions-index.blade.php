@extends('layouts.dashboard')

@section('title', 'Operational Exceptions & Audit Register — FPO Operations — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization?->name ?? 'Exceptions' }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Audit Register</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Operational Exceptions Register"
        context="Traceable two-person resolution workflow for weight variances, QA failures, and reconciliation alerts"
        :breadcrumbs="[
            ['label' => 'Gate Operations', 'url' => route('fpo.gate-entries.index')],
            ['label' => 'Exceptions'],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.gate-entries.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Gate Entries
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Metrics Overview --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-slate-500 font-bold block">Total Exceptions</span>
                <span class="text-2xl font-extrabold text-[#0c365b] mt-1 block">{{ number_format($stats['total']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Logged operational events</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-rose-700 font-bold block">Open Exceptions</span>
                <span class="text-2xl font-extrabold text-rose-800 mt-1 block">{{ number_format($stats['open']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Awaiting documented review</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-rose-700 font-bold block">Critical Severity</span>
                <span class="text-2xl font-extrabold text-rose-700 mt-1 block">{{ number_format($stats['critical']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Requires manager sign-off</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-emerald-700 font-bold block">Resolved & Closed</span>
                <span class="text-2xl font-extrabold text-emerald-800 mt-1 block">{{ number_format($stats['resolved']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Resolved with audit reason</span>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
            <form method="GET" action="{{ route('fpo.exceptions.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <input aria-label="Search Exception Number, Title, Description..." type="text" name="search" value="{{ request('search') }}" placeholder="Search Exception Number, Title, Description..."
                        class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <select aria-label="Severity" name="severity" class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:border-emerald-500">
                        <option value="">All Severities</option>
                        <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="medium" {{ request('severity') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ request('severity') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2 px-3 rounded-xl text-xs transition">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'severity', 'status', 'type']))
                        <a href="{{ route('fpo.exceptions.index') }}" class="bg-slate-100 hover:bg-slate-600 text-slate-700 py-2 px-3 rounded-xl text-xs transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Exceptions List --}}
        <div class="space-y-4">
            @forelse($exceptions as $exc)
                <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-6 shadow-xl space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-[#e3e5e8] pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="font-mono font-bold text-rose-700 text-sm">#{{ $exc->exception_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $exc->getSeverityBadgeClass() }}">
                                {{ strtoupper($exc->severity) }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $exc->getStatusBadgeClass() }}">
                                {{ ucfirst($exc->status) }}
                            </span>
                            <span class="text-xs text-slate-500 font-medium">Type: {{ str_replace('_', ' ', $exc->exception_type) }}</span>
                        </div>
                        <div class="text-xs text-slate-500">
                            Logged on {{ $exc->created_at->format('d M Y, h:i A') }} by {{ $exc->creator->name ?? 'System' }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-[#0c365b]">{{ $exc->title }}</h3>
                        <p class="text-xs text-slate-700">{{ $exc->description }}</p>
                    </div>

                    @if($exc->gateEntry)
                        <div class="text-xs text-slate-500 flex items-center gap-2">
                            <span>Linked Gate Entry:</span>
                            <a href="{{ route('fpo.gate-entries.show', $exc->gateEntry->id) }}" class="text-emerald-700 hover:underline font-mono font-bold">
                                #{{ $exc->gateEntry->entry_number }} ({{ $exc->gateEntry->crop_name }})
                            </a>
                        </div>
                    @endif

                    {{-- Resolution Details if Resolved --}}
                    @if($exc->status === 'resolved')
                        <div class="p-3.5 rounded-xl bg-emerald-950/40 border border-emerald-300/60 text-xs text-emerald-900 space-y-1">
                            <div class="font-bold flex items-center justify-between">
                                <span><x-icon name="check-circle" class="w-4 h-4 inline-block" /> Resolved by {{ $exc->resolver->name ?? 'Authorized Officer' }} on {{ $exc->resolved_at?->format('d M Y, h:i A') }}</span>
                            </div>
                            <div><strong>Action Taken:</strong> {{ $exc->resolution_action }}</div>
                            <div><strong>Resolution Reason:</strong> {{ $exc->resolution_reason }}</div>
                        </div>
                    @elseif($exc->status === 'closed')
                        <div class="p-3.5 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] text-xs text-slate-700">
                            Closed exception — no further resolution action required.
                        </div>
                    @else
                        {{-- Resolution Form if Open --}}
                        <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-xs uppercase font-bold text-slate-700 tracking-wider">Execute Documented Resolution</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-950/60 text-amber-900 border border-amber-300/50">
                                    Pending Independent Resolution
                                </span>
                            </div>
                            @if((int) $exc->created_by === (int) auth()->id())
                                <div class="p-3 rounded-lg bg-amber-950/40 border border-amber-300/50 text-xs text-amber-200">
                                    Two-person approval required: you originated this exception, so another active authorized FPO officer must review and resolve it.
                                </div>
                            @else
                                <form method="POST" action="{{ route('fpo.exceptions.resolve', $exc->id) }}" class="space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Action Taken <span class="text-rose-700">*</span></label>
                                            <input aria-label="Action Taken" type="text" name="resolution_action" required placeholder="e.g. Approved tolerance variance after supervisor re-inspection..."
                                                class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-lg px-3 py-1.5 text-xs text-slate-900 focus:border-emerald-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Resolution Reason & Justification <span class="text-rose-700">*</span></label>
                                            <input aria-label="Resolution Reason & Justification" type="text" name="resolution_reason" required placeholder="e.g. Moisture shrinkage within seasonal allowance..."
                                                class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-lg px-3 py-1.5 text-xs text-slate-900 focus:border-emerald-500">
                                        </div>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800 transition shadow">
                                            Sign & Resolve Exception
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-12 text-center text-slate-500 text-xs">
                    <div class="text-3xl mb-2"><x-icon name="shield-check" class="w-4 h-4 inline-block" /></div>
                    <p class="font-semibold text-slate-700">No operational exceptions found.</p>
                    <p class="text-slate-500 mt-1">All gate entries, weightments, and dispatches are within standard operating thresholds.</p>
                </div>
            @endforelse

            @if($exceptions->hasPages())
                <div class="p-4 border-t border-[#e3e5e8]">
                    {{ $exceptions->links() }}
                </div>
            @endif
        </div>

    </div>

@endsection

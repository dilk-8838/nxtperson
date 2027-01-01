@extends('layouts.dashboard')

@section('title', 'Gate Exits & Outgoing Dispatch Register — FPO Operations — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization?->name ?? 'Gate Exits' }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Outgoing Passes</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Gate Exits & Dispatches"
        context="Commercial order dispatch authorization, return movements, transfer passes, and verified buyer handovers"
        :breadcrumbs="[
            ['label' => 'Gate Operations', 'url' => route('fpo.gate-entries.index')],
            ['label' => 'Gate Exits'],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.gate-entries.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                Gate Entries
            </a>
            <a href="{{ route('fpo.gate-exits.create') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-[12px] font-semibold text-white">
                + Authorize Gate Exit
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Metrics Overview --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-slate-500 font-bold block">Total Passes</span>
                <span class="text-2xl font-extrabold text-[#0c365b] mt-1 block">{{ number_format($stats['total_exits']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Exit movements logged</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-amber-700 font-bold block">Authorized Pending Exit</span>
                <span class="text-2xl font-extrabold text-amber-900 mt-1 block">{{ number_format($stats['authorized']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Awaiting physical gate pass</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-emerald-700 font-bold block">Exited Premises</span>
                <span class="text-2xl font-extrabold text-emerald-800 mt-1 block">{{ number_format($stats['exited']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Cleared and in-transit</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-sky-700 font-bold block">Volume Dispatched</span>
                <span class="text-2xl font-extrabold text-sky-800 mt-1 block">{{ number_format((float)$stats['dispatched_volume'], 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">Fulfilled offtake volume</span>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
            <form method="GET" action="{{ route('fpo.gate-exits.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <input aria-label="Search Exit Number, Vehicle Number, Driver..." type="text" name="search" value="{{ request('search') }}" placeholder="Search Exit Number, Vehicle Number, Driver..."
                        class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <select aria-label="Movement type" name="movement_type" class="w-full bg-[#f8f9fb] border border-[#d6d9de] rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none focus:border-emerald-500">
                        <option value="">All Movement Types</option>
                        <option value="order_dispatch" {{ request('movement_type') === 'order_dispatch' ? 'selected' : '' }}>Buyer Order Dispatch</option>
                        <option value="transfer" {{ request('movement_type') === 'transfer' ? 'selected' : '' }}>Center Transfer</option>
                        <option value="return_rejected" {{ request('movement_type') === 'return_rejected' ? 'selected' : '' }}>Return of Rejected Produce</option>
                        <option value="empty_exit" {{ request('movement_type') === 'empty_exit' ? 'selected' : '' }}>Empty Vehicle Exit</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2 px-3 rounded-xl text-xs transition">
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'movement_type', 'status']))
                        <a href="{{ route('fpo.gate-exits.index') }}" class="bg-slate-100 hover:bg-slate-600 text-slate-700 py-2 px-3 rounded-xl text-xs transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Exits Table --}}
        <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f8f9fb] text-slate-500 uppercase text-[10px] tracking-wider font-semibold border-b border-[#e3e5e8]">
                        <tr>
                            <th class="py-3.5 px-4">Exit Pass #</th>
                            <th class="py-3.5 px-4">Date & Time</th>
                            <th class="py-3.5 px-4">Movement Type</th>
                            <th class="py-3.5 px-4">Vehicle & Driver</th>
                            <th class="py-3.5 px-4">Dispatched Volume</th>
                            <th class="py-3.5 px-4">Linked Reference</th>
                            <th class="py-3.5 px-4">Authorizer</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/50">
                        @forelse($exits as $exit)
                            <tr class="hover:bg-slate-100 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-amber-700">{{ $exit->exit_number }}</td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <div>{{ $exit->exit_date_time->format('d M Y') }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $exit->exit_date_time->format('H:i A') }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#f8f9fb] text-slate-700 border border-[#d6d9de]">
                                        {{ str_replace('_', ' ', $exit->movement_type) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800">
                                    <div class="font-mono font-bold">{{ $exit->vehicle_number ?? 'Manual' }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $exit->driver_name ?? 'Delivering Party' }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-[#0c365b]">
                                    {{ number_format((float)$exit->dispatched_quantity, 1) }} {{ $exit->unit }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    @if($exit->purchaseOrder)
                                        <a href="{{ route('orders.show', $exit->purchaseOrder->id) }}" class="text-sky-700 hover:underline font-mono">
                                            #{{ $exit->purchaseOrder->po_number }}
                                        </a>
                                    @elseif($exit->gateEntry)
                                        <a href="{{ route('fpo.gate-entries.show', $exit->gateEntry->id) }}" class="text-emerald-700 hover:underline font-mono">
                                            #{{ $exit->gateEntry->entry_number }}
                                        </a>
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">{{ $exit->authorizer_name }}</td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $exit->getStatusBadgeClass() }}">
                                        {{ ucfirst($exit->status) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right space-y-1">
                                    @if($exit->status === \App\Models\FpoGateExit::STATUS_AUTHORIZED)
                                        <form method="POST" action="{{ route('fpo.gate-exits.confirm-exit', $exit->id) }}" class="inline-block">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800">
                                                Confirm Physical Exit &rarr;
                                            </button>
                                        </form>
                                    @elseif($exit->status === \App\Models\FpoGateExit::STATUS_EXITED && ! $exit->handover_confirmed_at && $exit->movement_type === 'order_dispatch')
                                        <form method="POST" action="{{ route('fpo.gate-exits.confirm-handover', $exit->id) }}" class="inline-block">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-700 text-white hover:bg-sky-600">
                                                Confirm Delivery Handover &rarr;
                                            </button>
                                        </form>
                                    @elseif($exit->handover_confirmed_at)
                                        <span class="text-[10px] text-emerald-700 font-semibold block"><x-icon name="check-circle" class="w-4 h-4 inline-block" /> Handover Verified</span>
                                    @else
                                        <span class="text-[10px] text-slate-500">Completed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-500 text-xs">
                                    No gate exit passes recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($exits->hasPages())
                <div class="p-4 border-t border-[#e3e5e8]">
                    {{ $exits->links() }}
                </div>
            @endif
        </div>

    </div>

@endsection

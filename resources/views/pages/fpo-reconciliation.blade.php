@extends('layouts.dashboard')

@section('title', 'Stock Reconciliation & Audit Ledger — FPO Operations — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $org?->name ?? 'Reconciliation' }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Stock Ledger</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Stock Reconciliation & Inventory Ledger"
        context="Cross-verification of declared volumes, weighbridge net readings, lab approvals, and posted stock"
        :breadcrumbs="[
            ['label' => 'Gate Operations', 'url' => route('fpo.gate-entries.index')],
            ['label' => 'Reconciliation'],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.gate-entries.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Gate Entries
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Reconciliation Table --}}
        <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-xl">
            <div class="p-5 border-b border-[#e3e5e8] flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#0c365b] flex items-center gap-2">
                    <span>Delivery Lot Stock Reconciliation Matrix</span>
                </h2>
                <span class="text-xs text-slate-500">All figures calculated in Kilograms (kg)</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f8f9fb] text-slate-500 uppercase text-[10px] tracking-wider font-semibold border-b border-[#e3e5e8]">
                        <tr>
                            <th class="py-3 px-4">Gate Entry #</th>
                            <th class="py-3 px-4">Produce</th>
                            <th class="py-3 px-4">Declared Weight</th>
                            <th class="py-3 px-4">Gross Weight</th>
                            <th class="py-3 px-4">Tare Weight</th>
                            <th class="py-3 px-4">Measured Net</th>
                            <th class="py-3 px-4">Accepted Qty</th>
                            <th class="py-3 px-4">Rejected Qty</th>
                            <th class="py-3 px-4">Posted to Stock</th>
                            <th class="py-3 px-4">Source Lot Avail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/50">
                        @forelse($entries as $entry)
                            @php
                                $wm = $entry->acceptedWeightment;
                                $appr = $entry->latestApproval;
                                $postingsSum = $entry->inventoryPostings->where('status', 'posted')->sum('posted_quantity_kg');
                            @endphp
                            <tr class="hover:bg-slate-100 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-emerald-700">
                                    <a href="{{ route('fpo.gate-entries.show', $entry->id) }}" class="hover:underline">
                                        {{ $entry->entry_number }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800">
                                    <div class="font-semibold">{{ $entry->crop_name }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $entry->delivering_party_name }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-700">
                                    {{ number_format((float)$entry->declared_quantity, 1) }} {{ $entry->declared_unit }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">
                                    {{ $wm ? number_format((float)$wm->gross_weight, 1).' '.$wm->unit : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">
                                    {{ $wm ? number_format((float)$wm->tare_weight, 1).' '.$wm->unit : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-sky-800">
                                    {{ $wm ? number_format((float)$wm->net_weight, 1).' '.$wm->unit : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-emerald-700">
                                    {{ $appr ? number_format((float)$appr->accepted_quantity, 1).' kg' : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-rose-700">
                                    {{ $appr ? number_format((float)$appr->rejected_quantity, 1).' kg' : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-[#0c365b]">
                                    @if($postingsSum > 0)
                                        <span class="text-emerald-800">{{ number_format((float)$postingsSum, 1) }} kg</span>
                                    @else
                                        <span class="text-slate-500 italic">0.0 kg</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-700">
                                    @if($entry->sourceProduceLot)
                                        {{ number_format((float)$entry->sourceProduceLot->available_quantity_kg, 1) }} kg
                                    @else
                                        <span class="text-slate-500">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-500 text-xs">
                                    No delivery entries found to reconcile.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($entries->hasPages())
                <div class="p-4 border-t border-[#e3e5e8]">
                    {{ $entries->links() }}
                </div>
            @endif
        </div>

    </div>

@endsection

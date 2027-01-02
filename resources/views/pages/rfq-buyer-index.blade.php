@extends('layouts.dashboard')

@section('title', 'My Request for Quotations (RFQs) — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Commercial RFQs</p>
    <p class="text-[10.5px] text-slate-500 truncate tabular-nums">{{ number_format($stats['open']) }} open</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Request for Quotations (RFQs)"
        context="Track issued procurement tenders, inspect seller quotations, and compare offers"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => auth()->user()->authorizedDashboardUrl()],
            ['label' => 'RFQs'],
        ]">
        <x-slot:actions>
            <a href="{{ auth()->user()->authorizedDashboardUrl() }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                Dashboard
            </a>
            <a href="{{ route('rfqs.create') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-[12px] font-semibold text-white">
                + Issue New RFQ
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <x-dashboard.kpi-card label="Total RFQs Issued" :value="number_format($stats['total'])" subtitle="All procurement tenders" icon="file-text" tone="default" />
        <x-dashboard.kpi-card label="Open for Bidding" :value="number_format($stats['open'])" subtitle="Accepting quotations" icon="shopping-cart" tone="emerald" />
        <x-dashboard.kpi-card label="Awarded / Accepted" :value="number_format($stats['accepted'])" subtitle="Converted to PO" icon="check-circle" tone="blue" />
    </div>

    <x-dashboard.data-table
        title="Issued RFQs"
        subtitle="Click Compare to evaluate competing quotations side by side."
        :headers="['RFQ Number & Title', 'Commodity / Type', 'Required Volume', 'Delivery By', 'Quotes Received', 'Status', 'Actions']"
        empty-title="No Request for Quotations issued"
        empty-message="Issue RFQs to invite certified farmers, input suppliers, and FPOs to bid competitive rates."
        empty-icon="file-text">
        @foreach($rfqs as $rfq)
            <tr class="hover:bg-[#f6f7f9] transition-colors">
                <td class="px-4 py-2.5">
                    <div class="font-semibold text-[#0c365b]">{{ $rfq->title }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">#{{ $rfq->rfq_number }} &bull; {{ $rfq->delivery_district }}</div>
                </td>
                <td class="px-4 py-2.5">
                    <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-slate-100 text-slate-700 capitalize">
                        {{ str_replace('_', ' ', $rfq->item_type) }}
                    </span>
                </td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-slate-800 whitespace-nowrap">
                    {{ number_format((float) $rfq->quantity, 1) }} {{ $rfq->unit }}
                </td>
                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap tabular-nums">
                    {{ $rfq->target_delivery_date ? $rfq->target_delivery_date->format('M d, Y') : 'Open' }}
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums {{ $rfq->quotations->count() > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $rfq->quotations->count() }} Quotes
                    </span>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border {{ $rfq->getStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $rfq->status)) }}
                    </span>
                </td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-2">
                    <a href="{{ route('rfqs.show', $rfq->id) }}" class="text-[12px] font-semibold text-slate-700 hover:text-[#0c365b] hover:underline">Details</a>
                    @if($rfq->quotations->count() > 0)
                        <a href="{{ route('rfqs.compare', $rfq->id) }}" class="text-[12px] font-semibold text-emerald-700 hover:underline">
                            Compare ({{ $rfq->quotations->count() }})
                        </a>
                    @endif
                </td>
            </tr>
        @endforeach

        @if($rfqs->hasPages())
            <x-slot:footer>
                <span>Showing {{ $rfqs->firstItem() }}–{{ $rfqs->lastItem() }} of {{ $rfqs->total() }}</span>
                <div>{{ $rfqs->links() }}</div>
            </x-slot:footer>
        @endif
    </x-dashboard.data-table>
@endsection

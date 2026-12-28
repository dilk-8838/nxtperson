@extends('layouts.dashboard')

@section('title', 'Bulk Procurement Requirements — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Requirements</p>
    <p class="text-[10.5px] text-slate-400 truncate tabular-nums">{{ number_format($stats['open']) }} open</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Bulk Procurement Requirements"
        context="Define volume requirements, target quality parameters, and invite suppliers to quote"
        :breadcrumbs="[
            ['label' => 'Buyer Dashboard', 'url' => route('buyer.dashboard')],
            ['label' => 'Requirements'],
        ]">
        <x-slot:actions>
            <a href="{{ route('buyer.dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                Buyer Dashboard
            </a>
            <a href="{{ route('buyer.requirements.create') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-[12px] font-semibold text-white">
                + New Requirement
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <x-dashboard.kpi-card label="Total Requirements" :value="number_format($stats['total'])" subtitle="Persisted demands" icon="file-text" tone="default" />
        <x-dashboard.kpi-card label="Open Requirements" :value="number_format($stats['open'])" subtitle="Awaiting RFQ generation" icon="shopping-cart" tone="emerald" />
        <x-dashboard.kpi-card label="RFQs In Market" :value="number_format($stats['rfq_created'])" subtitle="Active quotation tenders" icon="briefcase" tone="blue" />
        <x-dashboard.kpi-card label="Fulfilled" :value="number_format($stats['fulfilled'])" subtitle="Awarded & procured" icon="check-circle" tone="amber" />
    </div>

    <x-dashboard.data-table
        title="Procurement Requirements"
        subtitle="Convert open requirements into competitive RFQs."
        :headers="['Requirement', 'Type', 'Target Volume', 'Target Price', 'Delivery District', 'Status', 'Actions']"
        empty-title="No procurement requirements created"
        empty-message="Create structured bulk procurement requirements to solicit quotations from qualified farmers, suppliers, and FPOs."
        empty-icon="file-text">
        @foreach($requirements as $req)
            <tr class="hover:bg-[#f6f7f9] transition-colors">
                <td class="px-4 py-2.5">
                    <div class="font-semibold text-[#0c365b]">{{ $req->title }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">#{{ $req->requirement_number }} &bull; {{ $req->item_name }}</div>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <x-dashboard.status-badge :label="$req->type === 'produce' ? 'Farm Produce' : 'Agri Input'" :status="$req->type === 'produce' ? 'active' : 'info'" :dot="false" />
                </td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-slate-800 whitespace-nowrap">
                    {{ number_format((float) $req->target_quantity, 1) }} {{ $req->unit }}
                </td>
                <td class="px-4 py-2.5 tabular-nums text-slate-700 whitespace-nowrap">
                    @if($req->target_price_per_unit)
                        ₹{{ number_format((float) $req->target_price_per_unit, 2) }} / {{ $req->unit }}
                    @else
                        <span class="text-slate-400">Negotiable</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 text-slate-700 font-medium">{{ $req->delivery_district }}</td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold border {{ $req->getStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $req->status)) }}
                    </span>
                </td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-2">
                    <a href="{{ route('buyer.requirements.show', $req->id) }}" class="text-[12px] font-semibold text-emerald-700 hover:underline">View Details</a>
                    @if($req->status === 'open')
                        <a href="{{ route('rfqs.create', ['requirement_id' => $req->id]) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">Create RFQ</a>
                    @endif
                </td>
            </tr>
        @endforeach

        @if($requirements->hasPages())
            <x-slot:footer>
                <span>Showing {{ $requirements->firstItem() }}–{{ $requirements->lastItem() }} of {{ $requirements->total() }}</span>
                <div>{{ $requirements->links() }}</div>
            </x-slot:footer>
        @endif
    </x-dashboard.data-table>
@endsection

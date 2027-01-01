@extends('layouts.dashboard')

@section('title', 'Tenders & RFQs Inbox — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Seller RFQ Inbox</p>
    <p class="text-[10.5px] text-slate-500 truncate">Open Tenders</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Procurement Tenders & Quotation Requests"
        context="Submit competitive quotations to win direct commercial purchase orders"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $user->authorizedDashboardUrl()],
            ['label' => 'RFQ Inbox'],
        ]">
        <x-slot:actions>
            <a href="{{ $user->authorizedDashboardUrl() }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                Back to Portal
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    <x-dashboard.data-table
        title="Available Tenders"
        subtitle="Open tenders and invitations addressed to your organization."
        :headers="['Tender Details', 'Buyer Entity', 'Requested Volume', 'Destination', 'Target Date', 'Status', 'Action']"
        empty-title="No active procurement tenders"
        empty-message="When buyers publish procurement requirements or invite your organization, they will appear here."
        empty-icon="mail">
        @foreach($rfqs as $rfq)
            @php $hasQuoted = $rfq->quotations->where('seller_user_id', $user->id)->first(); @endphp
            <tr class="hover:bg-[#f6f7f9] transition-colors">
                <td class="px-4 py-2.5">
                    <div class="font-semibold text-[#0c365b]">{{ $rfq->title }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">#{{ $rfq->rfq_number }} &bull; {{ $rfq->created_at->format('M d, Y') }}</div>
                </td>
                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $rfq->buyer->name ?? 'Commercial Buyer' }}</td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-slate-800 whitespace-nowrap">
                    {{ number_format((float) $rfq->quantity, 1) }} {{ $rfq->unit }}
                </td>
                <td class="px-4 py-2.5 text-slate-700">{{ $rfq->delivery_district }}</td>
                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap tabular-nums">
                    {{ $rfq->target_delivery_date ? $rfq->target_delivery_date->format('M d, Y') : 'Open' }}
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    @if($hasQuoted)
                        <x-dashboard.status-badge :label="'Quoted: ' . ucfirst($hasQuoted->status)" status="info" />
                    @elseif($rfq->isOpen())
                        <x-dashboard.status-badge label="Open for Bidding" status="active" />
                    @else
                        <x-dashboard.status-badge :label="ucfirst($rfq->status)" :status="$rfq->status" />
                    @endif
                </td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                    @if($hasQuoted)
                        <a href="{{ route('quotations.show', $hasQuoted->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">View My Quote</a>
                    @elseif($rfq->isOpen())
                        <a href="{{ route('quotations.create', $rfq->id) }}" class="inline-flex px-3 py-1 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11.5px] font-semibold">
                            Quote Now
                        </a>
                    @else
                        <a href="{{ route('rfqs.show', $rfq->id) }}" class="text-[12px] font-semibold text-slate-600 hover:text-[#0c365b] hover:underline">View</a>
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

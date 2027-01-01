@extends('layouts.dashboard')

@section('title', 'Compare Quotations — RFQ #' . $rfq->rfq_number . ' — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">{{ $rfq->rfq_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ $quotations->count() }} quotations</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">

    <x-dashboard.page-header
        title="Quotation Comparison"
        :status="$quotations->count() . ' ' . Str::plural('Quotation', $quotations->count()) . ' Received'"
        status-tone="active"
        :context="'Side-by-side vendor quotation analysis for RFQ: ' . $rfq->title"
        :breadcrumbs="[
            ['label' => 'RFQs', 'url' => route('rfqs.index')],
            ['label' => 'RFQ #' . $rfq->rfq_number, 'url' => route('rfqs.show', $rfq->id)],
            ['label' => 'Compare Quotations'],
        ]">
        <x-slot:actions>
            <a href="{{ route('rfqs.show', $rfq->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; Back to RFQ
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- RFQ Specs Summary Card --}}
    <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-5">
        <h2 class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-3">Target Requirement Specifications</h2>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Requested Quantity</span>
                <span class="text-sm font-bold text-[#0c365b] tabular-nums">{{ number_format((float)$rfq->quantity, 1) }} {{ $rfq->unit }}</span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Target Unit Price</span>
                <span class="text-sm font-bold text-[#0c365b] tabular-nums">
                    {{ $rfq->target_price_per_unit ? '₹'.number_format((float)$rfq->target_price_per_unit, 2).' / '.$rfq->unit : 'Open / Unspecified' }}
                </span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Delivery Location</span>
                <span class="text-sm font-semibold text-slate-800">{{ $rfq->delivery_district }}</span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">Required By Date</span>
                <span class="text-sm font-semibold text-slate-800 tabular-nums">{{ $rfq->target_delivery_date?->format('d M Y') ?? 'Flexible' }}</span>
            </div>
            <div class="bg-[#f8f9fb] p-3 rounded-xl border border-[#e3e5e8]">
                <span class="text-[10.5px] text-slate-500 block">RFQ Status</span>
                <div class="mt-1"><x-dashboard.status-badge :label="ucfirst(str_replace('_', ' ', $rfq->status))" :status="$rfq->status" /></div>
            </div>
        </div>
    </div>

    @if($quotations->isEmpty())
        <div class="bg-white rounded-2xl border border-[#e3e5e8] p-10 text-center">
            <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-slate-100 flex items-center justify-center text-slate-500">
                <x-icon name="scale" class="w-5 h-5" />
                </div>
                <h3 class="text-lg font-bold text-[#0c365b] mb-1">No Quotations to Compare Yet</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                    Sellers invited to this RFQ have not yet submitted their offers. You will be notified as soon as quotes arrive.
                </p>
                <a href="{{ route('rfqs.show', $rfq->id) }}" class="inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold bg-emerald-700 text-white hover:bg-emerald-800 transition">
                    View RFQ Status
                </a>
            </div>
        @else
            {{-- Quotation Comparison Table --}}
            <div class="bg-white rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-2xl">
                <div class="px-6 py-4 border-b border-[#e3e5e8] bg-[#f8f9fb] flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-[#0c365b] text-base">Quotation Evaluation Matrix</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Ranked automatically from lowest total cost to highest</p>
                    </div>
                    <span class="text-xs text-slate-500">Strictly confidential to buyer</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#f8f9fb] text-xs uppercase tracking-wider text-slate-500 border-b border-[#d6d9de]">
                                <th class="py-4 px-6 font-semibold">Vendor / Seller</th>
                                <th class="py-4 px-4 font-semibold">Quoted Qty</th>
                                <th class="py-4 px-4 font-semibold">Unit Price</th>
                                <th class="py-4 px-4 font-semibold">Extra & Tax</th>
                                <th class="py-4 px-4 font-semibold text-emerald-700">Total Amount</th>
                                <th class="py-4 px-4 font-semibold">Est. Delivery</th>
                                <th class="py-4 px-4 font-semibold">Quote Validity</th>
                                <th class="py-4 px-4 font-semibold">Status</th>
                                <th class="py-4 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($quotations as $index => $quote)
                                <tr class="hover:bg-[#f8f9fb] transition {{ $quote->status === 'accepted' ? 'bg-emerald-950/20' : '' }}">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            @if($index === 0 && $quote->status === 'pending')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-900 border border-amber-500/30">
                                                    Best Value
                                                </span>
                                            @endif
                                            <div>
                                                <a href="{{ route('quotations.show', $quote->id) }}" class="font-bold text-[#0c365b] hover:text-emerald-700 transition block">
                                                    {{ $quote->getSellerDisplayName() }}
                                                </a>
                                                <span class="text-xs text-slate-500 capitalize">
                                                    {{ $quote->seller_type }} &bull; Ref: {{ $quote->quotation_number }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 font-medium text-slate-800">
                                        {{ number_format((float)$quote->quoted_quantity, 1) }} {{ $quote->unit }}
                                    </td>
                                    <td class="py-4 px-4 font-semibold text-[#0c365b]">
                                        ₹{{ number_format((float)$quote->unit_price, 2) }}
                                        <span class="text-xs text-slate-500 font-normal">/ {{ $quote->unit }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-xs text-slate-500">
                                        + ₹{{ number_format((float)($quote->additional_charges + $quote->tax_amount), 2) }}
                                    </td>
                                    <td class="py-4 px-4 font-extrabold text-emerald-800 text-base">
                                        ₹{{ number_format((float)$quote->total_amount, 2) }}
                                    </td>
                                    <td class="py-4 px-4 text-xs text-slate-700">
                                        {{ $quote->estimated_delivery_date?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="py-4 px-4 text-xs">
                                        @if($quote->valid_until && $quote->valid_until->isPast())
                                            <span class="text-rose-700 font-medium">Expired ({{ $quote->valid_until->format('d M') }})</span>
                                        @else
                                            <span class="text-slate-700">{{ $quote->valid_until?->format('d M Y') ?? '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        @php
                                            $statusColors = [
                                                'pending' => 'bg-amber-500/20 text-amber-900 border-amber-500/30',
                                                'accepted' => 'bg-emerald-500/20 text-emerald-800 border-emerald-500/30',
                                                'rejected' => 'bg-rose-500/20 text-rose-800 border-rose-500/30',
                                                'withdrawn' => 'bg-slate-600/20 text-slate-500 border-slate-300/30',
                                                'expired' => 'bg-slate-100 text-slate-500 border-slate-300/30',
                                            ];
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusColors[$quote->status] ?? 'bg-slate-100 text-slate-700 border-slate-300' }}">
                                            {{ ucfirst($quote->status) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right space-x-2">
                                        <a href="{{ route('quotations.show', $quote->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 hover:bg-slate-600 transition">
                                            View Details
                                        </a>

                                        @if($quote->isAcceptable() && $rfq->isOpen() && $user->isBuyer() && $rfq->buyer_id === $user->id)
                                            <form action="{{ route('quotations.accept', $quote->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to ACCEPT this quotation? This will lock in stock and immediately generate Purchase Order #PO. Other bids will be marked closed.')">
                                                @csrf
                                                <x-deliver-to />
                                                <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800 shadow-sm transition">
                                                    Accept & Issue PO &rarr;
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Explanatory notice --}}
            <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] text-xs text-slate-500 flex items-start gap-3">
                <span class="text-base text-emerald-700"><x-icon name="shield-check" class="w-5 h-5 inline-block" /></span>
                <p>
                    <strong>Stock Integrity Assurance:</strong> Accepting an offer triggers a transactional lock to verify that the seller has not committed the stock elsewhere. Upon acceptance, the system automatically marks the RFQ as closed, marks alternative vendor bids as closed, and produces a traceable Purchase Order.
                </p>
            </div>
        @endif

</div>
@endsection

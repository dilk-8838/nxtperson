@extends('layouts.dashboard')

@section('title', "RFQ #{$rfq->rfq_number} — {$rfq->title}")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">{{ $rfq->rfq_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ ucfirst(str_replace('_', ' ', $rfq->status)) }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-4xl space-y-5">
    <x-dashboard.page-header
        :title="$rfq->title"
        :status="ucfirst(str_replace('_', ' ', $rfq->status))"
        :status-tone="$rfq->status"
        :context="'Ref: ' . $rfq->rfq_number . ' • Issued by ' . ($rfq->buyer->name ?? 'Commercial Buyer') . ' • ' . $rfq->created_at->format('M d, Y')"
        :breadcrumbs="[
            ['label' => 'RFQs', 'url' => route('rfqs.index')],
            ['label' => $rfq->rfq_number],
        ]">
        <x-slot:actions>
            @if($user->id === $rfq->buyer_id || $user->isAdmin())
                @if($rfq->quotations->count() > 0)
                    <a href="{{ route('rfqs.compare', $rfq->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold text-xs">
                        <x-icon name="scale" class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Compare {{ $rfq->quotations->count() }} Quotes</span>
                    </a>
                @endif
                @if($rfq->isOpen())
                    <form action="{{ route('rfqs.close', $rfq->id) }}" method="POST" onsubmit="return confirm('Close this request? Sellers will no longer be able to quote.')">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 font-semibold text-xs cursor-pointer">Close RFQ</button>
                    </form>
                @endif
            @elseif($rfq->isOpen())
                @if($existingQuotation)
                    <a href="{{ route('quotations.show', $existingQuotation->id) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-blue-50 text-[#0c365b] border border-blue-200 font-semibold text-xs">
                        View Submitted Quote (#{{ $existingQuotation->quotation_number }})
                    </a>
                @else
                    <a href="{{ route('quotations.create', $rfq->id) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs">
                        Submit Quotation Bid
                    </a>
                @endif
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xs border border-[#e3e5e8] space-y-5">

            <!-- Parameters Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-6 border-b border-stone-100 text-xs">
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Target Quantity</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ number_format((float)$rfq->quantity, 1) }} {{ $rfq->unit }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Target Unit Budget</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $rfq->target_price_per_unit ? '₹'.number_format((float)$rfq->target_price_per_unit, 2).' / '.$rfq->unit : 'Open to Quotes' }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Destination Location</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $rfq->delivery_district }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Required Fulfilment Date</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $rfq->target_delivery_date ? $rfq->target_delivery_date->format('M d, Y') : 'Immediate' }}
                    </strong>
                </div>
            </div>

            <!-- Technical Specifications -->
            <div class="pt-6 space-y-4 text-xs">
                @if($rfq->delivery_address)
                    <div>
                        <strong class="text-stone-800 font-bold block mb-1">Delivery Destination / Warehouse Bay:</strong>
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-stone-700">
                            {{ $rfq->delivery_address }}
                        </div>
                    </div>
                @endif

                @if($rfq->specifications)
                    <div>
                        <strong class="text-stone-800 font-bold block mb-1">Quality Standards & Commodity Specifications:</strong>
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-stone-700 leading-relaxed">
                            {{ $rfq->specifications }}
                        </div>
                    </div>
                @endif

                @if($rfq->notes)
                    <div>
                        <strong class="text-stone-800 font-bold block mb-1">Commercial & Unloading Terms:</strong>
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-stone-700 leading-relaxed">
                            {{ $rfq->notes }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Invited Sellers & Quotation Tally (Visible to Buyer / Admin) -->
        @if($user->id === $rfq->buyer_id || $user->isAdmin())
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-stone-200">
                <div class="flex items-center justify-between pb-4 border-b border-stone-200 mb-4">
                    <h3 class="text-base font-bold text-[#0c365b]">
                        Commercial Bids Received ({{ $rfq->quotations->count() }})
                    </h3>
                    @if($rfq->quotations->count() > 0)
                        <a href="{{ route('rfqs.compare', $rfq->id) }}" class="text-xs font-bold text-emerald-700 hover:underline">
                            Open Side-by-Side Comparison Matrix →
                        </a>
                    @endif
                </div>

                @if($rfq->quotations->isEmpty())
                    <p class="text-xs text-stone-500 py-6 text-center">
                        No quotations submitted yet by invited sellers.
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach($rfq->quotations as $quote)
                            <div class="p-4 rounded-2xl border border-stone-200 text-xs flex flex-wrap items-center justify-between gap-3 hover:bg-stone-50 transition-colors">
                                <div>
                                    <div class="font-bold text-[#0c365b]">{{ $quote->getSellerDisplayName() }}</div>
                                    <div class="text-[11px] text-stone-500 font-mono">
                                        Quote #{{ $quote->quotation_number }} • Valid until {{ $quote->valid_until->format('M d, Y') }}
                                    </div>
                                </div>
                                <div class="text-right flex flex-wrap items-center gap-x-4 gap-y-1">
                                    <div>
                                        <div class="font-black text-stone-900 text-sm">
                                            ₹{{ number_format((float)$quote->total_amount, 2) }}
                                        </div>
                                        <div class="text-[11px] text-stone-500">
                                            ₹{{ number_format((float)$quote->unit_price, 2) }} / {{ $quote->unit }}
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $quote->getStatusBadgeClass() }}">
                                        {{ ucfirst($quote->status) }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('quotations.show', $quote->id) }}" class="font-bold text-emerald-700 hover:text-emerald-900">
                                            Inspect →
                                        </a>
                                        @if($quote->isPending() && ($rfq->buyer_id === $user->id || $user->isAdmin()))
                                            <form action="{{ route('quotations.reject', $quote->id) }}" method="POST" data-confirm="Decline Quotation #{{ $quote->quotation_number }}?" onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                <button type="submit" class="text-rose-700 hover:text-rose-800 font-bold text-[11px]">
                                                    Decline
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
</div>
@endsection

@extends('layouts.dashboard')

@section('title', 'Quotation #' . $quotation->quotation_number . ' — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">{{ $quotation->quotation_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ ucfirst($quotation->status) }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-5xl space-y-5">

    <x-dashboard.page-header
        :title="'Quotation #' . $quotation->quotation_number"
        :status="ucfirst($quotation->status)"
        :status-tone="$quotation->status"
        :context="'Submitted for RFQ: ' . $quotation->rfq->title"
        :breadcrumbs="[
            ['label' => 'RFQs', 'url' => route('rfqs.index')],
            ['label' => 'RFQ #' . $quotation->rfq->rfq_number, 'url' => route('rfqs.show', $quotation->rfq_id)],
            ['label' => '#' . $quotation->quotation_number],
        ]">
        <x-slot:actions>
            @if($quotation->purchaseOrder)
                <a href="{{ route('orders.show', $quotation->purchaseOrder->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold">
                    View Purchase Order
                </a>
            @endif
            @can('accept', $quotation)
                <form action="{{ route('quotations.accept', $quotation->id) }}" method="POST" class="flex flex-wrap items-center gap-2" data-confirm="Accept this quotation? This locks in stock and issues a Purchase Order.">
                    @csrf
                    <x-deliver-to />
                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold cursor-pointer">
                        Accept Quotation &amp; Issue PO
                    </button>
                </form>
            @endcan
            @can('reject', $quotation)
                <form action="{{ route('quotations.reject', $quotation->id) }}" method="POST" data-confirm="Decline this quotation? This will mark the quotation as declined.">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-800 text-[12px] font-semibold cursor-pointer">
                        Decline Quotation
                    </button>
                </form>
            @endcan
            @can('update', $quotation)
                <form action="{{ route('quotations.withdraw', $quotation->id) }}" method="POST" data-confirm="Withdraw this quotation? You will no longer be considered for this RFQ.">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-800 text-[12px] font-semibold cursor-pointer">
                        Withdraw Offer
                    </button>
                </form>
            @endcan
            <a href="{{ route('rfqs.show', $quotation->rfq_id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                View RFQ
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Accepted PO Notification Banner --}}
        @if($quotation->purchaseOrder)
            <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-300 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="text-2xl"><x-icon name="star" class="w-6 h-6 inline-block" /></span>
                    <div>
                        <h3 class="font-bold text-[#0c365b] text-base">Quotation Accepted &amp; Purchase Order Active</h3>
                        <p class="text-xs text-emerald-800 mt-0.5">
                            Order <strong>#{{ $quotation->purchaseOrder->po_number }}</strong> was generated on {{ $quotation->purchaseOrder->created_at->format('d M Y, h:i A') }}.
                        </p>
                    </div>
                </div>
                <a href="{{ route('orders.show', $quotation->purchaseOrder->id) }}" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800 transition">
                    View PO #{{ $quotation->purchaseOrder->po_number }} &rarr;
                </a>
            </div>
        @endif

        {{-- Commercial Invoice-Style Breakdown --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-xl">
            <div class="px-6 py-4 bg-[#f8f9fb] border-b border-[#e3e5e8] flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-[#0c365b] text-base">Commercial Proposal Summary</h2>
                    <span class="text-xs text-slate-500">Formal pricing schedule submitted by vendor</span>
                </div>
                <span class="text-xs text-slate-500">Date: {{ $quotation->created_at->format('d M Y') }}</span>
            </div>

            <div class="p-6 space-y-6">
                {{-- Vendor & Buyer Information Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm border-b border-[#e3e5e8] pb-6">
                    <div class="bg-[#f8f9fb] p-4 rounded-xl border border-[#e3e5e8]">
                        <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold block mb-2">Seller / Vendor</span>
                        <div class="font-bold text-[#0c365b] text-base">{{ $quotation->getSellerDisplayName() }}</div>
                        <div class="text-xs text-slate-500 capitalize mt-1">Role: {{ $quotation->seller_type }}</div>
                        @if($quotation->sellerUser)
                            <div class="text-xs text-slate-500 mt-1">Contact: {{ $quotation->sellerUser->phone ?? '—' }} &bull; {{ $quotation->sellerUser->district ?? '' }}</div>
                        @endif
                    </div>

                    <div class="bg-[#f8f9fb] p-4 rounded-xl border border-[#e3e5e8]">
                        <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold block mb-2">Buyer / Client</span>
                        <div class="font-bold text-[#0c365b] text-base">{{ $quotation->rfq->buyer?->name ?? '—' }}</div>
                        <div class="text-xs text-slate-500 mt-1">Destination: {{ $quotation->rfq->delivery_district }}</div>
                        <div class="text-xs text-slate-500 mt-1">Target Date: {{ $quotation->rfq->target_delivery_date?->format('d M Y') ?? 'Flexible' }}</div>
                    </div>
                </div>

                {{-- Pricing Line Items Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#d6d9de] text-xs uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-2">Line Item / Description</th>
                                <th class="py-3 px-4 text-center">Quoted Quantity</th>
                                <th class="py-3 px-4 text-right">Unit Price</th>
                                <th class="py-3 px-4 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="py-4 px-2">
                                    <div class="font-semibold text-[#0c365b]">{{ $quotation->rfq->title }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        @if($quotation->produceLot)
                                            Produce Lot #{{ $quotation->produceLot->lot_number }} (Grade: {{ $quotation->produceLot->approved_grade ?? 'Standard' }})
                                        @elseif($quotation->product)
                                            Product: {{ $quotation->product->name }} (Brand: {{ $quotation->product->brand_name ?? 'OEM' }})
                                        @elseif($quotation->collectiveListing)
                                            FPO Collective Pool #{{ $quotation->collectiveListing->listing_number }}
                                        @else
                                            General Agri Commodity Supply
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-center font-medium text-slate-800">
                                    {{ number_format((float)$quotation->quoted_quantity, 1) }} {{ $quotation->unit }}
                                </td>
                                <td class="py-4 px-4 text-right font-medium text-[#0c365b]">
                                    ₹{{ number_format((float)$quotation->unit_price, 2) }}
                                </td>
                                <td class="py-4 px-4 text-right font-bold text-[#0c365b]">
                                    ₹{{ number_format((float)($quotation->quoted_quantity * $quotation->unit_price), 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Financial Calculation Subtotal & Total --}}
                <div class="flex justify-end pt-4 border-t border-[#e3e5e8]">
                    <div class="w-full md:w-80 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-500">
                            <span>Subtotal:</span>
                            <span class="text-[#0c365b] font-medium">₹{{ number_format((float)($quotation->quoted_quantity * $quotation->unit_price), 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Freight &amp; Handling:</span>
                            <span class="text-[#0c365b] font-medium">₹{{ number_format((float)$quotation->additional_charges, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Taxes / GST:</span>
                            <span class="text-[#0c365b] font-medium">₹{{ number_format((float)$quotation->tax_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-extrabold text-emerald-700 pt-2 border-t border-[#d6d9de]">
                            <span>Total Estimated Amount:</span>
                            <span class="text-xl">₹{{ number_format((float)$quotation->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Terms & Notes --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 border-t border-[#e3e5e8] text-sm">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Delivery &amp; Validity Schedule</h4>
                        <div class="space-y-1.5 text-slate-700">
                            <div><span class="text-slate-500">Estimated Delivery:</span> <strong class="text-[#0c365b]">{{ $quotation->estimated_delivery_date?->format('d M Y') ?? '—' }}</strong></div>
                            <div>
                                <span class="text-slate-500">Offer Valid Until:</span>
                                <strong class="{{ $quotation->valid_until && $quotation->valid_until->isPast() ? 'text-rose-700' : 'text-[#0c365b]' }}">
                                    {{ $quotation->valid_until?->format('d M Y') ?? '—' }}
                                    @if($quotation->valid_until && $quotation->valid_until->isPast())
                                        (Expired)
                                    @endif
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Quality &amp; Fulfilment Terms</h4>
                        <p class="text-slate-700 italic text-xs">
                            {{ $quotation->quality_notes ?: 'Standard quality compliance as per APMC guidelines.' }}
                        </p>
                        @if($quotation->terms_and_conditions)
                            <div class="mt-2 text-xs text-slate-500">
                                <strong>Terms:</strong> {{ $quotation->terms_and_conditions }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
</div>
@endsection

@extends('layouts.dashboard')

@section('title', "Procurement Requirement #{$requirement->requirement_number} — NxtPerson Agritech")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">{{ $requirement->requirement_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ ucfirst(str_replace('_', ' ', $requirement->status)) }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-4xl space-y-5">
    <x-dashboard.page-header
        :title="$requirement->title"
        :status="ucfirst(str_replace('_', ' ', $requirement->status))"
        :status-tone="$requirement->status"
        :context="'Ref: ' . $requirement->requirement_number . ' • Commodity: ' . $requirement->item_name . ' • Created ' . $requirement->created_at->format('M d, Y')"
        :breadcrumbs="[
            ['label' => 'Requirements', 'url' => route('buyer.requirements.index')],
            ['label' => $requirement->requirement_number],
        ]">
        <x-slot:actions>
            @if($requirement->status === 'open')
                <a href="{{ route('rfqs.create', ['requirement_id' => $requirement->id]) }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white font-semibold text-xs">
                    Tender RFQ to Sellers
                </a>
                <form action="{{ route('buyer.requirements.cancel', $requirement->id) }}" method="POST" onsubmit="return confirm('Cancel this requirement?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 font-semibold text-xs cursor-pointer">Cancel requirement</button>
                </form>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xs border border-[#e3e5e8] space-y-5">

            <!-- Specs Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-6 border-b border-stone-100 text-xs">
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Target Volume</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ number_format((float)$requirement->target_quantity, 1) }} {{ $requirement->unit }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Target Price</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $requirement->target_price_per_unit ? '₹'.number_format((float)$requirement->target_price_per_unit, 2).' / '.$requirement->unit : 'Negotiable' }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Delivery Location</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $requirement->delivery_district }}
                    </strong>
                </div>
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200">
                    <span class="text-[10px] font-bold text-stone-500 uppercase tracking-wider block">Desired Delivery Date</span>
                    <strong class="text-base font-black text-stone-900 mt-1 block">
                        {{ $requirement->desired_delivery_date ? $requirement->desired_delivery_date->format('M d, Y') : 'Immediate' }}
                    </strong>
                </div>
            </div>

            <!-- Details -->
            <div class="pt-6 space-y-4 text-xs">
                @if($requirement->quality_specifications)
                    <div>
                        <strong class="text-stone-800 font-bold block mb-1">Quality Specifications:</strong>
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-stone-700 leading-relaxed">
                            {{ $requirement->quality_specifications }}
                        </div>
                    </div>
                @endif

                @if($requirement->notes)
                    <div>
                        <strong class="text-stone-800 font-bold block mb-1">Commercial / Logistics Notes:</strong>
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-stone-700 leading-relaxed">
                            {{ $requirement->notes }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Linked RFQs -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-stone-200">
            <div class="flex items-center justify-between pb-4 border-b border-stone-200 mb-4">
                <h3 class="text-base font-bold text-[#0c365b]">
                    Tendered RFQs ({{ $requirement->rfqs->count() }})
                </h3>
                @if($requirement->status === 'open')
                    <a href="{{ route('rfqs.create', ['requirement_id' => $requirement->id]) }}" class="text-xs font-bold text-emerald-700 hover:underline">
                        + Issue Another RFQ
                    </a>
                @endif
            </div>

            @if($requirement->rfqs->isEmpty())
                <div class="py-8 text-center text-xs text-stone-500">
                    No RFQs have been issued for this requirement yet. Click "Tender RFQ to Sellers" above to solicit quotations.
                </div>
            @else
                <div class="space-y-3">
                    @foreach($requirement->rfqs as $rfq)
                        <div class="p-4 rounded-2xl border border-stone-200 text-xs flex items-center justify-between hover:bg-stone-50 transition-colors">
                            <div>
                                <div class="font-bold text-[#0c365b]">{{ $rfq->title }}</div>
                                <div class="text-[11px] text-stone-500 font-mono">
                                    #{{ $rfq->rfq_number }} • Tendered {{ $rfq->created_at->format('M d, Y') }}
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $rfq->getStatusBadgeClass() }}">
                                    {{ ucfirst(str_replace('_', ' ', $rfq->status)) }}
                                </span>
                                <span class="text-stone-500">
                                    <strong>{{ $rfq->quotations->count() }}</strong> Quotes
                                </span>
                                <a href="{{ route('rfqs.show', $rfq->id) }}" class="font-bold text-emerald-700 hover:text-emerald-900">
                                    View RFQ →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
</div>
@endsection

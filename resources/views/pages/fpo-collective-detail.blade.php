@extends('layouts.dashboard')

@section('title', 'Collective Bulk Lot #' . $listing->listing_number . ' — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $listing->listing_number }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">{{ ucfirst(str_replace('_', ' ', $listing->status)) }}</p>
@endsection

@section('dashboard-content')
<div class="max-w-6xl space-y-5">
    <x-dashboard.page-header
        :title="'Bulk Lot #' . $listing->listing_number"
        :status="ucfirst(str_replace('_', ' ', $listing->status))"
        :status-tone="$listing->status"
        :context="$listing->title . ($listing->fpoOrganization?->name ? ' • ' . $listing->fpoOrganization->name : '')"
        :breadcrumbs="[
            ['label' => 'Collective Listings', 'url' => route('fpo.collective.index')],
            ['label' => '#' . $listing->listing_number],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.collective.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; All Listings
            </a>
            @if(in_array($listing->status, ['published', 'partially_sold']))
                @can('update', $listing->fpoOrganization)
                    <form action="{{ route('fpo.collective.withdraw', $listing->id) }}" method="POST" data-confirm="Withdraw this collective listing? All uncommitted member produce will be released immediately back to member farmers.">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-[12px] font-semibold bg-rose-50 text-rose-800 hover:bg-rose-100 border border-rose-300 transition cursor-pointer">
                            Withdraw &amp; Release Stock
                        </button>
                    </form>
                @endcan
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Metrics Row --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-slate-500 font-bold block">Total Pooled</span>
                <span class="text-2xl font-extrabold text-[#0c365b] mt-1 block">{{ number_format((float)$listing->total_aggregated_quantity_kg, 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">{{ $listing->memberAggregations->count() }} farmers pooled</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-emerald-700 font-bold block">Available Stock</span>
                <span class="text-2xl font-extrabold text-emerald-800 mt-1 block">{{ number_format((float)$listing->available_quantity_kg, 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">Open for enterprise quotation</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-amber-700 font-bold block">Reserved / Committed</span>
                <span class="text-2xl font-extrabold text-amber-900 mt-1 block">{{ number_format((float)$listing->reserved_quantity_kg, 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">In pending contracts</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-sky-700 font-bold block">Sold / Delivered</span>
                <span class="text-2xl font-extrabold text-sky-800 mt-1 block">{{ number_format((float)$listing->sold_quantity_kg, 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">Completed trade volume</span>
            </div>
        </div>

        {{-- Bulk Lot Specifications --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] p-6 space-y-6">
            <h2 class="text-base font-bold text-[#0c365b] border-b border-[#e3e5e8] pb-3">Commodity &amp; Warehouse Specifications</h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-sm">
                <div>
                    <span class="text-xs text-slate-500 block">Commodity</span>
                    <span class="font-bold text-[#0c365b]">{{ $listing->crop?->en_name ?? 'Agri Produce' }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Variety / Hybrid</span>
                    <span class="font-bold text-[#0c365b]">{{ $listing->variety }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Approved Grade</span>
                    <span class="font-bold text-emerald-700">{{ $listing->approved_grade }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Asking Benchmark Price</span>
                    <span class="font-bold text-[#0c365b]">
                        {{ $listing->asking_price_per_kg ? '₹'.number_format((float)$listing->asking_price_per_kg, 2).' / kg' : 'Market Bidding' }}
                    </span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Consolidation District</span>
                    <span class="font-semibold text-[#0c365b]">{{ $listing->district }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Warehouse Pincode</span>
                    <span class="font-semibold text-[#0c365b]">{{ $listing->pincode }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Harvest Period</span>
                    <span class="font-semibold text-[#0c365b]">{{ $listing->harvest_period ?: 'Current Season' }}</span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Creation Date</span>
                    <span class="font-semibold text-[#0c365b]">{{ $listing->created_at->format('d M Y') }}</span>
                </div>
            </div>

            @if($listing->description)
                <div class="pt-4 border-t border-[#e3e5e8]">
                    <span class="text-xs text-slate-500 block">Consolidation &amp; Quality Notes:</span>
                    <p class="text-sm text-slate-700 mt-1 italic">{{ $listing->description }}</p>
                </div>
            @endif
        </div>

        {{-- Contributing Member Roster (Traceability Table) --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-xl">
            <div class="px-6 py-4 bg-[#f8f9fb] border-b border-[#e3e5e8] flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-[#0c365b] text-base">Traceable Member Farmer Contributions</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Direct source traceability to individual smallholder farmers</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-800 border border-emerald-500/30">
                    {{ $listing->memberAggregations->count() }} Source Lots
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#f8f9fb] text-xs uppercase tracking-wider text-slate-500 border-b border-[#d6d9de]">
                            <th class="py-3 px-6">Member Farmer</th>
                            <th class="py-3 px-4">Contact & Location</th>
                            <th class="py-3 px-4">Source Produce Lot</th>
                            <th class="py-3 px-4 text-right">Committed Yield</th>
                            <th class="py-3 px-4 text-center">Pooling Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($listing->memberAggregations as $agg)
                            <tr class="hover:bg-[#f8f9fb] transition">
                                <td class="py-4 px-6 font-semibold text-[#0c365b]">
                                    {{ $agg->farmer?->name ?? 'Member Farmer' }}
                                    <div class="text-xs text-slate-500 font-normal">Member ID: #FM-{{ $agg->farmer_user_id }}</div>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700">
                                    {{ $agg->farmer?->phone ?? '—' }}
                                    <span class="text-slate-500 block">{{ $agg->farmer?->village ? $agg->farmer->village . ', ' : '' }}{{ $agg->farmer?->district ?? 'Gujarat' }}</span>
                                </td>
                                <td class="py-4 px-4 text-xs">
                                    @if($agg->produceLot)
                                        @if(auth()->user()?->isAdmin())
                                            <a href="{{ route('admin.produce.show', $agg->produceLot->id) }}" class="font-bold text-emerald-700 hover:underline">
                                                #{{ $agg->produceLot->lot_number }}
                                            </a>
                                        @elseif(in_array($agg->produceLot->status, [\App\Models\ProduceLot::STATUS_INVENTORY_AVAILABLE, \App\Models\ProduceLot::STATUS_PARTIALLY_SOLD], true))
                                            <a href="{{ route('buyer.lot.show', $agg->produceLot->id) }}" class="font-bold text-emerald-700 hover:underline">
                                                #{{ $agg->produceLot->lot_number }}
                                            </a>
                                        @else
                                            <span class="font-bold text-emerald-700">#{{ $agg->produceLot->lot_number }}</span>
                                        @endif
                                        <span class="text-slate-500 block">Grade: {{ $agg->produceLot->approved_grade ?? 'Standard' }}</span>
                                    @else
                                        <span class="text-slate-500">Unspecified Lot</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right font-bold text-[#0c365b]">
                                    {{ number_format((float)$agg->committed_quantity_kg, 1) }} kg
                                </td>
                                <td class="py-4 px-4 text-center">
                                    @php
                                        $aggStatusColors = [
                                            'pooled' => 'bg-emerald-500/20 text-emerald-800 border-emerald-500/30',
                                            'sold' => 'bg-sky-500/20 text-sky-800 border-sky-500/30',
                                            'released' => 'bg-slate-100 text-slate-500 border-slate-300',
                                        ];
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $aggStatusColors[$agg->status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ ucfirst($agg->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Linked Purchase Orders / Enterprise Contracts --}}
        @if($listing->purchaseOrders && $listing->purchaseOrders->isNotEmpty())
            <div class="bg-white rounded-2xl border border-[#e3e5e8] p-6 space-y-4">
                <h3 class="text-base font-bold text-[#0c365b] flex items-center gap-2">
                    <span><x-icon name="box" class="w-4 h-4 inline-block" /></span> Associated Enterprise Purchase Orders
                </h3>
                <div class="space-y-3">
                    @foreach($listing->purchaseOrders as $po)
                        <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] flex items-center justify-between">
                            <div>
                                <a href="{{ route('orders.show', $po->id) }}" class="font-bold text-[#0c365b] hover:text-emerald-700">
                                    #{{ $po->po_number }}
                                </a>
                                <span class="text-xs text-slate-500 block mt-0.5">
                                    Buyer: {{ $po->buyer?->name }} &bull; Quantity: {{ number_format((float)$po->quantity, 1) }} {{ $po->unit }} &bull; Total: ₹{{ number_format((float)$po->total_amount, 2) }}
                                </span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $po->getStatusBadgeClass() }}">
                                {{ $po->getStatusLabel() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

</div>
@endsection

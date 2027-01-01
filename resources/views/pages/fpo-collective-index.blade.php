@extends('layouts.dashboard')

@section('title', 'Collective Produce Listings — FPO Operations — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">{{ $organization->name }}</p>
    <p class="text-[10.5px] text-slate-500 truncate">Collective Lots</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">
    <x-dashboard.page-header
        title="Collective Produce Listings"
        :context="'Pool smallholder member farm yields into verified bulk lots • ' . $organization->name"
        :breadcrumbs="[
            ['label' => 'FPO Dashboard', 'url' => route('fpo.dashboard')],
            ['label' => 'Collective Listings'],
        ]">
        <x-slot:actions>
            <a href="{{ route('fpo.dashboard') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                FPO Dashboard
            </a>
            <a href="{{ route('fpo.collective.create') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-[12px] font-semibold text-white">
                + Aggregate Member Produce
            </a>
        </x-slot:actions>
    </x-dashboard.page-header>

        {{-- Metrics Overview --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-slate-500 font-bold block">Collective Lots</span>
                <span class="text-2xl font-extrabold text-[#0c365b] mt-1 block">{{ number_format($stats['total_listings']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Aggregated bulk listings</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-emerald-700 font-bold block">Total Volume Pooled</span>
                <span class="text-2xl font-extrabold text-emerald-800 mt-1 block">{{ number_format((float)$stats['total_volume_kg'], 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">Accumulated member yield</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-sky-700 font-bold block">Available for Sale</span>
                <span class="text-2xl font-extrabold text-sky-800 mt-1 block">{{ number_format((float)$stats['available_volume_kg'], 1) }} kg</span>
                <span class="text-xs text-slate-500 mt-1 block">Ready for enterprise trade</span>
            </div>
            <div class="bg-white backdrop-blur-md rounded-2xl border border-[#e3e5e8] p-5">
                <span class="text-xs uppercase tracking-wider text-amber-700 font-bold block">Traceable Member Lots</span>
                <span class="text-2xl font-extrabold text-amber-900 mt-1 block">{{ number_format($stats['total_aggregations']) }}</span>
                <span class="text-xs text-slate-500 mt-1 block">Contributing farmer records</span>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] p-4">
            <form action="{{ route('fpo.collective.index') }}" method="GET" class="flex flex-wrap items-center gap-4">
                <div class="flex-1 min-w-[200px]">
                    <select aria-label="Crop" name="crop" class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-3 py-2 text-[#0c365b] text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">All Crops</option>
                        @foreach($crops as $crop)
                            <option value="{{ $crop->slug }}" {{ request('crop') === $crop->slug ? 'selected' : '' }}>
                                {{ $crop->en_name }} ({{ $crop->gu_name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-48">
                    <select aria-label="Status" name="status" class="w-full rounded-xl bg-[#f8f9fb] border border-[#d6d9de] px-3 py-2 text-[#0c365b] text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">All Statuses</option>
                        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published (Active)</option>
                        <option value="partially_sold" {{ request('status') === 'partially_sold' ? 'selected' : '' }}>Partially Committed</option>
                        <option value="sold_out" {{ request('status') === 'sold_out' ? 'selected' : '' }}>Sold Out</option>
                        <option value="withdrawn" {{ request('status') === 'withdrawn' ? 'selected' : '' }}>Withdrawn</option>
                    </select>
                </div>

                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-[#0c365b] hover:bg-slate-600 transition">
                    Filter
                </button>
                @if(request()->hasAny(['crop', 'status']))
                    <a href="{{ route('fpo.collective.index') }}" class="text-xs text-slate-500 hover:text-[#0c365b] transition">
                        Reset Filters
                    </a>
                @endif
            </form>
        </div>

        {{-- Listings Table --}}
        @if($listings->isEmpty())
            <div class="bg-[#f8f9fb] rounded-2xl border border-[#d6d9de] p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 text-2xl font-bold">
                    <x-icon name="crop" class="w-4 h-4 inline-block" />
                </div>
                <h3 class="text-lg font-bold text-[#0c365b] mb-1">No Collective Listings Created Yet</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                    Aggregate verified member produce into consolidated bulk lots with full farmer traceability to attract wholesale commercial buyers.
                </p>
                <a href="{{ route('fpo.collective.create') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold bg-emerald-700 text-white hover:bg-emerald-800 transition">
                    Aggregate First Bulk Lot &rarr;
                </a>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-2xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#f8f9fb] text-xs uppercase tracking-wider text-slate-500 border-b border-[#d6d9de]">
                                <th class="py-4 px-6 font-semibold">Listing Number & Title</th>
                                <th class="py-4 px-4 font-semibold">Crop & Variety</th>
                                <th class="py-4 px-4 font-semibold">Quality Grade</th>
                                <th class="py-4 px-4 font-semibold">Pooled Yield</th>
                                <th class="py-4 px-4 font-semibold text-emerald-700">Available Qty</th>
                                <th class="py-4 px-4 font-semibold">Price / kg</th>
                                <th class="py-4 px-4 font-semibold">Status</th>
                                <th class="py-4 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($listings as $listing)
                                <tr class="hover:bg-[#f8f9fb] transition">
                                    <td class="py-4 px-6">
                                        <a href="{{ route('fpo.collective.show', $listing->id) }}" class="font-bold text-[#0c365b] hover:text-emerald-700 transition block">
                                            #{{ $listing->listing_number }}
                                        </a>
                                        <div class="text-xs text-slate-700 font-medium truncate max-w-xs mt-0.5">
                                            {{ $listing->title }}
                                        </div>
                                        <span class="text-[11px] text-slate-500">
                                            {{ $listing->memberAggregations->count() }} member {{ Str::plural('farmer', $listing->memberAggregations->count()) }} pooled
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-xs">
                                        <span class="font-semibold text-[#0c365b] block">{{ $listing->crop?->en_name ?? 'Agri Commodity' }}</span>
                                        <span class="text-slate-500">{{ $listing->variety }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-xs font-semibold text-slate-800">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-300">
                                            {{ $listing->approved_grade }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 font-medium text-slate-700">
                                        {{ number_format((float)$listing->total_aggregated_quantity_kg, 1) }} kg
                                    </td>
                                    <td class="py-4 px-4 font-bold text-emerald-800">
                                        {{ number_format((float)$listing->available_quantity_kg, 1) }} kg
                                    </td>
                                    <td class="py-4 px-4 font-semibold text-[#0c365b]">
                                        {{ $listing->asking_price_per_kg ? '₹'.number_format((float)$listing->asking_price_per_kg, 2) : 'Open / Mandi' }}
                                    </td>
                                    <td class="py-4 px-4">
                                        @php
                                            $badgeClasses = [
                                                'published' => 'bg-emerald-500/20 text-emerald-800 border-emerald-500/30',
                                                'partially_sold' => 'bg-amber-500/20 text-amber-900 border-amber-500/30',
                                                'sold_out' => 'bg-slate-600/20 text-slate-500 border-slate-300/30',
                                                'withdrawn' => 'bg-rose-500/20 text-rose-800 border-rose-500/30',
                                            ];
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeClasses[$listing->status] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ ucfirst(str_replace('_', ' ', $listing->status)) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <a href="{{ route('fpo.collective.show', $listing->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-800 hover:bg-slate-600 transition">
                                            Manage Pool &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($listings->hasPages())
                    <div class="px-6 py-4 bg-[#f8f9fb] border-t border-[#d6d9de]">
                        {{ $listings->links() }}
                    </div>
                @endif
            </div>
        @endif

    </div>

@endsection

@extends('layouts.app')

@section('title', 'Gujarat APMC Mandi Rates & Live Price Discovery • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47] mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">APMC Mandi Intelligence</span>
        </nav>

        @if(config('app.demo_mode', false) && ! app()->isProduction())
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="trending-up" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <span class="font-bold">{{ __('messages.simulated_tag') }}:</span>
                APMC price benchmarks, arrival tonnages, and modal realization values are simulated demonstration records compiled from Gujarat State Agricultural Marketing Board yards for October 2026.
            </div>
        </div>
        @endif

        {{-- CONCISE PAGE HEADER --}}
        <header class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d] inline-flex items-center gap-1.5">
                    <x-icon name="landmark" class="w-4 h-4" />
                    <span>Gujarat State APMC Yard Network</span>
                </p>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                    Daily Agricultural Commodity Price Discovery
                </h1>
                <p class="text-xs sm:text-sm text-slate-600">
                    Spot prices across Rajkot, Gondal, Deesa, Unjha, Anand, and Surat market yards.
                </p>
            </div>
            <div class="px-3.5 py-2 rounded-lg bg-white border border-[#d4e4d0] text-xs font-bold text-[#14532d] shrink-0 tabular-nums">
                {{ $mandiRates->total() }} Benchmark Records
            </div>
        </header>

        {{-- UNIFIED COMPACT STICKY FILTER TOOLBAR --}}
        <section aria-label="Search and filter mandi rates" class="lg:sticky lg:top-4 z-20 bg-white rounded-xl border border-[#d4e4d0] p-4 sm:p-5 mb-6 space-y-3.5 shadow-xs">
            {{-- Row 1: Search + Reset --}}
            <form action="{{ route('mandi.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                @if(request('yard'))
                    <input type="hidden" name="yard" value="{{ request('yard') }}">
                @endif
                @if(request('crop'))
                    <input type="hidden" name="crop" value="{{ request('crop') }}">
                @endif
                <div class="relative flex-1 min-w-[200px]">
                    <label for="mandi-search" class="sr-only">Search commodity, yard, or variety</label>
                    <input id="mandi-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search commodity, yard, variety..." class="w-full rounded-lg border border-slate-300 bg-[#fafcf7] py-2.5 pl-3.5 pr-9 text-xs sm:text-sm focus:ring-2 focus:ring-[#15803d] focus:border-[#15803d] focus:outline-hidden">
                    @if(request('search'))
                        <a href="{{ route('mandi.index', array_diff_key(request()->query(), ['search' => ''])) }}" aria-label="Clear search query" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-900 font-bold text-lg leading-none px-1 rounded focus-visible:ring-2 focus-visible:ring-[#15803d]">&times;</a>
                    @endif
                </div>
                <button type="submit" class="min-h-[42px] px-5 py-2 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-xs sm:text-sm transition-colors shrink-0 cursor-pointer focus-visible:ring-2 focus-visible:ring-[#15803d]">
                    Search
                </button>
                @if(request('search') || request('yard') || request('crop'))
                    <a href="{{ route('mandi.index') }}" class="min-h-[42px] px-3.5 py-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center shrink-0">
                        Reset Filters
                    </a>
                @endif
            </form>

            {{-- Row 2: Yard Filter Nav --}}
            <nav aria-label="Filter by market yard" class="flex items-center gap-1.5 overflow-x-auto snap-x pb-1 text-xs border-t border-slate-100 pt-3">
                <span class="font-bold text-slate-500 shrink-0 mr-1">Market Yard:</span>
                <a href="{{ route('mandi.index', array_diff_key(request()->query(), ['yard' => ''])) }}"
                   @if(!request('yard')) aria-current="true" @endif
                   class="snap-start px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ !request('yard') ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                    All APMC Yards
                </a>
                @foreach($yards as $yd)
                    <a href="{{ route('mandi.index', array_merge(request()->query(), ['yard' => $yd])) }}"
                       @if(request('yard') === $yd) aria-current="true" @endif
                       class="snap-start px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ request('yard') === $yd ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                        {{ $yd }}
                    </a>
                @endforeach
            </nav>

            {{-- Row 3: Commodity Filter Nav --}}
            <nav aria-label="Filter by commodity" class="flex items-center gap-1.5 overflow-x-auto snap-x pb-1 text-xs border-t border-slate-100 pt-3">
                <span class="font-bold text-slate-500 shrink-0 mr-1">Commodity:</span>
                <a href="{{ route('mandi.index', array_diff_key(request()->query(), ['crop' => ''])) }}"
                   @if(!request('crop')) aria-current="true" @endif
                   class="snap-start px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ !request('crop') ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                    All Commodities
                </a>
                @foreach($crops as $cr)
                    <a href="{{ route('mandi.index', array_merge(request()->query(), ['crop' => $cr->slug])) }}"
                       @if(request('crop') === $cr->slug) aria-current="true" @endif
                       class="snap-start px-3 py-1.5 rounded-lg font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ request('crop') === $cr->slug ? 'bg-[#14532d] text-white' : 'bg-[#fafcf7] border border-[#d4e4d0] text-slate-700 hover:bg-[#eaf4e8]' }}">
                        {{ $cr->en_name }}
                    </a>
                @endforeach
            </nav>
        </section>

        {{-- SPOT PRICE LEDGER (DESKTOP TABLE + MOBILE CARDS) --}}
        <section class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden mb-8">
            <div class="px-5 py-4 border-b border-[#d4e4d0] bg-[#fafcf7] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="bar-chart" class="w-4 h-4 text-[#15803d]" />
                        <span>Real-Time Spot Market Realizations</span>
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">Prices quoted in Indian Rupees (₹) per Standard Quintal (100 kg).</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 tabular-nums">
                    Showing {{ $mandiRates->total() }} benchmark records
                </span>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <caption class="sr-only">Daily APMC mandi commodity prices in rupees per quintal</caption>
                    <thead class="bg-[#fafcf7] text-[#14532d] font-bold uppercase text-[10px] tracking-wider border-b border-[#d4e4d0]">
                        <tr>
                            <th scope="col" class="py-3 px-5">Commodity &amp; Grade</th>
                            <th scope="col" class="py-3 px-4">APMC Yard &amp; District</th>
                            <th scope="col" class="py-3 px-4">Daily Arrivals</th>
                            <th scope="col" class="py-3 px-4 text-right">Min Price</th>
                            <th scope="col" class="py-3 px-4 text-right bg-[#eaf4e8]/60">Modal Price</th>
                            <th scope="col" class="py-3 px-4 text-right">Max Price</th>
                            <th scope="col" class="py-3 px-5 text-right">Day Trend</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($mandiRates as $mr)
                            <tr class="hover:bg-[#eaf4e8]/30 transition-colors">
                                <td class="py-3.5 px-5 font-bold text-slate-900">
                                    <div class="text-sm font-extrabold text-slate-900">{{ $mr->commodity_name }}</div>
                                    <div class="text-[11px] font-normal text-slate-500">Grade: {{ $mr->variety ?? 'Standard Market' }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-800">{{ $mr->yard_name }}</div>
                                    <div class="text-[11px] text-slate-500 inline-flex items-center gap-1">
                                        <x-icon name="map-pin" class="w-3 h-3" />
                                        <span>{{ $mr->district }}, {{ $mr->state }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-medium text-slate-700 whitespace-nowrap tabular-nums">
                                    {{ $mr->arrival_quantity ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-slate-600 tabular-nums">
                                    ₹{{ number_format((float)$mr->min_price) }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-extrabold text-[#14532d] text-sm whitespace-nowrap tabular-nums bg-[#eaf4e8]/35">
                                    ₹{{ number_format((float)$mr->modal_price) }} <span class="text-[10px] font-normal text-slate-500">/ Qtl</span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-slate-600 tabular-nums">
                                    ₹{{ number_format((float)$mr->max_price) }}
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded text-[11px] font-bold tabular-nums {{ str_contains((string) $mr->trend_percentage, '+') ? 'bg-[#eaf4e8] text-[#14532d]' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $mr->trend_percentage }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-500">
                                    No mandi market rates match your search criteria.
                                    @if(request('search') || request('yard') || request('crop'))
                                        <a href="{{ route('mandi.index') }}" class="ml-1 font-bold text-[#14532d] underline">Reset filters</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Commodity Cards --}}
            <div class="md:hidden divide-y divide-[#d4e4d0]">
                @forelse($mandiRates as $mr)
                    <article class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">{{ $mr->commodity_name }}</h3>
                                <p class="text-[11px] text-slate-500">Grade: {{ $mr->variety ?? 'Standard Market' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold tabular-nums shrink-0 {{ str_contains((string) $mr->trend_percentage, '+') ? 'bg-[#eaf4e8] text-[#14532d]' : 'bg-rose-100 text-rose-800' }}">
                                {{ $mr->trend_percentage }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                            <span class="font-semibold text-slate-800">{{ $mr->yard_name }} · {{ $mr->district }}</span>
                            <span class="tabular-nums text-[11px]">Arrivals: {{ $mr->arrival_quantity ?? 'N/A' }}</span>
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-center bg-[#fafcf7] border border-[#d4e4d0] rounded-lg p-2.5 text-xs">
                            <div>
                                <dt class="text-[10px] text-slate-500">Min</dt>
                                <dd class="font-mono font-semibold text-slate-700 tabular-nums">₹{{ number_format((float)$mr->min_price) }}</dd>
                            </div>
                            <div class="border-x border-[#d4e4d0]">
                                <dt class="text-[10px] font-bold text-[#14532d]">Modal / Qtl</dt>
                                <dd class="font-mono font-extrabold text-[#14532d] tabular-nums">₹{{ number_format((float)$mr->modal_price) }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-slate-500">Max</dt>
                                <dd class="font-mono font-semibold text-slate-700 tabular-nums">₹{{ number_format((float)$mr->max_price) }}</dd>
                            </div>
                        </dl>
                    </article>
                @empty
                    <p class="py-10 px-4 text-center text-sm text-slate-500">
                        No mandi market rates match your search criteria.
                        @if(request('search') || request('yard') || request('crop'))
                            <a href="{{ route('mandi.index') }}" class="ml-1 font-bold text-[#14532d] underline">Reset filters</a>
                        @endif
                    </p>
                @endforelse
            </div>

            <div class="px-5 py-3.5 bg-[#fafcf7] border-t border-[#d4e4d0]">
                {{ $mandiRates->links() }}
            </div>
        </section>

        @if(config('app.demo_mode', false) && ! app()->isProduction())
        <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <article class="bg-white rounded-xl border border-[#d4e4d0] border-l-4 border-l-[#15803d] p-6 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <h2 class="flex items-center gap-2 text-[#14532d] font-extrabold text-sm">
                        <x-icon name="scale" class="w-4 h-4" />
                        <span>Government MSP Benchmark Tracking</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        For Kharif 2026, Government Minimum Support Price (MSP) for Medium Staple Cotton is <strong>₹7,122 / Quintal</strong>. Spot trade in APMC Rajkot is currently clearing above MSP at <strong>₹7,150 / Qtl</strong>, reflecting steady domestic ginning demand.
                    </p>
                </div>
                <a href="{{ route('crops.show', 'cotton') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#14532d] hover:underline">
                    <span>View Complete Cotton Agronomic Package</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </article>

            <article class="bg-white rounded-xl border border-[#d4e4d0] border-l-4 border-l-[#0c365b] p-6 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <h2 class="flex items-center gap-2 text-[#0c365b] font-extrabold text-sm">
                        <x-icon name="bolt" class="w-4 h-4" />
                        <span>Price Realization &amp; Harvest Planning</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Deesa potato cold storage facilities report steady terminal market arrivals with firm modal prices around <strong>₹1,420 / Qtl</strong>. Farmers are advised to maintain sorting and grade separation before yard transit to capture maximum auction premiums.
                    </p>
                </div>
                <a href="{{ route('distributors.index', ['district' => 'Banaskantha']) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#14532d] hover:underline">
                    <span>Locate Deesa Storage &amp; Distribution Hubs</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </article>
        </section>
        @endif
    </div>
</div>
@endsection

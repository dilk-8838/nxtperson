@extends('layouts.app')

@section('title', 'Agricultural Marketplace Overview - Nxtperson Private Limited')
@section('meta_description', 'Nxtperson\'s integrated agricultural marketplace vision spanning agricultural input discovery, local distributor search, and planned institutional produce trading and FPO aggregation.')

@section('content')
<div class="bg-[#fafcf7] text-[#14281b] antialiased selection:bg-[#eaf4e8] selection:text-[#14532d]">

    {{-- Top Breadcrumb --}}
    <header class="border-b border-[#d4e4d0] bg-[#eaf4e8]/85 py-3">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-[#3f5a47]" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
                    <span class="text-[#b6d1b0]" aria-hidden="true">/</span>
                    <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
                    <span class="text-[#b6d1b0]" aria-hidden="true">/</span>
                    <span class="text-[#14532d] font-bold">Marketplace</span>
                </nav>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#15803d]"></span>
                    <span>Integrated Value Chain Marketplace</span>
                </span>
            </div>
        </div>
    </header>

    {{-- ASYMMETRIC 7/5 HERO --}}
    <section class="relative py-12 sm:py-16 bg-[#14532d] text-white pattern-agri-contours border-b border-[#0d3b20] overflow-hidden">
        <div class="agri-container relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#86efac]">
                        Two-Sided Agricultural Exchange
                    </p>
                    <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight leading-[1.1]">
                        Integrated Digital Agricultural Marketplace
                    </h1>
                    <p class="text-base sm:text-lg text-[#eaf4e8]/90 leading-relaxed max-w-2xl">
                        Connecting input discovery for farmers on one side with transparent produce sourcing for institutional buyers and FPOs on the other.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="{{ route('products.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm transition-colors inline-flex items-center gap-2">
                            <x-icon name="box" class="nxi-plain w-4 h-4" />
                            <span>Browse Agricultural Inputs</span>
                        </a>
                        <a href="{{ route('distributors.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-white/15 hover:bg-white/25 text-white border border-white/35 font-bold text-sm transition-colors inline-flex items-center gap-2">
                            <x-icon name="map-pin" class="w-4 h-4" />
                            <span>Find Local Distributors</span>
                        </a>
                        <a href="#planned-produce" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-white text-[#14532d] hover:bg-[#eaf4e8] font-bold text-sm transition-colors inline-flex items-center gap-2">
                            <x-icon name="crop" class="w-4 h-4" />
                            <span>Produce Roadmap</span>
                        </a>
                    </div>
                </div>

                {{-- Right: Clear Side-by-Side Exchange Status --}}
                <div class="lg:col-span-5 bg-[#0d3b20] border border-[#22c55e]/30 rounded-xl p-5 sm:p-6 divide-y divide-white/15 text-sm">
                    <div class="pb-4 space-y-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#86efac]">
                            @if(config('app.demo_mode', false) && ! app()->isProduction())
                                Operational · Demonstration
                            @else
                                Input Discovery
                            @endif
                        </span>
                        <h2 class="text-lg font-extrabold text-white">Buy Inputs &amp; Find Dealers</h2>
                        <p class="text-xs text-emerald-100/85">Browse seeds, fertilizers, crop protection, and irrigation equipment across Gujarat stockists.</p>
                    </div>
                    <div class="pt-4 space-y-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Institutional Offtake · 2027–2030</span>
                        <h2 class="text-lg font-extrabold text-white">Produce Lots &amp; FPO Aggregation</h2>
                        <p class="text-xs text-emerald-100/85">Planned phased expansion connecting harvested lots to processors and export corridors.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION A: ASYMMETRIC 5/7 OPERATIONAL INPUTS INDEX --}}
    <section class="py-16 bg-[#fafcf7] border-b border-[#d4e4d0]">
        <div class="agri-container space-y-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-5 space-y-4">
                    @if(config('app.demo_mode', false) && ! app()->isProduction())
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0] text-[11px] font-bold">
                            <x-icon name="check-circle" class="w-3.5 h-3.5" />
                            <span>Operational in Current Demonstration</span>
                        </span>
                    @endif
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                        Agricultural Inputs Discovery
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        Explore seeds, bio-fertilizers, crop protection formulations, and irrigation equipment with manufacturer profiles and local dealer directories.
                    </p>
                    <a href="{{ route('products.index') }}" class="inline-flex min-h-[44px] items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors">
                        <span>View Full Catalogue</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>

                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 bg-white border border-[#d4e4d0] rounded-xl overflow-hidden divide-y sm:divide-y-0">
                    <article class="p-6 sm:border-r sm:border-b border-[#d4e4d0] space-y-3">
                        <div class="h-11 w-11 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center">
                            <x-icon name="leaf" class="w-6 h-6" />
                        </div>
                        <h3 class="font-extrabold text-[#0c365b] text-lg">High-Yield Seeds</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Certified hybrid cotton, potato tubers, wheat grains, and horticulture varieties.</p>
                        <a href="{{ route('products.index', ['category' => 'seeds']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#14532d] hover:underline">
                            <span>Explore Seeds</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 sm:border-b border-[#d4e4d0] space-y-3">
                        <div class="h-11 w-11 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                            <x-icon name="flask" class="w-6 h-6" />
                        </div>
                        <h3 class="font-extrabold text-[#0c365b] text-lg">Organic &amp; Bio-Fertilizers</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">NPK bio-consortia, organic compost, and soil rejuvenation nutrients.</p>
                        <a href="{{ route('products.index', ['category' => 'fertilizers']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#14532d] hover:underline">
                            <span>Explore Fertilizers</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 sm:border-r border-[#d4e4d0] space-y-3">
                        <div class="h-11 w-11 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center">
                            <x-icon name="shield-check" class="w-6 h-6" />
                        </div>
                        <h3 class="font-extrabold text-[#0c365b] text-lg">Crop Protection</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Eco-friendly bio-pesticides, neem azadirachtin sprays, and pheromone traps.</p>
                        <a href="{{ route('products.index', ['category' => 'crop-protection']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#14532d] hover:underline">
                            <span>Explore Protection</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 space-y-3">
                        <div class="h-11 w-11 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center">
                            <x-icon name="cloud-sun" class="w-6 h-6" />
                        </div>
                        <h3 class="font-extrabold text-[#0c365b] text-lg">Irrigation &amp; Tools</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Micro-drip drippers, inline filters, sprayers, and soil moisture sensors.</p>
                        <a href="{{ route('products.index', ['category' => 'irrigation-tools']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#14532d] hover:underline">
                            <span>Explore Hardware</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>
                </div>
            </div>

            {{-- Horizontal Pincode Distributor Locator Strip --}}
            <div class="bg-white rounded-xl p-6 border border-[#d4e4d0] flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="h-12 w-12 rounded-lg bg-[#eaf4e8] text-[#14532d] flex items-center justify-center shrink-0">
                        <x-icon name="map-pin" class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="font-extrabold text-[#0c365b] text-base">Pincode-Based Local Distributor Locator</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                            Locate stockists across Rajkot, Anand, Surat, Mehsana, and Banaskantha using 6-digit postal codes.
                        </p>
                    </div>
                </div>
                <a href="{{ route('distributors.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors">
                    <span>Search Distributors</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- SECTION B: PLANNED PRODUCE ROADMAP TIMELINE --}}
    <section id="planned-produce" class="py-16 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container space-y-10">
            <div class="max-w-3xl space-y-2">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-amber-800 inline-flex items-center gap-1.5">
                    <x-icon name="clock" class="w-4 h-4" />
                    <span>Planned Roadmap Capabilities · 2027–2030 Deployment</span>
                </p>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                    Agricultural Produce Marketplace & Institutional Sourcing
                </h2>
                <p class="text-sm sm:text-base text-slate-600">
                    Extending beyond input discovery into direct commodity offtake, FPO volume aggregation, and institutional supply corridors.
                </p>
            </div>

            <ol class="grid grid-cols-1 md:grid-cols-3 border border-[#d4e4d0] rounded-xl overflow-hidden divide-y md:divide-y-0 md:divide-x divide-[#d4e4d0] bg-[#fafcf7]">
                <li class="p-6 sm:p-7 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-900 bg-amber-100 px-2.5 py-0.5 rounded tabular-nums">2027 Launch</span>
                        <x-icon name="crop" class="w-5 h-5 text-[#15803d]" />
                    </div>
                    <h3 class="text-lg font-extrabold text-[#0c365b]">Produce Listing &amp; Lot Sourcing</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Farmers and FPOs list harvested batches with tonnage, variety, moisture level, and farm-gate quality assessment records.
                    </p>
                </li>
                <li class="p-6 sm:p-7 space-y-3 bg-white">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-900 bg-amber-100 px-2.5 py-0.5 rounded tabular-nums">2028 Expansion</span>
                        <x-icon name="handshake" class="w-5 h-5 text-[#15803d]" />
                    </div>
                    <h3 class="text-lg font-extrabold text-[#0c365b]">FPO &amp; Cooperative Aggregation</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Pools smallholder output into commercial truckload volumes to reduce freight costs and strengthen collective trade terms.
                    </p>
                </li>
                <li class="p-6 sm:p-7 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-900 bg-amber-100 px-2.5 py-0.5 rounded tabular-nums">2029–2030</span>
                        <x-icon name="building" class="w-5 h-5 text-[#15803d]" />
                    </div>
                    <h3 class="text-lg font-extrabold text-[#0c365b]">Food Processors &amp; Exporters</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Direct supply contracts for textile mills, potato processors, flour millers, and export trading houses.
                    </p>
                </li>
            </ol>

            <aside class="p-5 sm:p-6 rounded-xl bg-[#f8fafc] border border-slate-200 flex items-start gap-4 text-xs sm:text-sm text-slate-700">
                <x-icon name="truck" class="w-5 h-5 text-[#0c365b] shrink-0 mt-0.5" />
                <div>
                    <h3 class="font-extrabold text-[#0c365b] mb-1">Integrated Logistics, Warehousing &amp; Trade Escrow (Roadmap Architecture)</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Long-term architecture incorporates warehouse receipts (e-NWR) integration, cold-chain transport scheduling for perishables, and transparent digital escrow settlements upon quality acceptance.
                    </p>
                </div>
            </aside>
        </div>
    </section>

</div>
@endsection

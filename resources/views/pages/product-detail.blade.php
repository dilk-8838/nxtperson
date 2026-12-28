@extends('layouts.app')

@section('title', $product->name . ' - Gujarat Input Specification • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-6">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-slate-600" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('products.index') }}" class="hover:text-[#15803d] transition-colors">Agri Products</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">{{ $product->name }}</span>
        </nav>

        {{-- No Direct Checkout Policy Banner --}}
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="handshake" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <strong class="font-bold">No Direct Checkout Policy:</strong>
                NxtPerson is an agritech intelligence and dealer discovery network. Products cannot be purchased directly through this website. Use the distributor list to locate stockists in your taluka.
            </div>
        </div>

        {{-- 8/4 SPECIFICATION SHEET LAYOUT --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <div class="lg:col-span-8 space-y-6">
                <article class="bg-white rounded-xl border border-[#d4e4d0] p-6 sm:p-8 space-y-6">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase tracking-wider bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]">
                                    {{ $product->category ? $product->category->name : 'Agri Input' }}
                                </span>
                                @if($product->is_featured)
                                    <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200 inline-flex items-center gap-1">
                                        <x-icon name="star" class="w-3.5 h-3.5" /> Featured Input
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs text-slate-600">Pack: <strong class="text-slate-900">{{ $product->package_size ?? 'Standard Field Size' }}</strong></span>
                        </div>

                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $product->manufacturer ? $product->manufacturer->name : 'Agricultural Input' }}</p>
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight mt-0.5">{{ $product->name }}</h1>
                        </div>

                        @if($product->active_ingredient)
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] text-slate-800 text-xs font-mono">
                                <x-icon name="flask" class="w-4 h-4 text-[#15803d]" />
                                <span>Active Composition: <strong>{{ $product->active_ingredient }}</strong></span>
                            </div>
                        @endif
                    </div>

                    <p class="text-sm text-slate-700 leading-relaxed">{{ $product->description }}</p>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-[#d4e4d0] border border-[#d4e4d0] rounded-lg bg-[#fafcf7] overflow-hidden">
                        <div class="p-4">
                            <dt class="text-[10px] uppercase font-bold text-[#14532d] tracking-wider">Price Benchmark</dt>
                            <dd class="text-lg font-extrabold text-[#14532d] tabular-nums mt-0.5">{{ $product->price_guide ?? 'Inquire with Dealer' }}</dd>
                            <dd class="text-[11px] text-slate-600 mt-0.5">Subject to local taxes &amp; transport</dd>
                        </div>
                        <div class="p-4">
                            <dt class="text-[10px] uppercase font-bold text-[#14532d] tracking-wider">Listed Availability</dt>
                            <dd class="text-lg font-extrabold text-[#14532d] tabular-nums mt-0.5">{{ $product->distributors->count() }} Stockists</dd>
                            <dd class="text-[11px] text-slate-600 mt-0.5">Gujarat dealer directory</dd>
                        </div>
                    </dl>

                    @if($product->usage_instructions)
                        <section class="border-t border-[#d4e4d0] pt-5 space-y-3">
                            <h2 class="text-sm font-extrabold text-[#0c365b] flex items-center gap-1.5">
                                <x-icon name="file-text" class="w-4 h-4 text-[#15803d]" />
                                <span>Agronomic Application &amp; Dosage (Educational Reference)</span>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-700 bg-[#fafcf7] p-4 rounded-lg border border-[#d4e4d0] leading-relaxed">
                                {{ $product->usage_instructions }}
                            </p>
                            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed flex items-start gap-2">
                                <x-icon name="info" class="w-4 h-4 shrink-0 mt-0.5 text-amber-800" />
                                <span><strong>Agronomic Disclaimer:</strong> Specific dosage, dilution rates, and spraying intervals vary according to soil test results, crop growth stage, and local micro-climate. Consult your local agricultural extension officer or agronomist before application.</span>
                            </div>
                        </section>
                    @endif

                    @if($product->safety_guidelines)
                        <section class="border-t border-[#d4e4d0] pt-5 space-y-2.5">
                            <h2 class="text-sm font-extrabold text-amber-900 flex items-center gap-1.5">
                                <x-icon name="shield-check" class="w-4 h-4" />
                                <span>Safety &amp; Eco-Precaution Guidelines</span>
                            </h2>
                            <p class="text-xs sm:text-sm text-amber-950 bg-amber-50/70 p-4 rounded-lg border border-amber-200 leading-relaxed">
                                {{ $product->safety_guidelines }}
                            </p>
                        </section>
                    @endif
                </article>

                <x-verified-rating-summary :reputation="$productReputation" title="Verified Field Performance &amp; Farmer Ratings" entity-type="product" />

                @if($targetCrops->isNotEmpty())
                    <section class="bg-white rounded-xl border border-[#d4e4d0] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-extrabold text-[#14532d] flex items-center gap-2">
                                <x-icon name="crop" class="w-4 h-4" />
                                <span>Relevant Crop Packages of Practice</span>
                            </h2>
                            <span class="text-xs text-slate-500">Target agronomic regimes</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($targetCrops as $crop)
                                <a href="{{ route('crops.show', $crop->slug) }}" class="flex items-center gap-3 p-3 rounded-lg bg-[#fafcf7] hover:bg-[#eaf4e8] border border-[#d4e4d0] hover:border-[#15803d] transition-colors">
                                    <span class="p-2 rounded-lg bg-white border border-[#d4e4d0] text-[#15803d] shrink-0">
                                        <x-icon :name="$crop->icon ?? 'crop'" class="w-5 h-5" />
                                    </span>
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-[#0c365b] text-sm">{{ $crop->en_name }}</div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $crop->season }} · Rate: {{ $crop->mandi_price }}</div>
                                    </div>
                                    <x-icon name="arrow-right" class="w-4 h-4 text-[#15803d]" />
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- RIGHT STICKY ASIDE: DEALERS & MANUFACTURER --}}
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-[#14532d] flex items-center gap-2">
                            <x-icon name="map-pin" class="w-4 h-4 text-[#15803d]" />
                            <span>Authorized Dealers (Demo)</span>
                        </h2>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#eaf4e8] text-[#14532d]">Directory</span>
                    </div>
                    <p class="text-[11px] text-slate-600">
                        Verify contract and NxtPerson verification status in the <a href="{{ route('distributors.index') }}" class="font-bold text-[#14532d] underline">Distributor Directory</a>.
                    </p>

                    <div class="divide-y divide-[#d4e4d0] border-y border-[#d4e4d0]">
                        @forelse($product->distributors as $dist)
                            <div class="py-3.5 space-y-2">
                                <div class="font-bold text-[#0c365b] text-sm">{{ $dist->business_name }}</div>
                                <div class="text-[11px] text-slate-600">
                                    {{ $dist->address }}<br>
                                    {{ $dist->district }} · PIN <strong class="font-mono tabular-nums text-[#14532d]">{{ $dist->pincode }}</strong>
                                </div>
                                <div class="flex items-center gap-2">
                                    @php
                                        $dealerContactPublic = array_key_exists('contact_public', $dist->getAttributes()) ? (bool) $dist->contact_public : true;
                                    @endphp
                                    @if($dealerContactPublic && $dist->phone)
                                        <a href="tel:{{ $dist->phone }}" class="flex-1 min-h-[44px] inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-xs">
                                            <x-icon name="phone" class="w-3.5 h-3.5" />
                                            <span>Call Dealer</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('distributors.index', ['search' => $dist->pincode]) }}" class="{{ ($dealerContactPublic && $dist->phone) ? '' : 'flex-1 ' }}min-h-[44px] inline-flex items-center justify-center px-3.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs">
                                        Details
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-xs text-slate-500 text-center">No registered stockists currently associated.</p>
                        @endforelse
                    </div>

                    <a href="{{ route('distributors.index') }}" class="min-h-[44px] inline-flex items-center justify-center w-full rounded-lg bg-[#fafcf7] border border-[#b6d1b0] hover:bg-[#eaf4e8] text-[#14532d] text-xs font-bold">
                        Search All Distributors by Pincode
                    </a>
                </div>

                @if($product->manufacturer)
                    <div class="bg-[#0c365b] text-white rounded-xl p-5 space-y-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#86efac]">Manufacturer Profile</span>
                        <h3 class="text-base font-extrabold">{{ $product->manufacturer->name }}</h3>
                        <p class="text-xs text-slate-300">HQ: {{ $product->manufacturer->hq_location }}</p>
                        <p class="text-xs text-slate-200 leading-relaxed pt-1">{{ $product->manufacturer->description }}</p>
                        <a href="{{ route('manufacturers.index', ['type' => $product->manufacturer->category]) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#86efac] hover:underline pt-1">
                            <span>View All {{ $product->manufacturer->name }} Inputs</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>
@endsection

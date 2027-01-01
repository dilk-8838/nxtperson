@extends('layouts.farmer-app')

@section('title', $activeCrop->localized_name . ' (' . $activeCrop->en_name . ') Crop Guide — NxtPerson')

@section('content')
<div class="space-y-5 sm:space-y-6">

    <!-- 1. Top Crop Switcher (Horizontally Scrollable) -->
    <div class="bg-white rounded-2xl p-3 border border-stone-200/90 shadow-xs">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
            <span class="text-xs font-bold text-stone-500 uppercase tracking-wider pl-1 pr-2 flex-shrink-0">
                My Crops:
            </span>
            @foreach($myCrops as $crop)
                <a href="{{ route('farmer.crop-info', ['crop' => $crop->slug]) }}" 
                   class="flex-shrink-0 flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition-all {{ $activeCrop->slug === $crop->slug ? 'bg-emerald-700 text-white shadow-xs' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                    <x-icon :name="$crop->icon ?? 'leaf'" class="w-4 h-4 inline-block shrink-0" />
                    <span>{{ $crop->localized_name }}</span>
                </a>
            @endforeach

            <!-- Manage or Browse Other Crops Link -->
            <a href="{{ route('farmer.crops.select') }}" 
               class="flex-shrink-0 flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-dashed border border-dashed border-stone-300 text-stone-600 hover:text-emerald-700 hover:border-emerald-500 hover:bg-emerald-50 transition-colors ml-auto">
                <span>+</span>
                <span>All Crops</span>
            </a>
        </div>
    </div>

    <!-- 2. Active Crop Hero Overview -->
    <div class="bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-800 rounded-3xl p-5 sm:p-7 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-6 -bottom-6 w-40 h-40 bg-emerald-500/20 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
            
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-white/15 backdrop-blur-md border border-white/20 flex items-center justify-center shadow-inner flex-shrink-0">
                    <x-icon :name="$activeCrop->icon ?? 'crop'" class="w-10 h-10 sm:w-12 sm:h-12 text-white" />
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="bg-emerald-900/80 text-emerald-200 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                            {{ $activeCrop->category }}
                        </span>
                        <span class="bg-white/15 text-white text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                            {{ $activeCrop->season }} Season
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        {{ $activeCrop->localized_name }}
                    </h1>
                    <p class="text-emerald-100/90 text-xs sm:text-sm mt-0.5 font-medium">
                        {{ $activeCrop->en_name }} • <span class="italic opacity-80">{{ $activeCrop->botanical_name }}</span>
                    </p>
                </div>
            </div>

            <!-- Quick Advisory CTA -->
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('farmer.advisory') }}?crop={{ $activeCrop->slug }}" 
                   class="px-5 py-2.5 bg-amber-400 hover:bg-amber-300 active:scale-95 text-amber-950 font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center gap-2">
                    <x-icon name="microscope" class="w-4 h-4 inline-block text-amber-950" />
                    <span>Diagnose Crop Problem</span>
                </a>
                <a href="#guide" 
                   class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white font-bold text-xs sm:text-sm rounded-xl backdrop-blur-xs transition-colors">
                    Agronomy Guide ↓
                </a>
            </div>

        </div>

        <!-- Key Agronomic Parameters Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-5 pt-4 border-t border-white/15 text-xs">
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 block uppercase font-bold">Optimal Climate</span>
                <span class="font-bold text-white">{{ $activeCrop->optimal_temp ?? '20°C - 35°C' }}</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 block uppercase font-bold">Primary Market</span>
                <span class="font-bold text-white">{{ $activeCrop->mandi_yard ?? 'APMC Yard' }}</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 block uppercase font-bold">Modal Benchmark</span>
                <span class="font-bold text-white">{{ $activeCrop->mandi_price ?: (config('app.demo_mode', false) ? '₹7,150 / Qtl' : '--') }}</span>
            </div>
            <div class="bg-white/10 rounded-xl p-2.5">
                <span class="text-[10px] text-emerald-200 block uppercase font-bold">Key Value Badge</span>
                <span class="font-bold text-white truncate block">{{ $activeCrop->badge ?? 'Commercial Grade' }}</span>
            </div>
        </div>
    </div>

    <!-- 3. Expert Educational Videos (AgroStar Inspiration) -->
    <div class="bg-white rounded-3xl p-5 border border-stone-200/90 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="camera" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.expert_videos') }}
                </h2>
            </div>
            <span class="text-xs text-stone-500 font-medium">Demonstration Knowledge</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($videos as $video)
                <div class="border border-stone-200 rounded-2xl overflow-hidden bg-stone-50/60 group hover:border-emerald-400 hover:shadow-xs transition-all">
                    <!-- Video Thumbnail Preview -->
                    <div class="relative aspect-video bg-emerald-950 flex items-center justify-center overflow-hidden">
                        <img src="{{ $video->thumbnail_url ?: '/images/advisor.png' }}" alt="{{ $video->localized_title }}" class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-300">
                        <div class="absolute inset-0 bg-black/30 flex items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-emerald-700/90 text-white flex items-center justify-center shadow-lg group-hover:scale-110 group-hover:bg-emerald-600 transition-all">
                                <svg class="w-6 h-6 fill-current pl-0.5" viewBox="0 0 24 24">
                                    <path d="M8 5v14l11-7z"></path>
                                </svg>
                            </div>
                        </div>
                        @if($video->duration)
                            <span class="absolute bottom-2 right-2 bg-black/75 text-white text-[10px] font-bold px-2 py-0.5 rounded">
                                {{ $video->duration }}
                            </span>
                        @endif
                    </div>

                    <!-- Video Details -->
                    <div class="p-3.5">
                        <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">
                            {{ $video->source }}
                        </span>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-1 line-clamp-2 leading-snug">
                            {{ $video->localized_title }}
                        </h3>
                        @if($video->localized_description)
                            <p class="text-[11px] text-stone-500 mt-1 line-clamp-2 leading-relaxed">
                                {{ $video->localized_description }}
                            </p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 4. Complete Agronomy Guide (Multilingual) -->
    <div id="guide" class="bg-white rounded-3xl p-5 sm:p-7 border border-stone-200/90 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-stone-100">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="file-text" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.agronomy_guide') }}
                </h2>
            </div>
            <span class="text-xs bg-emerald-50 text-emerald-800 font-bold px-2.5 py-1 rounded-full">
                {{ strtoupper(app()->getLocale()) }} Language
            </span>
        </div>

        @if($guide)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <!-- Soil -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="leaf" class="w-4 h-4 inline-block text-emerald-800" /></span> Soil & Land Preparation
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('soil') }}
                    </p>
                </div>

                <!-- Climate -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="sun" class="w-4 h-4 inline-block" /></span> Climate & Temperature
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('climate') }}
                    </p>
                </div>

                <!-- Sowing -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="leaf" class="w-4 h-4 inline-block" /></span> Sowing Period & Seed Treatment
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('sowing') }}
                    </p>
                </div>

                <!-- Irrigation -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="cloud-sun" class="w-4 h-4 inline-block" /></span> Irrigation & Critical Stages
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('irrigation') }}
                    </p>
                </div>

                <!-- Fertilizer -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="flask" class="w-4 h-4 inline-block" /></span> Recommended Fertilizer (NPK) Schedule
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('fertilizer') }}
                    </p>
                </div>

                <!-- Pests -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="info" class="w-4 h-4 inline-block" /></span> Major Pests & Integrated Management (IPM)
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('pests') }}
                    </p>
                </div>

                <!-- Diseases -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="leaf" class="w-4 h-4 inline-block" /></span> Common Diseases & Fungicide Measures
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('diseases') }}
                    </p>
                </div>

                <!-- Harvesting & Storage -->
                <div class="bg-stone-50/80 rounded-2xl p-4 border border-stone-200/70">
                    <div class="flex items-center gap-2 font-bold text-slate-900 text-xs sm:text-sm mb-1.5 text-emerald-900">
                        <span><x-icon name="box" class="w-4 h-4 inline-block" /></span> Harvesting & Safe Moisture Storage
                    </div>
                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                        {{ $guide->getLocalizedSection('harvesting') }} {{ $guide->getLocalizedSection('storage') }}
                    </p>
                </div>

            </div>
        @else
            <div class="text-center py-6 text-xs text-stone-500 bg-stone-50 rounded-2xl">
                Agronomic guide for this crop is currently being compiled by university extension specialists.
            </div>
        @endif
    </div>

    <!-- 5. APMC Mandi Market Prices for this Crop -->
    <div id="mandi" class="bg-white rounded-3xl p-5 border border-stone-200/90 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="bar-chart" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    Mandi Benchmark Rates ({{ $activeCrop->localized_name }})
                </h2>
            </div>
            <span class="text-[11px] text-stone-500">APMC Market Intelligence</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($mandiPrices as $price)
                <div class="p-3.5 bg-stone-50 rounded-2xl border border-stone-200/80 flex items-center justify-between">
                    <div>
                        <div class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">
                            {{ $price->yard_name }} • {{ $price->district }}
                        </div>
                        <div class="text-xs sm:text-sm font-extrabold text-slate-900 mt-0.5">
                            {{ $price->commodity_name }}
                        </div>
                        <div class="text-[10px] text-stone-500 mt-0.5">
                            Min: ₹{{ number_format($price->min_price) }} | Max: ₹{{ number_format($price->max_price) }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm sm:text-base font-extrabold text-emerald-800">
                            ₹{{ number_format($price->modal_price) }}
                        </div>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ str_starts_with($price->trend_percentage ?? '+', '+') ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            {{ $price->trend_percentage ?? '+2.0%' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-6 text-xs text-stone-500">
                    No active mandi arrivals recorded for {{ $activeCrop->localized_name }} in this cycle.
                </div>
            @endforelse
        </div>
    </div>

    <!-- 6. Recommended Inputs for this Crop -->
    <div class="bg-white rounded-3xl p-5 border border-stone-200/90 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-base"><x-icon name="store" class="w-5 h-5 inline-block" /></span>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                    {{ __('messages.farmer_app.related_products') }}
                </h2>
            </div>
            <a href="{{ route('farmer.shop') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
                Browse Agri Shop →
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach($relatedProducts as $product)
                <div class="border border-stone-200 rounded-2xl p-3 bg-stone-50/60 flex flex-col justify-between hover:border-emerald-400 transition-colors">
                    <div>
                        @if($product->brand_name)
                        <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.5 rounded">
                            {{ $product->brand_name }}
                        </span>
                        @endif
                        <a href="{{ route('farmer.shop.product', $product) }}" class="block">
                            <h3 class="text-xs font-bold text-slate-900 mt-1 line-clamp-2 hover:text-emerald-800">
                                {{ $product->name }}
                            </h3>
                        </a>
                        <div class="text-[10px] text-stone-500 mt-0.5">
                            {{ $product->package_size ?? '1 Unit' }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-t border-stone-200 flex items-center justify-between gap-2">
                        @if($product->hasAuthoritativePrice())
                            <span class="text-xs font-extrabold text-emerald-800">₹{{ number_format((float) $product->unit_price, 2) }}</span>
                            <form action="{{ route('farmer.cart.add', $product) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 bg-emerald-700 text-white rounded-lg text-xs font-bold hover:bg-emerald-800">
                                    Cart +
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span>
                            <a href="{{ route('contact.index', ['product' => $product->name]) }}" class="px-2 py-1 bg-stone-100 text-slate-800 rounded-lg text-[10px] font-bold hover:bg-stone-200">
                                {{ __('messages.farmer_app.product_enquiry') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection


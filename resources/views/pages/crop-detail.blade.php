@extends('layouts.app')

@section('title', $crop->localized_name . ' (' . $crop->en_name . ') - Gujarat Agronomic Protocol • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-7">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">{{ $crop->en_name }}</span>
        </nav>

        {{-- Demonstration Notice Banner --}}
        @if(config('app.demo_mode', false) && ! app()->isProduction())
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="info" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <span class="font-bold">{{ __('messages.simulated_tag') }}:</span>
                Agronomic package of practices, pest threshold triggers, and APMC benchmark prices for {{ $crop->en_name }} are curated for demo evaluation in Gujarat agricultural clusters.
            </div>
        </div>
        @endif

        {{-- ASYMMETRIC 8/4 CROP EDITORIAL HEADER --}}
        <section class="bg-white rounded-xl border border-[#d4e4d0] p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            <div class="lg:col-span-8 space-y-5">
                <div class="flex items-start gap-4 sm:gap-6">
                    <div class="h-24 w-24 sm:h-28 sm:w-28 rounded-xl overflow-hidden border border-[#b6d1b0] shrink-0 bg-stone-100">
                        <img src="{{ asset('images/crops/' . $crop->slug . '.jpg') }}"
                             alt="{{ $crop->en_name }}"
                             width="112"
                             height="112"
                             decoding="async"
                             fetchpriority="high"
                             class="h-full w-full object-cover">
                    </div>
                    <div class="space-y-2 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase tracking-wider bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]">
                                {{ $crop->category }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] inline-flex items-center gap-1">
                                <x-icon name="calendar" class="w-3.5 h-3.5 text-[#15803d]" />
                                {{ $crop->season }}
                            </span>
                            @if($crop->badge)
                                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-900 border border-amber-200">{{ $crop->badge }}</span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight leading-tight">
                            {{ $crop->localized_name }}
                            <span class="block sm:inline text-base sm:text-lg font-medium text-slate-500">({{ $crop->en_name }} / {{ $crop->gu_name }} / {{ $crop->hi_name }})</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 italic font-mono">Botanical: {{ $crop->botanical_name }}</p>
                    </div>
                </div>
                <p class="text-sm sm:text-base text-slate-700 leading-relaxed border-t border-[#d4e4d0] pt-5">
                    {{ $crop->description }}
                </p>
            </div>

            {{-- Right: Dedicated APMC Benchmark Panel --}}
            <aside class="lg:col-span-4 bg-[#fafcf7] rounded-xl border border-[#d4e4d0] p-5 space-y-3">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">APMC Market Yard Rate</p>
                <div class="flex flex-wrap items-baseline gap-2.5">
                    <span class="text-3xl font-extrabold text-[#14532d] tabular-nums">{{ $crop->mandi_price }}</span>
                    <span class="text-xs font-bold text-[#14532d] bg-[#eaf4e8] border border-[#b6d1b0] px-2 py-0.5 rounded tabular-nums">
                        {{ $crop->mandi_trend ?? '—' }}
                    </span>
                </div>
                <p class="text-xs text-slate-600 flex items-center gap-1.5">
                    <x-icon name="map-pin" class="w-4 h-4 text-[#15803d]" />
                    <span>Yard: <strong class="text-slate-800">{{ $crop->mandi_yard ?? 'Rajkot APMC' }}</strong></span>
                </p>
                <a href="{{ route('mandi.index') }}" class="mt-2 min-h-[42px] inline-flex items-center justify-center w-full rounded-lg bg-white border border-[#b6d1b0] hover:bg-[#eaf4e8] text-[#14532d] text-xs font-bold transition-colors">
                    View All Mandi Rates
                </a>
            </aside>
        </section>

        {{-- 5/7 AGRONOMIC PROFILE SPLIT --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left (5 cols): Climate & Growing Reference --}}
            <section class="lg:col-span-5 bg-white rounded-xl border border-[#d4e4d0] p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center shrink-0">
                        <x-icon name="cloud-sun" class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-[#0c365b]">Optimal Conditions &amp; Growing Reference</h2>
                        <p class="text-xs text-slate-500">Thermal range &amp; regional context</p>
                    </div>
                </div>

                <dl class="divide-y divide-[#d4e4d0] text-xs sm:text-sm border-y border-[#d4e4d0]">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-slate-600">Optimal Temperature</dt>
                        <dd class="font-bold text-slate-900 tabular-nums text-right">{{ $crop->optimal_temp ?? 'Not specified' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-slate-600">Typical Soil Profile</dt>
                        <dd class="font-semibold text-slate-800 text-right">Deep Black Cotton / Alluvial*</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-slate-600">Irrigation Pattern</dt>
                        <dd class="font-semibold text-slate-800 text-right">Drip with fertigation*</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-slate-600">Gujarat Clusters</dt>
                        <dd class="font-semibold text-slate-800 text-right">Saurashtra, Anand, Deesa*</dd>
                    </div>
                </dl>
                <p class="text-[11px] text-slate-500">
                    * General Gujarat reference note; confirm plot-specific recommendations with soil testing and local extension officers.
                </p>
            </section>

            {{-- Right (7 cols): High-Risk Pests & Pathogens --}}
            <section class="lg:col-span-7 bg-white rounded-xl border border-[#d4e4d0] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 flex items-center justify-center shrink-0">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-[#0c365b]">High-Risk Pests &amp; Pathogens</h2>
                            <p class="text-xs text-slate-500">Monitored via NxtPerson Crop Advisory</p>
                        </div>
                    </div>
                    <a href="{{ route('advisory.upload') }}" class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 rounded-lg bg-[#eaf4e8] hover:bg-[#d4e4d0] text-[#14532d] text-xs font-bold transition-colors">
                        <x-icon name="camera" class="w-4 h-4" />
                        <span>Scan Crop Leaf</span>
                    </a>
                </div>

                @if(!empty($crop->pests))
                    <ul role="list" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($crop->pests as $pest)
                            <li class="p-3.5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] flex items-center gap-2.5 text-sm font-bold text-slate-900">
                                <x-icon name="info" class="w-4 h-4 text-rose-600 shrink-0" />
                                <span>{{ $pest }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="text-xs text-slate-600 pt-2 border-t border-[#d4e4d0]">
                        Upload a daylight leaf photo in the Advisory Hub for triage guidance and escalation review.
                    </p>
                @else
                    <p class="p-4 rounded-lg bg-[#fafcf7] text-xs text-slate-500">Pest profiles are not yet published for this crop.</p>
                @endif
            </section>
        </div>

        {{-- ACTION BAR --}}
        <div class="flex flex-wrap items-center gap-3 pt-2">
            <a href="{{ route('advisory.index') }}" class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors">
                <x-icon name="leaf" class="w-4 h-4" />
                <span>Run AI Crop Advisory for {{ $crop->en_name }}</span>
            </a>
            <a href="{{ route('products.index', ['crop' => $crop->slug]) }}" class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-[#14532d] border border-[#b6d1b0] hover:bg-[#eaf4e8] font-bold text-sm transition-colors">
                <x-icon name="box" class="w-4 h-4" />
                <span>Related Inputs</span>
            </a>
            <a href="{{ route('home') }}" class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2.5 text-slate-600 text-sm hover:text-[#14532d] transition-colors">
                ← Back to Home
            </a>
        </div>
    </div>
</div>
@endsection

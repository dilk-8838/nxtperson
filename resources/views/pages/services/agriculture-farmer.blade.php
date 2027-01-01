@extends('layouts.app')

@section('title', 'Farmer Services - NxTPerson Farmer App')
@section('meta_description', 'NxTPerson Farmer App: Your Complete Farm-to-Market Agriculture Solution. Soil testing, farm tagging, weather alerts, advisory, and market linkages.')

@section('content')
<div class="bg-[#fafcf7] text-[#14281b] antialiased selection:bg-[#eaf4e8] selection:text-[#14532d]">

    {{-- Top Breadcrumb Strip --}}
    <header class="border-b border-[#d4e4d0] bg-[#eaf4e8]/85 py-3">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-[#3f5a47]" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
                    <span class="text-[#b6d1b0]">/</span>
                    <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
                    <span class="text-[#b6d1b0]">/</span>
                    <span class="text-[#14532d] font-bold">Farmer Services</span>
                </nav>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#22c55e]"></span>
                    <span>Farmer Focus · Mobile App</span>
                </span>
            </div>
        </div>
    </header>

    {{-- SECTION 1: HERO WITH FIELD PHOTOGRAPHY & APP LAUNCHPAD --}}
    <section class="relative py-12 sm:py-16 lg:py-20 bg-[#14532d] pattern-agri-contours text-white border-b border-[#0d3b20] overflow-hidden">
        <img src="{{ asset('images/generated/hero-agriculture.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover opacity-20 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#14532d] via-[#14532d]/92 to-[#0d3b20]/75 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.12]">
                        YOUR COMPLETE<br>
                        <span class="text-[#86efac]">FARM-TO-MARKET</span><br>
                        AGRICULTURE SOLUTION
                    </h1>

                    <p class="text-lg sm:text-xl font-bold text-[#eaf4e8] tracking-tight">
                        From Seed to Market – Empowering Every Stage of Farming.
                    </p>

                    <p class="text-base sm:text-lg text-[#dcfce7]/90 leading-relaxed max-w-2xl">
                        The NxTPerson Farmer App brings soil health, crop planning, advisory, weather alerts, resource management, and market access into one practical workflow built for daily farm decisions.
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a href="{{ route('download-app') }}" class="min-h-[48px] inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm sm:text-base shadow-md transition-colors">
                            <x-icon name="smartphone" class="nxi-plain w-5 h-5 text-[#052e16]" />
                            <span>Get NxTPerson Kisan App</span>
                        </a>
                        <a href="{{ route('farmer.dashboard') }}" class="min-h-[48px] inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-sm sm:text-base border border-white/40 transition-colors">
                            <span>Open Web Farmer Portal</span>
                        </a>
                    </div>
                </div>

                {{-- Right: Kisan App Summary Card --}}
                <div class="lg:col-span-5">
                    <div class="bg-[#0d3b20]/95 border border-[#22c55e]/35 rounded-2xl p-6 sm:p-7 text-white shadow-xl space-y-5">
                        <div class="flex items-center justify-between pb-4 border-b border-emerald-800/80">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Official Mobile App</span>
                                <h2 class="text-xl font-extrabold text-white">NxTPerson Kisan</h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-md bg-[#00875a] text-white text-xs font-bold">Android &amp; PWA</span>
                        </div>

                        <ul class="space-y-3 text-xs sm:text-sm text-emerald-100">
                            <li class="flex items-center gap-3">
                                <span class="h-5 w-5 rounded-full bg-[#00875a]/60 text-white flex items-center justify-center shrink-0 text-[11px]">✓</span>
                                <span>Real-time APMC Mandi rates across Gujarat</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="h-5 w-5 rounded-full bg-[#00875a]/60 text-white flex items-center justify-center shrink-0 text-[11px]">✓</span>
                                <span>Scientific soil health reports &amp; fertilizer advice</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="h-5 w-5 rounded-full bg-[#00875a]/60 text-white flex items-center justify-center shrink-0 text-[11px]">✓</span>
                                <span>Photo-based crop disease scanner &amp; agronomist help</span>
                            </li>
                            <li class="flex items-center gap-3">
                                <span class="h-5 w-5 rounded-full bg-[#00875a]/60 text-white flex items-center justify-center shrink-0 text-[11px]">✓</span>
                                <span>Multilingual support: English, Hindi, Gujarati</span>
                            </li>
                        </ul>

                        <div class="pt-4 border-t border-emerald-800/80 flex items-center justify-between text-xs">
                            <span class="text-emerald-200">Free download for registered farmers</span>
                            <a href="{{ route('download-app') }}" class="font-extrabold text-[#86efac] hover:underline">Download</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: COMPACT TELEMETRY BAR + STICKY TASK JUMP RAIL --}}
    <section class="bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <dl class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 lg:divide-x divide-[#d4e4d0] py-5">
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#0c365b] tabular-nums">500+</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">Active Registered Farmers</dt>
                </div>
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#15803d] tabular-nums">300 Hrs/Mo</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">Advisory for Farmers</dt>
                </div>
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#0c365b] tabular-nums">3+</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">App Languages</dt>
                </div>
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#15803d] tabular-nums">5+</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">Digitised Crop Chains</dt>
                </div>
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#0c365b] tabular-nums">156</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">One-Stop Centres</dt>
                </div>
                <div class="px-3 py-2 text-center">
                    <dd class="text-xl sm:text-2xl font-extrabold text-[#15803d] tabular-nums">50 Acre</dd>
                    <dt class="text-[11px] font-semibold text-slate-600 mt-0.5">Estimated Acreage</dt>
                </div>
            </dl>
        </div>
    </section>

    <nav aria-label="Farmer tools navigation" class="sticky top-0 z-20 bg-[#fafcf7]/95 backdrop-blur-sm border-b border-[#d4e4d0]">
        <div class="agri-container">
            <ul class="flex items-center gap-5 overflow-x-auto py-3 text-xs sm:text-sm font-semibold text-[#3f5a47] whitespace-nowrap">
                <li><a href="#lifecycle-services" class="hover:text-[#14532d] transition-colors">9 Core Services</a></li>
                <li><a href="#farmer-services-suite" class="hover:text-[#14532d] transition-colors">Weather Snapshot</a></li>
                @if(config('app.demo_mode', false))
                <li><a href="#ai-diagnostic-demo" class="hover:text-[#14532d] transition-colors">Crop Diagnostic</a></li>
                @endif
                <li><a href="#mandi-section" class="hover:text-[#14532d] transition-colors">Mandi Prices</a></li>
                <li><a href="#know-your-soil-section" class="hover:text-[#14532d] transition-colors">Soil Testing</a></li>
                <li><a href="#satellite-section" class="hover:text-[#14532d] transition-colors">Satellite Health</a></li>
                <li><a href="#crops-section" class="hover:text-[#14532d] transition-colors">Gujarat Crops</a></li>
                <li><a href="#inputs-directory" class="hover:text-[#14532d] transition-colors">Inputs &amp; Dealers</a></li>
            </ul>
        </div>
    </nav>

    {{-- SECTION 3: TASK-GROUPED LIFECYCLE SWIMLANES (REPLACES FLAT 3x3 CARD GRID) --}}
    <section id="lifecycle-services" class="py-16 sm:py-20 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container space-y-12">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[#d4e4d0] pb-6">
                <div class="space-y-1.5 max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Complete Support Lifecycle</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                        The 9 Core Farmer Services
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600">
                        Organized by the stage of work in your season — from pre-sowing planning to harvest protection and market realization.
                    </p>
                </div>
                <a href="{{ route('farmer.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#14532d] hover:text-[#15803d] shrink-0">
                    <span>Launch Farmer Portal</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            {{-- SWIMLANE 1: PLAN & PROTECT --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start">
                <div class="lg:col-span-3 space-y-1.5 lg:sticky lg:top-20">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#15803d] tabular-nums">Group 01 · Pre-Sowing</span>
                    <h3 class="text-xl font-extrabold text-[#14532d]">Plan &amp; Protect</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Establish soil nutrition, digital farm boundaries, and local weather timing before inputs go into the ground.
                    </p>
                </div>
                <div class="lg:col-span-9 divide-y divide-[#d4e4d0] border border-[#d4e4d0] rounded-xl bg-[#fafcf7] overflow-hidden">
                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0">
                                <x-icon name="microscope" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">01. Soil Testing</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Understand your soil health through scientific testing. Get insights into nutrients, pH levels, and deficiencies with balanced fertilizer recommendations.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('soil.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>Book Soil Test</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                                <x-icon name="map-pin" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">02. Farm Tagging</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Digitally map and tag your farmland to create a unique farm identity, maintain parcel records, and enable traceability and data-driven planning.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('satellite.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>Map Farm</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                                <x-icon name="cloud-sun" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">03. Weather Alerts</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Location-based weather forecasts and alerts for rainfall, temperature, and storms so you can schedule spraying and irrigation safely.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('weather.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>Check Forecast</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>
                </div>
            </div>

            {{-- SWIMLANE 2: GROW & MANAGE --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start pt-6 border-t border-[#d4e4d0]">
                <div class="lg:col-span-3 space-y-1.5 lg:sticky lg:top-20">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#15803d] tabular-nums">Group 02 · In-Season</span>
                    <h3 class="text-xl font-extrabold text-[#14532d]">Grow &amp; Manage</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Source verified inputs, escalate crop issues to advisors, and manage daily farm resources efficiently.
                    </p>
                </div>
                <div class="lg:col-span-9 divide-y divide-[#d4e4d0] border border-[#d4e4d0] rounded-xl bg-[#fafcf7] overflow-hidden">
                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0">
                                <x-icon name="store" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">04. Access to Quality Inputs</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Access quality seeds, fertilizers, pesticides, and other agricultural inputs through a connected supplier network with transparent comparison.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>Browse Inputs</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center shrink-0">
                                <x-icon name="leaf" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">05. Agri Advisor</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Expert agricultural guidance and crop-specific recommendations for pest and disease management, nutrient scheduling, and yield care.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('advisory.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>Open Advisory</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </article>

                    <article class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-teal-50 text-teal-700 flex items-center justify-center shrink-0">
                                <x-icon name="cpu" class="w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg font-extrabold text-[#0c365b]">06. Resource Management Services</h4>
                                <p class="text-sm text-slate-600 leading-relaxed max-w-xl">
                                    Optimise water, labour, machinery, and farming resources through efficient planning to minimise operational wastage and cultivation cost.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('download-app') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-[#b6d1b0] hover:border-[#15803d] text-xs font-bold text-[#14532d] shrink-0 whitespace-nowrap transition-colors">
                            <span>In Kisan App</span>
                            <x-icon name="smartphone" class="w-3.5 h-3.5" />
                        </a>
                    </article>
                </div>
            </div>

            {{-- SWIMLANE 3: INSURE, SUSTAIN & SELL --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start pt-6 border-t border-[#d4e4d0]">
                <div class="lg:col-span-3 space-y-1.5 lg:sticky lg:top-20">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#15803d] tabular-nums">Group 03 · Post-Harvest</span>
                    <h3 class="text-xl font-extrabold text-[#14532d]">Insure, Sustain &amp; Sell</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Protect investments against unforeseen loss, explore carbon programs, and discover transparent APMC pricing.
                    </p>
                </div>
                <div class="lg:col-span-9 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <article class="p-6 rounded-xl bg-[#fafcf7] border border-[#d4e4d0] flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="h-10 w-10 rounded-lg bg-[#eaf4e8] text-[#14532d] flex items-center justify-center">
                                    <x-icon name="shield-check" class="w-5 h-5" />
                                </div>
                                <h4 class="text-lg font-extrabold text-[#0c365b]">07. Crop Insurance</h4>
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    Access crop insurance information, enrolment guidance, and claim-related support to protect farming investments against eligible losses.
                                </p>
                            </div>
                            <a href="{{ route('download-app') }}" class="text-xs font-bold text-[#14532d] hover:text-[#15803d] inline-flex items-center gap-1">
                                <span>App Guidance</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                        </article>

                        <article class="p-6 rounded-xl bg-[#fafcf7] border border-[#d4e4d0] flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="h-10 w-10 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center">
                                    <x-icon name="leaf" class="w-5 h-5" />
                                </div>
                                <h4 class="text-lg font-extrabold text-[#0c365b]">08. Carbon Credit</h4>
                                <p class="text-sm text-slate-600 leading-relaxed">
                                    Explore carbon credit programmes through improved soil management and resource efficiency, with eligibility and monitoring guidance.
                                </p>
                            </div>
                            <a href="{{ route('download-app') }}" class="text-xs font-bold text-[#14532d] hover:text-[#15803d] inline-flex items-center gap-1">
                                <span>App Guidance</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            </a>
                        </article>
                    </div>

                    {{-- Featured Wide Commercial Exit: Service 09 --}}
                    <article class="p-6 sm:p-7 rounded-xl bg-[#14532d] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="h-11 w-11 rounded-lg bg-white/15 text-[#86efac] flex items-center justify-center shrink-0">
                                <x-icon name="trending-up" class="nxi-plain w-5 h-5" />
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-lg sm:text-xl font-extrabold text-white">09. Mandi Rates & Market Linkages</h4>
                                <p class="text-sm text-[#dcfce7]/90 leading-relaxed max-w-xl">
                                    Access updated APMC mandi prices and connect with FPOs, traders, institutional buyers, and exporters for transparent price discovery.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('mandi.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm shrink-0 whitespace-nowrap transition-colors">
                            <span>Check Live Mandi Prices</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- Integrated Farmer Tools & Ecosystem Intelligence --}}
    @include('partials.relocated.farmer-tools-content')

</div>
@endsection

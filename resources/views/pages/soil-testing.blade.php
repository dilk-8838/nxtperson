@extends('layouts.app')

@section('title', 'Know Your Soil — Diagnostic Testing & Soil Health Cards • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container max-w-7xl">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47] mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#3f5a47]">Farmer Services</span>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Know Your Soil</span>
        </nav>

        @if(session('success'))
            <div role="status" aria-live="polite" class="mb-6 p-4 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] text-xs sm:text-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 font-semibold">
                    <x-icon name="check-circle" class="w-4 h-4 text-[#15803d] shrink-0" />
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Dismiss message" class="text-[#15803d] hover:text-[#14532d] font-bold text-lg leading-none px-1 focus-visible:ring-2 focus-visible:ring-[#15803d] rounded">&times;</button>
            </div>
        @endif

        {{-- HERO: DIAGNOSTIC SPLIT (7/5) --}}
        <section class="bg-[#14532d] pattern-agri-contours text-white rounded-2xl p-6 sm:p-10 lg:p-12 relative overflow-hidden border border-[#0d3b20]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center relative z-10">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/15 text-[#dcfce7] text-xs font-bold border border-[#22c55e]/40">
                        <x-icon name="microscope" class="w-3.5 h-3.5 text-[#86efac]" />
                        <span>Soil Health Diagnostic Protocol</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.12]">
                        Know Your Soil.<br>
                        <span class="text-[#86efac]">Optimise Yield, Save Fertilizer Costs.</span>
                    </h1>

                    <p class="text-emerald-100/90 text-sm sm:text-base leading-relaxed max-w-2xl">
                        GPS-tagged core soil sampling and laboratory testing across primary NPK, micronutrients, electrical conductivity, and organic carbon. Receive clear fertilizer guidance suited to your crop and soil.
                    </p>

                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <button type="button"
                                onclick="openBooking(null, this)"
                                class="min-h-[48px] px-6 py-3 rounded-lg bg-[#b0511a] hover:bg-[#9a4617] text-white font-extrabold text-sm sm:text-base transition-colors inline-flex items-center gap-2 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-hidden cursor-pointer">
                            <x-icon name="microscope" class="w-5 h-5 text-white" />
                            <span>Book a Request</span>
                        </button>
                        <a href="#packages-section" class="min-h-[48px] px-5 py-3 rounded-lg bg-white/10 hover:bg-white/20 text-white font-bold text-sm border border-white/25 transition-colors inline-flex items-center focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-hidden">
                            <span>View Testing Packages</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <figure class="rounded-xl overflow-hidden border border-white/20 bg-slate-900">
                        <img src="{{ asset('images/services/soil_sampling_cadastral.jpg') }}"
                             alt="Aerial view of agricultural farm parcel with soil moisture and soil classification zones"
                             width="640"
                             height="440"
                             decoding="async"
                             class="w-full aspect-[16/11] object-cover">
                        <figcaption class="px-4 py-3 bg-[#0d3b20] border-t border-white/15 flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-white">Soil Classification &amp; Moisture Zones</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 whitespace-nowrap">On-Site Visit</span>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>

        {{-- COMPACT SECTION JUMP RAIL --}}
        <nav aria-label="Soil testing sections" class="my-6 bg-white border border-[#d4e4d0] rounded-xl px-4 py-3">
            <ul class="flex items-center justify-center-safe gap-6 overflow-x-auto text-xs sm:text-sm font-semibold text-[#3f5a47] whitespace-nowrap">
                <li><a href="#lifecycle-section" class="hover:text-[#14532d] transition-colors">How Testing Works</a></li>
                <li><a href="#packages-section" class="hover:text-[#14532d] transition-colors">Testing Packages</a></li>
                <li><a href="#requests-section" class="hover:text-[#14532d] transition-colors">Your Requests ({{ $myRequests->count() }})</a></li>
            </ul>
        </nav>

        {{-- SECTION 1: CONNECTED 4-STEP LIFECYCLE TIMELINE --}}
        <section id="lifecycle-section" class="mb-12 bg-white rounded-xl border border-[#d4e4d0] p-6 sm:p-8">
            <div class="mb-8 space-y-1">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Process Timeline</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d]">Soil Health Card Lifecycle</h2>
                <p class="text-sm text-slate-600">From on-farm GPS sample collection to your digital Soil Health Card report.</p>
            </div>

            <ol class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-0 lg:divide-x divide-[#d4e4d0] lg:border-t lg:border-[#d4e4d0] lg:pt-6">
                <li class="lg:pr-6 space-y-2 relative">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-[#0c365b] text-white flex items-center justify-center shrink-0 ring-4 ring-[#eaf4e8]"><x-icon name="calendar" class="nxi-plain w-5 h-5" /></span>
                        <h3 class="text-base font-extrabold text-[#0c365b]">Book Online Request</h3>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed pl-13">Submit your farm acreage, location, and preferred inspection date in under 2 minutes.</p>
                </li>
                <li class="lg:px-6 space-y-2 relative">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-[#15803d] text-white flex items-center justify-center shrink-0 ring-4 ring-[#eaf4e8]"><x-icon name="map-pin" class="nxi-plain w-5 h-5" /></span>
                        <h3 class="text-base font-extrabold text-[#0c365b]">Field Sample Collection</h3>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed pl-13">Certified agronomist visits your land to collect GPS-logged core samples across multiple points.</p>
                </li>
                <li class="lg:px-6 space-y-2 relative">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-[#b0511a] text-white flex items-center justify-center shrink-0 ring-4 ring-[#eaf4e8]"><x-icon name="microscope" class="nxi-plain w-5 h-5" /></span>
                        <h3 class="text-base font-extrabold text-[#0c365b]">Laboratory Testing</h3>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed pl-13">NABL-accredited diagnostic analysis for N-P-K, pH, EC, Zinc, Iron, and Organic Carbon content.</p>
                </li>
                <li class="lg:pl-6 space-y-2 relative">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-[#14532d] text-white flex items-center justify-center shrink-0 ring-4 ring-[#eaf4e8]"><x-icon name="file-text" class="nxi-plain w-5 h-5" /></span>
                        <h3 class="text-base font-extrabold text-[#0c365b]">Digital Report &amp; Advisory</h3>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed pl-13">Receive instant digital Soil Health Card with custom crop nutrient dosage guidance.</p>
                </li>
            </ol>
        </section>

        {{-- SECTION 2: TIERED PACKAGE COMPARISON MATRIX --}}
        <section id="packages-section" class="mb-12">
            <div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Testing Options</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d]">Soil Testing Packages</h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600">Select the diagnostic tier matching your crop requirements.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
                {{-- Standard NPK --}}
                <article class="bg-white p-6 rounded-xl border border-[#d4e4d0] flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Basic Protocol</span>
                        <h3 class="text-xl font-extrabold text-[#0c365b] mt-1">Standard NPK &amp; pH</h3>
                        <p class="my-4 border-y border-slate-100 py-3">
                            <span class="text-3xl font-extrabold text-slate-900 tabular-nums">₹350</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </p>
                        <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600">
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Soil Reaction (pH level)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Electrical Conductivity (EC / Salinity)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Available Nitrogen (N), Phosphorus (P), Potassium (K)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Organic Carbon Percentage</span></li>
                        </ul>
                    </div>
                    <button type="button" onclick="openBooking('standard_npk', this)"
                            class="mt-6 w-full min-h-[44px] py-2.5 bg-[#fafcf7] hover:bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] font-bold rounded-lg text-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] cursor-pointer">
                        Select Standard NPK
                    </button>
                </article>

                {{-- Comprehensive Micronutrient (Featured) --}}
                <article class="bg-white p-6 rounded-xl border-2 border-[#14532d] flex flex-col justify-between relative">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#15803d]">Complete Panel</span>
                            <span class="px-2.5 py-0.5 rounded bg-[#b0511a] text-white font-bold text-[10px] uppercase tracking-wider">Most Popular</span>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#14532d] mt-1">Comprehensive Micronutrient</h3>
                        <p class="my-4 border-y border-[#d4e4d0] py-3">
                            <span class="text-3xl font-extrabold text-[#14532d] tabular-nums">₹750</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </p>
                        <ul class="space-y-2.5 text-xs sm:text-sm text-slate-700">
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>All Standard NPK &amp; pH parameters</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Zinc (Zn), Iron (Fe), Copper (Cu), Manganese (Mn)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Available Boron (B) &amp; Sulphur (S)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Fertigation &amp; Foliar Dosage Plan</span></li>
                        </ul>
                    </div>
                    <button type="button" onclick="openBooking('comprehensive_micronutrient', this)"
                            class="mt-6 w-full min-h-[44px] py-2.5 bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold rounded-lg text-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] cursor-pointer">
                        Select Comprehensive Panel
                    </button>
                </article>

                {{-- Salinity & Heavy Soil EC --}}
                <article class="bg-white p-6 rounded-xl border border-[#d4e4d0] flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Specialized Soil</span>
                        <h3 class="text-xl font-extrabold text-[#0c365b] mt-1">Salinity &amp; Heavy Soil EC</h3>
                        <p class="my-4 border-y border-slate-100 py-3">
                            <span class="text-3xl font-extrabold text-slate-900 tabular-nums">₹900</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </p>
                        <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600">
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Sodium Adsorption Ratio (SAR)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Exchangeable Sodium Percentage (ESP)</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Calcium Carbonate &amp; Gypsum Requirement</span></li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="w-4 h-4 text-[#15803d] shrink-0 mt-0.5" /><span>Drainage &amp; Soil Reclamation Protocol</span></li>
                        </ul>
                    </div>
                    <button type="button" onclick="openBooking('salinity_drainage', this)"
                            class="mt-6 w-full min-h-[44px] py-2.5 bg-[#fafcf7] hover:bg-[#eaf4e8] border border-[#b6d1b0] text-[#14532d] font-bold rounded-lg text-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] cursor-pointer">
                        Select Salinity Protocol
                    </button>
                </article>
            </div>
            <p class="mt-3 text-xs text-slate-600">
                Note: A <strong>Government Soil Health Card Format (₹450)</strong> option is also selectable inside the booking form.
            </p>
        </section>

        {{-- SECTION 3: REQUESTS LEDGER (DESKTOP TABLE + MOBILE CARDS) --}}
        <section id="requests-section" class="bg-white rounded-xl p-6 sm:p-8 border border-[#d4e4d0]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-[#d4e4d0]">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="clipboard" class="w-5 h-5 text-[#15803d]" />
                        <span>Your Soil Testing Requests</span>
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">Track status from sample collection to laboratory report.</p>
                </div>
                <button type="button"
                        onclick="openBooking(null, this)"
                        class="min-h-[44px] px-5 py-2.5 bg-[#b0511a] hover:bg-[#9a4617] text-white font-bold rounded-lg text-xs sm:text-sm transition-colors inline-flex items-center justify-center gap-2 shrink-0 focus-visible:ring-2 focus-visible:ring-[#c65d21] cursor-pointer">
                    <x-icon name="microscope" class="w-4 h-4 text-white" />
                    <span>Book a Request</span>
                </button>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <caption class="sr-only">Submitted soil testing requests and status</caption>
                    <thead>
                        <tr class="border-b border-[#d4e4d0] bg-[#fafcf7] text-[#14532d] font-bold uppercase tracking-wider">
                            <th scope="col" class="py-3 px-4">Request #</th>
                            <th scope="col" class="py-3 px-4">Farm / Land</th>
                            <th scope="col" class="py-3 px-4">Area</th>
                            <th scope="col" class="py-3 px-4">Package</th>
                            <th scope="col" class="py-3 px-4">Preferred Date</th>
                            <th scope="col" class="py-3 px-4">Status</th>
                            <th scope="col" class="py-3 px-4 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myRequests as $req)
                            <tr class="hover:bg-[#eaf4e8]/35 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-[#0c365b] tabular-nums">{{ $req->request_number }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-800">
                                    {{ $req->farm_name }}
                                    <span class="text-slate-500 text-[10px] block">{{ $req->district }}, Gujarat</span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-700 tabular-nums">{{ $req->area_acres }} Acres</td>
                                <td class="py-3.5 px-4 text-slate-700 font-medium capitalize">{{ str_replace('_', ' ', $req->testing_package) }}</td>
                                <td class="py-3.5 px-4 text-slate-600 tabular-nums">{{ $req->preferred_date ? $req->preferred_date->format('M d, Y') : 'N/A' }}</td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider
                                        @if($req->status === 'report_available' || $req->status === 'completed') bg-[#eaf4e8] text-[#14532d]
                                        @elseif($req->status === 'testing_in_progress' || $req->status === 'sample_collection') bg-blue-100 text-blue-800
                                        @elseif($req->status === 'scheduled') bg-purple-100 text-purple-800
                                        @else bg-amber-100 text-amber-800 @endif">
                                        {{ $req->status_label }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('soil.show', $req->id) }}" class="text-[#0c365b] font-bold hover:underline">View Tracking</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500 font-medium">
                                    No soil testing requests submitted yet. Select "Book a Request" to schedule an agronomist visit.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Stacked Cards --}}
            <div class="md:hidden space-y-3">
                @forelse($myRequests as $req)
                    <article class="border border-[#d4e4d0] rounded-xl p-4 bg-[#fafcf7] space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-mono text-xs font-bold text-[#0c365b] tabular-nums">{{ $req->request_number }}</div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $req->farm_name }}</h3>
                                <p class="text-[11px] text-slate-500">{{ $req->district }}, Gujarat</p>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider shrink-0
                                @if($req->status === 'report_available' || $req->status === 'completed') bg-[#eaf4e8] text-[#14532d]
                                @elseif($req->status === 'testing_in_progress' || $req->status === 'sample_collection') bg-blue-100 text-blue-800
                                @elseif($req->status === 'scheduled') bg-purple-100 text-purple-800
                                @else bg-amber-100 text-amber-800 @endif">
                                {{ $req->status_label }}
                            </span>
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-xs border-y border-[#d4e4d0] py-2.5">
                            <div>
                                <dt class="text-[10px] text-slate-500">Area</dt>
                                <dd class="font-bold text-slate-800 tabular-nums">{{ $req->area_acres }} Ac</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-slate-500">Date</dt>
                                <dd class="font-bold text-slate-800 tabular-nums">{{ $req->preferred_date ? $req->preferred_date->format('M d') : 'N/A' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] text-slate-500">Package</dt>
                                <dd class="font-bold text-slate-800 capitalize truncate">{{ str_replace('_', ' ', $req->testing_package) }}</dd>
                            </div>
                        </dl>
                        <a href="{{ route('soil.show', $req->id) }}" class="block text-center py-2 rounded-lg bg-white border border-[#b6d1b0] text-xs font-bold text-[#14532d]">
                            View Tracking
                        </a>
                    </article>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">
                        No soil testing requests submitted yet. Select "Book a Request" to schedule an agronomist visit.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
</div>

@php
    $isSoilDemo = config('app.demo_mode', false) && ! app()->isProduction();
@endphp

{{-- ACCESSIBLE BOOKING MODAL --}}
<div id="booking-modal" role="dialog" aria-modal="true" aria-labelledby="booking-modal-title"
     class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-[#d4e4d0] max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-[#fafcf7]">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#b0511a]">Farmer Sourcing Service</span>
                <h2 id="booking-modal-title" class="text-lg sm:text-xl font-extrabold text-[#14532d] flex items-center gap-2">
                    <x-icon name="microscope" class="w-5 h-5 text-[#15803d]" />
                    <span>Book a Soil Testing Request</span>
                </h2>
            </div>
            <button type="button" onclick="closeBooking()" aria-label="Close booking dialog" class="text-slate-500 hover:text-slate-900 font-bold text-2xl leading-none px-2 py-1 rounded focus-visible:ring-2 focus-visible:ring-[#15803d] cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="{{ route('soil.book') }}" enctype="multipart/form-data" class="overflow-y-auto px-6 py-5 space-y-5">
            @csrf

            @if($errors->any())
                <div role="alert" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                    Please review the highlighted fields and try again.
                </div>
            @endif

            <fieldset class="space-y-3">
                <legend class="text-xs font-extrabold uppercase tracking-wider text-[#14532d] pb-1.5 border-b border-[#d4e4d0] w-full">Farmer &amp; Parcel</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-farmer_name" class="block text-xs font-bold text-slate-700 mb-1">Farmer Name *</label>
                        <input id="input-farmer_name" type="text" name="farmer_name" value="{{ old('farmer_name', $farmer?->name ?? ($isSoilDemo ? 'Suresh Patel' : '')) }}" required @error('farmer_name') aria-invalid="true" aria-describedby="err-farmer_name" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                        @error('farmer_name')<p id="err-farmer_name" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="input-phone" class="block text-xs font-bold text-slate-700 mb-1">Contact Phone *</label>
                        <input id="input-phone" type="text" name="phone" value="{{ old('phone', $farmer?->phone ?? ($isSoilDemo ? '9876543210' : '')) }}" required @error('phone') aria-invalid="true" aria-describedby="err-phone" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900 tabular-nums">
                        @error('phone')<p id="err-phone" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-email" class="block text-xs font-bold text-slate-700 mb-1">Email (Optional)</label>
                        <input id="input-email" type="email" name="email" value="{{ old('email', $farmer?->email ?? '') }}" @error('email') aria-invalid="true" aria-describedby="err-email" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                        @error('email')<p id="err-email" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="input-enrolled_parcel" class="block text-xs font-bold text-slate-700 mb-1">Enrolled Parcel (Optional)</label>
                        <select id="input-enrolled_parcel" onchange="populateParcel(this)" class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                            <option value="">Select Enrolled Farm...</option>
                            @foreach($parcels as $p)
                                <option value="{{ $p->parcel_code }}" data-farm="{{ $p->farm_name }}" data-district="{{ $p->district }}" data-taluka="{{ $p->taluka }}" data-village="{{ $p->village }}" data-area="{{ $p->area_acres }}" data-crop="{{ $p->crop_name }}">
                                    {{ $p->parcel_code }} — {{ $p->farm_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-xs font-extrabold uppercase tracking-wider text-[#14532d] pb-1.5 border-b border-[#d4e4d0] w-full">Farm Location &amp; Area</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-farm_name" class="block text-xs font-bold text-slate-700 mb-1">Farm / Land Name *</label>
                        <input type="text" id="input-farm_name" name="farm_name" value="{{ old('farm_name', $prefill['farm_name'] ?: ($isSoilDemo ? 'Patel Agro Farms (Gondal Cluster)' : '')) }}" required @error('farm_name') aria-invalid="true" aria-describedby="err-farm_name" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                        @error('farm_name')<p id="err-farm_name" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="input-area_acres" class="block text-xs font-bold text-slate-700 mb-1">Land Area (Acres) *</label>
                        <input type="number" step="0.01" id="input-area_acres" name="area_acres" value="{{ old('area_acres', $prefill['area_acres'] ?: ($isSoilDemo ? '4.2' : '')) }}" required @error('area_acres') aria-invalid="true" aria-describedby="err-area_acres" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900 tabular-nums">
                        @error('area_acres')<p id="err-area_acres" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="input-district" class="block text-xs font-bold text-slate-700 mb-1">District *</label>
                        <input type="text" id="input-district" name="district" value="{{ old('district', $prefill['district'] ?: ($isSoilDemo ? 'Rajkot' : '')) }}" required @error('district') aria-invalid="true" aria-describedby="err-district" @enderror class="w-full text-xs font-medium px-3 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                        @error('district')<p id="err-district" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="input-taluka" class="block text-xs font-bold text-slate-700 mb-1">Taluka</label>
                        <input type="text" id="input-taluka" name="taluka" value="{{ old('taluka', $isSoilDemo ? 'Gondal' : '') }}" class="w-full text-xs font-medium px-3 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                    </div>
                    <div>
                        <label for="input-village" class="block text-xs font-bold text-slate-700 mb-1">Village</label>
                        <input type="text" id="input-village" name="village" value="{{ old('village', $isSoilDemo ? 'Gondal' : '') }}" class="w-full text-xs font-medium px-3 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-xs font-extrabold uppercase tracking-wider text-[#14532d] pb-1.5 border-b border-[#d4e4d0] w-full">Test Package &amp; Field Notes</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-testing_package" class="block text-xs font-bold text-slate-700 mb-1">Testing Package *</label>
                        <select name="testing_package" id="input-testing_package" @error('testing_package') aria-invalid="true" aria-describedby="err-testing_package" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                            <option value="standard_npk">Standard NPK &amp; pH (₹350)</option>
                            <option value="comprehensive_micronutrient" selected>Comprehensive Micronutrient (₹750)</option>
                            <option value="soil_health_card">Government Soil Health Card Format (₹450)</option>
                            <option value="salinity_drainage">Salinity &amp; Heavy Soil EC (₹900)</option>
                        </select>
                        @error('testing_package')<p id="err-testing_package" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="input-preferred_date" class="block text-xs font-bold text-slate-700 mb-1">Preferred Date *</label>
                        <input type="date" id="input-preferred_date" name="preferred_date" value="{{ old('preferred_date', now()->addDays(3)->toDateString()) }}" required min="{{ date('Y-m-d') }}" @error('preferred_date') aria-invalid="true" aria-describedby="err-preferred_date" @enderror class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                        @error('preferred_date')<p id="err-preferred_date" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="input-crop" class="block text-xs font-bold text-slate-700 mb-1">Current or Next Planned Crop</label>
                    <input type="text" id="input-crop" name="current_crop" value="{{ old('current_crop', $isSoilDemo ? 'Bt-Cotton' : '') }}" placeholder="e.g. Bt-Cotton, Groundnut, Potato, Wheat" class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">
                </div>
                <div>
                    <label for="input-notes" class="block text-xs font-bold text-slate-700 mb-1">Additional Information / Soil Issues</label>
                    <textarea id="input-notes" name="notes" rows="2" @error('notes') aria-invalid="true" aria-describedby="err-notes" @enderror placeholder="e.g. Noticed yellowing of upper leaves and salt encrustation along drainage furrows..." class="w-full text-xs font-medium px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-900">{{ old('notes') }}</textarea>
                    @error('notes')<p id="err-notes" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="input-attachment" class="block text-xs font-bold text-slate-700 mb-1">Optional Field Photograph or Cadastral Sketch</label>
                    <input type="file" id="input-attachment" name="attachment" accept=".jpg,.jpeg,.png,.pdf" @error('attachment') aria-invalid="true" aria-describedby="err-attachment" @enderror class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#eaf4e8] file:text-[#14532d] hover:file:bg-[#d4e4d0]">
                    @error('attachment')<p id="err-attachment" class="text-[11px] text-rose-700 mt-1">{{ $message }}</p>@enderror
                </div>
            </fieldset>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3 sticky bottom-0 bg-white pb-1">
                <button type="button" onclick="closeBooking()" class="min-h-[40px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-xs transition-colors cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="min-h-[40px] px-6 py-2 bg-[#b0511a] hover:bg-[#9a4617] text-white font-extrabold rounded-lg text-xs transition-colors cursor-pointer">
                    Submit Booking Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let lastBookingTrigger = null;

document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('book') === 'true' || window.location.hash === '#booking-modal' || window.location.hash === '#book') {
        openBooking(null, null);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeBooking();
        }
    });
});

function openBooking(pkg, triggerEl) {
    lastBookingTrigger = triggerEl || document.activeElement;
    if (pkg) {
        document.getElementById('input-testing_package').value = pkg;
    }
    const modal = document.getElementById('booking-modal');
    modal.classList.remove('hidden');
    document.getElementById('input-farmer_name')?.focus();
}

function closeBooking() {
    const modal = document.getElementById('booking-modal');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    if (lastBookingTrigger && typeof lastBookingTrigger.focus === 'function') {
        lastBookingTrigger.focus();
    }
}

function populateParcel(select) {
    const opt = select.options[select.selectedIndex];
    if (opt.value) {
        if (opt.dataset.farm) document.getElementById('input-farm_name').value = opt.dataset.farm;
        if (opt.dataset.district) document.getElementById('input-district').value = opt.dataset.district;
        if (opt.dataset.taluka) document.getElementById('input-taluka').value = opt.dataset.taluka;
        if (opt.dataset.village) document.getElementById('input-village').value = opt.dataset.village;
        if (opt.dataset.area) document.getElementById('input-area_acres').value = opt.dataset.area;
        if (opt.dataset.crop) document.getElementById('input-crop').value = opt.dataset.crop;
    }
}
</script>
@endsection

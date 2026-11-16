@extends('layouts.app')

@section('title', 'Know Your Soil — Diagnostic Testing & Soil Health Cards • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-12 bg-slate-50 min-h-screen">
    <div class="agri-container max-w-7xl">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
            <span>/</span>
            <a href="{{ route('solutions.index') }}" class="hover:text-[#0c365b] transition-colors">Solutions</a>
            <span>/</span>
            <span class="text-slate-400">Farmer Services</span>
            <span>/</span>
            <span class="text-[#0c365b] font-bold">Know Your Soil</span>
        </nav>

        @if(session('success'))
            <div class="mb-8 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm flex items-center justify-between shadow-2xs">
                <div class="flex items-center gap-2 font-medium">
                    <x-icon name="check-circle" class="w-4 h-4 text-emerald-600" />
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold">&times;</button>
            </div>
        @endif

        <!-- Hero Banner: Know Your Soil with Prominent CTA & Cadastral Sampling Image -->
        <div class="bg-gradient-to-br from-[#0c365b] to-[#071f37] text-white rounded-3xl p-6 sm:p-10 lg:p-12 mb-10 shadow-lg relative overflow-hidden">
            <!-- Background Decorative Leaf Graphic -->
            <div class="absolute -right-10 -bottom-10 opacity-10 pointer-events-none">
                <x-icon name="microscope" class="w-96 h-96 text-white" />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center relative z-10">
                <!-- Left: Content & CTA (7 cols) -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md text-[#ff7a00] text-xs font-bold border border-white/10">
                        <x-icon name="microscope" class="w-3.5 h-3.5 text-[#ff7a00]" />
                        <span>Certified Soil Health Diagnostic Protocol</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight">
                        Know Your Soil.<br>
                        <span class="text-[#ff7a00]">Optimise Yield, Save Fertilizer Costs.</span>
                    </h1>

                    <p class="text-slate-300 text-sm sm:text-base leading-relaxed font-normal">
                        Professional GPS-tagged core soil sampling and certified laboratory testing across primary NPK, micronutrients, electrical conductivity, and organic carbon. Get tailored fertilizer recommendations for your exact crop and soil type.
                    </p>

                    <!-- Prominent Button: Book a Request -->
                    <div class="pt-4 flex flex-wrap items-center gap-4">
                        <button type="button" 
                                onclick="document.getElementById('booking-modal').classList.remove('hidden')"
                                class="px-8 py-4 rounded-full bg-[#ff7a00] hover:bg-[#e06c00] text-white font-extrabold text-sm sm:text-base shadow-xl hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center gap-2.5 group">
                            <x-icon name="microscope" class="w-5 h-5 text-white" />
                            <span>Book a Request</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </button>

                        <a href="#packages-section" class="px-6 py-4 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-sm border border-white/20 backdrop-blur-md transition-all">
                            View Testing Packages
                        </a>
                    </div>
                </div>

                <!-- Right: Cadastral GPS Soil Sampling Parcel Image (5 cols) -->
                <div class="lg:col-span-5">
                    <div class="relative rounded-2xl overflow-hidden border border-white/20 shadow-2xl aspect-[16/11] bg-slate-800 group">
                        <img src="{{ asset('images/services/soil_sampling_cadastral.jpg') }}" 
                             alt="Aerial view of agricultural farm parcel with soil moisture and soil classification zones" 
                             width="640" 
                             height="440" 
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out">
                        
                        <!-- Overlay Badge -->
                        <div class="absolute bottom-3 left-3 right-3 bg-slate-900/90 backdrop-blur-md px-3.5 py-2.5 rounded-xl border border-white/10 text-white text-xs flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#00875a] animate-pulse"></span>
                                <span class="font-bold text-white">Soil Classification & Moisture Telemetry</span>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                On-Site Visit
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- How It Works: 4 Step Diagnostic Lifecycle -->
        <div class="mb-12">
            <div class="text-center max-w-2xl mx-auto mb-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b]">Soil Health Card Lifecycle</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">From on-farm GPS sample collection to official digital Soil Health Card</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Step 1 -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs relative">
                    <span class="w-8 h-8 rounded-full bg-[#0c365b] text-white font-bold flex items-center justify-center text-xs mb-3">1</span>
                    <h3 class="text-sm font-bold text-[#0c365b] mb-1">Book Online Request</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Submit your farm acreage, location, and preferred inspection date in under 2 minutes.</p>
                </div>

                <!-- Step 2 -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs relative">
                    <span class="w-8 h-8 rounded-full bg-[#00875a] text-white font-bold flex items-center justify-center text-xs mb-3">2</span>
                    <h3 class="text-sm font-bold text-[#0c365b] mb-1">Field Sample Collection</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Certified agronomist visits your land to collect GPS-logged core samples across multiple points.</p>
                </div>

                <!-- Step 3 -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs relative">
                    <span class="w-8 h-8 rounded-full bg-[#ff7a00] text-white font-bold flex items-center justify-center text-xs mb-3">3</span>
                    <h3 class="text-sm font-bold text-[#0c365b] mb-1">Laboratory Testing</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">NABL-accredited diagnostic analysis for N-P-K, pH, EC, Zinc, Iron, and Organic Carbon content.</p>
                </div>

                <!-- Step 4 -->
                <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs relative">
                    <span class="w-8 h-8 rounded-full bg-purple-700 text-white font-bold flex items-center justify-center text-xs mb-3">4</span>
                    <h3 class="text-sm font-bold text-[#0c365b] mb-1">Digital Report & Advisory</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Receive instant digital Soil Health Card with custom crop nutrient dosage guidance.</p>
                </div>
            </div>
        </div>

        <!-- Testing Packages Section -->
        <div id="packages-section" class="mb-12">
            <div class="text-center max-w-2xl mx-auto mb-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b]">Soil Testing Packages</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Select the comprehensive diagnostic tier matching your crop requirements</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Package 1: Standard NPK -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Basic Protocol</span>
                        <h3 class="text-lg font-black text-[#0c365b]">Standard NPK & pH</h3>
                        <div class="my-4">
                            <span class="text-3xl font-black text-slate-900">₹350</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </div>
                        <ul class="space-y-2 text-xs text-slate-600">
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Soil Reaction (pH level)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Electrical Conductivity (EC / Salinity)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Available Nitrogen (N), Phosphorus (P), Potassium (K)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Organic Carbon Percentage</span>
                            </li>
                        </ul>
                    </div>
                    <button type="button" 
                            onclick="openBooking('standard_npk')"
                            class="mt-6 w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-[#0c365b] font-bold rounded-xl text-xs transition">
                        Select Standard NPK
                    </button>
                </div>

                <!-- Package 2: Comprehensive Micronutrient (Featured) -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border-2 border-[#0c365b] shadow-md flex flex-col justify-between relative">
                    <span class="absolute -top-3 right-6 px-3 py-0.5 rounded-full bg-[#ff7a00] text-white font-extrabold text-[10px] uppercase tracking-wider">
                        Most Popular
                    </span>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#00875a] block mb-1">Complete Panel</span>
                        <h3 class="text-lg font-black text-[#0c365b]">Comprehensive Micronutrient</h3>
                        <div class="my-4">
                            <span class="text-3xl font-black text-[#0c365b]">₹750</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </div>
                        <ul class="space-y-2 text-xs text-slate-600">
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>All Standard NPK & pH parameters</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Zinc (Zn), Iron (Fe), Copper (Cu), Manganese (Mn)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Available Boron (B) & Sulphur (S)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Fertigation & Foliar Dosage Plan</span>
                            </li>
                        </ul>
                    </div>
                    <button type="button" 
                            onclick="openBooking('comprehensive_micronutrient')"
                            class="mt-6 w-full py-2.5 bg-[#0c365b] hover:bg-[#071f37] text-white font-bold rounded-xl text-xs transition shadow-md">
                        Select Comprehensive Panel
                    </button>
                </div>

                <!-- Package 3: Salinity & Drainage -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-1">Specialized Soil</span>
                        <h3 class="text-lg font-black text-[#0c365b]">Salinity & Heavy Soil EC</h3>
                        <div class="my-4">
                            <span class="text-3xl font-black text-slate-900">₹900</span>
                            <span class="text-xs text-slate-500">/ composite sample</span>
                        </div>
                        <ul class="space-y-2 text-xs text-slate-600">
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Sodium Adsorption Ratio (SAR)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Exchangeable Sodium Percentage (ESP)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Calcium Carbonate & Gypsum Requirement</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                                <span>Drainage & Soil Reclamation Protocol</span>
                            </li>
                        </ul>
                    </div>
                    <button type="button" 
                            onclick="openBooking('salinity_drainage')"
                            class="mt-6 w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-[#0c365b] font-bold rounded-xl text-xs transition">
                        Select Salinity Protocol
                    </button>
                </div>
            </div>
        </div>

        <!-- Farmer's Track Request Status Section (Part 2.6) -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0c365b] flex items-center gap-2">
                        <x-icon name="clipboard" class="w-5 h-5 text-[#ff7a00]" />
                        <span>Your Soil Testing Requests</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Real-time status tracking from sample collection to laboratory report</p>
                </div>

                <button type="button" 
                        onclick="document.getElementById('booking-modal').classList.remove('hidden')"
                        class="px-5 py-2.5 bg-[#ff7a00] hover:bg-[#e06c00] text-white font-bold rounded-xl text-xs transition shadow-md flex items-center gap-1.5 shrink-0">
                    <x-icon name="microscope" class="w-4 h-4 text-white" />
                    <span>Book a Request</span>
                </button>
            </div>

            <!-- Requests Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                            <th class="py-3 px-4">Request #</th>
                            <th class="py-3 px-4">Farm / Land</th>
                            <th class="py-3 px-4">Area</th>
                            <th class="py-3 px-4">Package</th>
                            <th class="py-3 px-4">Preferred Date</th>
                            <th class="py-3 px-4">Current Status</th>
                            <th class="py-3 px-4 text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myRequests as $req)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-[#0c365b]">
                                    {{ $req->request_number }}
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-800">
                                    {{ $req->farm_name }}
                                    <span class="text-slate-400 text-[10px] block">{{ $req->district }}, Gujarat</span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-700">
                                    {{ $req->area_acres }} Acres
                                </td>
                                <td class="py-3.5 px-4 text-slate-700 font-medium capitalize">
                                    {{ str_replace('_', ' ', $req->testing_package) }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ $req->preferred_date ? $req->preferred_date->format('M d, Y') : 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                        @if($req->status === 'report_available' || $req->status === 'completed') bg-emerald-100 text-emerald-800
                                        @elseif($req->status === 'testing_in_progress' || $req->status === 'sample_collection') bg-blue-100 text-blue-800
                                        @elseif($req->status === 'scheduled') bg-purple-100 text-purple-800
                                        @else bg-amber-100 text-amber-800 @endif">
                                        {{ $req->status_label }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('soil.show', $req->id) }}" class="text-[#0c365b] font-bold hover:underline">
                                        View Tracking &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400 font-medium">
                                    No soil testing requests submitted yet. Click "Book a Request" to schedule an agronomist visit.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Booking Modal (Part 2.Main Functionality) -->
<div id="booking-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-xl w-full shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#ff7a00]">Farmer Sourcing Service</span>
                <h3 class="text-xl font-bold text-[#0c365b] flex items-center gap-2">
                    <x-icon name="microscope" class="w-5 h-5 text-[#0c365b]" />
                    <span>Book a Soil Testing Request</span>
                </h3>
            </div>
            <button type="button" onclick="document.getElementById('booking-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold text-2xl leading-none">&times;</button>
        </div>

        <form method="POST" action="{{ route('soil.book') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Farmer Name & Phone (Auto-populated from Profile) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Farmer Name *</label>
                    <input type="text" name="farmer_name" value="{{ old('farmer_name', $farmer?->name ?? 'Suresh Patel') }}" required class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Contact Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone', $farmer?->phone ?? '9876543210') }}" required class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
            </div>

            <!-- Email & Enrolled Land Selection -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email (Optional)</label>
                    <input type="email" name="email" value="{{ old('email', $farmer?->email ?? '') }}" class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Enrolled Parcel (Optional)</label>
                    <select onchange="populateParcel(this)" class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                        <option value="">Select Enrolled Farm...</option>
                        @foreach($parcels as $p)
                            <option value="{{ $p->parcel_code }}" data-farm="{{ $p->farm_name }}" data-district="{{ $p->district }}" data-taluka="{{ $p->taluka }}" data-village="{{ $p->village }}" data-area="{{ $p->area_acres }}" data-crop="{{ $p->crop_name }}">
                                {{ $p->parcel_code }} — {{ $p->farm_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Farm Name & Land Area -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Farm / Land Name *</label>
                    <input type="text" id="input-farm_name" name="farm_name" value="{{ old('farm_name', $prefill['farm_name'] ?: 'Patel Agro Farms (Gondal Cluster)') }}" required class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Land Area (Acres) *</label>
                    <input type="number" step="0.1" id="input-area_acres" name="area_acres" value="{{ old('area_acres', $prefill['area_acres'] ?: '4.2') }}" required class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
            </div>

            <!-- Location: District, Taluka, Village -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">District *</label>
                    <input type="text" id="input-district" name="district" value="{{ old('district', $prefill['district'] ?: 'Rajkot') }}" required class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Taluka</label>
                    <input type="text" id="input-taluka" name="taluka" value="{{ old('taluka', 'Gondal') }}" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Village</label>
                    <input type="text" id="input-village" name="village" value="{{ old('village', 'Gondal') }}" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
            </div>

            <!-- Testing Package & Preferred Date -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Testing Package *</label>
                    <select name="testing_package" id="input-testing_package" class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                        <option value="standard_npk">Standard NPK & pH (₹350)</option>
                        <option value="comprehensive_micronutrient" selected>Comprehensive Micronutrient (₹750)</option>
                        <option value="soil_health_card">Government Soil Health Card Format (₹450)</option>
                        <option value="salinity_drainage">Salinity & Heavy Soil EC (₹900)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Preferred Date *</label>
                    <input type="date" name="preferred_date" value="{{ old('preferred_date', now()->addDays(3)->toDateString()) }}" required min="{{ date('Y-m-d') }}" class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
                </div>
            </div>

            <!-- Current / Planned Crop & Notes -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Current or Next Planned Crop</label>
                <input type="text" id="input-crop" name="current_crop" value="{{ old('current_crop', 'Bt-Cotton') }}" placeholder="e.g. Bt-Cotton, Groundnut, Potato, Wheat" class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Additional Information / Soil Issues</label>
                <textarea name="notes" rows="2" placeholder="e.g. Noticed yellowing of upper leaves and salt encrustation along drainage furrows..." class="w-full text-xs font-medium px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900"></textarea>
            </div>

            <!-- Optional Attachment Upload -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Optional Field Photograph or Cadastral Sketch</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#0c365b]/10 file:text-[#0c365b] hover:file:bg-[#0c365b]/20">
            </div>

            <!-- Submit Button -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="button" onclick="document.getElementById('booking-modal').classList.add('hidden')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2.5 bg-[#ff7a00] hover:bg-[#e06c00] text-white font-extrabold rounded-xl text-xs transition shadow-md">
                    Submit Booking Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('book') === 'true' || window.location.hash === '#booking-modal' || window.location.hash === '#book') {
        const modal = document.getElementById('booking-modal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }
});

function openBooking(pkg) {
    if (pkg) {
        document.getElementById('input-testing_package').value = pkg;
    }
    document.getElementById('booking-modal').classList.remove('hidden');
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

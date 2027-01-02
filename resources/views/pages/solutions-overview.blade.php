@extends('layouts.app')

@section('title', 'Three Core Platform Layers & Integrated Solutions • NxTPerson Private Limited')
@section('meta_description', 'Explore NxTPerson Private Limited\'s three core platform layers — Marketplace Layer, Procurement Operations Layer, and Intelligence Layer — alongside integrated farmer agronomic services.')

@section('content')
<div class="bg-slate-50 text-slate-900 antialiased selection:bg-emerald-100 selection:text-emerald-900 min-h-screen">

    <!-- Top Breadcrumb & Corporate Header -->
    <header class="border-b border-slate-200/80 bg-white py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-slate-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-[#0c365b] font-bold">Solutions Architecture</span>
                </nav>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-[#007a51] border border-emerald-200 text-xs font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                    <span>Three Core Platform Layers</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="py-12 sm:py-16 bg-white border-b border-slate-200/80">
        <div class="agri-container">
            <div class="max-w-3xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#007a51] bg-emerald-50 px-3.5 py-1 rounded-full border border-emerald-200">
                    Platform Architecture
                </span>
                <h1 class="text-3xl sm:text-5xl font-black text-[#0c365b] tracking-tight leading-tight">
                    Three Functional Layers of the Integrated Agri-Ecosystem
                </h1>
                <p class="text-base sm:text-lg text-slate-600 leading-relaxed font-normal">
                    NxTPerson Private Limited organizes its agricultural technology platform into three distinct, interconnected layers designed to connect farmers, FPOs, suppliers, and institutional buyers — from discovery to physical fulfillment and data-driven intelligence.
                </p>
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="#platform-layers" class="px-6 py-3 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-md hover:shadow-lg hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center gap-2">
                        <span>Explore Three Platform Layers</span>
                        <span>&darr;</span>
                    </a>
                    <a href="#farmer-services-section" class="px-6 py-3 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] border border-slate-300 hover:border-[#0c365b] font-bold text-sm shadow-xs transition-colors flex items-center gap-2">
                        <x-icon name="leaf" class="w-4 h-4 text-[#007a51]" />
                        <span>Integrated Farmer Services</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Visual Conceptual Flow Banner: Marketplace -> Procurement Operations -> Intelligence -->
    <section class="py-10 bg-[#0c365b] text-white border-b border-[#071f37]">
        <div class="agri-container">
            <div class="text-center max-w-2xl mx-auto mb-8">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">End-to-End Architectural Flow</span>
                <h2 class="text-xl sm:text-2xl font-black mt-1">Interconnected Platform Synergy</h2>
                <p class="text-xs text-slate-300 mt-1">Commercial sourcing drives operations, while continuous intelligence powers decisions across all layers.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                <!-- Layer 1 Node -->
                <div class="p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 text-center space-y-2 relative">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/20 flex items-center justify-center text-white">
                        <x-icon name="shopping-cart" class="nxi-plain w-6 h-6" />
                    </div>
                    <h3 class="text-lg font-black">Marketplace Layer</h3>
                    <p class="text-xs text-slate-200">Catalog discovery, supplier matchmaking, RFQs, negotiation & trading</p>
                </div>

                <!-- Layer 2 Node -->
                <div class="p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 text-center space-y-2 relative">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/20 flex items-center justify-center text-white">
                        <x-icon name="truck" class="nxi-plain w-6 h-6" />
                    </div>
                    <h3 class="text-lg font-black">Procurement Operations</h3>
                    <p class="text-xs text-slate-200">Purchase orders, optical QA, weighbridge audits, logistics & fulfillment</p>
                </div>

                <!-- Layer 3 Node -->
                <div class="p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/20 text-center space-y-2 relative">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/20 flex items-center justify-center text-white">
                        <x-icon name="satellite" class="nxi-plain w-6 h-6" />
                    </div>
                    <h3 class="text-lg font-black">Intelligence Layer</h3>
                    <p class="text-xs text-slate-200">AI diagnostics, Sentinel-2 land mapping, soil telemetry & price forecasting</p>
                </div>
            </div>
        </div>
    </section>

    <!-- PART 4: THREE CORE PLATFORM LAYERS DETAILED BREAKDOWN -->
    <x-section-bar :items="[
        'layer-marketplace' => __('sections.marketplace'),
        'layer-procurement' => __('sections.procurement'),
        'layer-intelligence' => __('sections.intelligence'),
        'farmer-services-section' => __('sections.farmer_tools'),
    ]" />

    <section id="platform-layers" class="py-16 bg-slate-50 border-b border-slate-200/80">
        <div class="agri-container space-y-12">
            
            <!-- LAYER 1: MARKETPLACE LAYER -->
            <div id="layer-marketplace" class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/90 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-8">
                    <div class="max-w-2xl space-y-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-900">
                            <x-icon name="shopping-cart" class="w-4 h-4 text-blue-700" />
                            <span>Platform Layer</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-[#0c365b] tracking-tight">
                            Marketplace Layer
                        </h2>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed font-normal">
                            <strong>Purpose:</strong> Product discovery, supplier discovery, RFQs, quotations, and commercial transactions. Connecting input manufacturers with farmers and produce aggregators with institutional offtakers.
                        </p>

                        <!-- Core Capabilities Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Product Discovery & Catalog</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Certified seeds, crop nutrition, protection, and agricultural equipment.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Supplier & Farmer Profiles</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Verified identity, cadastral acreage, verified ratings, and reputation scores.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>RFQ & Quotation Engine</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Transparent bulk requirement posting, commercial bidding, and price comparison.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Order Management & Reservations</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Produce lot reservation, stock lock-in, and purchase order generation.</p>
                            </div>
                        </div>

                        <div class="pt-4 flex flex-wrap gap-3">
                            <a href="{{ route('buyer.marketplace') }}" class="px-5 py-2.5 bg-[#0c365b] hover:bg-[#071f37] text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center gap-2">
                                <span>Browse Produce Marketplace</span>
                                <span>&rarr;</span>
                            </a>
                            <a href="{{ route('products.index') }}" class="px-5 py-2.5 bg-white border border-slate-300 hover:border-[#0c365b] text-slate-800 font-bold rounded-xl text-xs transition">
                                Input Products Catalog
                            </a>
                        </div>
                    </div>

                    <div class="w-full lg:w-72 p-6 rounded-3xl bg-blue-50/60 border border-blue-200 space-y-4 shrink-0">
                        <span class="text-xs font-bold text-blue-900 uppercase tracking-wider block">Operational Status</span>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Input Marketplace:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Produce Trading:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Buyer RFQ Engine:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LAYER 2: PROCUREMENT OPERATIONS LAYER -->
            <div id="layer-procurement" class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/90 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-8">
                    <div class="max-w-2xl space-y-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                            <x-icon name="truck" class="w-4 h-4 text-amber-700" />
                            <span>Platform Layer</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-[#0c365b] tracking-tight">
                            Procurement Operations Layer
                        </h2>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed font-normal">
                            <strong>Purpose:</strong> Manage the operational lifecycle after sourcing and purchasing. Providing physical accountability across weighing, quality inspection, logistics, dispatch, and financial settlements.
                        </p>

                        <!-- Core Capabilities Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Purchase Orders & Lifecycle</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Tracking from PO generation to weighbridge intake and final delivery confirmation.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Farm-Gate Quality Inspection</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">AI computer-vision optical assessment, defect analysis, and Grade-A/B/C certification.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>FPO Gate Operations & Weighbridge</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Digital weighment slips, moisture testing, dock intake, and batch inventory posting.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Logistics & Delivery Evidence</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Transporter assignment, vehicle GPS tracking, reefer temperature, and digital PODs.</p>
                            </div>
                        </div>

                        <div class="pt-4 flex flex-wrap gap-3">
                            <a href="{{ route('solutions.quality-grading') }}" class="px-5 py-2.5 bg-[#0c365b] hover:bg-[#071f37] text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center gap-2">
                                <span>Quality Grading Blueprint</span>
                                <span>&rarr;</span>
                            </a>
                            @if(! auth()->check() || auth()->user()->hasRole('buyer'))
                            <a href="{{ route('buyer.dashboard') }}" class="px-5 py-2.5 bg-white border border-slate-300 hover:border-[#0c365b] text-slate-800 font-bold rounded-xl text-xs transition">
                                Buyer Operations Dashboard
                            </a>
                            @endif
                        </div>
                    </div>

                    <div class="w-full lg:w-72 p-6 rounded-3xl bg-amber-50/60 border border-amber-200 space-y-4 shrink-0">
                        <span class="text-xs font-bold text-amber-900 uppercase tracking-wider block">Operational Status</span>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">AI Visual Grading:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">FPO Gate Operations:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Cold-Chain Telemetry:</span>
                                <span class="font-bold text-slate-500">Planned Integration</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LAYER 3: INTELLIGENCE LAYER -->
            <div id="layer-intelligence" class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/90 shadow-xs">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-8">
                    <div class="max-w-2xl space-y-4">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-900">
                            <x-icon name="satellite" class="w-4 h-4 text-purple-700" />
                            <span>Platform Layer</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-[#0c365b] tracking-tight">
                            Intelligence Layer
                        </h2>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed font-normal">
                            <strong>Purpose:</strong> Provide data-driven intelligence and predictive decision support. Integrating Sentinel-2 orbital imagery, ground weather sensors, computer vision, and soil laboratory analytics across all platform participants.
                        </p>

                        <!-- Core Capabilities Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Satellite Land Mapping & NDVI</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Copernicus Sentinel-2 10m radiometry, cadastral boundaries, and biomass vigor monitoring.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Soil Diagnostic Intelligence</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Core laboratory testing, NPK & micronutrient deficiencies, and tailored dosage recommendations.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>AI Crop Health & Disease Scanner</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Instant photo diagnostics for foliar pathogens, vector pests, and agronomist escalation.</p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-2">
                                    <x-icon name="check" class="w-3.5 h-3.5 text-emerald-700" />
                                    <span>Market Price Forecasting</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">APMC historical price trend analytics and predictive harvest realization benchmarks.</p>
                            </div>
                        </div>

                        <div class="pt-4 flex flex-wrap gap-3">
                            <a href="{{ route('satellite.index') }}" class="px-5 py-2.5 bg-[#0c365b] hover:bg-[#071f37] text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center gap-2">
                                <span>Satellite Land Mapping</span>
                                <span>&rarr;</span>
                            </a>
                            <a href="{{ route('soil.index') }}" class="px-5 py-2.5 bg-[#00875a] hover:bg-emerald-800 text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center gap-2">
                                <x-icon name="microscope" class="w-3.5 h-3.5 text-white" />
                                <span>Know Your Soil Diagnostic</span>
                            </a>
                        </div>
                    </div>

                    <div class="w-full lg:w-72 p-6 rounded-3xl bg-purple-50/60 border border-purple-200 space-y-4 shrink-0">
                        <span class="text-xs font-bold text-purple-900 uppercase tracking-wider block">Operational Status</span>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Satellite Cadastral Maps:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Know Your Soil:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Disease Diagnostics:</span>
                                <span class="font-bold text-emerald-700">Live</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- PART 6: INTEGRATED FARMER SERVICES (MOVED INTO SOLUTIONS) -->
    <section id="farmer-services-section" class="py-16 bg-white border-b border-slate-200/80">
        <div class="agri-container">
            <div class="max-w-3xl mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-[#007a51] bg-emerald-50 px-3.5 py-1 rounded-full border border-emerald-200">
                    Farmer Enablement
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight mt-3 mb-2">
                    Integrated Farmer Services &amp; Agronomic Tools
                </h2>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed font-normal">
                    Comprehensive digital and agronomic services integrated directly into the NxTPerson solutions suite, empowering farmers from soil testing and disease diagnostics to transparent farm-gate produce sales.
                </p>
            </div>

            <!-- 7-Card Integrated Services Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Service 1: Know Your Soil (Featured with Book a Request) -->
                <div class="bg-gradient-to-br from-amber-50/50 to-orange-50/50 rounded-3xl p-6 border-2 border-[#ff7a00] shadow-sm flex flex-col justify-between group">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-[#c2410c] text-white flex items-center justify-center">
                                <x-icon name="microscope" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#c2410c] text-white">
                                Diagnostic
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">Know Your Soil</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            GPS-logged on-farm core soil testing and certified laboratory analysis for NPK, micronutrients, EC, and Soil Health Cards.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-amber-200/60 flex items-center justify-between">
                        <a href="{{ route('soil.index') }}" class="px-4 py-2 bg-[#c2410c] hover:bg-[#e06c00] text-white font-bold rounded-xl text-xs transition shadow-xs flex items-center gap-1.5">
                            <x-icon name="microscope" class="w-3.5 h-3.5 text-white" />
                            <span>Book a Request &rarr;</span>
                        </a>
                        <span class="text-[11px] font-bold text-slate-500">From ₹350</span>
                    </div>
                </div>

                <!-- Service 2: Satellite Land Mapping -->
                <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200 shadow-2xs flex flex-col justify-between group hover:border-[#0c365b] transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-[#0c365b] text-white flex items-center justify-center">
                                <x-icon name="satellite" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-200 text-slate-700">
                                Sentinel-2
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">Satellite Land Mapping</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Interactive cadastral parcel boundary visualization, NDVI vegetation health indices, and canopy water stress monitoring.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-200">
                        <a href="{{ route('satellite.index') }}" class="text-xs font-bold text-[#0c365b] hover:underline flex items-center gap-1">
                            <span>View Interactive Satellite Maps</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Service 3: AI Crop Advisory & Scanner -->
                <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200 shadow-2xs flex flex-col justify-between group hover:border-[#0c365b] transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-[#00875a] text-white flex items-center justify-center">
                                <x-icon name="camera" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">
                                AI Vision
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">AI Advisory & Disease Scanner</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Instant visual disease diagnostics via smartphone photo, localized management protocols, and expert agronomist review.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-200">
                        <a href="{{ route('farmer.advisory') }}" class="text-xs font-bold text-[#0c365b] hover:underline flex items-center gap-1">
                            <span>Open Disease Scanner</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Service 4: APMC Mandi Rates -->
                <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200 shadow-2xs flex flex-col justify-between group hover:border-[#0c365b] transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-slate-700 text-white flex items-center justify-center">
                                <x-icon name="trending-up" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-200 text-slate-700">
                                Real-Time
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">APMC Mandi Rates</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Live commodity prices across major Gujarat market yards including Rajkot, Gondal, Anand, Surat, and Deesa.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-200">
                        <a href="{{ route('mandi.index') }}" class="text-xs font-bold text-[#0c365b] hover:underline flex items-center gap-1">
                            <span>Check Mandi Prices</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Service 5: Hyper-Local Weather Advisory -->
                <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200 shadow-2xs flex flex-col justify-between group hover:border-[#0c365b] transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-sky-700 text-white flex items-center justify-center">
                                <x-icon name="cloud-sun" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-100 text-sky-800">
                                Telemetry
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">Weather & Irrigation Advisory</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Hyper-local micro-climate telemetry, 7-day rainfall forecasts, and agricultural spray window recommendations.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-200">
                        <a href="{{ route('weather.index') }}" class="text-xs font-bold text-[#0c365b] hover:underline flex items-center gap-1">
                            <span>View Weather Forecast</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Service 6: Agri-Input Products Directory -->
                <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200 shadow-2xs flex flex-col justify-between group hover:border-[#0c365b] transition-all">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-700 text-white flex items-center justify-center">
                                <x-icon name="box" class="w-6 h-6 text-white" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-100 text-indigo-800">
                                Certified
                            </span>
                        </div>
                        <h3 class="text-base sm:text-lg font-black text-[#0c365b] mb-2">Agri-Inputs & Local Dealers</h3>
                        <p class="text-xs text-slate-600 leading-relaxed mb-4">
                            Directory of verified agricultural input manufacturers and authorized local distributors searchable by 6-digit pincode.
                        </p>
                    </div>
                    <div class="pt-4 border-t border-slate-200">
                        <a href="{{ route('products.index') }}" class="text-xs font-bold text-[#0c365b] hover:underline flex items-center gap-1">
                            <span>Browse Input Catalog</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

</div>
@endsection

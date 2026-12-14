@extends('layouts.app')

@section('title', 'Farmer Services - Nxtperson Farmer App')
@section('meta_description', 'Nxtperson Farmer App: Your Complete Farm-to-Market Agriculture Solution. Soil testing, farm tagging, weather alerts, advisory, and market linkages.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-stone-500">Industry Service</span>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Farmer Services</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Farmer Focus • Mobile App</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO - YOUR COMPLETE FARM-TO-MARKET SOLUTION -->
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200/80">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <!-- Left Content -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100/70 text-emerald-900 text-xs font-bold tracking-wide uppercase">
                        <x-icon name="smartphone" class="w-4 h-4 text-emerald-800" />
                        <span>Nxtperson Farmer App</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.12]">
                        YOUR COMPLETE<br>
                        <span class="text-[#00875a]">FARM-TO-MARKET</span><br>
                        AGRICULTURE SOLUTION
                    </h1>

                    <p class="text-lg sm:text-xl font-bold text-[#0c365b] tracking-tight">
                        From Seed to Market – Empowering Every Stage of Farming.
                    </p>

                    <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                        The Nxtperson Farmer App empowers farmers with integrated, technology-driven agricultural services throughout the crop lifecycle. From soil health and crop planning to resource management, risk protection, and market access, we help farmers make informed decisions, improve productivity, reduce cultivation costs, and enhance profitability.
                    </p>

                    <!-- CTAs -->
                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a href="{{ route('download-app') }}" class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm sm:text-base shadow-md hover:shadow-lg transition-all">
                            <x-icon name="smartphone" class="w-5 h-5 text-white" />
                            <span>Get Nxtperson Kisan App</span>
                            <span>→</span>
                        </a>

                        <a href="{{ route('farmer.dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm sm:text-base border border-slate-300 hover:border-[#0c365b] shadow-2xs transition-all">
                            <span>Open Web Farmer Portal</span>
                        </a>
                    </div>
                </div>

                <!-- Right Visual: High-Impact Farmer App Showcase -->
                <div class="lg:col-span-5">
                    <div class="relative bg-gradient-to-tr from-emerald-900 to-[#0c365b] rounded-3xl p-6 sm:p-8 text-white shadow-2xl space-y-6">
                        <div class="flex items-center justify-between pb-4 border-b border-emerald-800/80">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Official Mobile App</span>
                                <h3 class="text-xl font-black text-white">Nxtperson Kisan</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#00875a] text-white text-xs font-bold">Android & PWA</span>
                        </div>

                        <!-- App Highlights List -->
                        <div class="space-y-3 text-xs sm:text-sm text-emerald-100">
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-6 rounded-full bg-[#00875a]/50 text-white flex items-center justify-center shrink-0">✓</span>
                                <span>Real-time APMC Mandi rates across Gujarat</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-6 rounded-full bg-[#00875a]/50 text-white flex items-center justify-center shrink-0">✓</span>
                                <span>Scientific soil health reports & fertilizer advice</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-6 rounded-full bg-[#00875a]/50 text-white flex items-center justify-center shrink-0">✓</span>
                                <span>Photo-based crop disease scanner & agronomist help</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-6 rounded-full bg-[#00875a]/50 text-white flex items-center justify-center shrink-0">✓</span>
                                <span>Multilingual support: English, Hindi, Gujarati</span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-emerald-800/80 flex items-center justify-between">
                            <span class="text-xs text-emerald-200">Free download for registered farmers</span>
                            <a href="{{ route('download-app') }}" class="text-xs font-extrabold text-[#34d399] hover:underline">Download Now →</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: KEY FARMER METRICS & IMPACT -->
    <section class="py-12 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-6 text-center">
                <!-- 1 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#0c365b]">500+</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">Active Registered Farmers</div>
                </div>
                <!-- 2 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#00875a]">300 Hrs/Mo</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">Advisory for Farmers</div>
                </div>
                <!-- 3 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#0c365b]">3+</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">App Languages</div>
                </div>
                <!-- 4 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#00875a]">5+</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">Digitised Crop Chains</div>
                </div>
                <!-- 5 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#0c365b]">156</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">One-Stop Centres</div>
                </div>
                <!-- 6 -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                    <div class="text-2xl sm:text-3xl font-black text-[#00875a]">50 Acre</div>
                    <div class="text-xs font-bold text-slate-700 mt-1">Estimated Acreage</div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: THE NINE COMPREHENSIVE FARMER SERVICES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Complete Support Lifecycle
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    The 9 Core Farmer Services
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Comprehensive tools designed to guide every stage from pre-sowing soil preparation to final mandi sales.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- 01. Soil Testing -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 01</span>
                        <div class="h-10 w-10 rounded-xl bg-emerald-100 text-[#00875a] flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">01. Soil Testing</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Understand your soil health through scientific soil testing. Get insights into soil nutrients, pH levels, and deficiencies with recommendations for balanced fertilizer application and improved soil fertility.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('soil.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Book Soil Testing Request</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 02. Farm Tagging -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 02</span>
                        <div class="h-10 w-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="map-pin" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">02. Farm Tagging</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Digitally map and tag your farmland to create a unique farm identity. Maintain farm-specific records, monitor crop activities, and enable better traceability, planning, and data-driven farm management.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('satellite.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>View Satellite Farm Mapping</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 03. Weather Alerts -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 03</span>
                        <div class="h-10 w-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="cloud-sun" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">03. Weather Alerts</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Stay informed with location-based weather forecasts and timely alerts for rainfall, temperature, storms, and other climate conditions. Plan farming activities proactively and reduce weather-related crop risks.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('weather.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Check Zone Weather Forecast</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 04. Access to Quality Inputs -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 04</span>
                        <div class="h-10 w-10 rounded-xl bg-emerald-100 text-[#00875a] flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="store" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">04. Access to Quality Inputs</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Access quality seeds, fertilizers, pesticides, and other agricultural inputs through a connected supplier network. Compare available products, make informed purchasing decisions, and procure inputs conveniently at competitive prices.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Browse Input Directory</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 05. Agri Advisor -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 05</span>
                        <div class="h-10 w-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">05. Agri Advisor</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Get expert agricultural guidance and crop-specific recommendations throughout the farming cycle. Receive support on crop selection, cultivation practices, pest and disease management, nutrient management, and productivity improvement.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('advisory.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Diagnose Crop Diseases</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- 06. Resource Management Services -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 06</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="cpu" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">06. Resource Management Services</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Optimise the use of water, labour, machinery, and other farming resources through efficient planning and management. Improve resource utilisation, minimise operational wastage, and reduce overall cultivation costs.
                    </p>
                </div>

                <!-- 07. Crop Insurance -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 07</span>
                        <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="shield-check" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">07. Crop Insurance</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Access crop insurance information and support to help protect your farming investment against eligible crop losses caused by unforeseen events. Get assistance in understanding insurance options, enrolment, and claim-related processes.
                    </p>
                </div>

                <!-- 08. Carbon Credit -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 08</span>
                        <div class="h-10 w-10 rounded-xl bg-emerald-100 text-[#00875a] flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">08. Carbon Credit</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Explore opportunities to participate in carbon credit programmes through sustainable farming practices. Support activities such as improved soil management and efficient resource utilisation, with guidance on eligibility, monitoring, and carbon project participation.
                    </p>
                </div>

                <!-- 09. Mandi Rates & Market Linkages -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-lg transition-all space-y-4 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#00875a] uppercase tracking-wider bg-emerald-100/70 px-2.5 py-0.5 rounded-full">Service 09</span>
                        <div class="h-10 w-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <x-icon name="trending-up" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">09. Mandi Rates & Market Linkages</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Access updated mandi prices and market information to make informed selling decisions. Connect with FPOs, traders, institutional buyers, and exporters to explore better market opportunities, improve price transparency, and expand your market reach.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('mandi.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Check Live Mandi Prices</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

@extends('layouts.app')

@section('title', 'For Agripreneurs (FPOs, APMCs, Aggregators, Traders) - Nxtperson')
@section('meta_description', 'Nxtperson Agripreneur Services: Sourcing, Assay Testing, AI Quality Assessment, Automated Sorting & Grading, Quality Certification, and B2B Marketplace.')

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
                    <span class="text-stone-500">Agriculture</span>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Agripreneur Services</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-50 text-teal-800 border border-teal-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>FPO • APMC • Aggregators • Traders</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200/80">
        <div class="agri-container">
            <div class="max-w-4xl space-y-5">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-teal-100/70 text-teal-900 text-xs font-bold tracking-wide uppercase">
                    <x-icon name="users" class="w-4 h-4 text-teal-800" />
                    <span>For Agripreneurs</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Empowering FPOs, APMC Aggregators<br>
                    <span class="text-[#00875a]">& Agricultural Traders</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Nxtperson provides agripreneurs with digital grading, testing, aggregation, and market linkage infrastructure to transform rural commodity aggregation into standardized, institutional-grade commercial trade.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('fpo.dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm shadow-md transition-all">
                        <span>Access FPO Cooperative Portal</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm border border-slate-300 shadow-2xs transition-all">
                        <span>Explore B2B Marketplace</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: THE SIX AGRIPRENEUR SERVICES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-teal-800 bg-teal-100/70 px-3.5 py-1 rounded-full">
                    Operational Capabilities
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Agripreneur Service Portfolio
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Six core services engineered for commodity aggregators, farmer producer organizations, and traders.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- 01. Agricultural Sourcing -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">01</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="truck" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">01. Agricultural Sourcing</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Connect with farmers, FPOs, aggregators, and suppliers to source agricultural commodities based on buyer requirements, quantity, location, and quality specifications.
                    </p>
                </div>

                <!-- 02. Assay & Scientific Testing -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">02</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">02. Assay & Scientific Testing</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Facilitate laboratory and field-based testing to evaluate essential quality parameters such as moisture, purity, foreign matter, and other crop-specific specifications.
                    </p>
                </div>

                <!-- 03. AI-Powered Quality Assessment -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">03</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="camera" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">03. AI-Powered Quality Assessment</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Leverage computer vision and AI technology to inspect agricultural produce, identify visible defects, assess physical characteristics, and support consistent quality evaluation.
                    </p>
                </div>

                <!-- 04. Automated Sorting & Grading -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">04</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="layers" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">04. Automated Sorting & Grading</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Classify agricultural commodities into standardised quality grades based on defined parameters. Improve consistency, minimise manual inspection dependency, and enhance market readiness.
                    </p>
                </div>

                <!-- 05. Quality Audit & Certification -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">05</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="shield-check" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">05. Quality Audit & Certification</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Generate digital quality assessment reports and audit documentation with traceable inspection records. Support buyer confidence through transparent quality information and applicable testing standards.
                    </p>
                </div>

                <!-- 06. B2B Marketplace & Market Linkages -->
                <div class="p-7 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-teal-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-teal-800 uppercase tracking-wider bg-teal-100 px-2.5 py-0.5 rounded-full">06</span>
                        <div class="h-10 w-10 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center">
                            <x-icon name="shopping-cart" class="w-5 h-5" />
                        </div>
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">06. B2B Marketplace & Market Linkages</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Connect quality-assessed agricultural produce with institutional buyers, processors, traders, and exporters. Facilitate transparent transactions, sourcing opportunities, and wider market access.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#00875a] hover:underline">
                            <span>Open B2B Marketplace</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

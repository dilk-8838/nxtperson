@extends('layouts.app')

@section('title', 'For Agripreneurs (FPOs, APMCs, Aggregators, Traders) - Nxtperson')
@section('meta_description', 'Nxtperson Agripreneur Services: Sourcing, Assay Testing, AI Quality Assessment, Automated Sorting & Grading, Quality Certification, and B2B Marketplace.')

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
                    <span class="text-[#14532d] font-bold">Agripreneur Services</span>
                </nav>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#15803d]"></span>
                    <span>FPO · APMC · Aggregators · Traders</span>
                </span>
            </div>
        </div>
    </header>

    {{-- SECTION 1: ASYMMETRIC HERO SPLIT WITH PIPELINE NAVIGATION --}}
    <section class="relative py-12 sm:py-16 lg:py-20 bg-[#eaf4e8] pattern-agri-contours border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white text-[#14532d] border border-[#b6d1b0] text-xs font-bold tracking-wide uppercase">
                        <x-icon name="users" class="w-4 h-4 text-[#15803d]" />
                        <span>For Agripreneurs</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#14532d] tracking-tight leading-[1.12]">
                        Empowering FPOs, APMC Aggregators<br>
                        <span class="text-[#15803d]">&amp; Agricultural Traders</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#3f5a47] leading-relaxed max-w-2xl">
                        Digital grading, testing, aggregation, and market linkage infrastructure designed to move rural commodity lots into standardized, institutional-grade commercial trade.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('fpo.dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                            <span>Access FPO Cooperative Portal</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-white hover:bg-[#fafcf7] text-[#14532d] font-bold text-sm border border-[#b6d1b0] transition-colors">
                            <span>Explore B2B Marketplace</span>
                        </a>
                    </div>
                </div>

                {{-- Right: 4-Stage Pipeline Jump Rail --}}
                <nav aria-label="Aggregation pipeline stages" class="lg:col-span-5 bg-white border border-[#d4e4d0] rounded-xl p-5 sm:p-6">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#15803d] pb-3 border-b border-[#d4e4d0]">
                        4-Stage Aggregation Pipeline
                    </p>
                    <ol class="divide-y divide-[#d4e4d0] text-sm">
                        <li>
                            <a href="#stage-intake" class="py-3 flex items-center justify-between gap-3 hover:text-[#15803d] transition-colors">
                                <span class="font-bold text-[#14532d] inline-flex items-center gap-2.5"><span class="h-8 w-8 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="truck" class="w-4 h-4" /></span>Sourcing &amp; Intake</span>
                                <span class="text-xs text-slate-500">Farm &amp; FPO Lots</span>
                            </a>
                        </li>
                        <li>
                            <a href="#stage-quality" class="py-3 flex items-center justify-between gap-3 hover:text-[#15803d] transition-colors">
                                <span class="font-bold text-[#14532d] inline-flex items-center gap-2.5"><span class="h-8 w-8 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="microscope" class="w-4 h-4" /></span>Testing, AI &amp; Grading</span>
                                <span class="text-xs text-slate-500">Quality Pipeline</span>
                            </a>
                        </li>
                        <li>
                            <a href="#stage-audit" class="py-3 flex items-center justify-between gap-3 hover:text-[#15803d] transition-colors">
                                <span class="font-bold text-[#14532d] inline-flex items-center gap-2.5"><span class="h-8 w-8 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="shield-check" class="w-4 h-4" /></span>Audit &amp; Certification</span>
                                <span class="text-xs text-slate-500">Traceable Reports</span>
                            </a>
                        </li>
                        <li>
                            <a href="#stage-market" class="py-3 flex items-center justify-between gap-3 hover:text-[#15803d] transition-colors">
                                <span class="font-bold text-[#14532d] inline-flex items-center gap-2.5"><span class="h-8 w-8 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="shopping-cart" class="w-4 h-4" /></span>B2B Market Linkages</span>
                                <span class="text-xs text-slate-500">Institutional Exit</span>
                            </a>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </section>

    {{-- SECTION 2: STAKEHOLDER SCOPE LEDGER --}}
    <section class="bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-[#d4e4d0] py-6">
                <div class="px-4 py-2 space-y-1">
                    <h2 class="text-sm font-extrabold text-[#14532d]">FPOs</h2>
                    <p class="text-xs text-slate-600">Member lot aggregation, quality records &amp; buyer readiness</p>
                </div>
                <div class="px-4 py-2 space-y-1">
                    <h2 class="text-sm font-extrabold text-[#14532d]">APMC Yards</h2>
                    <p class="text-xs text-slate-600">Assaying, defect screening &amp; standardized grading</p>
                </div>
                <div class="px-4 py-2 space-y-1">
                    <h2 class="text-sm font-extrabold text-[#14532d]">Aggregators</h2>
                    <p class="text-xs text-slate-600">Multi-cluster sourcing, sorting &amp; batch certification</p>
                </div>
                <div class="px-4 py-2 space-y-1">
                    <h2 class="text-sm font-extrabold text-[#14532d]">Traders</h2>
                    <p class="text-xs text-slate-600">Quality-verified procurement &amp; B2B trade linkage</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: PROCESS-BASED VALUE CHAIN (REPLACES REPETITIVE 3x2 CARD GRID) --}}
    <x-section-bar :items="[
        'stage-intake' => __('sections.sourcing'),
        'stage-quality' => __('sections.grading'),
        'stage-audit' => __('sections.audit'),
        'stage-market' => __('sections.linkages'),
    ]" />

    <section class="py-16 sm:py-20 bg-[#fafcf7]">
        <div class="agri-container space-y-14">

            {{-- STAGE 1: INTAKE (01. Agricultural Sourcing) --}}
            <article id="stage-intake" class="bg-white border border-[#d4e4d0] rounded-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch">
                <div class="lg:col-span-7 p-6 sm:p-10 space-y-4 flex flex-col justify-center">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0">
                            <x-icon name="truck" class="w-5 h-5" />
                        </span>
                        <span class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d] tabular-nums">Intake</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                        Agricultural Sourcing
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl">
                        Connect with farmers, FPOs, aggregators, and suppliers to source agricultural commodities based on buyer requirements, quantity, location, and quality specifications.
                    </p>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 text-xs sm:text-sm text-[#3f5a47]">
                        <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-[#15803d]"></span>Lot-level quantity &amp; location capture</li>
                        <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-[#15803d]"></span>Aligned to institutional buyer specs</li>
                    </ul>
                </div>
                <div class="lg:col-span-5 bg-[#eaf4e8] min-h-[240px]">
                    <img src="{{ asset('images/generated/hero-agriculture.webp') }}"
                         alt="Agricultural commodity sourcing and harvest aggregation"
                         width="1344"
                         height="756"
                         loading="lazy"
                         decoding="async"
                         class="w-full h-full object-cover">
                </div>
            </article>

            {{-- STAGE 2: QUALITY PIPELINE (02 -> 03 -> 04 CONNECTED ROW) --}}
            <div id="stage-quality" class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Processing &amp; Standardization</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                            From Raw Lot to Standardized Grade
                        </h2>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600">Sequential quality checks before lot certification.</p>
                </div>

                <div class="bg-white border border-[#d4e4d0] rounded-xl overflow-hidden grid grid-cols-1 lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-[#d4e4d0]">
                    {{-- 02. Assay & Scientific Testing --}}
                    <article class="p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="h-11 w-11 rounded-xl bg-teal-50 text-teal-800 flex items-center justify-center"><x-icon name="microscope" class="w-5 h-5" /></span>
                            <x-icon name="arrow-right" class="hidden lg:block w-5 h-5 text-slate-300" />
                        </div>
                        <h3 class="text-xl font-extrabold text-[#0c365b]">Assay &amp; Scientific Testing</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Facilitate laboratory and field-based testing to evaluate essential quality parameters such as moisture, purity, foreign matter, and other crop-specific specifications.
                        </p>
                    </article>

                    {{-- 03. AI-Powered Quality Assessment --}}
                    <article class="p-6 sm:p-8 space-y-4 bg-[#fafcf7]">
                        <div class="flex items-center justify-between">
                            <span class="h-11 w-11 rounded-xl bg-[#eaf4e8] text-[#14532d] flex items-center justify-center"><x-icon name="camera" class="w-5 h-5" /></span>
                            <x-icon name="arrow-right" class="hidden lg:block w-5 h-5 text-slate-300" />
                        </div>
                        <h3 class="text-xl font-extrabold text-[#0c365b]">AI-Powered Quality Assessment</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Leverage computer vision and AI technology to inspect agricultural produce, identify visible defects, assess physical characteristics, and support consistent quality evaluation.
                        </p>
                    </article>

                    {{-- 04. Automated Sorting & Grading --}}
                    <article class="p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="h-11 w-11 rounded-xl bg-blue-50 text-[#0c365b] flex items-center justify-center"><x-icon name="layers" class="w-5 h-5" /></span>
                        </div>
                        <h3 class="text-xl font-extrabold text-[#0c365b]">Automated Sorting &amp; Grading</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Classify agricultural commodities into standardised quality grades based on defined parameters. Improve consistency, minimise manual inspection dependency, and enhance market readiness.
                        </p>
                    </article>
                </div>
            </div>

            {{-- STAGE 3: AUDIT GATE (05. Quality Audit & Certification) --}}
            <article id="stage-audit" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center bg-white border border-[#d4e4d0] rounded-xl p-6 sm:p-10">
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-lg bg-[#eaf4e8] text-[#14532d] flex items-center justify-center shrink-0">
                            <x-icon name="shield-check" class="w-5 h-5" />
                        </span>
                        <span class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d] tabular-nums">Audit Gate</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                        Quality Audit &amp; Certification
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl">
                        Generate digital quality assessment reports and audit documentation with traceable inspection records. Support buyer confidence through transparent quality information and applicable testing standards.
                    </p>
                </div>
                <div class="lg:col-span-5 bg-[#fafcf7] border border-[#d4e4d0] rounded-xl p-5 sm:p-6">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 pb-3 border-b border-[#d4e4d0]">
                        Sample Traceability Record Structure
                    </p>
                    <dl class="divide-y divide-[#d4e4d0] text-xs sm:text-sm">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-slate-600">Inspection Scope</dt>
                            <dd class="font-bold text-[#14532d]">Moisture, Purity &amp; Foreign Matter</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-slate-600">Grading Output</dt>
                            <dd class="font-bold text-[#14532d]">Standardised Lot Tier</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-slate-600">Documentation</dt>
                            <dd class="font-bold text-[#14532d]">Digital Quality Assessment Report</dd>
                        </div>
                    </dl>
                </div>
            </article>

            {{-- STAGE 4: COMMERCIAL EXIT (06. B2B Marketplace & Market Linkages) --}}
            <article id="stage-market" class="bg-[#14532d] text-white rounded-xl p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-8 space-y-3">
                    <div class="flex items-center gap-3 text-[#86efac]">
                        <x-icon name="shopping-cart" class="w-5 h-5" />
                        <span class="text-xs font-bold uppercase tracking-[0.14em] tabular-nums">Commercial Exit</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                        B2B Marketplace &amp; Market Linkages
                    </h2>
                    <p class="text-sm sm:text-base text-[#dcfce7]/90 leading-relaxed max-w-2xl">
                        Connect quality-assessed agricultural produce with institutional buyers, processors, traders, and exporters. Facilitate transparent transactions, sourcing opportunities, and wider market access.
                    </p>
                </div>
                <div class="lg:col-span-4 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                    <a href="{{ route('marketplace.index') }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm transition-colors">
                        <span>Open B2B Marketplace</span>
                        <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('fpo.dashboard') }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg border border-white/35 hover:bg-white/10 text-white font-bold text-sm transition-colors">
                        <span>FPO Cooperative Portal</span>
                    </a>
                </div>
            </article>

        </div>
    </section>

</div>
@endsection

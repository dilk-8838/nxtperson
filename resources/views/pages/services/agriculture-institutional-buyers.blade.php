@extends('layouts.app')

@section('title', 'Institutional Buyer Business Services - Nxtperson')
@section('meta_description', 'One Platform. Complete Procurement Control. Sourcing, RFQ, POs, GRN, Inventory, Logistics Tracking, Invoicing, and Quality Assurance for Institutional Buyers.')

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
                    <span class="text-[#14532d] font-bold">Institutional Buyer Services</span>
                </nav>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#15803d]"></span>
                    <span>Buyer &amp; Exporter Enterprise Suite</span>
                </span>
            </div>
        </div>
    </header>

    {{-- SECTION 1: ENTERPRISE HERO SPLIT (8/4) --}}
    <section class="relative py-12 sm:py-16 bg-[#eaf4e8] pattern-agri-contours border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-8 space-y-4">
                    <span class="inline-block text-xs font-bold uppercase tracking-wider text-[#14532d] bg-white border border-[#b6d1b0] px-3 py-1 rounded-md">
                        Enterprise Procurement Suite
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#14532d] tracking-tight leading-[1.12]">
                        One Platform.<br>
                        <span class="text-[#15803d]">Complete Procurement Control.</span>
                    </h1>
                    <p class="text-base sm:text-lg text-[#3f5a47] leading-relaxed max-w-2xl">
                        An integrated digital procurement and supply chain platform designed to simplify agricultural commodity sourcing, standardize purchasing, optimise inventory, and improve supplier coordination.
                    </p>
                    <p class="text-sm text-[#3f5a47]/90 leading-relaxed max-w-2xl">
                        From supplier discovery and Request for Quotation (RFQ) to Purchase Orders (PO), Goods Receipt Notes (GRN), inventory management, logistics tracking, and payment settlements, the entire lifecycle runs in one connected workflow.
                    </p>
                </div>

                {{-- Right: Enterprise Buyer Quick-Action Panel --}}
                <div class="lg:col-span-4 bg-white border border-[#d4e4d0] rounded-xl overflow-hidden">
                    <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="Institutional agricultural procurement and supply chain coordination" width="1344" height="756" loading="eager" decoding="async" class="w-full h-36 object-cover border-b border-[#d4e4d0]">
                    <div class="p-5 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#0c365b]">Buyer Actions</p>
                        <a href="{{ route('marketplace.index') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                            <span>Open B2B Marketplace</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#procurement-workspace" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#fafcf7] hover:bg-[#eaf4e8] text-[#14532d] font-bold text-sm border border-[#b6d1b0] transition-colors">
                            <span>Inspect 8-Step Workflow</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: CHRONOLOGICAL 8-STEP LIFECYCLE RIBBON --}}
    <nav aria-label="Procurement lifecycle steps" class="bg-white border-b border-[#d4e4d0]">
        <div class="agri-container py-4">
            <ol class="flex items-center gap-2 overflow-x-auto text-xs font-semibold whitespace-nowrap pb-1">
                <li><button type="button" data-jump-panel="panel-01" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#eff6ff] text-[#0c365b] border border-[#bfdbfe] hover:bg-[#dbeafe] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">01</span>Source</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-02" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">02</span>RFQ</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-03" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">03</span>Purchase Order</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-04" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">04</span>GRN</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-05" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">05</span>Inventory</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><a href="#logistics-tracking-panel" class="px-3 py-1.5 rounded-md bg-[#0c365b] text-white border border-[#0c365b] inline-block"><span class="tabular-nums font-extrabold mr-1">06</span>Logistics</a></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-07" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">07</span>Invoice &amp; Pay</button></li>
                <li aria-hidden="true" class="text-slate-300">→</li>
                <li><button type="button" data-jump-panel="panel-08" class="lifecycle-jump px-3 py-1.5 rounded-md bg-[#fafcf7] text-slate-700 border border-[#d4e4d0] hover:border-[#15803d] cursor-pointer"><span class="tabular-nums font-extrabold mr-1">08</span>QA Traceability</button></li>
            </ol>
        </div>
    </nav>

    {{-- SECTION 3: MANDATORY SPLIT-PANE INTERACTIVE WORKSPACE --}}
    {{-- Requirement: Left side vertical bar (01, 02, 03, 04, 05, 07, 08). Top Right: 06 Logistics & Shipment Tracking. Dynamic right content. --}}
    <section id="procurement-workspace" class="py-14 sm:py-16 bg-[#eaf4e8]/40 border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- Left Vertical Navigation Bar (7 Items) --}}
                <div class="lg:col-span-4 bg-white rounded-xl p-4 sm:p-5 border border-[#d4e4d0] space-y-2 lg:sticky lg:top-20">
                    <div class="pb-3 px-2 border-b border-slate-100">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Procurement Capabilities</span>
                        <h2 class="text-base font-extrabold text-[#0c365b]">Select Workflow</h2>
                    </div>

                    <div class="space-y-1" role="tablist" aria-orientation="vertical" id="procurement-tabs">
                        <button type="button" id="tab-01" aria-controls="panel-01"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer bg-blue-50 text-[#0c365b] border border-blue-200"
                                data-target="panel-01" role="tab" aria-selected="true">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-blue-100 text-blue-800 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">01</span>
                                <span class="truncate">Supplier Discovery &amp; Sourcing</span>
                            </span>
                            <span class="tab-indicator text-blue-600 font-bold" aria-hidden="true">●</span>
                        </button>

                        <button type="button" id="tab-02" aria-controls="panel-02"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-02" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">02</span>
                                <span class="truncate">RFQ &amp; Quotation Management</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>

                        <button type="button" id="tab-03" aria-controls="panel-03"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-03" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">03</span>
                                <span class="truncate">Purchase Order Management</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>

                        <button type="button" id="tab-04" aria-controls="panel-04"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-04" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">04</span>
                                <span class="truncate">Goods Receipt &amp; Verification (GRN)</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>

                        <button type="button" id="tab-05" aria-controls="panel-05"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-05" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">05</span>
                                <span class="truncate">Inventory &amp; Stock Management</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>

                        <button type="button" id="tab-07" aria-controls="panel-07"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-07" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">07</span>
                                <span class="truncate">Invoice &amp; Payment Management</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>

                        <button type="button" id="tab-08" aria-controls="panel-08"
                                class="procurement-tab w-full text-left p-3 rounded-lg text-xs sm:text-sm font-bold transition-colors flex items-center justify-between cursor-pointer text-slate-700 hover:bg-[#eaf4e8]/45 border border-transparent"
                                data-target="panel-08" role="tab" aria-selected="false">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="h-6 w-6 rounded bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-extrabold tabular-nums shrink-0">08</span>
                                <span class="truncate">Quality Assurance &amp; Traceability</span>
                            </span>
                            <span class="tab-indicator text-slate-300" aria-hidden="true">○</span>
                        </button>
                    </div>

                    <p class="pt-3 px-2 border-t border-slate-100 text-[11px] text-slate-500">
                        Use arrow keys or click any capability to switch detail panel.
                    </p>
                </div>

                {{-- Right Side Area (8 cols) --}}
                <div class="lg:col-span-8 space-y-6">

                    {{-- MANDATORY TOP RIGHT PANEL: 06. Logistics & Shipment Tracking (Connected Progress Bar) --}}
                    <div id="logistics-tracking-panel" class="bg-[#0c365b] rounded-xl p-6 sm:p-7 text-white border border-slate-700 space-y-5">
                        <div class="flex items-center justify-between flex-wrap gap-3 pb-4 border-b border-white/15">
                            <div class="flex items-center gap-3">
                                <span class="h-8 w-8 rounded-lg bg-[#15803d] text-white flex items-center justify-center font-extrabold text-xs tabular-nums">
                                    06
                                </span>
                                <div>
                                    <h2 class="text-base sm:text-lg font-extrabold text-white">Logistics &amp; Shipment Tracking</h2>
                                    <span class="text-[11px] text-[#86efac] font-semibold">Supply Chain Visibility &amp; Coordination</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-md bg-white/10 text-[#86efac] border border-white/20 text-xs font-bold">
                                Planned Capability Workflow
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Coordinate transportation and logistics from the source to the buyer's destination. Track dispatch status, vehicle movement, shipment progress, estimated delivery, and proof of delivery.
                        </p>

                        {{-- Connected 4-Node Horizontal Progress Bar --}}
                        <ol class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                            <li class="relative pt-4 border-t-2 border-[#22c55e]">
                                <span class="absolute -top-1.5 left-0 h-2.5 w-2.5 rounded-full bg-[#22c55e]"></span>
                                <span class="text-[10px] uppercase tracking-wider text-slate-300 block tabular-nums">Stage 1</span>
                                <strong class="text-xs sm:text-sm text-white">Dispatch Status</strong>
                            </li>
                            <li class="relative pt-4 border-t-2 border-[#86efac]/60">
                                <span class="absolute -top-1.5 left-0 h-2.5 w-2.5 rounded-full bg-[#86efac]"></span>
                                <span class="text-[10px] uppercase tracking-wider text-slate-300 block tabular-nums">Stage 2</span>
                                <strong class="text-xs sm:text-sm text-white">Vehicle Movement</strong>
                            </li>
                            <li class="relative pt-4 border-t-2 border-blue-400/60">
                                <span class="absolute -top-1.5 left-0 h-2.5 w-2.5 rounded-full bg-blue-300"></span>
                                <span class="text-[10px] uppercase tracking-wider text-slate-300 block tabular-nums">Stage 3</span>
                                <strong class="text-xs sm:text-sm text-white">Estimated Delivery</strong>
                            </li>
                            <li class="relative pt-4 border-t-2 border-amber-400/60">
                                <span class="absolute -top-1.5 left-0 h-2.5 w-2.5 rounded-full bg-amber-300"></span>
                                <span class="text-[10px] uppercase tracking-wider text-slate-300 block tabular-nums">Stage 4</span>
                                <strong class="text-xs sm:text-sm text-white">Proof of Delivery</strong>
                            </li>
                        </ol>
                    </div>

                    {{-- Dynamic Switching Right Main Content Area --}}
                    <div id="procurement-panels" class="bg-white rounded-xl p-6 sm:p-8 border border-[#d4e4d0]">

                        {{-- Panel 01 --}}
                        <div id="panel-01" role="tabpanel" aria-labelledby="tab-01" class="procurement-panel space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 01 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">01. Supplier Discovery &amp; Sourcing</h3>
                                    <p class="text-xs font-semibold text-slate-500">Verified Aggregators, FPOs &amp; Primary Producer Clusters</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Discover and connect with verified farmers, FPOs, aggregators, processors, and commodity suppliers based on quantity, quality specifications, location, and procurement requirements.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Geo-targeted supplier discovery across Gujarat and national crop clusters</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Filter by verified commodity stock, batch size, and audited status</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Counterparty verification with KYC and past delivery performance</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 02 --}}
                        <div id="panel-02" role="tabpanel" aria-labelledby="tab-02" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 02 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">02. RFQ &amp; Quotation Management</h3>
                                    <p class="text-xs font-semibold text-slate-500">Multi-Supplier Request for Quotations &amp; Bid Evaluation</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Create and share RFQs with multiple suppliers. Receive, compare, and evaluate quotations based on pricing, quality, quantity, delivery timelines, and commercial terms.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Structured RFQ creation with target moisture, foreign matter &amp; grain size</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Side-by-side bid comparison matrix for landed cost and delivery speed</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Bid counter-offers and commercial negotiation audit trail</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 03 --}}
                        <div id="panel-03" role="tabpanel" aria-labelledby="tab-03" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 03 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">03. Purchase Order Management</h3>
                                    <p class="text-xs font-semibold text-slate-500">Digital Approval Workflows &amp; Centralized PO Tracking</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Generate, approve, and manage Purchase Orders digitally. Track order status, supplier commitments, quantities, pricing, delivery schedules, and procurement history.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Multi-tiered internal approval workflows by order value thresholds</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Supplier acknowledgement and milestone commitment logging</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Full history tracking from RFQ conversion to gate dispatch</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 04 --}}
                        <div id="panel-04" role="tabpanel" aria-labelledby="tab-04" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 04 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">04. Goods Receipt &amp; Quality Verification (GRN)</h3>
                                    <p class="text-xs font-semibold text-slate-500">Digital Gate Entries, Weightment &amp; Quality Inwarding</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Record incoming goods against purchase orders through digital GRNs. Verify received quantities, inspect quality, document shortages or damages, and maintain traceable receiving records.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Digital weighbridge capture for gross, tare, and net weights</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Discrepancy tagging for moisture deduction or damaged bags</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Automated generation of QR-coded Goods Receipt Notes (GRN)</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 05 --}}
                        <div id="panel-05" role="tabpanel" aria-labelledby="tab-05" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 05 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">05. Inventory &amp; Stock Management</h3>
                                    <p class="text-xs font-semibold text-slate-500">Warehouse Bin Mapping, Batch Aging &amp; Waste Reduction</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Monitor stock levels, incoming and outgoing materials, batch details, storage locations, and inventory movements to improve planning and minimise wastage.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Real-time stock balance across regional warehouses</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>FIFO / FEFO stock rotation tracking to curb post-harvest loss</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Low stock alerts and seasonal re-order planning</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 07 --}}
                        <div id="panel-07" role="tabpanel" aria-labelledby="tab-07" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 07 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">07. Invoice &amp; Payment Management</h3>
                                    <p class="text-xs font-semibold text-slate-500">3-Way Matching, Reconciliation &amp; Transparent Settlements</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Manage supplier invoices, payment schedules, outstanding balances, and transaction records to maintain transparent financial records throughout procurement.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>3-way matching between Purchase Order, GRN, and Tax Invoice</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Quality penalty and freight charge adjustment tracking</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Financial audit trails supporting GST compliance and reporting</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 08 --}}
                        <div id="panel-08" role="tabpanel" aria-labelledby="tab-08" class="procurement-panel hidden space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                <div class="md:col-span-6 space-y-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb] tabular-nums">Step 08 of 08</span>
                                    <h3 class="text-xl font-extrabold text-[#0c365b]">08. Quality Assurance &amp; Traceability</h3>
                                    <p class="text-xs font-semibold text-slate-500">Farm-to-Fork QR Audits, Assaying &amp; Grading Transparency</p>
                                    <p class="text-sm text-slate-700 leading-relaxed">
                                        Access digital quality assessment reports, assay results, grading details, and audit certificates while tracking commodity batches from source to delivery.
                                    </p>
                                </div>
                                <div class="md:col-span-6 p-5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0] space-y-2.5 text-xs text-slate-700">
                                    <strong class="text-[#14532d] block font-bold uppercase tracking-wider text-[11px]">Key Platform Features</strong>
                                    <ul class="space-y-2">
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Digital lab assay certificates attached to commodity batch IDs</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Grade cards classifying lots into Grade A, B, and C tiers</span></li>
                                        <li class="flex gap-2"><span class="text-[#15803d] font-bold">✓</span><span>Origin farm geotag and spray log verification for buyers</span></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Panel Footer: Prev/Next Navigation --}}
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-4">
                            <button type="button" id="procurement-prev" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-bold text-[#0c365b] hover:bg-slate-50 disabled:opacity-40 cursor-pointer">
                                ← Previous Step
                            </button>
                            <button type="button" id="procurement-next" class="px-3.5 py-2 rounded-lg bg-[#0c365b] text-white text-xs font-bold hover:bg-[#071f37] disabled:opacity-40 cursor-pointer">
                                Next Step →
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 4: VALUE-DELIVERED EDITORIAL LEDGER (REPLACES 3x2 CARD GRID) --}}
    <section class="py-16 sm:py-20 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-4 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#2563eb]">Measurable Outcomes</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                        The Value We Deliver to Institutional Buyers
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Built to replace fragmented phone-based broker sourcing with reliable, documented enterprise supply chains.
                    </p>
                </div>

                <div class="lg:col-span-8 divide-y divide-[#d4e4d0] border-y border-[#d4e4d0] grid grid-cols-1 md:grid-cols-2 md:divide-y-0">
                    <div class="py-5 md:p-6 md:border-r md:border-b border-[#d4e4d0] space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Faster Procurement</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Digitise manual purchasing workflows and eliminate administrative delays across approvals and dispatch.</p>
                    </div>
                    <div class="py-5 md:p-6 md:border-b border-[#d4e4d0] space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Quality Assurance</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Procure quality-assessed commodities with traceable lab assay records to reduce delivery disputes.</p>
                    </div>
                    <div class="py-5 md:p-6 md:border-r md:border-b border-[#d4e4d0] space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Supply Chain Visibility</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Track orders, dispatches, transit updates, and deliveries end-to-end from farm source to receiving plants.</p>
                    </div>
                    <div class="py-5 md:p-6 md:border-b border-[#d4e4d0] space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Inventory Optimisation</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Maintain accurate stock records and improve inventory planning to curb overstocking and spoilage.</p>
                    </div>
                    <div class="py-5 md:p-6 md:border-r border-[#d4e4d0] space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Data-Driven Decisions</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Compare supplier performance, historical pricing trends, landed costs, and fulfillment reliability.</p>
                    </div>
                    <div class="py-5 md:p-6 space-y-1.5">
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Transparency &amp; Control</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Maintain digital documentation, 3-way invoice reconciliation, and audit-ready transaction records.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 5: CLOSING BUYER ACTION STRIP --}}
    <section class="py-12 sm:py-14 bg-[#fafcf7]">
        <div class="agri-container flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="space-y-1">
                <h2 class="text-xl sm:text-2xl font-extrabold text-[#0c365b]">Ready to standardize institutional procurement?</h2>
                <p class="text-sm text-slate-600">Browse available commodity listings or explore the broader agriculture ecosystem.</p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                    <span>Open B2B Marketplace</span>
                </a>
                <a href="{{ route('services.agriculture') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white border border-[#b6d1b0] hover:bg-[#eaf4e8] text-[#14532d] font-bold text-sm transition-colors">
                    <span>Back to Agriculture</span>
                </a>
            </div>
        </div>
    </section>

</div>

{{-- Vanilla JavaScript for Split Layout Tab Switching, Ribbon Jump & Keyboard Navigation --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = Array.from(document.querySelectorAll('.procurement-tab'));
        const panels = Array.from(document.querySelectorAll('.procurement-panel'));
        const jumpButtons = document.querySelectorAll('.lifecycle-jump');
        const prevBtn = document.getElementById('procurement-prev');
        const nextBtn = document.getElementById('procurement-next');
        let activeIndex = 0;

        function activateTab(index) {
            if (index < 0 || index >= tabs.length) return;
            activeIndex = index;
            const targetId = tabs[index].getAttribute('data-target');

            tabs.forEach((t, i) => {
                const isActive = i === index;
                t.classList.toggle('bg-blue-50', isActive);
                t.classList.toggle('text-[#0c365b]', isActive);
                t.classList.toggle('border-blue-200', isActive);
                t.classList.toggle('text-slate-700', !isActive);
                t.classList.toggle('border-transparent', !isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');

                const ind = t.querySelector('.tab-indicator');
                if (ind) {
                    ind.textContent = isActive ? '●' : '○';
                    ind.classList.toggle('text-blue-600', isActive);
                    ind.classList.toggle('font-bold', isActive);
                    ind.classList.toggle('text-slate-300', !isActive);
                }
                const num = t.querySelector('.tabular-nums');
                if (num) {
                    num.classList.toggle('bg-blue-100', isActive);
                    num.classList.toggle('text-blue-800', isActive);
                    num.classList.toggle('bg-slate-100', !isActive);
                    num.classList.toggle('text-slate-700', !isActive);
                }
            });

            panels.forEach(panel => {
                panel.classList.toggle('hidden', panel.id !== targetId);
            });

            if (prevBtn) prevBtn.disabled = index === 0;
            if (nextBtn) nextBtn.disabled = index === tabs.length - 1;
        }

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(index));
            tab.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                    e.preventDefault();
                    const next = (index + 1) % tabs.length;
                    activateTab(next);
                    tabs[next].focus();
                } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    const prev = (index - 1 + tabs.length) % tabs.length;
                    activateTab(prev);
                    tabs[prev].focus();
                }
            });
        });

        jumpButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-jump-panel');
                const idx = tabs.findIndex(t => t.getAttribute('data-target') === target);
                if (idx >= 0) {
                    activateTab(idx);
                    document.getElementById('procurement-workspace')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        if (prevBtn) prevBtn.addEventListener('click', () => activateTab(activeIndex - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => activateTab(activeIndex + 1));

        activateTab(0);
    });
</script>
@endsection

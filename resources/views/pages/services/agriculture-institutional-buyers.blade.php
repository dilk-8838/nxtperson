@extends('layouts.app')

@section('title', 'Institutional Buyer Business Services - Nxtperson')
@section('meta_description', 'One Platform. Complete Procurement Control. Sourcing, RFQ, POs, GRN, Inventory, Logistics Tracking, Invoicing, and Quality Assurance for Institutional Buyers.')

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
                    <span class="text-emerald-800 font-semibold">Institutional Buyer Services</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                    <span>Buyer & Exporter Enterprise Suite</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HEADER & CORPORATE OVERVIEW -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    Enterprise Procurement Suite
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.12]">
                    One Platform.<br>
                    <span class="text-[#00875a]">Complete Procurement Control.</span>
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Nxtperson empowers institutional buyers with an integrated digital procurement and supply chain management platform designed to simplify agricultural commodity sourcing, streamline purchasing operations, optimise inventory, and improve supplier coordination.
                </p>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    From supplier discovery and Request for Quotation (RFQ) to Purchase Orders (PO), Goods Receipt Notes (GRN), inventory management, logistics tracking, and payment settlements, our platform brings the entire procurement lifecycle together in one connected ecosystem.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: MANDATORY SPLIT-PANE INTERACTIVE WORKSPACE -->
    <!-- Requirement: Left side vertical bar (01, 02, 03, 04, 05, 07, 08). Top Right: 06 Logistics & Shipment Tracking. Dynamic right content. -->
    <section class="py-14 sm:py-16 bg-slate-50 border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- Left Vertical Navigation Bar (7 Items) -->
                <div class="lg:col-span-4 bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-md space-y-2 sticky top-24">
                    <div class="pb-3 px-3 border-b border-slate-100">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Procurement Capabilities</span>
                        <h3 class="text-base font-black text-[#0c365b]">Select Workflow</h3>
                    </div>

                    <div class="space-y-1.5" role="tablist" id="procurement-tabs">
                        <!-- Tab 1 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer bg-blue-50 text-[#0c365b] border border-blue-200 shadow-2xs" 
                                data-target="panel-01" 
                                role="tab" 
                                aria-selected="true">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center text-xs font-black shrink-0">01</span>
                                <span class="truncate">Supplier Discovery & Sourcing</span>
                            </div>
                            <span class="tab-indicator text-blue-600 font-bold">●</span>
                        </button>

                        <!-- Tab 2 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-02" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">02</span>
                                <span class="truncate">RFQ & Quotation Management</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>

                        <!-- Tab 3 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-03" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">03</span>
                                <span class="truncate">Purchase Order Management</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>

                        <!-- Tab 4 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-04" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">04</span>
                                <span class="truncate">Goods Receipt & Verification (GRN)</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>

                        <!-- Tab 5 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-05" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">05</span>
                                <span class="truncate">Inventory & Stock Management</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>

                        <!-- Tab 7 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-07" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">07</span>
                                <span class="truncate">Invoice & Payment Management</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>

                        <!-- Tab 8 -->
                        <button type="button" 
                                class="procurement-tab w-full text-left p-3 rounded-2xl text-xs sm:text-sm font-bold transition-all flex items-center justify-between cursor-pointer text-slate-700 hover:bg-slate-50 hover:text-slate-900 border border-transparent" 
                                data-target="panel-08" 
                                role="tab" 
                                aria-selected="false">
                            <div class="flex items-center gap-2.5">
                                <span class="h-6 w-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black shrink-0">08</span>
                                <span class="truncate">Quality Assurance & Traceability</span>
                            </div>
                            <span class="tab-indicator text-slate-300">○</span>
                        </button>
                    </div>

                    <div class="pt-3 px-3 border-t border-slate-100 text-[11px] text-slate-400">
                        Select any capability to switch interactive view.
                    </div>
                </div>

                <!-- Right Side Area (8 cols) -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <!-- MANDATORY TOP RIGHT PANEL: 06. Logistics & Shipment Tracking -->
                    <div class="bg-gradient-to-br from-[#0c365b] to-[#071f37] rounded-3xl p-6 sm:p-7 text-white shadow-xl border border-slate-700/80 space-y-4">
                        <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-700/60">
                            <div class="flex items-center gap-2.5">
                                <span class="h-8 w-8 rounded-xl bg-[#00875a] text-white flex items-center justify-center font-black text-xs">
                                    06
                                </span>
                                <div>
                                    <h3 class="text-base sm:text-lg font-black text-white">Logistics & Shipment Tracking</h3>
                                    <span class="text-[11px] text-emerald-300 font-semibold">Supply Chain Visibility & Coordination</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#00875a]/30 text-[#34d399] border border-[#00875a]/50 text-xs font-bold">
                                Planned Capability Workflow
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Coordinate transportation and logistics from the source to the buyer's destination. Track dispatch status, vehicle movement, shipment progress, estimated delivery, and proof of delivery for improved supply chain visibility.
                        </p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 text-center text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60">
                                <span class="text-slate-400 block text-[10px]">Workflow 1</span>
                                <strong class="text-white text-xs sm:text-sm">Dispatch Status</strong>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60">
                                <span class="text-slate-400 block text-[10px]">Workflow 2</span>
                                <strong class="text-emerald-400 text-xs sm:text-sm">Vehicle Movement</strong>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60">
                                <span class="text-slate-400 block text-[10px]">Workflow 3</span>
                                <strong class="text-blue-400 text-xs sm:text-sm">Estimated Delivery</strong>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/60">
                                <span class="text-slate-400 block text-[10px]">Workflow 4</span>
                                <strong class="text-amber-400 text-xs sm:text-sm">Proof of Delivery</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Switching Right Main Content Area -->
                    <div id="procurement-panels" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-md">
                        
                        <!-- Panel 01: Supplier Discovery & Sourcing -->
                        <div id="panel-01" class="procurement-panel space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">01</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">01. Supplier Discovery & Sourcing</h3>
                                    <p class="text-xs text-slate-500">Verified Aggregators, FPOs & Primary Producer Clusters</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Discover and connect with verified farmers, FPOs, aggregators, processors, and commodity suppliers. Source agricultural products based on quantity, quality specifications, location, and procurement requirements.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Geo-targeted supplier discovery across Gujarat and national crop clusters</li>
                                    <li>Filter by verified commodity stock, batch size, and audited organic/conventional status</li>
                                    <li>Direct counterparty risk verification with KYC and past delivery performance scorecards</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 02: RFQ & Quotation Management -->
                        <div id="panel-02" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">02</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">02. RFQ & Quotation Management</h3>
                                    <p class="text-xs text-slate-500">Multi-Supplier Request for Quotations & Bid Evaluation</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Create and share Request for Quotations (RFQs) with multiple suppliers. Receive, compare, and evaluate quotations based on pricing, quality, quantity, delivery timelines, and commercial terms to make informed procurement decisions.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Structured RFQ creation with target specs (moisture %, foreign matter, grain size)</li>
                                    <li>Side-by-side bid comparison matrix highlighting lowest landed cost and delivery speed</li>
                                    <li>Bid counter-offers and commercial negotiation audit trail</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 03: Purchase Order Management -->
                        <div id="panel-03" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">03</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">03. Purchase Order Management</h3>
                                    <p class="text-xs text-slate-500">Digital Approval Workflows & Centralized PO Tracking</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Generate, approve, and manage Purchase Orders (POs) digitally. Track order status, supplier commitments, quantities, pricing, delivery schedules, and procurement history from a centralised dashboard.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Multi-tiered internal approval workflows based on purchase order value thresholds</li>
                                    <li>Automated supplier acknowledgement and milestone commitment logging</li>
                                    <li>Comprehensive history tracking from RFQ conversion to final gate dispatch</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 04: Goods Receipt & Quality Verification (GRN) -->
                        <div id="panel-04" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">04</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">04. Goods Receipt & Quality Verification (GRN)</h3>
                                    <p class="text-xs text-slate-500">Digital Gate Entries, Weightment & Quality Inwarding</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Record incoming goods against purchase orders through digital Goods Receipt Notes. Verify received quantities, inspect quality, document shortages or damages, and maintain traceable receiving records before accepting inventory.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Instant digital weighbridge integration capturing gross, tare, and net weights</li>
                                    <li>Discrepancy tagging for moisture deduction, damaged bags, or foreign matter excess</li>
                                    <li>Automated generation of cryptographic QR-coded Goods Receipt Notes (GRN)</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 05: Inventory & Stock Management -->
                        <div id="panel-05" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">05</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">05. Inventory & Stock Management</h3>
                                    <p class="text-xs text-slate-500">Warehouse Bin Mapping, Batch Aging & Waste Reduction</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Monitor stock levels, incoming and outgoing materials, batch details, storage locations, and inventory movements. Maintain accurate stock records, improve inventory planning, and minimise shortages, excess stock, and wastage.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Real-time stock balance across regional warehouses and distribution centres</li>
                                    <li>FIFO / FEFO stock rotation tracking to prevent post-harvest spoilage</li>
                                    <li>Low stock alerts and predictive re-order points based on seasonal demand</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 07: Invoice & Payment Management -->
                        <div id="panel-07" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">07</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">07. Invoice & Payment Management</h3>
                                    <p class="text-xs text-slate-500">3-Way Matching, Reconciliation & Transparent Settlements</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Manage supplier invoices, payment schedules, outstanding balances, and transaction records. Streamline payment workflows, track payment status, and maintain transparent financial records throughout the procurement cycle.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Automated 3-way matching between Purchase Order, GRN, and Supplier Tax Invoice</li>
                                    <li>Direct deduction calculation for quality penalties and freight charge adjustments</li>
                                    <li>Comprehensive financial audit trails supporting GST compliance and reporting</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Panel 08: Quality Assurance & Traceability -->
                        <div id="panel-08" class="procurement-panel hidden space-y-4">
                            <div class="flex items-center gap-3">
                                <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">08</span>
                                <div>
                                    <h3 class="text-xl font-bold text-[#0c365b]">08. Quality Assurance & Traceability</h3>
                                    <p class="text-xs text-slate-500">Farm-to-Fork QR Audits, Assaying & Grading Transparency</p>
                                </div>
                            </div>
                            <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
                                Access digital quality assessment reports, assay results, grading details, and applicable quality audit certificates. Track commodity batches from their source to final delivery, strengthening procurement transparency and buyer confidence.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs text-slate-600">
                                <strong class="text-slate-800 block font-bold">Key Platform Features:</strong>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Digital lab assay certificates attached directly to commodity batch IDs</li>
                                    <li>AI vision grade cards classifying lots into Grade A, B, and C standard tiers</li>
                                    <li>Origin farm geotag and agronomic spray log verification for export compliance</li>
                                </ul>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 3: THE VALUE WE DELIVER TO INSTITUTIONAL BUYERS -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    Measurable ROI
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    The Value We Deliver to Institutional Buyers
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Engineered to replace fragmented phone-based broker sourcing with reliable, data-backed enterprise supply chains.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- 1 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Faster Procurement</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Digitise manual purchasing workflows and eliminate administrative delays, reducing procurement cycle times by up to 40%.
                    </p>
                </div>

                <!-- 2 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Quality Assurance</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Procure quality-assessed commodities with traceable lab assay records, preventing substandard delivery disputes.
                    </p>
                </div>

                <!-- 3 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Supply Chain Visibility</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Track orders, dispatches, transit temperatures, and deliveries end-to-end from primary farm source to central processing plants.
                    </p>
                </div>

                <!-- 4 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Inventory Optimisation</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Maintain accurate real-time stock records and improve inventory planning, eliminating costly overstocking and post-harvest decay.
                    </p>
                </div>

                <!-- 5 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Data-Driven Decisions</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Compare supplier performance, historical pricing trends, landed procurement costs, and fulfillment reliability scores.
                    </p>
                </div>

                <!-- 6 -->
                <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <div class="text-sm font-black text-[#0c365b] flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                        <span>Transparency & Control</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Maintain 100% digital documentation, 3-way invoice reconciliation, and complete regulatory compliance across all transactions.
                    </p>
                </div>
            </div>
        </div>
    </section>

</div>

<!-- Vanilla JavaScript for Split Layout Tab Switching -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('.procurement-tab');
        const panels = document.querySelectorAll('.procurement-panel');

        tabs.forEach(tab => {
            tab.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');

                // Update tab styles
                tabs.forEach(t => {
                    t.classList.remove('bg-blue-50', 'text-[#0c365b]', 'border-blue-200', 'shadow-2xs');
                    t.classList.add('text-slate-700', 'border-transparent');
                    t.setAttribute('aria-selected', 'false');
                    const ind = t.querySelector('.tab-indicator');
                    if (ind) {
                        ind.textContent = '○';
                        ind.classList.remove('text-blue-600', 'font-bold');
                        ind.classList.add('text-slate-300');
                    }
                    const num = t.querySelector('.shrink-0');
                    if (num) {
                        num.classList.remove('bg-blue-100', 'text-blue-800');
                        num.classList.add('bg-slate-100', 'text-slate-700');
                    }
                });

                this.classList.add('bg-blue-50', 'text-[#0c365b]', 'border-blue-200', 'shadow-2xs');
                this.classList.remove('text-slate-700', 'border-transparent');
                this.setAttribute('aria-selected', 'true');
                const activeInd = this.querySelector('.tab-indicator');
                if (activeInd) {
                    activeInd.textContent = '●';
                    activeInd.classList.add('text-blue-600', 'font-bold');
                    activeInd.classList.remove('text-slate-300');
                }
                const activeNum = this.querySelector('.shrink-0');
                if (activeNum) {
                    activeNum.classList.add('bg-blue-100', 'text-blue-800');
                    activeNum.classList.remove('bg-slate-100', 'text-slate-700');
                }

                // Show selected panel, hide others
                panels.forEach(panel => {
                    if (panel.id === targetId) {
                        panel.classList.remove('hidden');
                    } else {
                        panel.classList.add('hidden');
                    }
                });
            });
        });
    });
</script>
@endsection

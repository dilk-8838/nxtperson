@extends('layouts.app')

@section('title', 'Agriculture & AgriTech Services - Nxtperson Private Limited')
@section('meta_description', 'Integrated digital agriculture solutions connecting farmers, agripreneurs, FPOs, suppliers, distributors, logistics partners, and institutional buyers.')
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#fafcf7] text-[#14281b] antialiased selection:bg-[#eaf4e8] selection:text-[#14532d]">
    <!-- Breadcrumb Strip -->
    <div class="bg-[#eaf4e8]/80 border-b border-[#d4e4d0] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#3f5a47]/80">Industry Service</span>
                <span aria-hidden="true">/</span>
                <span class="text-[#14532d] font-bold">Agriculture &amp; AgriTech</span>
            </nav>
        </div>
    </div>

    <!-- 1. Agriculture-Specific Hero & Ecosystem Introduction -->
    @include('partials.relocated.agriculture-hero-and-pillars')

    <!-- Organic Field Contour Transition -->
    <div class="bg-[#fafcf7] -mb-px overflow-hidden leading-none" aria-hidden="true">
        <x-illustrations.agriculture-landscape class="w-full h-12 sm:h-16 object-cover" />
    </div>

    <!-- 2. Stakeholder-Specific Service Access & Complete Capabilities Grid -->
    <section id="agriculture-access" class="py-14 sm:py-16 bg-[#eaf4e8]/65 border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] text-xs font-bold uppercase tracking-wider mb-3">
                    <x-icon name="leaf" class="w-4 h-4 text-[#15803d]" />
                    <span>Stakeholder Access &amp; Core Capabilities</span>
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                    Structured Services Across the Agricultural Value Chain
                </h2>
                <p class="text-sm sm:text-base text-[#3f5a47] mt-2 leading-relaxed">
                    Access dedicated portals and operational tools across farm management, aggregation, inputs, trade, logistics, and market intelligence.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <a href="{{ route('services.agriculture.farmer') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="smartphone" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Farmer Services</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Soil testing requests, farm tagging, weather guidance, crop advisory, and produce listing.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Open Farmer Services</span>
                </a>

                <a href="{{ route('services.agriculture.agripreneur') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="users" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Agripreneur &amp; FPO Services</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Gate operations, weighment records, quality testing, collective aggregation, and B2B linkages.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Open Agripreneur Services</span>
                </a>

                <a href="{{ route('services.agriculture.institutional-buyers') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="building" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Institutional Buyer Services</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Structured RFQs, purchase orders, GRN verification, inventory custody, and shipment visibility.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Open Buyer Suite</span>
                </a>

                <a href="{{ route('suppliers.directory') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="store" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Supplier &amp; Distributor Services</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Explore supplier organizations and regional distributor listings across agricultural clusters.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Browse Suppliers</span>
                </a>

                <a href="{{ route('products.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="shopping-bag" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Agricultural Inputs</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Discover seeds, crop nutrition, protection inputs, and farm supplies in the product catalog.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">View Inputs Catalog</span>
                </a>

                <a href="{{ route('marketplace.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="shopping-cart" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Produce Marketplace</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Connect farmers, FPOs, and institutional buyers for structured B2B agricultural trade.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Explore Marketplace</span>
                </a>

                <a href="{{ route('partner-network.centres') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="truck" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Logistics &amp; Warehousing</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Coordinate dispatch, distribution centres, storage compartments, and custody tracking.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">View Distribution Centres</span>
                </a>

                <a href="{{ route('mandi.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="trending-up" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Mandi Rates &amp; Market Linkages</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Review mandi price reference views and regional commodity market information.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">View Mandi Rates</span>
                </a>

                <a href="{{ route('soil.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Soil Testing &amp; Advisory Services</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">Submit soil testing requests, review advisory tickets, and access crop guidance.</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#00875a]">Open Soil &amp; Advisory</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 3. Solutions, Value Chain & Ecosystem Overview -->
    @include('partials.relocated.agriculture-overview-content')

    <!-- 4. Relevant Agricultural Benefits Strip -->
    <section class="py-12 bg-slate-50 border-t border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">Transparent Grading &amp; Records</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Standardized weighment, quality testing, and auditable custody history.</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">Direct Market Access</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Connects producers, FPOs, suppliers, and institutional buyers on one platform.</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">Agronomic Decision Support</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Practical soil, weather, and crop advisory workflows tailored for regional crops.</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">Trilingual Accessibility</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Designed for English, Hindi, and Gujarati agricultural stakeholders.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="green"
        heading="Explore the Agricultural Products &amp; Solutions Catalogue"
        description="Access our unified catalogue covering agricultural inputs, technology solutions, and commercial packaging products."
    />
</div>
@endsection

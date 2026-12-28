@extends('layouts.app')

@section('title', 'IT & Technology Services - Nxtperson Private Limited')
@section('meta_description', 'Enterprise IT consulting, web and e-commerce platforms, custom ERP, cloud hosting, corporate design, and hardware integration services.')
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#f8fbff] text-[#071426] antialiased selection:bg-blue-100 selection:text-blue-900">
    <!-- Top Breadcrumb Strip -->
    <div class="bg-[#0b1f3f] border-b border-[#1e3a6e] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-blue-200/85" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#06b6d4] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-blue-200/60">Industry Service</span>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">IT &amp; Technology Services</span>
            </nav>
        </div>
    </div>

    <!-- 1. Enterprise Midnight Navy Technology Hero -->
    <section class="relative py-14 sm:py-16 lg:py-20 bg-[#071426] text-white border-b border-[#1e3a6e] overflow-hidden pattern-tech-glow">
        <div class="absolute inset-0 pattern-tech-grid opacity-45 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-5 theme-fade-up">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#102a56] text-[#bfdbfe] border border-[#06b6d4]/40 text-xs font-bold uppercase tracking-wider">
                        <x-icon name="code" class="w-4 h-4 text-[#06b6d4]" />
                        <span>Vertical 01 — IT &amp; Technology Service</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.14]">
                        Practical Technology for
                        <span class="text-[#38bdf8] block mt-1">Modern Business Operations.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl">
                        We support startups, SMEs, and growing enterprises across consulting, web and e-commerce engineering, custom ERP software, cloud infrastructure, brand design, and hardware integration.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#2563eb] hover:bg-[#1d4ed8] text-white font-bold text-sm shadow-lg shadow-blue-950/50 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071426] focus-visible:ring-[#06b6d4]">
                            <span>Discuss a Technology Requirement</span>
                        </a>
                        <a href="{{ route('products.it') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#102a56] hover:bg-[#163a74] text-white font-bold text-sm border border-[#2563eb]/50 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071426] focus-visible:ring-[#06b6d4]">
                            <span>Explore IT Products</span>
                        </a>
                    </div>
                </div>

                <!-- Photorealistic Enterprise Infrastructure Photography -->
                <div class="lg:col-span-6 theme-fade-up" style="animation-delay: 80ms;">
                    <div class="relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#2563eb]/40 shadow-2xl shadow-black/45 bg-[#0a1b38]">
                        <img src="{{ file_exists(public_path('images/generated/hero-technology.webp')) ? asset('images/generated/hero-technology.webp') : asset('images/services/satellite_land_mapping.jpg') }}"
                             alt="Enterprise server architecture and network infrastructure environment"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right">
                        <div class="absolute inset-0 bg-gradient-to-tr from-[#071426]/40 via-transparent to-transparent" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Service Capabilities -->
    <section class="py-14 sm:py-16 bg-[#eff6ff]/70 border-b border-[#d8e4f5]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-[#102a56] bg-white border border-[#b6cceb] px-3 py-1 rounded-full">
                    Service Capabilities
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#102a56] tracking-tight mt-3">
                    Core Technology &amp; Digital Services
                </h2>
                <p class="text-sm sm:text-base text-slate-600 mt-2">
                    Focused on operational clarity, maintainability, and alignment with business goals.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <article id="consulting" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="lightbulb" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">IT Consulting &amp; Digital Transformation</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Technology planning, process evaluation, and implementation roadmaps that help teams adopt digital workflows systematically.
                    </p>
                </article>

                <article id="ecommerce" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="globe" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Website &amp; E-Commerce Development</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Responsive business websites, customer portals, and online ordering systems designed for straightforward browsing and management.
                    </p>
                </article>

                <article id="erp" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="server" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Customised ERP &amp; Software Development</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Tailored applications covering procurement, inventory, approvals, reporting, and role-based operational control.
                    </p>
                </article>

                <article id="cloud" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="cloud" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Cloud Hosting Services</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Deployment support, environment configuration, backup coordination, and ongoing infrastructure maintenance for business applications.
                    </p>
                </article>

                <article id="design" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="palette" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Logo, Brochure &amp; Corporate Design</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Brand identity systems, product brochures, company profiles, presentation decks, and corporate reports.
                    </p>
                </article>

                <article id="hardware" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="cpu" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Hardware Integration &amp; Repair Services</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Device onboarding, networking setup, diagnostics, upgrades, and computer/laptop repair support for office and field teams.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. Enterprise Software & Hardware Products -->
    <section class="py-14 sm:py-16 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div class="max-w-2xl">
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-900 bg-blue-50 border border-blue-200 px-3 py-1 rounded-full">
                        IT Products &amp; Infrastructure
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight mt-3">
                        Business Hardware &amp; Deployment Systems
                    </h2>
                </div>
                <a href="{{ route('products.it') }}" class="text-sm font-bold text-[#1d4ed8] hover:underline shrink-0">
                    View All IT Products
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <a href="{{ route('products.it') }}#cctv" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="camera" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">CCTV Surveillance</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">IP cameras, recording storage, and facility monitoring configurations.</p>
                </a>
                <a href="{{ route('products.it') }}#pos" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="credit-card" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">Enterprise POS</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Billing terminals, barcode scanners, and receipt printing hardware.</p>
                </a>
                <a href="{{ route('products.it') }}#firewall" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="shield-check" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">Firewall &amp; Security</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Network gateways, access controls, and office connectivity security.</p>
                </a>
                <a href="{{ route('products.it') }}#led" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="monitor" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">Commercial LED Screens</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Digital signage, presentation displays, and commercial LED panels.</p>
                </a>
            </div>
        </div>
    </section>

    <!-- 4. Target Sectors & Enquiry CTA -->
    <section id="target-sectors" class="py-14 bg-slate-50">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <div class="space-y-1.5">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b]">Target Sectors</h2>
                        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                            Practical technology systems designed to address operational workflows across key sectors.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Education</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">Digital learning infrastructure, institutional portals, and administrative management systems.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Healthcare</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">Operational software, facility connectivity, and secure digital infrastructure supporting healthcare organizations.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Warehousing &amp; Logistics</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">Inventory visibility, custom ERP workflows, barcode hardware, and logistics coordination dashboards.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Energy</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">Digital monitoring, infrastructure management, and technology-enabled operational efficiency.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Agri-Enterprises &amp; FPOs</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">Procurement tracking, weighing, inventory, and role-based reporting portals.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">Retail, Hospitality &amp; SMEs</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">POS billing, digital signage, surveillance, websites, cloud setup, and hardware maintenance.</span>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-5 p-6 sm:p-8 rounded-2xl bg-white border border-slate-200 space-y-4">
                    <h3 class="text-xl font-bold text-[#0c365b]">Start a Conversation</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Share your software, web, design, or hardware requirements with our team for a scoped discussion.
                    </p>
                    <a href="{{ route('contact.index') }}" class="min-h-[44px] w-full inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                        Contact Technology Team
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="blue"
        heading="Explore Our IT Products &amp; Services Catalogue"
        description="Browse IT hardware systems, enterprise services, and cross-vertical offerings in our master catalogue."
    />
</div>
@endsection

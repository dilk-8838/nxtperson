@extends('layouts.app')

@section('title', 'IT Products - CCTV, POS, Firewall, LED Screens - Nxtperson')
@section('meta_description', 'Nxtperson IT Products: Enterprise CCTV Surveillance, Touch POS Systems, Firewall & Network Security, and Commercial LED Screens.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <a href="{{ route('products.catalogue') }}" class="hover:text-emerald-700 transition-colors">Products</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">IT Products</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                    <span>Enterprise IT Hardware</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100/70 px-3.5 py-1 rounded-full">
                    IT Products Portfolio
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Enterprise IT Products & Infrastructure
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Commercial-grade surveillance, point-of-sale, cyber-security, and high-resolution display hardware engineered for business reliability and seamless operational integration.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: THE FOUR IT PRODUCT CATEGORIES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- 1. CCTV Surveillance -->
                <div id="cctv" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100 px-3 py-1 rounded-full">Security & Vision</span>
                        <div class="h-12 w-12 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                            <x-icon name="camera" class="w-6 h-6" />
                        </div>
                    </div>
                    <h3 class="text-2xl font-black text-[#0c365b]">CCTV Surveillance Systems</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        High-definition network IP cameras, commercial recording units, night-vision surveillance, and perimeter monitoring infrastructure. Designed for agricultural pack-houses, warehouses, retail facilities, and corporate environments.
                    </p>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 text-xs text-slate-700 space-y-1.5">
                        <strong class="block text-slate-900 font-bold">Category Highlights:</strong>
                        <div>• Enterprise High-Definition Network IP Cameras</div>
                        <div>• Centralized Video Recording & Storage Management</div>
                        <div>• Day & Night Commercial Facility Surveillance</div>
                    </div>
                </div>

                <!-- 2. Enterprise POS -->
                <div id="pos" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100 px-3 py-1 rounded-full">Retail & Commercial</span>
                        <div class="h-12 w-12 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                            <x-icon name="credit-card" class="w-6 h-6" />
                        </div>
                    </div>
                    <h3 class="text-2xl font-black text-[#0c365b]">Enterprise POS Solutions</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Commercial billing terminals, barcode scanners, thermal receipt printers, and integrated cash management peripherals. Configured for retail merchants, agricultural input outlets, and distribution centers.
                    </p>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 text-xs text-slate-700 space-y-1.5">
                        <strong class="block text-slate-900 font-bold">Category Highlights:</strong>
                        <div>• Integrated Point-of-Sale Hardware Systems</div>
                        <div>• High-Speed Thermal Receipt Printing & Barcode Scanning</div>
                        <div>• Multi-Counter Retail & Wholesale Billing Architecture</div>
                    </div>
                </div>

                <!-- 3. Firewall & Network Security -->
                <div id="firewall" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100 px-3 py-1 rounded-full">Cyber Defence</span>
                        <div class="h-12 w-12 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                            <x-icon name="shield-check" class="w-6 h-6" />
                        </div>
                    </div>
                    <h3 class="text-2xl font-black text-[#0c365b]">Firewall & Network Security</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Unified threat management appliances, secure branch network gateways, encrypted inter-branch connectivity, and traffic protection to safeguard corporate communications and enterprise networks.
                    </p>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 text-xs text-slate-700 space-y-1.5">
                        <strong class="block text-slate-900 font-bold">Category Highlights:</strong>
                        <div>• Unified Network Security Appliances</div>
                        <div>• Encrypted Inter-Branch Gateway & Data Connectivity</div>
                        <div>• Corporate Network Boundary Protection & Monitoring</div>
                    </div>
                </div>

                <!-- 4. Commercial LED Screen -->
                <div id="led" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-blue-400 hover:shadow-lg transition-all space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-blue-800 bg-blue-100 px-3 py-1 rounded-full">Digital Signage</span>
                        <div class="h-12 w-12 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                            <x-icon name="monitor" class="w-6 h-6" />
                        </div>
                    </div>
                    <h3 class="text-2xl font-black text-[#0c365b]">Commercial LED Screen & Displays</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Commercial display systems, indoor presentation video screens, high-visibility digital display boards, and interactive information kiosks for conference rooms, reception areas, and commercial establishments.
                    </p>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 text-xs text-slate-700 space-y-1.5">
                        <strong class="block text-slate-900 font-bold">Category Highlights:</strong>
                        <div>• Indoor & Outdoor Commercial Display Video Systems</div>
                        <div>• Interactive Digital Information Panels & Signage</div>
                        <div>• Digital Display Management for Enterprise Spaces</div>
                    </div>
                </div>

            </div>
        </div>
    </section>

</div>
@endsection

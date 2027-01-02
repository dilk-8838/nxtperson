@extends('layouts.app')

@section('title', 'IT Products - CCTV, POS, Firewall, LED Screens - Nxtperson')
@section('meta_description', 'Nxtperson IT Products: Enterprise CCTV Surveillance, Touch POS Systems, Firewall & Network Security, and Commercial LED Screens.')

@section('content')
<div class="bg-[#f8fbff] text-[#071426] antialiased selection:bg-blue-100 selection:text-blue-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-[#1e3a6e] bg-[#0b1f3f] py-3">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-blue-200/85" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-[#06b6d4] transition-colors">Home</a>
                    <span class="text-blue-300/40">/</span>
                    <a href="{{ route('products.catalogue') }}" class="hover:text-[#06b6d4] transition-colors">Products</a>
                    <span class="text-blue-300/40">/</span>
                    <span class="text-white font-semibold">IT Products</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#102a56] text-[#bfdbfe] border border-[#06b6d4]/40 font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#06b6d4]"></span>
                    <span>Enterprise IT Hardware</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="relative py-12 sm:py-16 bg-[#071426] text-white border-b border-[#1e3a6e] overflow-hidden pattern-tech-glow">
        <div class="absolute inset-0 pattern-tech-grid opacity-40 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-block text-xs font-bold uppercase tracking-wider text-[#bfdbfe] bg-[#102a56] border border-[#2563eb]/50 px-3.5 py-1 rounded-full">
                        IT Products Portfolio
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.14]">
                        Enterprise IT Products &amp; Infrastructure
                    </h1>
                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed font-normal max-w-2xl">
                        Commercial-grade surveillance, point-of-sale, network security, and high-resolution display hardware engineered for business reliability and operational integration.
                    </p>
                </div>
                <div class="lg:col-span-5">
                    <div class="relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#2563eb]/40 shadow-xl bg-[#0a1b38]">
                        <img src="{{ file_exists(public_path('images/generated/hero-technology.webp')) ? asset('images/generated/hero-technology.webp') : asset('images/services/satellite_land_mapping.jpg') }}"
                             alt="Commercial IT hardware and enterprise server infrastructure"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: THE FOUR IT PRODUCT CATEGORIES -->
    <x-section-bar :items="[
        'cctv' => __('sections.cctv'),
        'pos' => __('sections.pos'),
        'firewall' => __('sections.firewall'),
        'led' => __('sections.led'),
    ]" />

    <section class="py-16 sm:py-20 bg-[#f8fbff]">
        <div class="agri-container">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- 1. CCTV Surveillance -->
                <div id="cctv" class="overflow-hidden rounded-3xl bg-white border border-[#d8e4f5] hover:border-[#2563eb] hover:shadow-xl transition-all flex flex-col">
                    <div class="relative aspect-[4/3] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/tech-cctv.webp')) ? asset('images/generated/tech-cctv.webp') : asset('images/generated/hero-technology.webp') }}"
                             alt="Enterprise dome and bullet IP CCTV security cameras"
                             width="1152" height="864"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                        <span class="absolute top-4 left-4 text-xs font-bold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">Security &amp; Vision</span>
                    </div>
                    <div class="p-7 space-y-4 flex-1">
                    <h3 class="text-2xl font-extrabold text-[#102a56]">CCTV Surveillance Systems</h3>
                    <p class="text-sm text-[#3c4f6b] leading-relaxed">
                        High-definition network IP cameras, commercial recording units, night-vision surveillance, and perimeter monitoring infrastructure. Designed for agricultural pack-houses, warehouses, retail facilities, and corporate environments.
                    </p>
                    <div class="p-4 rounded-2xl bg-[#eff6ff]/70 border border-[#d8e4f5] text-xs text-[#102a56] space-y-1.5">
                        <strong class="block text-[#071426] font-bold">Category Highlights:</strong>
                        <div>• Enterprise High-Definition Network IP Cameras</div>
                        <div>• Centralized Video Recording &amp; Storage Management</div>
                        <div>• Day &amp; Night Commercial Facility Surveillance</div>
                    </div>
                    </div>
                </div>

                <!-- 2. Enterprise POS -->
                <div id="pos" class="overflow-hidden rounded-3xl bg-white border border-[#d8e4f5] hover:border-[#2563eb] hover:shadow-xl transition-all flex flex-col">
                    <div class="relative aspect-[4/3] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/tech-pos.webp')) ? asset('images/generated/tech-pos.webp') : asset('images/generated/hero-technology.webp') }}"
                             alt="Enterprise touchscreen point-of-sale billing terminal"
                             width="1152" height="864"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                        <span class="absolute top-4 left-4 text-xs font-bold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">Retail &amp; Commercial</span>
                    </div>
                    <div class="p-7 space-y-4 flex-1">
                    <h3 class="text-2xl font-extrabold text-[#102a56]">Enterprise POS Solutions</h3>
                    <p class="text-sm text-[#3c4f6b] leading-relaxed">
                        Commercial billing terminals, barcode scanners, thermal receipt printers, and integrated cash management peripherals. Configured for retail merchants, agricultural input outlets, and distribution centers.
                    </p>
                    <div class="p-4 rounded-2xl bg-[#eff6ff]/70 border border-[#d8e4f5] text-xs text-[#102a56] space-y-1.5">
                        <strong class="block text-[#071426] font-bold">Category Highlights:</strong>
                        <div>• Integrated Point-of-Sale Hardware Systems</div>
                        <div>• High-Speed Thermal Receipt Printing &amp; Barcode Scanning</div>
                        <div>• Multi-Counter Retail &amp; Wholesale Billing Architecture</div>
                    </div>
                    </div>
                </div>

                <!-- 3. Firewall & Network Security -->
                <div id="firewall" class="overflow-hidden rounded-3xl bg-white border border-[#d8e4f5] hover:border-[#2563eb] hover:shadow-xl transition-all flex flex-col">
                    <div class="relative aspect-[4/3] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/tech-firewall.webp')) ? asset('images/generated/tech-firewall.webp') : asset('images/generated/hero-technology.webp') }}"
                             alt="Enterprise network security firewall and server infrastructure"
                             width="1344" height="756"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover object-right">
                        <span class="absolute top-4 left-4 text-xs font-bold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">Network Security</span>
                    </div>
                    <div class="p-7 space-y-4 flex-1">
                    <h3 class="text-2xl font-extrabold text-[#102a56]">Firewall &amp; Network Security</h3>
                    <p class="text-sm text-[#3c4f6b] leading-relaxed">
                        Unified threat management appliances, secure branch network gateways, encrypted inter-branch connectivity, and traffic protection to safeguard corporate communications and enterprise networks.
                    </p>
                    <div class="p-4 rounded-2xl bg-[#eff6ff]/70 border border-[#d8e4f5] text-xs text-[#102a56] space-y-1.5">
                        <strong class="block text-[#071426] font-bold">Category Highlights:</strong>
                        <div>• Unified Network Security Appliances</div>
                        <div>• Encrypted Inter-Branch Gateway &amp; Data Connectivity</div>
                        <div>• Corporate Network Boundary Protection &amp; Monitoring</div>
                    </div>
                    </div>
                </div>

                <!-- 4. Commercial LED Screen -->
                <div id="led" class="overflow-hidden rounded-3xl bg-white border border-[#d8e4f5] hover:border-[#2563eb] hover:shadow-xl transition-all flex flex-col">
                    <div class="relative aspect-[4/3] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/tech-led.webp')) ? asset('images/generated/tech-led.webp') : asset('images/generated/hero-technology.webp') }}"
                             alt="Commercial LED display and digital signage infrastructure"
                             width="1344" height="756"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover object-center">
                        <span class="absolute top-4 left-4 text-xs font-bold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">Digital Signage</span>
                    </div>
                    <div class="p-7 space-y-4 flex-1">
                    <h3 class="text-2xl font-extrabold text-[#102a56]">Commercial LED Screen &amp; Displays</h3>
                    <p class="text-sm text-[#3c4f6b] leading-relaxed">
                        Commercial display systems, indoor presentation video screens, high-visibility digital display boards, and interactive information kiosks for conference rooms, reception areas, and commercial establishments.
                    </p>
                    <div class="p-4 rounded-2xl bg-[#eff6ff]/70 border border-[#d8e4f5] text-xs text-[#102a56] space-y-1.5">
                        <strong class="block text-[#071426] font-bold">Category Highlights:</strong>
                        <div>• Indoor &amp; Outdoor Commercial Display Video Systems</div>
                        <div>• Interactive Digital Information Panels &amp; Signage</div>
                        <div>• Digital Display Management for Enterprise Spaces</div>
                    </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

</div>
@endsection

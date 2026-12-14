@extends('layouts.app')

@section('title', 'Master Products Catalogue - Nxtperson Private Limited')
@section('meta_description', 'Nxtperson Products Catalogue: Explore IT Products, Sustainable Food Packaging, and Agricultural Inputs across all business verticals.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">Products Catalogue</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Cross-Industry Product Directory</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Complete Catalogue
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Commercial Products & Solutions
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Explore our integrated offerings across Enterprise IT Hardware, Eco-Friendly Food Packaging, and Certified Agricultural Inputs.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: 3 VERTICAL PRODUCT CLUSTERS -->
    <section class="py-14 sm:py-16 bg-slate-50 border-b border-slate-200">
        <div class="agri-container space-y-16">
            
            <!-- 1. IT Products Cluster -->
            <div class="space-y-6">
                <div class="flex items-center justify-between flex-wrap gap-4 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                            <x-icon name="cpu" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">IT Enterprise Products</h2>
                            <p class="text-xs text-slate-500">Commercial hardware, surveillance, and network infrastructure</p>
                        </div>
                    </div>
                    <a href="{{ route('products.it') }}" class="text-xs font-bold text-blue-700 hover:underline">
                        View Dedicated IT Hardware Page →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- CCTV -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                            <x-icon name="camera" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">CCTV Surveillance</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">IP cameras, night vision, NVR recording units & perimeter analytics.</p>
                    </div>

                    <!-- POS -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                            <x-icon name="credit-card" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Enterprise POS</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Touch terminals, barcode scanners, receipt printers & inventory POS.</p>
                    </div>

                    <!-- Firewall -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                            <x-icon name="shield-check" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Firewall & Security</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">UTM firewalls, branch VPN routers, intrusion prevention & DDoS filters.</p>
                    </div>

                    <!-- LED Screen -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center">
                            <x-icon name="monitor" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">Commercial LED Screen</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">High-pitch indoor/outdoor video walls, interactive kiosks & retail signage.</p>
                    </div>
                </div>
            </div>

            <!-- 2. Food Packaging Products Cluster -->
            <div class="space-y-6">
                <div class="flex items-center justify-between flex-wrap gap-4 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                            <x-icon name="package" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">Food Packaging & Disposable Products</h2>
                            <p class="text-xs text-slate-500">Sugarcane bagasse tableware, paper food service disposables, aluminium containers & commercial plastic</p>
                        </div>
                    </div>
                    <a href="{{ route('products.food-packaging') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                        View Detailed Packaging Page →
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Bagasse -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <h3 class="text-base font-bold text-[#0c365b]">1. Bagasse Products</h3>
                        <ul class="text-xs text-slate-600 space-y-1">
                            <li>• Bagasse Bowls</li>
                            <li>• Bagasse Plates</li>
                            <li>• Bagasse Food Trays</li>
                            <li>• Wooden Spoons</li>
                        </ul>
                    </div>

                    <!-- Paper -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <h3 class="text-base font-bold text-[#0c365b]">2. Paper Products</h3>
                        <ul class="text-xs text-slate-600 space-y-1">
                            <li>• Paper Cups</li>
                            <li>• Paper Plates</li>
                            <li>• Food Wrapping Paper</li>
                            <li>• Paper Bowls & Tissues</li>
                        </ul>
                    </div>

                    <!-- Aluminium -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <h3 class="text-base font-bold text-[#0c365b]">3. Aluminium Foil Products</h3>
                        <ul class="text-xs text-slate-600 space-y-1">
                            <li>• Aluminium Foil Containers</li>
                            <li>• Aluminium Foil Rolls</li>
                            <li>• Silver Plates</li>
                            <li>• Silver Bowls</li>
                        </ul>
                    </div>

                    <!-- Plastic -->
                    <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-3">
                        <h3 class="text-base font-bold text-[#0c365b]">4. Plastic Products</h3>
                        <ul class="text-xs text-slate-600 space-y-1">
                            <li>• Hinged Plastic Boxes</li>
                            <li>• Plastic Cups</li>
                            <li>• Plastic Containers</li>
                            <li>• Plastic Spoons & Cling Film</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 3. Agricultural Inputs Cluster -->
            <div class="space-y-6">
                <div class="flex items-center justify-between flex-wrap gap-4 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center font-black">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">Agricultural Inputs Directory</h2>
                            <p class="text-xs text-slate-500">Live database of certified seeds, organic fertilizers & crop protection</p>
                        </div>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-bold text-amber-700 hover:underline">
                        Open Live Input Catalog →
                    </a>
                </div>

                <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="space-y-2">
                        <h3 class="text-lg font-bold text-[#0c365b]">Certified Input Brands & Pincode Distributor Directory</h3>
                        <p class="text-xs sm:text-sm text-slate-600 max-w-2xl leading-relaxed">
                            Search hundreds of verified input products from trusted manufacturers such as IFFCO, GSFC, Bayer, and local Gujarat producers. Compare composition, application dosage, and locate nearest authorized agro stores.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('manufacturers.index') }}" class="px-4 py-2.5 rounded-full bg-slate-100 text-slate-800 font-bold text-xs hover:bg-slate-200 transition-colors">
                            Manufacturers Directory
                        </a>
                        <a href="{{ route('distributors.index') }}" class="px-4 py-2.5 rounded-full bg-[#00875a] text-white font-bold text-xs hover:bg-emerald-700 transition-colors">
                            Locate by Pincode
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

</div>
@endsection

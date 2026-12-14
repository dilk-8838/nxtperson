@extends('layouts.app')

@section('title', 'Food Packaging & Disposable Solutions - Nxtperson Private Limited')
@section('meta_description', 'Sustainable and Commercial Food Packaging: Biodegradable Bagasse Tableware, Paper Products, Aluminium Foil Containers, and Commercial Disposables.')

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
                    <span class="text-emerald-800 font-semibold">Food Packaging & Disposable</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Sustainable Packaging Division</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200/80">
        <div class="agri-container">
            <div class="max-w-4xl space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100/70 text-emerald-900 text-xs font-bold tracking-wide uppercase">
                    <x-icon name="package" class="w-4 h-4 text-emerald-800" />
                    <span>Food Packaging & Disposable Solutions</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Sustainable, Safe & Reliable<br>
                    <span class="text-[#00875a]">Food Packaging Solutions</span><br>
                    For Modern Food Businesses.
                </h1>

                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Nxtperson provides a comprehensive range of eco-friendly, biodegradable, and commercial food packaging products designed to help restaurants, caterers, cloud kitchens, and institutional food providers serve food safely while reducing environmental impact.
                </p>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    In alignment with our core philosophy of <strong>People, Profit, and Planet</strong>, our packaging vertical bridges sustainable materials (sugarcane bagasse, food-grade paper, recyclable aluminium) with heavy-duty commercial performance.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('products.food-packaging') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#00875a] hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition-all">
                        <span>Explore Packaging Products</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm border border-slate-300 shadow-2xs transition-all">
                        <span>Request Bulk Quotation</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: FOUR PACKAGING MATERIAL VERTICALS -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-14">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Material Categories
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Comprehensive Packaging Portfolio
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Engineered for high-temperature resistance, oil-barrier protection, leak-proof delivery, and environmental responsibility.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- 1. Bagasse Products -->
                <div id="bagasse" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-md transition-all space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                        <x-icon name="leaf" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Bagasse Products</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        100% biodegradable and compostable tableware manufactured from natural sugarcane pulp. Microwave-safe, freezer-safe, and oil-resistant.
                    </p>
                    <ul class="text-xs text-slate-700 space-y-1 font-semibold pt-1">
                        <li>• Bagasse Bowls</li>
                        <li>• Bagasse Plates</li>
                        <li>• Multi-Compartment Food Trays</li>
                        <li>• Eco-Friendly Wooden Spoons</li>
                    </ul>
                </div>

                <!-- 2. Paper Products -->
                <div id="paper" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-md transition-all space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black">
                        <x-icon name="file-text" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Paper Products</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Food-grade paper packaging manufactured with greaseproof coatings for hot and cold beverages, take-away snacks, and catering.
                    </p>
                    <ul class="text-xs text-slate-700 space-y-1 font-semibold pt-1">
                        <li>• Paper Cups</li>
                        <li>• Heavy-Duty Paper Plates</li>
                        <li>• Food Wrapping & Butter Paper</li>
                        <li>• Leak-Proof Paper Bowls & Tissues</li>
                    </ul>
                </div>

                <!-- 3. Aluminium Foil Products -->
                <div id="aluminium" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-md transition-all space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-black">
                        <x-icon name="box" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Aluminium Foil Products</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Heavy-duty aluminium foil containers and wraps engineered for exceptional heat retention, hygiene, and safe food transport.
                    </p>
                    <ul class="text-xs text-slate-700 space-y-1 font-semibold pt-1">
                        <li>• Aluminium Foil Containers with Lids</li>
                        <li>• Commercial Aluminium Foil Rolls</li>
                        <li>• Silver Paper Plates</li>
                        <li>• Silver Paper Bowls for Events</li>
                    </ul>
                </div>

                <!-- 4. Plastic Products -->
                <div id="plastic" class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:border-emerald-400 hover:shadow-md transition-all space-y-4">
                    <div class="h-10 w-10 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center font-black">
                        <x-icon name="archive" class="w-5 h-5" />
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Plastic Products</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Rigid and flexible food-grade plastic containers offering leak-proof closure, optical clarity, and commercial durability.
                    </p>
                    <ul class="text-xs text-slate-700 space-y-1 font-semibold pt-1">
                        <li>• Hinged Plastic Boxes</li>
                        <li>• Clear Plastic Cups & Glasses</li>
                        <li>• Microwavable Round Containers</li>
                        <li>• Cutlery & Food-Grade Cling Film</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: SECTORS WE SERVE -->
    <section class="py-14 bg-slate-50 border-t border-slate-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <h3 class="text-2xl font-black text-[#0c365b]">Industries We Supply</h3>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Reliable, timely bulk wholesale delivery to commercial food enterprises.</p>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center text-xs font-bold text-slate-700">
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">Quick Service Restaurants (QSRs)</div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">Cloud Kitchens & Delivery Brands</div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">Event & Wedding Caterers</div>
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">Corporate & Institutional Canteens</div>
            </div>
        </div>
    </section>

</div>
@endsection

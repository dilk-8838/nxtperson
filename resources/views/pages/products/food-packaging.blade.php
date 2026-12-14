@extends('layouts.app')

@section('title', 'Food Packaging & Disposable Products - Bagasse, Paper, Aluminium, Plastic - Nxtperson')
@section('meta_description', 'Nxtperson Food Packaging & Disposable Products: Bagasse Bowls, Plates, Paper Cups, Aluminium Foil Containers, and Plastic Food Supplies.')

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
                    <span class="text-emerald-800 font-semibold">Food Packaging Products</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Commercial Food Packaging Portfolio</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-gradient-to-b from-stone-50/50 via-white to-white border-b border-stone-200">
        <div class="agri-container">
            <div class="max-w-4xl space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Wholesale Packaging Catalogue
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                    Food Packaging & Disposable Products
                </h1>
                <p class="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    Complete wholesale portfolio of eco-friendly biodegradable bagasse tableware, food-grade paper products, heavy-duty aluminium foil containers, and commercial plastic disposables.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 2: FOUR OFFICIAL CLIENT PRODUCT CATEGORIES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container space-y-14">
            
            <!-- Category 1: Bagasse Products -->
            <div id="bagasse" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-stone-200 flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-emerald-100 text-[#00875a] flex items-center justify-center font-black">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">1. Bagasse Products</h2>
                            <p class="text-xs text-slate-500">100% natural sugarcane pulp, compostable and eco-friendly</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-bold text-xs">Biodegradable</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Bagasse Bowls</strong>
                        <p class="text-xs text-slate-600">Eco-friendly disposable bowls suitable for hot soups, curries, and food service.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Bagasse Plates</strong>
                        <p class="text-xs text-slate-600">Rigid round and multi-compartment dining plates manufactured from sugarcane pulp.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Bagasse Food Trays</strong>
                        <p class="text-xs text-slate-600">Compartment meal trays with matching covers for catering and takeaway meals.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Wooden Spoons</strong>
                        <p class="text-xs text-slate-600">Natural birchwood disposable spoons, forks, and cutlery sets.</p>
                    </div>
                </div>
            </div>

            <!-- Category 2: Paper Products -->
            <div id="paper" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-stone-200 flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-black">
                            <x-icon name="file-text" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">2. Paper Products</h2>
                            <p class="text-xs text-slate-500">Food-grade virgin paper with greaseproof and leak-proof barriers</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-900 font-bold text-xs">Food Grade</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Paper Cups</strong>
                        <p class="text-xs text-slate-600">Single and double-wall insulated paper cups for hot and cold beverages.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Paper Plates</strong>
                        <p class="text-xs text-slate-600">Food-grade disposable paper plates for catering, dining, and snacks.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Food Wrapping Paper</strong>
                        <p class="text-xs text-slate-600">Grease-resistant food wrapping sheets and rolls for sandwiches, rotis, and bakery.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Paper Bowls</strong>
                        <p class="text-xs text-slate-600">Leak-resistant paper bowls for takeaway soups, desserts, and meals.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Tissue Paper</strong>
                        <p class="text-xs text-slate-600">Absorbent table napkins, dispenser tissues, and kitchen rolls.</p>
                    </div>
                </div>
            </div>

            <!-- Category 3: Aluminium Foil Products -->
            <div id="aluminium" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-stone-200 flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-black">
                            <x-icon name="box" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">3. Aluminium Foil Products</h2>
                            <p class="text-xs text-slate-500">Superior heat retention and moisture-tight seal for catering delivery</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 font-bold text-xs">Heat Retaining</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Aluminium Foil Containers</strong>
                        <p class="text-xs text-slate-600">Rectangular and circular aluminium containers with matching foil or board lids.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Aluminium Foil Rolls</strong>
                        <p class="text-xs text-slate-600">Commercial aluminium wrapping foil rolls for food preservation and catering.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Silver Plates</strong>
                        <p class="text-xs text-slate-600">Laminated silver finish paper plates for events and food service.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Silver Bowls</strong>
                        <p class="text-xs text-slate-600">Laminated round silver bowls for gravies, sweets, and side dishes.</p>
                    </div>
                </div>
            </div>

            <!-- Category 4: Plastic Products -->
            <div id="plastic" class="p-8 rounded-3xl bg-stone-50 border border-stone-200/90 shadow-xs space-y-6">
                <div class="flex items-center justify-between pb-3 border-b border-stone-200 flex-wrap gap-2">
                    <div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center font-black">
                            <x-icon name="archive" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 class="text-2xl font-black text-[#0c365b]">4. Plastic Products</h2>
                            <p class="text-xs text-slate-500">Commercial food-grade rigid containers and protective films</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-teal-100 text-teal-900 font-bold text-xs">Commercial Grade</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Hinged Plastic Boxes</strong>
                        <p class="text-xs text-slate-600">Clear clamshell boxes for bakery, salads, and snacks.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Plastic Cups</strong>
                        <p class="text-xs text-slate-600">Clear PP/PET cold drink cups & dessert glasses.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Plastic Containers</strong>
                        <p class="text-xs text-slate-600">Microwavable round and rectangular food delivery containers.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Plastic Spoons</strong>
                        <p class="text-xs text-slate-600">Heavy-duty food-grade plastic spoons, forks, and knives.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-1">
                        <strong class="text-sm font-bold text-[#0c365b] block">Cling Film</strong>
                        <p class="text-xs text-slate-600">Food-grade stretch cling film rolls for freshness sealing.</p>
                    </div>
                </div>
            </div>

        </div>
    </section>

</div>
@endsection

@extends('layouts.app')

@section('title', 'Packaging & Paper Products - Bagasse, Paper, Aluminium, Plastic - NxTPerson')
@section('meta_description', 'NxTPerson Packaging & Paper Products: Bagasse Bowls, Plates, Paper Cups, Aluminium Foil Containers, and Food Service Supplies.')

@section('content')
<div class="bg-[#fff8ee] text-[#292524] antialiased selection:bg-[#efe4d2] selection:text-[#292524]">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-[#e5d5bc] bg-[#efe4d2]/80 py-3">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-[#5c534a]" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-[#b0511a] transition-colors">Home</a>
                    <span class="text-[#b8a382]">/</span>
                    <a href="{{ route('products.catalogue') }}" class="hover:text-[#b0511a] transition-colors">Products</a>
                    <span class="text-[#b8a382]">/</span>
                    <span class="text-[#292524] font-bold">Packaging &amp; Paper Products</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#292524] border border-[#d4bc99] font-semibold">
                    <span class="h-2 w-2 rounded-full bg-[#c65d21]"></span>
                    <span>Commercial Food Packaging Portfolio</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO -->
    <section class="py-12 sm:py-16 bg-[#fff8ee] pattern-pack-kraft border-b border-[#e5d5bc]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-block text-xs font-bold uppercase tracking-wider text-[#292524] bg-[#efe4d2] border border-[#d4bc99] px-3.5 py-1 rounded-full">
                        Wholesale Packaging Catalogue
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#292524] tracking-tight leading-[1.14]">
                        Packaging &amp; Paper Products
                    </h1>
                    <p class="text-base sm:text-lg text-[#5c534a] leading-relaxed font-normal max-w-2xl">
                        Wholesale portfolio of sugarcane-fibre bagasse tableware, paper cups and takeaway packaging, aluminium foil containers, and commercial disposables for hospitality and food service.
                    </p>
                </div>
                <div class="lg:col-span-5">
                    <div class="relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#d4bc99] shadow-lg bg-[#292524]">
                        <img src="{{ file_exists(public_path('images/generated/hero-packaging.webp')) ? asset('images/generated/hero-packaging.webp') : asset('images/about/farm_vision.jpg') }}"
                             alt="Commercial food packaging products including bagasse boxes, paper cups and aluminium containers"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: FOUR OFFICIAL CLIENT PRODUCT CATEGORIES -->
    <x-section-bar :items="[
        'bagasse' => __('sections.bagasse'),
        'paper' => __('sections.paper'),
        'aluminium' => __('sections.foil'),
        'plastic' => __('sections.disposables'),
    ]" />

    <section class="py-16 sm:py-20 bg-[#fff8ee]">
        <div class="agri-container space-y-12">

            <!-- Category 1: Bagasse Products -->
            <div id="bagasse" class="overflow-hidden rounded-3xl bg-white border border-[#e5d5bc] shadow-sm">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-4 relative min-h-[220px] bg-[#efe4d2] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/pack-bagasse.webp')) ? asset('images/generated/pack-bagasse.webp') : asset('images/generated/hero-packaging.webp') }}"
                             alt="Moulded sugarcane-fibre bagasse plates, bowls and hinged meal trays"
                             width="1152" height="864" loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="lg:col-span-8 p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-[#efe4d2] flex-wrap gap-2">
                            <div>
                                <h2 class="text-2xl font-extrabold text-[#292524]">Bagasse Products</h2>
                                <p class="text-xs text-[#5c534a]">Sugarcane-fibre tableware formats for takeaway and commercial meal service</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] font-bold text-xs">Sugarcane Fibre</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Bagasse Bowls</strong>
                                <p class="text-xs text-[#5c534a]">Disposable bowls suitable for hot soups, curries, and commercial meal service.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Bagasse Plates</strong>
                                <p class="text-xs text-[#5c534a]">Rigid round and multi-compartment dining plates formed from sugarcane fibre.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Bagasse Food Trays</strong>
                                <p class="text-xs text-[#5c534a]">Compartment meal trays with matching covers for catering and takeaway meals.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Wooden Spoons</strong>
                                <p class="text-xs text-[#5c534a]">Disposable wooden spoons, forks, and cutlery sets for food service.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category 2: Paper Products -->
            <div id="paper" class="overflow-hidden rounded-3xl bg-white border border-[#e5d5bc] shadow-sm">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-4 relative min-h-[220px] bg-[#efe4d2] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/pack-paper.webp')) ? asset('images/generated/pack-paper.webp') : asset('images/generated/hero-packaging.webp') }}"
                             alt="Kraft paper carry bags, takeaway beverage cups and paper bowls"
                             width="1152" height="864" loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="lg:col-span-8 p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-[#efe4d2] flex-wrap gap-2">
                            <div>
                                <h2 class="text-2xl font-extrabold text-[#292524]">Paper Products</h2>
                                <p class="text-xs text-[#5c534a]">Takeaway cups, wrapping sheets, bowls, and table napkins</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] font-bold text-xs">Paper Range</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Paper Cups</strong>
                                <p class="text-xs text-[#5c534a]">Single and double-wall paper cups for hot and cold beverages.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Paper Plates</strong>
                                <p class="text-xs text-[#5c534a]">Disposable paper plates for catering, dining, and snacks.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Food Wrapping Paper</strong>
                                <p class="text-xs text-[#5c534a]">Grease-resistant wrapping sheets and rolls for sandwiches, rotis, and bakery.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Paper Bowls</strong>
                                <p class="text-xs text-[#5c534a]">Takeaway paper bowls for soups, desserts, and meals.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Tissue Paper</strong>
                                <p class="text-xs text-[#5c534a]">Absorbent table napkins, dispenser tissues, and kitchen rolls.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category 3: Aluminium Foil Products -->
            <div id="aluminium" class="overflow-hidden rounded-3xl bg-white border border-[#e5d5bc] shadow-sm">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-4 relative min-h-[220px] bg-[#efe4d2] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/pack-aluminium.webp')) ? asset('images/generated/pack-aluminium.webp') : asset('images/generated/hero-packaging.webp') }}"
                             alt="Disposable rectangular aluminium foil containers with lids and foil rolls"
                             width="1152" height="864" loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="lg:col-span-8 p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-[#efe4d2] flex-wrap gap-2">
                            <div>
                                <h2 class="text-2xl font-extrabold text-[#292524]">Aluminium Foil Products</h2>
                                <p class="text-xs text-[#5c534a]">Containers, rolls, and laminated plates suited for catering delivery</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] font-bold text-xs">Foil Range</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Aluminium Foil Containers</strong>
                                <p class="text-xs text-[#5c534a]">Rectangular and circular aluminium containers with matching foil or board lids.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Aluminium Foil Rolls</strong>
                                <p class="text-xs text-[#5c534a]">Commercial aluminium wrapping foil rolls for catering kitchens.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Silver Plates</strong>
                                <p class="text-xs text-[#5c534a]">Laminated silver finish paper plates for events and food service.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Silver Bowls</strong>
                                <p class="text-xs text-[#5c534a]">Laminated round silver bowls for gravies, sweets, and side dishes.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category 4: Commercial Disposables -->
            <div id="plastic" class="overflow-hidden rounded-3xl bg-white border border-[#e5d5bc] shadow-sm">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-4 relative min-h-[220px] bg-[#efe4d2] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/pack-disposables.webp')) ? asset('images/generated/pack-disposables.webp') : asset('images/generated/hero-packaging.webp') }}"
                             alt="Assortment of commercial takeaway boxes, containers, cups and cutlery"
                             width="1152" height="864" loading="lazy" decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="lg:col-span-8 p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-[#efe4d2] flex-wrap gap-2">
                            <div>
                                <h2 class="text-2xl font-extrabold text-[#292524]">Commercial Disposables</h2>
                                <p class="text-xs text-[#5c534a]">Rigid delivery containers, cups, cutlery, and stretch films</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] font-bold text-xs">Commercial Range</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Hinged Plastic Boxes</strong>
                                <p class="text-xs text-[#5c534a]">Clear clamshell boxes for bakery, salads, and snacks.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Plastic Cups</strong>
                                <p class="text-xs text-[#5c534a]">Clear PP/PET cold drink cups and dessert glasses.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Plastic Containers</strong>
                                <p class="text-xs text-[#5c534a]">Microwavable round and rectangular delivery containers.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Plastic Spoons</strong>
                                <p class="text-xs text-[#5c534a]">Heavy-duty disposable spoons, forks, and knives.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc] space-y-1">
                                <strong class="text-sm font-bold text-[#292524] block">Cling Film</strong>
                                <p class="text-xs text-[#5c534a]">Commercial stretch cling film rolls for takeaway sealing.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

</div>
@endsection

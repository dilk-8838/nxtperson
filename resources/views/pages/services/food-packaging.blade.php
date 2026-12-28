@extends('layouts.app')

@section('title', 'Food Packaging & Disposable Solutions - Nxtperson Private Limited')
@section('meta_description', 'Commercial food packaging products: bagasse tableware, paper food packaging, aluminium foil containers and rolls, and takeaway disposables.')
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#fff8ee] text-[#292524] antialiased selection:bg-[#efe4d2] selection:text-[#292524]">
    <!-- Top Breadcrumb Strip -->
    <div class="bg-[#efe4d2]/80 border-b border-[#e5d5bc] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-[#5c534a]" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#c65d21] transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#5c534a]/80">Industry Service</span>
                <span aria-hidden="true">/</span>
                <span class="text-[#292524] font-bold">Food Packaging &amp; Disposable</span>
            </nav>
        </div>
    </div>

    <!-- 1. Warm Studio Product-Focused Hero -->
    <section class="py-14 sm:py-16 lg:py-20 bg-[#fff8ee] pattern-pack-kraft border-b border-[#e5d5bc]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-5 theme-fade-up">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] text-xs font-bold uppercase tracking-wider">
                        <x-icon name="package" class="w-4 h-4 text-[#c65d21]" />
                        <span>Vertical 03 — Packaging &amp; Paper Products</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#292524] tracking-tight leading-[1.14]">
                        Practical Food Packaging for
                        <span class="text-[#c65d21] block mt-1">Modern Food &amp; Hospitality Businesses.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#5c534a] leading-relaxed max-w-xl">
                        Supplying bagasse tableware, paper packaging, aluminium foil containers and rolls, and commercial disposables designed for restaurants, caterers, cloud kitchens, and institutional kitchens.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('products.food-packaging') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#c65d21] hover:bg-[#292524] text-white font-bold text-sm shadow-md shadow-orange-950/15 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                            <span>Browse Packaging Products</span>
                        </a>
                        <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-white hover:bg-[#efe4d2]/60 text-[#292524] font-bold text-sm border border-[#d4bc99] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                            <span>Request Bulk Enquiry</span>
                        </a>
                    </div>
                </div>

                <!-- Photorealistic Packaging Studio Photography -->
                <div class="lg:col-span-6 theme-fade-up" style="animation-delay: 80ms;">
                    <div class="relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#d4bc99] shadow-xl shadow-[#292524]/15 bg-[#292524]">
                        <img src="{{ file_exists(public_path('images/generated/hero-packaging.webp')) ? asset('images/generated/hero-packaging.webp') : asset('images/about/farm_vision.jpg') }}"
                             alt="Studio arrangement of unbranded bagasse tableware, kraft bags, paper cups and aluminium foil containers"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Four Product Categories -->
    <section class="py-14 sm:py-16 bg-[#efe4d2]/45 border-b border-[#e5d5bc]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-[#292524] bg-white border border-[#d4bc99] px-3 py-1 rounded-full">
                    Product Categories
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#292524] tracking-tight mt-3">
                    Packaging &amp; Disposable Portfolio
                </h2>
                <p class="text-sm sm:text-base text-[#5c534a] mt-2">
                    Practical material options suited for takeaway, delivery, catering, and everyday commercial food service.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <article id="bagasse" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a]/60 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">Eco-Friendly Bagasse Tableware</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Sugarcane-fibre tableware options for meal service, events, and takeaway menus seeking plant-based alternatives.
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• Bowls</li>
                            <li>• Plates</li>
                            <li>• Meal Trays</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#bagasse" class="text-xs font-bold text-[#00875a] hover:underline">View Bagasse Range</a>
                </article>

                <article id="paper" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-orange-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-[#fff4ea] text-[#ea580c] flex items-center justify-center">
                            <x-icon name="file-text" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">Paper Food Packaging Solutions</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Paper-based cups, wraps, and takeaway formats for beverages, quick bites, bakery counters, and catering.
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• Paper Cups</li>
                            <li>• Food Wrapping Paper</li>
                            <li>• Paper Bowls &amp; Plates</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#paper" class="text-xs font-bold text-[#ea580c] hover:underline">View Paper Range</a>
                </article>

                <article id="aluminium" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-slate-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-slate-100 text-[#0c365b] flex items-center justify-center">
                            <x-icon name="box" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">Aluminium Foil Containers &amp; Rolls</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Aluminium containers and wrapping rolls suited for packed meals, delivery kitchens, and catering prep.
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• Containers with Lids</li>
                            <li>• Foil Rolls</li>
                            <li>• Silver Plates &amp; Bowls</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#aluminium" class="text-xs font-bold text-[#0c365b] hover:underline">View Foil Range</a>
                </article>

                <article id="plastic" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                            <x-icon name="archive" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">Commercial Disposable Products</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Everyday disposable containers, boxes, cutlery, and film formats for high-volume commercial food service.
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• Hinged Containers</li>
                            <li>• Cups &amp; Cutlery</li>
                            <li>• Commercial Disposables</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#plastic" class="text-xs font-bold text-[#1d4ed8] hover:underline">View Disposable Range</a>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. Materials, Applications & Industries Served -->
    <section class="py-14 sm:py-16 bg-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <h2 class="text-2xl font-extrabold text-[#0c365b]">Industries Served</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">Quick Service Restaurants (QSRs)</strong>
                            <span class="text-xs text-slate-600">Takeaway cups, wrapping paper, meal boxes, and cutlery.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">Cloud Kitchens &amp; Delivery Brands</strong>
                            <span class="text-xs text-slate-600">Meal trays, foil containers, and compact delivery packaging.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">Event &amp; Wedding Caterers</strong>
                            <span class="text-xs text-slate-600">Plates, bowls, serving disposables, and bulk foil rolls.</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">Corporate &amp; Institutional Canteens</strong>
                            <span class="text-xs text-slate-600">Consistent supply options across bagasse, paper, and foil formats.</span>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-5 p-6 sm:p-8 rounded-2xl bg-[#fff4ea]/60 border border-orange-200 space-y-4">
                    <h3 class="text-xl font-bold text-[#0c365b]">Bulk &amp; Wholesale Enquiries</h3>
                    <p class="text-sm text-slate-700 leading-relaxed">
                        Contact our team with product categories, sizes, and estimated quantities to discuss specifications and availability. Note: specific product compliance documents should be confirmed per SKU during ordering.
                    </p>
                    <a href="{{ route('contact.index') }}" class="min-h-[44px] w-full inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#ea580c] hover:bg-orange-700 text-white font-bold text-sm transition-colors">
                        Request Bulk Quotation
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="orange"
        heading="Explore Our Food Packaging &amp; Disposable Catalogue"
        description="View packaging product categories alongside IT and agricultural offerings in our master catalogue."
    />
</div>
@endsection

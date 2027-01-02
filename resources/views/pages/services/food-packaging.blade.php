@extends('layouts.app')

@section('title', __('pages.food_packaging.title'))
@section('meta_description', __('pages.food_packaging.meta_description'))
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#fff8ee] text-[#292524] antialiased selection:bg-[#efe4d2] selection:text-[#292524]">
    <!-- Top Breadcrumb Strip -->
    <div class="bg-[#efe4d2]/80 border-b border-[#e5d5bc] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-[#5c534a]" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
                <a href="{{ route('home') }}" class="hover:text-[#b0511a] transition-colors">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#5c534a]">{{ __('pages.food_packaging.breadcrumb_parent') }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-[#292524] font-bold">{{ __('pages.food_packaging.breadcrumb_current') }}</span>
            </nav>
        </div>
    </div>

    <!-- 1. Warm Studio Product-Focused Hero -->
    <section class="py-14 sm:py-16 lg:py-20 bg-[#fff8ee] pattern-pack-kraft border-b border-[#e5d5bc]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-5 theme-fade-up">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#efe4d2] text-[#292524] border border-[#d4bc99] text-xs font-bold uppercase tracking-wider">
                        <x-icon name="package" class="w-4 h-4 text-[#b0511a]" />
                        <span>{{ __('pages.food_packaging.badge') }}</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#292524] tracking-tight leading-[1.14]">
                        {{ __('messages.pages_public.pack_h1_1') }}
                        <span class="text-[#b0511a] block mt-1">{{ __('messages.pages_public.pack_h1_2') }}</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#5c534a] leading-relaxed max-w-xl">
                        {{ __('pages.food_packaging.lead') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('products.food-packaging') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#b0511a] hover:bg-[#292524] text-white font-bold text-sm shadow-md shadow-orange-950/15 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                            <span>{{ __('pages.food_packaging.cta_browse') }}</span>
                        </a>
                        <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-white hover:bg-[#efe4d2]/60 text-[#292524] font-bold text-sm border border-[#d4bc99] transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                            <span>{{ __('pages.food_packaging.cta_bulk') }}</span>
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

    <x-section-bar :items="[
        'product-range' => __('sections.range'),
        'industries' => __('sections.industries'),
    ]" />

    <!-- 2. Four Product Categories -->
    <section id="product-range" class="py-14 sm:py-16 bg-[#efe4d2]/45 border-b border-[#e5d5bc]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-[#292524] bg-white border border-[#d4bc99] px-3 py-1 rounded-full">
                    {{ __('pages.food_packaging.cat_badge') }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#292524] tracking-tight mt-3">
                    {{ __('pages.food_packaging.cat_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-[#5c534a] mt-2">
                    {{ __('pages.food_packaging.cat_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <article id="bagasse" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a]/60 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.food_packaging.c1_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            {{ __('pages.food_packaging.c1_d') }}
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• {{ __('extra.pack_items.bowls') }}</li>
                            <li>• {{ __('extra.pack_items.plates') }}</li>
                            <li>• {{ __('extra.pack_items.meal_trays') }}</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#bagasse" class="text-xs font-bold text-[#007a51] hover:underline">{{ __('pages.food_packaging.c1_cta') }}</a>
                </article>

                <article id="paper" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-orange-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-[#fff4ea] text-[#c2410c] flex items-center justify-center">
                            <x-icon name="file-text" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.food_packaging.c2_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            {{ __('pages.food_packaging.c2_d') }}
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• {{ __('extra.pack_items.paper_cups') }}</li>
                            <li>• {{ __('extra.pack_items.wrapping_paper') }}</li>
                            <li>• {{ __('extra.pack_items.paper_bowls') }}</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#paper" class="text-xs font-bold text-[#c2410c] hover:underline">{{ __('pages.food_packaging.c2_cta') }}</a>
                </article>

                <article id="aluminium" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-slate-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-slate-100 text-[#0c365b] flex items-center justify-center">
                            <x-icon name="box" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.food_packaging.c3_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            {{ __('pages.food_packaging.c3_d') }}
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• {{ __('extra.pack_items.lids') }}</li>
                            <li>• {{ __('extra.pack_items.foil_rolls') }}</li>
                            <li>• {{ __('extra.pack_items.silver_plates') }}</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#aluminium" class="text-xs font-bold text-[#0c365b] hover:underline">{{ __('pages.food_packaging.c3_cta') }}</a>
                </article>

                <article id="plastic" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                            <x-icon name="archive" class="w-5 h-5" />
                        </div>
                        <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.food_packaging.c4_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            {{ __('pages.food_packaging.c4_d') }}
                        </p>
                        <ul class="text-xs text-slate-700 space-y-1 font-semibold">
                            <li>• {{ __('extra.pack_items.hinged') }}</li>
                            <li>• {{ __('extra.pack_items.cutlery') }}</li>
                            <li>• {{ __('extra.pack_items.disposables') }}</li>
                        </ul>
                    </div>
                    <a href="{{ route('products.food-packaging') }}#plastic" class="text-xs font-bold text-[#1d4ed8] hover:underline">{{ __('pages.food_packaging.c4_cta') }}</a>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. Materials, Applications & Industries Served -->
    <section id="industries" class="py-14 sm:py-16 bg-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 space-y-5">
                    <h2 class="text-2xl font-extrabold text-[#0c365b]">{{ __('pages.food_packaging.industries_heading') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">{{ __('extra.pack_items.qsr_t') }}</strong>
                            <span class="text-xs text-slate-600">{{ __('extra.pack_items.qsr_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">{{ __('extra.pack_items.cloud_t') }}</strong>
                            <span class="text-xs text-slate-600">{{ __('extra.pack_items.cloud_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">{{ __('extra.pack_items.cater_t') }}</strong>
                            <span class="text-xs text-slate-600">{{ __('extra.pack_items.cater_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <strong class="text-sm text-[#0c365b] block">{{ __('extra.pack_items.canteen_t') }}</strong>
                            <span class="text-xs text-slate-600">{{ __('extra.pack_items.canteen_d') }}</span>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-5 p-6 sm:p-8 rounded-2xl bg-[#fff4ea]/60 border border-orange-200 space-y-4">
                    <h3 class="text-xl font-bold text-[#0c365b]">{{ __('pages.food_packaging.bulk_heading') }}</h3>
                    <p class="text-sm text-slate-700 leading-relaxed">
                        {{ __('pages.food_packaging.bulk_desc') }}
                    </p>
                    <a href="{{ route('contact.index') }}" class="min-h-[44px] w-full inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#c2410c] hover:bg-orange-700 text-white font-bold text-sm transition-colors">
                        {{ __('pages.food_packaging.bulk_cta') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="orange"
        :heading="__('extra.catalogue.pack_heading')"
        :description="__('extra.catalogue.pack_desc')"
    />
</div>
@endsection

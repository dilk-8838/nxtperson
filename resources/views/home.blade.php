@extends('layouts.app')

@section('title', __('site.meta.home_title'))
@section('meta_description', __('site.meta.home_description'))

@section('content')
<!-- ==============================================================================================
     CR-012: FULL-SCREEN FOUR-SLIDE HOMEPAGE CAROUSEL
     Exact order: Technology | Agriculture | Packaging | Collaborate
============================================================================================== -->
<x-home-carousel />

<!-- ==============================================================================================
     THREE CORE BUSINESS VERTICALS (Corporate Landing Entry Points)
============================================================================================== -->
<section id="industry-verticals" class="pt-12 pb-14 sm:pt-16 sm:pb-18 bg-white border-b border-slate-200">
    <div class="agri-container">
        <div class="max-w-3xl mx-auto text-center mb-10 sm:mb-12">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-100 text-[#0c365b] text-xs font-bold tracking-wide uppercase mb-3">
                <x-icon name="briefcase" class="w-4 h-4 text-[#0c365b]" />
                <span>{{ __('messages.home_corporate.verticals_badge') }}</span>
            </div>
            <h2 class="text-3xl sm:text-4xl lg:text-[2.5rem] font-extrabold text-[#0c365b] tracking-tight leading-[1.15]">
                {{ __('messages.home_corporate.verticals_heading_1') }}
                <span class="block text-[#00875a] mt-1">{{ __('messages.home_corporate.verticals_heading_2') }}</span>
            </h2>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed max-w-2xl mx-auto">
                {{ __('messages.home_corporate.verticals_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
            <!-- VERTICAL 01: IT & Technology Service (Midnight Navy / Electric Blue / Cyan) -->
            <article class="bg-[#f8fbff] rounded-2xl border border-[#d8e4f5] shadow-xs hover:shadow-xl hover:border-[#2563eb] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up">
                <div>
                    <div class="relative aspect-[16/9] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/hero-technology.webp')) ? asset('images/generated/hero-technology.webp') : asset('images/services/satellite_land_mapping.jpg') }}"
                             alt="{{ __('site.home.v1_alt') }}"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#071426]/85 via-[#071426]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">{{ __('site.home.v1_badge') }}</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#bfdbfe]">{{ __('site.home.v1_caption') }}</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#102a56] leading-snug">{{ __('site.home.v1_title') }}</h2>
                        <p class="text-sm text-[#3c4f6b] leading-relaxed">
                            {{ __('site.home.v1_desc') }}
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#071426]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('services.it-technology') }}#consulting" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v1_item_1') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('services.it-technology') }}#erp" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v1_item_2') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('products.it') }}" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v1_item_3') }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#d8e4f5]">
                    <a href="{{ route('services.it-technology') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#2563eb] hover:bg-[#102a56] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#2563eb]">
                        <span>{{ __('site.home.v1_cta') }}</span>
                    </a>
                </div>
            </article>

            <!-- VERTICAL 02: Agriculture & Agritech (Forest Green / Sage / Earth) -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] shadow-xs hover:shadow-xl hover:border-[#15803d] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up" style="animation-delay: 60ms;">
                <div>
                    <div class="relative aspect-[16/9] bg-[#14532d] overflow-hidden">
                        <img src="{{ asset('images/hero/hero_field_panoramic.jpg') }}"
                             alt="{{ __('site.home.v2_alt') }}"
                             width="640" height="360"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#14532d]/85 via-[#14532d]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#14532d]/90 border border-white/25 px-3 py-1 rounded-full backdrop-blur-xs">{{ __('site.home.v2_badge') }}</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#eaf4e8]">{{ __('site.home.v2_caption') }}</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#14532d] leading-snug">{{ __('site.home.v2_title') }}</h2>
                        <p class="text-sm text-[#3f5a47] leading-relaxed">
                            {{ __('site.home.v2_desc') }}
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#14281b]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.farmer') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v2_item_1') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.agripreneur') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v2_item_2') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.institutional-buyers') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v2_item_3') }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#d4e4d0]/80">
                    <a href="{{ route('services.agriculture') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#15803d] hover:bg-[#14532d] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#15803d]">
                        <span>{{ __('site.home.v2_cta') }}</span>
                    </a>
                </div>
            </article>

            <!-- VERTICAL 03: Food Packaging & Disposable (Burnt Orange / Cream / Beige / Charcoal) -->
            <article class="bg-[#fff8ee] rounded-2xl border border-[#e5d5bc] shadow-xs hover:shadow-xl hover:border-[#c65d21] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up" style="animation-delay: 120ms;">
                <div>
                    <div class="relative aspect-[16/9] bg-[#292524] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/hero-packaging.webp')) ? asset('images/generated/hero-packaging.webp') : asset('images/about/farm_vision.jpg') }}"
                             alt="{{ __('site.home.v3_alt') }}"
                             width="1344" height="756"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#292524]/85 via-[#292524]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#292524]/90 border border-[#ea8a2f]/40 px-3 py-1 rounded-full">{{ __('site.home.v3_badge') }}</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#ffedd5]">{{ __('site.home.v3_caption') }}</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#292524] leading-snug">{{ __('site.home.v3_title') }}</h2>
                        <p class="text-sm text-[#5c534a] leading-relaxed">
                            {{ __('site.home.v3_desc') }}
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#292524]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#bagasse" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v3_item_1') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#paper" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v3_item_2') }}</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#aluminium" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">{{ __('site.home.v3_item_3') }}</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#e5d5bc]">
                    <a href="{{ route('services.food-packaging') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#c65d21] hover:bg-[#292524] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                        <span>{{ __('site.home.v3_cta') }}</span>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ==============================================================================================
     COMPANY STATISTICS & PARTNER ECOSYSTEM
============================================================================================== -->
<section class="py-12 sm:py-14 bg-slate-50 border-b border-slate-200">
    <div class="agri-container space-y-10">
        <!-- 4 Key Company Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6 text-center">
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#0c365b]">25+</div>
                <div class="text-sm font-bold text-slate-800 mt-1">{{ __('site.home.stat_1_label') }}</div>
                <p class="text-xs text-slate-600 mt-0.5">{{ __('site.home.stat_1_sub') }}</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#0c365b]">20+</div>
                <div class="text-sm font-bold text-slate-800 mt-1">{{ __('site.home.stat_2_label') }}</div>
                <p class="text-xs text-slate-600 mt-0.5">{{ __('site.home.stat_2_sub') }}</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a]">3</div>
                <div class="text-sm font-bold text-slate-800 mt-1">{{ __('site.home.stat_3_label') }}</div>
                <p class="text-xs text-slate-600 mt-0.5">{{ __('site.home.stat_3_sub') }}</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a]">2026</div>
                <div class="text-sm font-bold text-slate-800 mt-1">{{ __('site.home.stat_4_label') }}</div>
                <p class="text-xs text-slate-600 mt-0.5">{{ __('site.home.stat_4_sub') }}</p>
            </div>
        </div>

        <!-- Partner Ecosystem Strip -->
        <div class="pt-6 border-t border-slate-200/80">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600 shrink-0">
                    {{ __('site.home.partner_ecosystem') }}
                </span>
                <div class="flex items-center gap-3 sm:gap-5 flex-wrap justify-center text-xs font-extrabold text-slate-800">
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">
                        <img src="{{ asset('images/partners/ihub.jpg') }}" alt="{{ __('extra.partners_alt.ihub') }}" width="96" height="40" loading="lazy" decoding="async" class="h-8 w-auto object-contain">
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">
                        <img src="{{ asset('images/partners/aic-anand.jpg') }}" alt="AIC Anand Foundation — Anand Agricultural University" width="140" height="40" loading="lazy" decoding="async" class="h-8 w-auto object-contain rounded-sm">
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">
                        <img src="{{ asset('images/partners/sgpack.jpg') }}" alt="SG Pack" width="110" height="36" loading="lazy" decoding="async" class="h-8 w-auto object-contain">
                    </span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">
                        <img src="{{ asset('images/partners/iffco.jpg') }}" alt="{{ __('extra.partners_alt.iffco') }}" width="84" height="44" loading="lazy" decoding="async" class="h-9 w-auto object-contain">
                    </span>
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">GSFC</span>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs inline-flex items-center justify-center h-12">
                        <img src="{{ asset('images/partners/gnfc.jpg') }}" alt="GNFC" width="44" height="44" loading="lazy" decoding="async" class="h-9 w-auto object-contain">
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==============================================================================================
     FIVE-BENEFIT VALUE PROPOSITION STRIP
============================================================================================== -->
<section class="bg-white border-b border-slate-200 py-8 sm:py-10">
    <div class="agri-container">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 items-start">
            <!-- 1. Better Market Access -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="leaf" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">{{ __('site.home.b1_title') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __('site.home.b1_desc') }}</p>
                </div>
            </div>

            <!-- 2. Transparent Trade -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">{{ __('site.home.b2_title') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __('site.home.b2_desc') }}</p>
                </div>
            </div>

            <!-- 3. Higher Productivity -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="trending-up" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">{{ __('site.home.b3_title') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __('site.home.b3_desc') }}</p>
                </div>
            </div>

            <!-- 4. Climate Resilience -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="sprout" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">{{ __('site.home.b4_title') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __('site.home.b4_desc') }}</p>
                </div>
            </div>

            <!-- 5. Stronger Value Chain -->
            <div class="flex items-start gap-3 sm:col-span-2 lg:col-span-1">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="handshake" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">{{ __('site.home.b5_title') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">{{ __('site.home.b5_desc') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

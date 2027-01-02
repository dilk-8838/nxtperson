@extends('layouts.app')

@section('title', __('pages.it_technology.title'))
@section('meta_description', __('pages.it_technology.meta_description'))
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#f8fbff] text-[#071426] antialiased selection:bg-blue-100 selection:text-blue-900">
    <!-- Top Breadcrumb Strip -->
    <div class="bg-[#0b1f3f] border-b border-[#1e3a6e] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-blue-200/85" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
                <a href="{{ route('home') }}" class="hover:text-[#06b6d4] transition-colors">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-blue-200/60">{{ __('pages.it_technology.breadcrumb_parent') }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">{{ __('pages.it_technology.breadcrumb_current') }}</span>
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
                        <span>{{ __('pages.it_technology.badge') }}</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.14]">
                        {{ __('messages.pages_public.it_h1_1') }}
                        <span class="text-[#38bdf8] block mt-1">{{ __('messages.pages_public.it_h1_2') }}</span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl">
                        {{ __('pages.it_technology.lead') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('contact.index') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#2563eb] hover:bg-[#1d4ed8] text-white font-bold text-sm shadow-lg shadow-blue-950/50 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071426] focus-visible:ring-[#06b6d4]">
                            <span>{{ __('pages.it_technology.cta_discuss') }}</span>
                        </a>
                        <a href="{{ route('products.it') }}" class="min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#102a56] hover:bg-[#163a74] text-white font-bold text-sm border border-[#2563eb]/50 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-[#071426] focus-visible:ring-[#06b6d4]">
                            <span>{{ __('pages.it_technology.cta_products') }}</span>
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

    <x-section-bar :items="[
        'services' => __('sections.services'),
        'hardware-systems' => __('sections.hardware'),
        'target-sectors' => __('sections.sectors'),
    ]" />

    <!-- 2. Service Capabilities -->
    <section id="services" class="py-14 sm:py-16 bg-[#eff6ff]/70 border-b border-[#d8e4f5]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-[#102a56] bg-white border border-[#b6cceb] px-3 py-1 rounded-full">
                    {{ __('pages.it_technology.cap_badge') }}
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#102a56] tracking-tight mt-3">
                    {{ __('pages.it_technology.cap_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-slate-600 mt-2">
                    {{ __('pages.it_technology.cap_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <article id="consulting" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="lightbulb" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s1_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s1_d') }}
                    </p>
                </article>

                <article id="ecommerce" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="globe" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s2_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s2_d') }}
                    </p>
                </article>

                <article id="erp" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="server" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s3_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s3_d') }}
                    </p>
                </article>

                <article id="cloud" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="cloud" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s4_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s4_d') }}
                    </p>
                </article>

                <article id="design" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="palette" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s5_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s5_d') }}
                    </p>
                </article>

                <article id="hardware" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-blue-400 transition-colors space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#1d4ed8] flex items-center justify-center">
                        <x-icon name="cpu" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">{{ __('pages.it_technology.s6_t') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.s6_d') }}
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. Enterprise Software & Hardware Products -->
    <section id="hardware-systems" class="py-14 sm:py-16 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div class="max-w-2xl">
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-900 bg-blue-50 border border-blue-200 px-3 py-1 rounded-full">
                        {{ __('pages.it_technology.prod_badge') }}
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight mt-3">
                        {{ __('pages.it_technology.prod_heading') }}
                    </h2>
                </div>
                <a href="{{ route('products.it') }}" class="text-sm font-bold text-[#1d4ed8] hover:underline shrink-0">
                    {{ __('pages.it_technology.prod_view_all') }}
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <a href="{{ route('products.it') }}#cctv" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="camera" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.it_technology.p1_t') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ __('pages.it_technology.p1_d') }}</p>
                </a>
                <a href="{{ route('products.it') }}#pos" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="credit-card" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.it_technology.p2_t') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ __('pages.it_technology.p2_d') }}</p>
                </a>
                <a href="{{ route('products.it') }}#firewall" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="shield-check" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.it_technology.p3_t') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ __('pages.it_technology.p3_d') }}</p>
                </a>
                <a href="{{ route('products.it') }}#led" class="p-5 rounded-2xl bg-slate-50 border border-slate-200 hover:border-blue-400 transition-colors space-y-2">
                    <x-icon name="monitor" class="w-6 h-6 text-[#1d4ed8]" />
                    <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.it_technology.p4_t') }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ __('pages.it_technology.p4_d') }}</p>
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
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b]">{{ __('pages.it_technology.sectors_heading') }}</h2>
                        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                            {{ __('pages.it_technology.sectors_desc') }}
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.edu_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.edu_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.health_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.health_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.log_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.log_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.energy_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.energy_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.agri_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.agri_d') }}</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1">
                            <strong class="text-[#0c365b] block">{{ __('extra.it_sectors.retail_t') }}</strong>
                            <span class="text-xs text-slate-600 leading-relaxed">{{ __('extra.it_sectors.retail_d') }}</span>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-5 p-6 sm:p-8 rounded-2xl bg-white border border-slate-200 space-y-4">
                    <h3 class="text-xl font-bold text-[#0c365b]">{{ __('pages.it_technology.conv_heading') }}</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('pages.it_technology.conv_desc') }}
                    </p>
                    <a href="{{ route('contact.index') }}" class="min-h-[44px] w-full inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                        {{ __('pages.it_technology.conv_cta') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="blue"
        :heading="__('extra.catalogue.it_heading')"
        :description="__('extra.catalogue.it_desc')"
    />
</div>
@endsection

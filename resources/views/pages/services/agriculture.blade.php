@extends('layouts.app')

@section('title', __('pages.agriculture.title'))
@section('meta_description', __('pages.agriculture.meta_description'))
@section('footer_top_spacing', 'none')

@section('content')
<div class="bg-[#fafcf7] text-[#14281b] antialiased selection:bg-[#eaf4e8] selection:text-[#14532d]">
    <!-- Breadcrumb Strip -->
    <div class="bg-[#eaf4e8]/80 border-b border-[#d4e4d0] py-3">
        <div class="agri-container">
            <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
                <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[#3f5a47]">{{ __('pages.agriculture.breadcrumb_parent') }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-[#14532d] font-bold">{{ __('pages.agriculture.breadcrumb_current') }}</span>
            </nav>
        </div>
    </div>

    <!-- 1. Agriculture-Specific Hero & Ecosystem Introduction -->
    @include('partials.relocated.agriculture-hero-and-pillars')

    <!-- Organic Field Contour Transition -->
    <div class="bg-[#fafcf7] -mb-px overflow-hidden leading-none" aria-hidden="true">
        <x-illustrations.agriculture-landscape class="w-full h-12 sm:h-16 object-cover" />
    </div>

    <x-section-bar :items="[
        'agriculture-access' => __('sections.services'),
        'solutions-section' => __('sections.solutions'),
        'how-it-works' => __('sections.how'),
        'ecosystem-section' => __('sections.ecosystem'),
    ]" />

    <!-- 2. Stakeholder-Specific Service Access & Complete Capabilities Grid -->
    <section id="agriculture-access" class="py-14 sm:py-16 bg-[#eaf4e8]/65 border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="max-w-3xl mb-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white text-[#14532d] border border-[#b6d1b0] text-xs font-bold uppercase tracking-wider mb-3">
                    <x-icon name="leaf" class="w-4 h-4 text-[#15803d]" />
                    <span>{{ __('pages.agriculture.cap_badge') }}</span>
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                    {{ __('pages.agriculture.cap_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-[#3f5a47] mt-2 leading-relaxed">
                    {{ __('pages.agriculture.cap_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <a href="{{ route('services.agriculture.farmer') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="smartphone" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c1_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c1_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c1_cta') }}</span>
                </a>

                <a href="{{ route('services.agriculture.agripreneur') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="users" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c2_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c2_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c2_cta') }}</span>
                </a>

                <a href="{{ route('services.agriculture.institutional-buyers') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="building" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c3_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c3_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c3_cta') }}</span>
                </a>

                <a href="{{ route('suppliers.directory') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="store" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c4_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c4_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c4_cta') }}</span>
                </a>

                <a href="{{ route('products.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="shopping-bag" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c5_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c5_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c5_cta') }}</span>
                </a>

                <a href="{{ route('marketplace.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="shopping-cart" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c6_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c6_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c6_cta') }}</span>
                </a>

                <a href="{{ route('partner-network.centres') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="truck" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c7_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c7_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c7_cta') }}</span>
                </a>

                <a href="{{ route('mandi.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="trending-up" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c8_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c8_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c8_cta') }}</span>
                </a>

                <a href="{{ route('soil.index') }}" class="p-6 rounded-2xl bg-white border border-slate-200 hover:border-[#00875a] shadow-2xs hover:shadow-md transition-all flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#007a51] flex items-center justify-center">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[#0c365b]">{{ __('pages.agriculture.c9_t') }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ __('pages.agriculture.c9_d') }}</p>
                    </div>
                    <span class="mt-4 text-xs font-bold text-[#007a51]">{{ __('pages.agriculture.c9_cta') }}</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 3. Solutions, Value Chain & Ecosystem Overview -->
    @include('partials.relocated.agriculture-overview-content')

    <!-- 4. Relevant Agricultural Benefits Strip -->
    <section class="py-12 bg-slate-50 border-t border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">{{ __('pages.agriculture.b1_t') }}</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ __('pages.agriculture.b1_d') }}</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">{{ __('pages.agriculture.b2_t') }}</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ __('pages.agriculture.b2_d') }}</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">{{ __('pages.agriculture.b3_t') }}</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ __('pages.agriculture.b3_d') }}</p>
                </div>
                <div class="p-5 rounded-2xl bg-white border border-slate-200">
                    <h3 class="text-sm font-bold text-[#0c365b]">{{ __('pages.agriculture.b4_t') }}</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ __('pages.agriculture.b4_d') }}</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Shared Download Catalogue CTA (continuous navy into footer) -->
    <x-download-catalogue-cta
        accent="green"
        :heading="__('extra.catalogue.agri_heading')"
        :description="__('extra.catalogue.agri_desc')"
    />
</div>
@endsection

@extends('layouts.app')

@section('title', __('pages.about.title'))
@section('meta_description', __('pages.about.meta_description'))

@section('content')
<div class="bg-white text-slate-900 antialiased">

    {{-- EDITORIAL CORPORATE HERO --}}
    <section class="relative bg-[#071f37] text-white overflow-hidden border-b border-[#0c365b]">
        <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover object-right opacity-25 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/92 to-[#0c365b]/55 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative py-14 sm:py-20 lg:py-24">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-8" aria-label="{{ __('site.nav_ui.breadcrumb_aria') }}">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">{{ __('messages.nav.home') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">{{ __('pages.about.breadcrumb_current') }}</span>
            </nav>
            <div class="max-w-3xl space-y-5">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    {{ __('messages.pages_public.about_h1_1') }}<br>
                    <span class="text-[#86efac]">{{ __('messages.pages_public.about_h1_2') }}</span><br>
                    {{ __('messages.pages_public.about_h1_3') }}
                </h1>
                <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                    {{ __('messages.pages_public.about_lead') }}
                </p>
            </div>
        </div>
    </section>

    {{-- STICKY HORIZONTAL ANCHOR RAIL --}}
    <nav aria-label="{{ __('pages.about.nav_aria') }}" class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-slate-200">
        <div class="agri-container">
            <ul data-nxt-elastic-x class="nxt-elastic-x flex items-center gap-6 overflow-x-auto py-3.5 text-xs sm:text-sm font-semibold text-slate-600 whitespace-nowrap">
                <li><a href="#overview" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_overview') }}</a></li>
                <li><a href="#origin" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_origin') }}</a></li>
                <li><a href="#vision" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_vision') }}</a></li>
                <li><a href="#verticals" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_verticals') }}</a></li>
                <li><a href="#values" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_values') }}</a></li>
                <li><a href="#leadership" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_leadership') }}</a></li>
                <li><a href="#ecosystem" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_partners') }}</a></li>
                <li><a href="#problem-statements" class="hover:text-[#0c365b] transition-colors">{{ __('pages.about.nav_challenges') }}</a></li>
            </ul>
        </div>
    </nav>

    {{-- 1. COMPANY INTRODUCTION (ASYMMETRIC EDITORIAL SPLIT) --}}
    <section id="overview" class="py-14 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">
                <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('pages.about.profile_eyebrow') }}</p>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-[1.14]">
                            {{ __('pages.about.profile_heading') }}
                        </h2>
                    </div>

                    <div class="space-y-4 text-slate-600 text-base leading-relaxed max-w-2xl">
                        <p>{{ __('extra.about.intro_p1') }}</p>
                        <p>{{ __('extra.about.intro_p2') }}</p>
                        <p>{{ __('extra.about.intro_p3') }}</p>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5 text-[#14532d] font-bold text-sm">
                            <x-icon name="leaf" class="w-5 h-5 text-[#15803d] shrink-0" />
                            <span>{{ __('extra.about.tagline') }}</span>
                        </div>
                        <a href="#verticals" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#0c365b] hover:text-[#00875a] transition-colors">
                            <span>{{ __('extra.about.explore_verticals') }}</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    </div>

                    {{-- Inline Founding Facts Strip --}}
                    <dl class="pt-6 border-t border-slate-200 grid grid-cols-3 gap-6">
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ __('extra.about.fact_est') }}</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tabular-nums mt-1">2026</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ __('extra.about.fact_vert') }}</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-[#00875a] tabular-nums mt-1">3</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ __('extra.about.fact_focus') }}</dt>
                            <dd class="text-lg sm:text-xl font-extrabold text-[#0c365b] mt-1.5">{{ __('extra.about.fact_focus_val') }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- 3-Vertical Auto-Sliding Editorial Frame (CF-005 Order) --}}
                <div class="lg:col-span-5">
                    @php
                        $aboutSlides = [
                            [
                                'image' => 'images/about/about-it-slide.jpg',
                                'alt' => 'IT and Technology Service engineers collaborating in a modern office',
                                'label' => 'IT & Technology Service',
                                'caption' => 'Enterprise software, digital transformation, and dependable infrastructure.',
                            ],
                            [
                                'image' => 'images/about/about-agri-slide.jpg',
                                'alt' => 'Indian agronomist and Gujarat farmer inspecting crops with a tablet',
                                'label' => 'Agriculture & Agritech',
                                'caption' => 'Connected farm-to-market workflows, advisory, and transparent B2B trade.',
                            ],
                            [
                                'image' => 'images/about/about-pack-slide.jpg',
                                'alt' => 'Eco-friendly bagasse tableware, kraft paper packaging, and aluminium foil containers',
                                'label' => 'Packaging & Paper Products',
                                'caption' => 'Practical bagasse, paper, foil, and disposable supplies for everyday business.',
                            ],
                        ];
                    @endphp
                    <figure id="about-vertical-slider" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                            @foreach($aboutSlides as $i => $s)
                                <img src="{{ asset($s['image']) }}"
                                     alt="{{ $s['alt'] }}"
                                     width="1200"
                                     height="900"
                                     loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                                     decoding="async"
                                     data-about-slide="{{ $i }}"
                                     class="about-slide absolute inset-0 w-full h-full object-cover object-center transition-opacity duration-700 ease-out {{ $i === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}">
                            @endforeach
                            <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/65 via-black/25 to-transparent z-20 pointer-events-none" aria-hidden="true"></div>
                            <div class="absolute bottom-3.5 left-4 right-4 z-30 flex items-center justify-between gap-2">
                                <span id="about-slide-label" class="text-xs font-bold uppercase tracking-wider text-white bg-[#0c365b]/85 backdrop-blur-xs px-3 py-1 rounded-full border border-white/20">
                                    {{ $aboutSlides[0]['label'] }}
                                </span>
                                <div class="flex items-center gap-1.5" role="group" aria-label="Choose business vertical slide">
                                    @foreach($aboutSlides as $i => $s)
                                        <button type="button"
                                                aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                                                aria-label="{{ $s['label'] }}"
                                                data-about-dot="{{ $i }}"
                                                class="about-dot min-w-[24px] min-h-[24px] inline-flex items-center justify-center rounded-full cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                            <span class="about-dot-bar block h-2 rounded-full transition-all {{ $i === 0 ? 'w-6 bg-white' : 'w-2 bg-white/55 hover:bg-white/85' }}"></span>
                                        </button>
                                    @endforeach
                                    <button type="button"
                                            id="about-slider-pause"
                                            aria-pressed="false"
                                            aria-label="Pause slide rotation"
                                            class="min-h-[24px] px-2 ml-0.5 inline-flex items-center justify-center rounded-full bg-[#0c365b]/85 border border-white/25 text-white text-[10px] font-semibold tracking-wide hover:bg-[#0c365b] cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        Pause
                                    </button>
                                </div>
                            </div>
                        </div>
                        <figcaption class="px-5 py-4 bg-[#fafcf7] border-t border-slate-200 space-y-1">
                            <span class="text-xs font-bold text-[#14532d]">Innovating Today for a Sustainable Tomorrow</span>
                            <p id="about-slide-caption" class="text-xs text-slate-600 leading-relaxed">
                                {{ $aboutSlides[0]['caption'] }}
                            </p>
                        </figcaption>
                    </figure>
                    <script>
                    (function () {
                        const root = document.getElementById('about-vertical-slider');
                        if (!root) return;
                        const slides = Array.from(root.querySelectorAll('.about-slide'));
                        const dots = Array.from(root.querySelectorAll('.about-dot'));
                        const labelEl = document.getElementById('about-slide-label');
                        const captionEl = document.getElementById('about-slide-caption');
                        const meta = @json(array_map(fn ($s) => ['label' => $s['label'], 'caption' => $s['caption']], $aboutSlides));
                        let idx = 0;
                        let timer = null;
                        let paused = false;
                        const pauseBtn = document.getElementById('about-slider-pause');
                        function go(next) {
                            idx = ((next % slides.length) + slides.length) % slides.length;
                            slides.forEach((el, i) => {
                                const active = i === idx;
                                el.classList.toggle('opacity-100', active);
                                el.classList.toggle('z-10', active);
                                el.classList.toggle('opacity-0', !active);
                                el.classList.toggle('z-0', !active);
                            });
                            dots.forEach((dot, i) => {
                                const active = i === idx;
                                dot.setAttribute('aria-pressed', active ? 'true' : 'false');
                                const bar = dot.querySelector('.about-dot-bar');
                                if (bar) {
                                    bar.classList.toggle('w-6', active);
                                    bar.classList.toggle('bg-white', active);
                                    bar.classList.toggle('w-2', !active);
                                    bar.classList.toggle('bg-white/55', !active);
                                }
                            });
                            if (labelEl) labelEl.textContent = meta[idx].label;
                            if (captionEl) captionEl.textContent = meta[idx].caption;
                        }
                        function start() {
                            if (timer) clearInterval(timer);
                            if (paused) return;
                            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                            timer = setInterval(() => go(idx + 1), 3500);
                        }
                        if (pauseBtn) {
                            pauseBtn.addEventListener('click', () => {
                                paused = !paused;
                                pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
                                pauseBtn.setAttribute('aria-label', paused ? 'Resume slide rotation' : 'Pause slide rotation');
                                pauseBtn.textContent = paused ? 'Play' : 'Pause';
                                if (paused) { if (timer) clearInterval(timer); } else { start(); }
                            });
                        }
                        dots.forEach((dot, i) => {
                            dot.addEventListener('click', () => { go(i); start(); });
                            dot.addEventListener('keydown', (e) => {
                                if (e.key === 'ArrowRight') { e.preventDefault(); const n = (i + 1) % dots.length; go(n); dots[n].focus(); start(); }
                                if (e.key === 'ArrowLeft') { e.preventDefault(); const n = (i - 1 + dots.length) % dots.length; go(n); dots[n].focus(); start(); }
                            });
                        });
                        root.addEventListener('mouseenter', () => { if (timer) clearInterval(timer); });
                        root.addEventListener('mouseleave', start);
                        start();
                    })();
                    </script>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. STARTUP STORY (COHESIVE EDITORIAL NARRATIVE) --}}
    <section id="origin" class="py-14 sm:py-20 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
                <div class="lg:col-span-5 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('l3.about_story.eyebrow') }}</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-[1.15]">
                        {{ __('l3.about_story.heading') }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                        {{ __('l3.about_story.sub') }}
                    </p>
                </div>

                <div class="lg:col-span-7 space-y-5 text-base text-slate-700 leading-[1.75] max-w-2xl">
                    <p>{{ __('l3.about_story.p1') }}</p>
                    <p>{{ __('l3.about_story.p2') }}</p>
                    <p>{{ __('l3.about_story.p3') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. VISION, MISSION & COMMITMENT (CORPORATE NAVY EDITORIAL BAND) --}}
    <section id="vision" class="py-16 sm:py-20 bg-[#071f37] text-white">
        <div class="agri-container space-y-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 border-b border-white/15 pb-12">
                <div class="lg:col-span-6 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">{{ __('l3.about_story.vision_eyebrow') }}</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                        {{ __('l3.about_story.vision_heading') }}
                    </h2>
                    <p class="text-slate-200 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ __('l3.about_story.vision_desc') }}
                    </p>
                </div>

                <div class="lg:col-span-6 lg:pl-12 lg:border-l border-white/15 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">{{ __('l3.about_story.mission_eyebrow') }}</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                        {{ __('l3.about_story.mission_heading') }}
                    </h2>
                    <p class="text-slate-200 text-sm sm:text-base leading-relaxed max-w-xl">
                        {{ __('l3.about_story.mission_desc') }}
                    </p>
                </div>
            </div>

            {{-- Integrated Commitment Pledge Strip --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-8 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">{{ __('l3.about_story.commit_eyebrow') }}</p>
                    <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-3xl">
                        {{ __('l3.about_story.commit_desc') }}
                    </p>
                </div>
                <div class="lg:col-span-4 lg:text-right">
                    <p class="text-sm font-extrabold text-white tracking-tight">
                        {{ __('l3.about_story.commit_tagline') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. THREE BUSINESS VERTICALS SHOWCASE (PHOTOGRAPHIC EDITORIAL BANDS) --}}
    <section id="verticals" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="max-w-2xl mb-12 space-y-2">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('l3.about_story.vert_eyebrow') }}</p>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                    {{ __('l3.about_story.vert_heading') }}
                </h2>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    {{ __('l3.about_story.vert_sub') }}
                </p>
            </div>

            <div class="divide-y divide-slate-200 border-y border-slate-200">
                {{-- Vertical 1: IT & Technology --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#d8e4f5] bg-[#eff6ff]">
                        <img src="{{ asset('images/generated/hero-technology.webp') }}" alt="{{ __('site.home.v1_title') }}" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">{{ __('l3.about_story.v1_kicker') }}</span>
                        <h3 class="text-2xl font-extrabold text-[#102a56]">{{ __('site.home.v1_title') }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            {{ __('l3.about_story.v1_desc') }}
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.it-technology') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#102a56] hover:bg-[#071f37] text-white text-sm font-bold transition-colors">
                            <span>{{ __('l3.about_story.v1_cta') }}</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#2563eb] hover:underline">{{ __('l3.about_story.view_challenges') }}</a>
                    </div>
                </article>

                {{-- Vertical 2: Agriculture --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#d4e4d0] bg-[#fafcf7]">
                        <img src="{{ asset('images/generated/hero-agriculture.webp') }}" alt="{{ __('site.home.v2_title') }}" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#15803d]">{{ __('l3.about_story.v2_kicker') }}</span>
                        <h3 class="text-2xl font-extrabold text-[#14532d]">{{ __('site.home.v2_title') }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            {{ __('l3.about_story.v2_desc') }}
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.agriculture') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-sm font-bold transition-colors">
                            <span>{{ __('l3.about_story.v2_cta') }}</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#15803d] hover:underline">{{ __('l3.about_story.view_challenges') }}</a>
                    </div>
                </article>

                {{-- Vertical 3: Packaging & Paper Products --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#e5d5bc] bg-[#fff8ee]">
                        <img src="{{ asset('images/generated/hero-packaging.webp') }}" alt="{{ __('site.home.v3_title') }}" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#c65d21]">{{ __('l3.about_story.v3_kicker') }}</span>
                        <h3 class="text-2xl font-extrabold text-[#292524]">{{ __('site.home.v3_title') }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            {{ __('l3.about_story.v3_desc') }}
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.food-packaging') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#c65d21] hover:bg-[#9a4617] text-white text-sm font-bold transition-colors">
                            <span>{{ __('l3.about_story.v3_cta') }}</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#c65d21] hover:underline">{{ __('l3.about_story.view_challenges') }}</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- 5. PHILOSOPHY & CORE VALUES (ASYMMETRIC 5/7 DUAL BAND) --}}
    <section id="values" class="py-16 sm:py-20 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-start">
                {{-- Left 5 cols: People, Profit & Planet --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('l3.about_story.tbl_eyebrow') }}</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                            {{ __('extra.about.philosophy_heading') }}
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            {{ __('extra.about.philosophy_lead') }}
                        </p>
                    </div>

                    <ol class="divide-y divide-slate-200 border-y border-slate-200">
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#00875a] tabular-nums shrink-0">01</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">{{ __('extra.about.pillar_people_t') }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.pillar_people_d') }}</p>
                            </div>
                        </li>
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#2563eb] tabular-nums shrink-0">02</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">{{ __('extra.about.pillar_profit_t') }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.pillar_profit_d') }}</p>
                            </div>
                        </li>
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#14532d] tabular-nums shrink-0">03</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">{{ __('extra.about.pillar_planet_t') }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.pillar_planet_d') }}</p>
                            </div>
                        </li>
                    </ol>

                    <blockquote class="border-l-4 border-[#15803d] pl-4 text-sm italic text-slate-700 leading-relaxed">
                        {{ __('extra.about.philosophy_quote') }}
                    </blockquote>
                </div>

                {{-- Right 7 cols: Core Values 2x2 Hairline Matrix --}}
                <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0c365b]">{{ __('extra.about.values_eyebrow') }}</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                            {{ __('extra.about.values_heading') }}
                        </h2>
                        <p class="text-sm text-slate-600">
                            {{ __('extra.about.values_lead') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 bg-white border border-slate-200 rounded-xl overflow-hidden divide-y sm:divide-y-0">
                        <div class="p-6 sm:p-7 sm:border-r sm:border-b border-slate-200 space-y-2.5">
                            <x-icon name="shield-check" class="w-5 h-5 text-[#15803d]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">{{ __('extra.about.val_integrity_t') }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.val_integrity_d') }}</p>
                        </div>
                        <div class="p-6 sm:p-7 sm:border-b border-slate-200 space-y-2.5">
                            <x-icon name="search" class="w-5 h-5 text-[#2563eb]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">{{ __('extra.about.val_transparency_t') }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.val_transparency_d') }}</p>
                        </div>
                        <div class="p-6 sm:p-7 sm:border-r border-slate-200 space-y-2.5">
                            <x-icon name="leaf" class="w-5 h-5 text-[#15803d]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">{{ __('extra.about.val_sustainability_t') }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.val_sustainability_d') }}</p>
                        </div>
                        <div class="p-6 sm:p-7 space-y-2.5">
                            <x-icon name="lightbulb" class="w-5 h-5 text-[#c65d21]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">{{ __('extra.about.val_innovation_t') }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ __('extra.about.val_innovation_d') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. LEADERSHIP & CORE TEAM (EXECUTIVE PORTRAIT GRID) --}}
    <section id="leadership" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container space-y-14">
            {{-- Leadership Team --}}
            <div class="space-y-10">
                <div class="max-w-2xl space-y-2">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">{{ __('extra.about.leadership_eyebrow') }}</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                        {{ __('extra.about.leadership_heading') }}
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600">
                        {{ __('extra.about.leadership_lead') }}
                    </p>
                </div>

                @php
                    $leadershipTeam = [
                        [
                            'name' => 'Snehal Talati',
                            'role' => 'Founder & CEO',
                            'image' => 'images/team/snehal-talati.jpg',
                            'linkedin' => 'https://www.linkedin.com/in/talatisnehal/',
                        ],
                        [
                            'name' => 'Rajesh Talati',
                            'role' => 'Co-Advisor & Director',
                            'image' => 'images/team/rajesh-talati.jpg',
                            'linkedin' => null,
                        ],
                        [
                            'name' => 'Karan Bhatt',
                            'role' => 'Technology Partner & Co-Founder',
                            'image' => 'images/team/karan-bhatt.jpg',
                            'linkedin' => 'https://www.linkedin.com/in/karanbhatt1/',
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-10">
                    @foreach($leadershipTeam as $member)
                        <article class="flex items-center gap-5 group">
                            <img src="{{ asset($member['image']) }}"
                                 alt="{{ $member['name'] }} — {{ $member['role'] }}"
                                 width="136"
                                 height="136"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-28 h-28 sm:w-32 sm:h-32 rounded-full object-cover object-top bg-white shrink-0 transition-transform duration-300 group-hover:scale-[1.03]">
                            <div class="min-w-0 space-y-1.5">
                                <h3 class="text-lg sm:text-xl font-extrabold text-[#0c365b] leading-tight">
                                    {{ $member['name'] }}
                                </h3>
                                <p class="text-sm text-slate-600 leading-snug">
                                    {{ $member['role'] }}
                                </p>
                                @if($member['linkedin'])
                                    <a href="{{ $member['linkedin'] }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       aria-label="Connect with {{ $member['name'] }} on LinkedIn (opens in new tab)"
                                       class="mt-1 inline-flex items-center justify-center h-8 w-8 rounded-md bg-[#0c365b]/10 hover:bg-[#0A66C2] text-[#0c365b] hover:text-white transition-colors">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            {{-- Core Team --}}
            <div class="pt-12 border-t border-slate-200 space-y-8">
                <div class="max-w-2xl space-y-1.5">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                        Core Team
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-10">
                    <article class="flex items-center gap-5 group">
                        <img src="{{ asset('images/team/dilkhush-labana.jpg') }}"
                             alt="Dilkhush Labana — Core Team"
                             width="136"
                             height="136"
                             loading="lazy"
                             decoding="async"
                             class="w-28 h-28 sm:w-32 sm:h-32 rounded-full object-cover object-top bg-white shrink-0 transition-transform duration-300 group-hover:scale-[1.03]">
                        <div class="min-w-0 space-y-1.5">
                            <h3 class="text-lg sm:text-xl font-extrabold text-[#0c365b] leading-tight">
                                Dilkhush Labana
                            </h3>
                            <p class="text-sm text-slate-600 leading-snug">
                                Core Team
                            </p>
                            <a href="https://www.linkedin.com/in/dilkhushlabana13/"
                               target="_blank"
                               rel="noopener noreferrer"
                               aria-label="Connect with Dilkhush Labana on LinkedIn (opens in new tab)"
                               class="mt-1 inline-flex items-center justify-center h-8 w-8 rounded-md bg-[#0c365b]/10 hover:bg-[#0A66C2] text-[#0c365b] hover:text-white transition-colors">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                                </svg>
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. AT A GLANCE METRICS + PARTNER ECOSYSTEM LEDGER --}}
    <section id="ecosystem" class="py-16 sm:py-20 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container space-y-12">
            <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-200 border-y border-slate-200 bg-white rounded-xl overflow-hidden border-x">
                <div class="p-6 sm:p-8 space-y-1">
                    <div class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tabular-nums">25+</div>
                    <div class="text-sm font-bold text-slate-800">Products &amp; Solutions</div>
                    <p class="text-xs text-slate-500">Across IT, Agriculture and Packaging</p>
                </div>
                <div class="p-6 sm:p-8 space-y-1">
                    <div class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tabular-nums">20+</div>
                    <div class="text-sm font-bold text-slate-800">Projects in 5 Industry</div>
                    <p class="text-xs text-slate-500">Active enterprise and sector rollouts</p>
                </div>
                <div class="p-6 sm:p-8 space-y-1">
                    <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a] tabular-nums">3</div>
                    <div class="text-sm font-bold text-slate-800">Business Verticals</div>
                    <p class="text-xs text-slate-500">IT &amp; Technology, Agriculture &amp; Packaging</p>
                </div>
                <div class="p-6 sm:p-8 space-y-1">
                    <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a] tabular-nums">2026</div>
                    <div class="text-sm font-bold text-slate-800">Established</div>
                    <p class="text-xs text-slate-500">AI, Technology &amp; Innovation Startup</p>
                </div>
            </div>

            <div class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Collaborative Reach</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">Partner Ecosystem</h2>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 max-w-md">
                        Collaborating with incubators, agricultural federations, and enterprise organizations.
                    </p>
                </div>

                <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 border-y border-slate-300 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 bg-white">
                    <li class="px-5 py-5 text-center flex flex-col items-center justify-center">
                        <img src="{{ asset('images/partners/ihub.jpg') }}" alt="i-Hub (A Gujarat Government Enterprise)" width="96" height="40" loading="lazy" decoding="async" class="h-9 w-auto object-contain mx-auto">
                        <span class="block text-[11px] text-slate-500 mt-1.5">Partner Organization</span>
                    </li>
                    <li class="px-4 py-5 text-center flex flex-col items-center justify-center">
                        <img src="{{ asset('images/partners/aic-anand.jpg') }}" alt="AIC Anand Foundation — Anand Agricultural University" width="140" height="40" loading="lazy" decoding="async" class="h-9 w-auto object-contain mx-auto rounded-sm">
                        <span class="block text-[11px] text-slate-500 mt-1.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-5 text-center flex flex-col items-center justify-center">
                        <img src="{{ asset('images/partners/sgpack.jpg') }}" alt="SG Pack" width="110" height="36" loading="lazy" decoding="async" class="h-9 w-auto object-contain mx-auto">
                        <span class="block text-[11px] text-slate-500 mt-1.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-5 text-center flex flex-col items-center justify-center">
                        <img src="{{ asset('images/partners/iffco.jpg') }}" alt="IFFCO — Wholly owned by Cooperatives" width="84" height="44" loading="lazy" decoding="async" class="h-10 w-auto object-contain mx-auto">
                        <span class="block text-[11px] text-slate-500 mt-1.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-5 text-center flex flex-col items-center justify-center">
                        <span class="block text-base font-extrabold text-[#9a4617]">GSFC</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-5 text-center flex flex-col items-center justify-center">
                        <img src="{{ asset('images/partners/gnfc.jpg') }}" alt="GNFC" width="44" height="44" loading="lazy" decoding="async" class="h-10 w-auto object-contain mx-auto">
                        <span class="block text-[11px] text-slate-500 mt-1.5">Partner Organization</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Deduplicated Relocated Corporate Story & Agriculture Proof Strip (UI-002 partial) --}}
    @include('partials.relocated.about-story-content')

    {{-- 8. THREE-VERTICAL PROBLEM STATEMENTS (UI-004 Accessible Tabs, 2x3 Hairline Matrix, No-JS Fallback) --}}
    <section id="problem-statements" class="py-16 sm:py-20 bg-white border-t border-slate-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                    Industry Challenges We Address
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-2 leading-relaxed">
                    Structured operational challenges across IT &amp; Technology Service, Agriculture &amp; Agritech, and Packaging &amp; Paper Products.
                </p>
            </div>

            <x-tabs id="about-problem-tabs" :tabs="[
                ['id' => 'it', 'label' => 'IT & Technology Service', 'accent' => 'blue'],
                ['id' => 'agriculture', 'label' => 'Agriculture & Agritech', 'accent' => 'green'],
                ['id' => 'packaging', 'label' => 'Packaging & Paper Products', 'accent' => 'orange'],
            ]">
                {{-- Panel 1: IT & Technology Service (6 distinct challenges, Navy/Blue theme) --}}
                <div id="about-problem-tabs-panel-it" role="tabpanel" aria-labelledby="about-problem-tabs-tab-it" class="space-y-5 p-6 sm:p-8 rounded-2xl bg-[#eff6ff]/65 border border-[#d8e4f5]">
                    <h3 class="text-lg font-extrabold text-[#102a56]">IT &amp; Technology Service Challenges</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 bg-white border border-[#d8e4f5] rounded-xl overflow-hidden divide-y md:divide-y-0">
                        <div class="p-5 sm:p-6 border-b border-[#d8e4f5] md:border-r space-y-1.5 border-t-4 border-t-[#2563eb]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Disconnected Operational Tools</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">Spreadsheets and isolated apps create duplicate entry, conflicting status records, and slow management reporting.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#d8e4f5] lg:border-r space-y-1.5 border-t-4 border-t-[#2563eb]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Limited Digital Presence</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">Growing businesses struggle to present products clearly online or support mobile-friendly customer enquiries.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#d8e4f5] md:border-r lg:border-r-0 space-y-1.5 border-t-4 border-t-[#2563eb]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Manual Approval &amp; Audit Gaps</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">Informal approvals over phone or chat lack role separation, timestamps, and accountable revision trails.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b lg:border-b-0 border-[#d8e4f5] lg:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Infrastructure &amp; Backup Risk</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">Unstructured hosting, missing backups, and weak network access controls expose critical business data to disruption.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b md:border-b-0 border-[#d8e4f5] md:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Inconsistent Brand Collateral</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">Fragmented visual identity across brochures, profiles, and digital channels weakens buyer confidence.</p>
                        </div>
                        <div class="p-5 sm:p-6 space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Hardware Onboarding &amp; Downtime</h4>
                            <p class="text-xs text-[#3c4f6b] leading-relaxed">POS terminals, surveillance systems, and office computers require practical integration and responsive maintenance.</p>
                        </div>
                    </div>
                </div>

                {{-- Panel 2: Agriculture & Agritech (6 distinct challenges, Forest/Sage theme) --}}
                <div id="about-problem-tabs-panel-agriculture" role="tabpanel" aria-labelledby="about-problem-tabs-tab-agriculture" class="space-y-5 p-6 sm:p-8 rounded-2xl bg-[#fafcf7] border border-[#d4e4d0]">
                    <h3 class="text-lg font-extrabold text-[#14532d]">Agriculture &amp; Agritech Challenges</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 bg-white border border-[#d4e4d0] rounded-xl overflow-hidden divide-y md:divide-y-0">
                        <div class="p-5 sm:p-6 border-b border-[#d4e4d0] md:border-r space-y-1.5 border-t-4 border-t-[#15803d]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Fragmented Landholdings</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Small-scale producers often lack collective bargaining power, aggregation workflows, and direct institutional market reach.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#d4e4d0] lg:border-r space-y-1.5 border-t-4 border-t-[#15803d]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Post-Harvest Value Loss</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Delays in pickup, storage visibility, and farm-gate grading contribute to avoidable spoilage and reduced realization.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#d4e4d0] md:border-r lg:border-r-0 space-y-1.5 border-t-4 border-t-[#15803d]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Climate &amp; Weather Variability</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Changing rainfall patterns and local water stress require timely weather guidance and practical crop planning.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b lg:border-b-0 border-[#d4e4d0] lg:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Inconsistent Quality Grading</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Subjective manual inspection leads to grading disputes and makes it harder for quality produce to earn fair terms.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b md:border-b-0 border-[#d4e4d0] md:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Price &amp; Intermediary Opacity</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Multiple uncoordinated handoffs obscure reference pricing, weighing records, and settlement visibility.</p>
                        </div>
                        <div class="p-5 sm:p-6 space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Input &amp; Advisory Gaps</h4>
                            <p class="text-xs text-[#3f5a47] leading-relaxed">Growers need reliable access to genuine input directories, soil testing requests, and regional-language crop guidance.</p>
                        </div>
                    </div>
                </div>

                {{-- Panel 3: Food Packaging & Disposable Products (6 distinct challenges, Cream/Burnt Orange theme) --}}
                <div id="about-problem-tabs-panel-packaging" role="tabpanel" aria-labelledby="about-problem-tabs-tab-packaging" class="space-y-5 p-6 sm:p-8 rounded-2xl bg-[#fff8ee] border border-[#e5d5bc]">
                    <h3 class="text-lg font-extrabold text-[#292524]">Packaging &amp; Paper Products Challenges</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 bg-white border border-[#e5d5bc] rounded-xl overflow-hidden divide-y md:divide-y-0">
                        <div class="p-5 sm:p-6 border-b border-[#e5d5bc] md:border-r space-y-1.5 border-t-4 border-t-[#c65d21]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Material Selection Complexity</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Food operators must balance bagasse, paper, aluminium foil, and disposable formats across diverse menu types.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#e5d5bc] lg:border-r space-y-1.5 border-t-4 border-t-[#c65d21]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Inconsistent Bulk Supply</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Restaurants, caterers, and cloud kitchens face stockouts when sourcing across fragmented local suppliers.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b border-[#e5d5bc] md:border-r lg:border-r-0 space-y-1.5 border-t-4 border-t-[#c65d21]">
                            <h4 class="text-sm font-bold text-[#0c365b]">Transit Hygiene &amp; Protection</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Takeaway and delivery orders depend on suitable lids, wraps, and containers to preserve meal presentation.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b lg:border-b-0 border-[#e5d5bc] lg:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Unclear Compliance Documentation</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Commercial buyers need clear SKU-level verification of material suitability rather than generic marketing claims.</p>
                        </div>
                        <div class="p-5 sm:p-6 border-b md:border-b-0 border-[#e5d5bc] md:border-r space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Transitioning to Alternative Fibres</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Moving toward sugarcane-fibre and paper formats requires practical comparison of cost, fit, and availability.</p>
                        </div>
                        <div class="p-5 sm:p-6 space-y-1.5">
                            <h4 class="text-sm font-bold text-[#0c365b]">Catalogue &amp; Specification Visibility</h4>
                            <p class="text-xs text-[#5c534a] leading-relaxed">Procurement teams lose time confirming container categories, formats, and bulk enquiry details across vendors.</p>
                        </div>
                    </div>
                </div>
            </x-tabs>
        </div>
    </section>

    {{-- 9. CLOSING CORPORATE CALL TO ACTION --}}
    <section class="py-14 sm:py-16 bg-[#0c365b] text-white border-t border-white/10">
        <div class="agri-container flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-1.5 max-w-2xl">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('pages.about.cta_heading') }}</h2>
                <p class="text-sm sm:text-base text-slate-200">
                    {{ __('pages.about.cta_desc') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm transition-colors">
                    <span>{{ __('pages.about.cta_contact') }}</span>
                </a>
                <a href="{{ route('partner-network.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg border border-white/35 hover:bg-white/10 text-white font-bold text-sm transition-colors">
                    <span>{{ __('pages.about.cta_partners') }}</span>
                </a>
            </div>
        </div>
    </section>

</div>
@endsection

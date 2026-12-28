@extends('layouts.app')

@section('title', 'About Us - Nxtperson Private Limited')
@section('meta_description', 'About Nxtperson Private Limited: Technology for Progress. Innovation for Impact. Sustainability for the Future. Operating across IT, Agriculture, and Food Packaging.')

@section('content')
<div class="bg-white text-slate-900 antialiased">

    {{-- EDITORIAL CORPORATE HERO --}}
    <section class="relative bg-[#071f37] text-white overflow-hidden border-b border-[#0c365b]">
        <img src="{{ asset('images/generated/hero-collaboration.webp') }}" alt="" width="1344" height="756" loading="eager" decoding="async" class="absolute inset-0 w-full h-full object-cover object-right opacity-25 pointer-events-none" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-[#071f37] via-[#071f37]/92 to-[#0c365b]/55 pointer-events-none" aria-hidden="true"></div>
        <div class="agri-container relative py-14 sm:py-20 lg:py-24">
            <nav class="flex items-center gap-2 text-xs text-slate-300 mb-8" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-white transition-colors">Home</a>
                <span aria-hidden="true">/</span>
                <span class="text-white font-semibold">About Us</span>
            </nav>
            <div class="max-w-3xl space-y-5">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold text-white tracking-tight leading-[1.08]">
                    Technology for Progress.<br>
                    <span class="text-[#86efac]">Innovation for Impact.</span><br>
                    Sustainability for the Future.
                </h1>
                <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
                    Nxtperson Private Limited is an AI-driven, technology and innovation-focused startup established in 2026, operating across IT &amp; Technology Service, Agriculture &amp; Agritech, and Packaging &amp; Paper Products.
                </p>
            </div>
        </div>
    </section>

    {{-- STICKY HORIZONTAL ANCHOR RAIL --}}
    <nav aria-label="About page sections" class="sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-slate-200">
        <div class="agri-container">
            <ul class="flex items-center gap-6 overflow-x-auto py-3.5 text-xs sm:text-sm font-semibold text-slate-600 whitespace-nowrap">
                <li><a href="#overview" class="hover:text-[#0c365b] transition-colors">Overview</a></li>
                <li><a href="#origin" class="hover:text-[#0c365b] transition-colors">Origin Story</a></li>
                <li><a href="#vision" class="hover:text-[#0c365b] transition-colors">Vision &amp; Mission</a></li>
                <li><a href="#verticals" class="hover:text-[#0c365b] transition-colors">Three Verticals</a></li>
                <li><a href="#values" class="hover:text-[#0c365b] transition-colors">Philosophy &amp; Values</a></li>
                <li><a href="#leadership" class="hover:text-[#0c365b] transition-colors">Leadership</a></li>
                <li><a href="#ecosystem" class="hover:text-[#0c365b] transition-colors">Partners</a></li>
                <li><a href="#problem-statements" class="hover:text-[#0c365b] transition-colors">Challenges</a></li>
            </ul>
        </div>
    </nav>

    {{-- 1. COMPANY INTRODUCTION (ASYMMETRIC EDITORIAL SPLIT) --}}
    <section id="overview" class="py-14 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">
                <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Corporate Profile</p>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-[1.14]">
                            About Nxtperson Private Limited
                        </h2>
                    </div>

                    <div class="space-y-4 text-slate-600 text-base leading-relaxed max-w-2xl">
                        <p>
                            We bring together artificial intelligence, technology, and innovative business solutions to address real-world challenges, empower businesses, and improve people's lives.
                        </p>
                        <p>
                            Operating across three business verticals — <strong class="text-slate-900">IT &amp; Technology Service</strong>, <strong class="text-slate-900">Agriculture &amp; Agritech</strong>, and <strong class="text-slate-900">Packaging &amp; Paper Products</strong> — we bridge the gap between traditional practices and modern advancements while creating opportunities for sustainable growth.
                        </p>
                        <p>
                            Our business philosophy is built around the principle of <strong class="text-slate-900">People, Profit, and Planet</strong>. Business success should extend beyond financial growth to create meaningful social impact and environmental responsibility.
                        </p>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5 text-[#14532d] font-bold text-sm">
                            <x-icon name="leaf" class="w-5 h-5 text-[#15803d] shrink-0" />
                            <span>Digitising Agriculture, Empowering Farmer</span>
                        </div>
                        <a href="#verticals" class="inline-flex items-center gap-1.5 text-sm font-bold text-[#0c365b] hover:text-[#00875a] transition-colors">
                            <span>Explore our three verticals</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    </div>

                    {{-- Inline Founding Facts Strip --}}
                    <dl class="pt-6 border-t border-slate-200 grid grid-cols-3 gap-6">
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Established</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tabular-nums mt-1">2026</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Verticals</dt>
                            <dd class="text-2xl sm:text-3xl font-extrabold text-[#00875a] tabular-nums mt-1">3</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Focus</dt>
                            <dd class="text-lg sm:text-xl font-extrabold text-[#0c365b] mt-1.5">Gujarat &amp; India</dd>
                        </div>
                    </dl>
                </div>

                {{-- Single Editorial Portrait Frame --}}
                <div class="lg:col-span-5">
                    <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                        <picture>
                            <source srcset="{{ asset('images/about/farmer_story.webp') }}" type="image/webp">
                            <img src="{{ asset('images/about/farmer_story.jpg') }}"
                                 alt="Indian agricultural empowerment through technology and sustainability"
                                 width="640"
                                 height="760"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-80 sm:h-96 lg:h-[460px] object-cover object-top">
                        </picture>
                        <figcaption class="px-5 py-4 bg-[#fafcf7] border-t border-slate-200 space-y-1">
                            <span class="text-xs font-bold text-[#14532d]">Innovating Today for a Sustainable Tomorrow</span>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Ground-level transformation across Gujarat and India through sustainable, tech-enabled enterprise solutions.
                            </p>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. STARTUP STORY (COHESIVE EDITORIAL NARRATIVE) --}}
    <section id="origin" class="py-14 sm:py-20 bg-[#f8fafc] border-b border-slate-200">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">
                <div class="lg:col-span-5 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Our Story</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight leading-[1.15]">
                        Built for Practical Change, Rooted in Purpose
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                        From our beginnings in 2026 to the interconnected businesses we are building today and the responsible growth we aim to achieve.
                    </p>
                </div>

                <div class="lg:col-span-7 space-y-5 text-base text-slate-700 leading-[1.75] max-w-2xl">
                    <p>
                        Nxtperson began in 2026 with a straightforward conviction: meaningful innovation is not just about launching new products or software, it is about solving practical, everyday problems for real businesses and communities.
                    </p>
                    <p>
                        Today, we are building across three complementary verticals — <strong class="text-[#0c365b]">IT &amp; Technology Service</strong>, <strong class="text-[#14532d]">Agriculture &amp; Agritech</strong>, and <strong class="text-[#292524]">Packaging &amp; Paper Products</strong>. Bringing digital infrastructure, farm-to-market agritech workflows, and everyday commercial packaging under one operating group allows us to serve concrete operational needs across industries with clarity and accountability.
                    </p>
                    <p>
                        Looking ahead, our focus is on growing responsibly. We aim to expand sustainable practices, deepen practical technology adoption, and create lasting opportunities for businesses, people, and communities — building an enterprise that earns trust through consistent execution over the long term.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. VISION, MISSION & COMMITMENT (CORPORATE NAVY EDITORIAL BAND) --}}
    <section id="vision" class="py-16 sm:py-20 bg-[#071f37] text-white">
        <div class="agri-container space-y-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 border-b border-white/15 pb-12">
                <div class="lg:col-span-6 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">Our Vision</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                        Empower Businesses. Improve Millions of Lives.
                    </h2>
                    <p class="text-slate-200 text-sm sm:text-base leading-relaxed max-w-xl">
                        To empower businesses through technology and innovation while improving millions of lives by making sustainability an integral part of everyday living and contributing towards a better, more sustainable future.
                    </p>
                </div>

                <div class="lg:col-span-6 lg:pl-12 lg:border-l border-white/15 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">Our Mission</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug text-white">
                        Build Measurable Value for Customers &amp; Communities.
                    </h2>
                    <p class="text-slate-200 text-sm sm:text-base leading-relaxed max-w-xl">
                        To build measurable value for customers, partners, and communities through innovative, technology-driven, and sustainable solutions that create lasting economic, social, and environmental impact.
                    </p>
                </div>
            </div>

            {{-- Integrated Commitment Pledge Strip --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-8 space-y-2">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#86efac]">Our Commitment</p>
                    <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-3xl">
                        At Nxtperson, we see technology as an enabler, innovation as a driving force, and sustainability as our responsibility. Through our business verticals, we aspire to strengthen businesses and contribute to a sustainable society.
                    </p>
                </div>
                <div class="lg:col-span-4 lg:text-right">
                    <p class="text-sm font-extrabold text-white tracking-tight">
                        Nxtperson – Innovating Today for a Sustainable Tomorrow.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. THREE BUSINESS VERTICALS SHOWCASE (PHOTOGRAPHIC EDITORIAL BANDS) --}}
    <section id="verticals" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container">
            <div class="max-w-2xl mb-12 space-y-2">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Operating Portfolio</p>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                    Three Business Verticals Under One Roof
                </h2>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    Distinct domain expertise united by shared governance, operational transparency, and long-term sustainability.
                </p>
            </div>

            <div class="divide-y divide-slate-200 border-y border-slate-200">
                {{-- Vertical 1: IT & Technology --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#d8e4f5] bg-[#eff6ff]">
                        <img src="{{ asset('images/generated/hero-technology.webp') }}" alt="Nxtperson IT and Technology Service" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Vertical 01 · Technology</span>
                        <h3 class="text-2xl font-extrabold text-[#102a56]">IT &amp; Technology Service</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Enterprise software, digital presence, POS and surveillance infrastructure, networking security, and practical hardware onboarding for growing teams.
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.it-technology') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#102a56] hover:bg-[#071f37] text-white text-sm font-bold transition-colors">
                            <span>Explore IT Services</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#2563eb] hover:underline">View industry challenges</a>
                    </div>
                </article>

                {{-- Vertical 2: Agriculture --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#d4e4d0] bg-[#fafcf7]">
                        <img src="{{ asset('images/generated/hero-agriculture.webp') }}" alt="Nxtperson Agriculture and Agritech solutions" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#15803d]">Vertical 02 · Agritech</span>
                        <h3 class="text-2xl font-extrabold text-[#14532d]">Agriculture &amp; Agritech</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Integrated farm-to-market workflows spanning soil testing, weather advisories, crop diagnostics, aggregation support, and B2B market linkages.
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.agriculture') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-sm font-bold transition-colors">
                            <span>Explore Agriculture</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#15803d] hover:underline">View industry challenges</a>
                    </div>
                </article>

                {{-- Vertical 3: Packaging & Paper Products --}}
                <article class="py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                    <div class="lg:col-span-4 overflow-hidden rounded-xl border border-[#e5d5bc] bg-[#fff8ee]">
                        <img src="{{ asset('images/generated/hero-packaging.webp') }}" alt="Nxtperson Packaging and Paper Products" width="1344" height="756" loading="lazy" decoding="async" class="w-full h-48 object-cover">
                    </div>
                    <div class="lg:col-span-5 space-y-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#c65d21]">Vertical 03 · Packaging</span>
                        <h3 class="text-2xl font-extrabold text-[#292524]">Packaging &amp; Paper Products</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Reliable B2B supply of bagasse tableware, kraft paper containers, aluminium foil trays, and takeaway disposables for food-service operators.
                        </p>
                    </div>
                    <div class="lg:col-span-3 flex flex-col sm:flex-row lg:flex-col gap-3 lg:items-end">
                        <a href="{{ route('services.food-packaging') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#c65d21] hover:bg-[#9a4617] text-white text-sm font-bold transition-colors">
                            <span>Explore Packaging</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="#about-problem-tabs" class="text-xs font-semibold text-[#c65d21] hover:underline">View industry challenges</a>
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
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Triple Bottom Line</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                            Our Philosophy — People, Profit &amp; Planet
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Sustainable business growth comes from balancing three essential pillars:
                        </p>
                    </div>

                    <ol class="divide-y divide-slate-200 border-y border-slate-200">
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#00875a] tabular-nums shrink-0">01</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">People</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">Improving lives, empowering communities, and creating meaningful opportunities across rural and urban landscapes.</p>
                            </div>
                        </li>
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#2563eb] tabular-nums shrink-0">02</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">Profit</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">Building responsible, scalable, and financially sustainable businesses that deliver durable economic prosperity.</p>
                            </div>
                        </li>
                        <li class="py-5 flex gap-4">
                            <span class="text-lg font-extrabold text-[#14532d] tabular-nums shrink-0">03</span>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#0c365b]">Planet</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">Encouraging environmentally responsible practices, sustainable agriculture, and protecting resources for future generations.</p>
                            </div>
                        </li>
                    </ol>

                    <blockquote class="border-l-4 border-[#15803d] pl-4 text-sm italic text-slate-700 leading-relaxed">
                        "For us, sustainability is not just a business objective; it is a responsibility that shapes how we think, innovate, and grow."
                    </blockquote>
                </div>

                {{-- Right 7 cols: Core Values 2x2 Hairline Matrix --}}
                <div class="lg:col-span-7 space-y-6">
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0c365b]">Guiding Principles</p>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0c365b] tracking-tight">
                            Our Core Values
                        </h2>
                        <p class="text-sm text-slate-600">
                            The fundamental tenets that anchor every decision, partnership, and engineering milestone.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 bg-white border border-slate-200 rounded-xl overflow-hidden divide-y sm:divide-y-0">
                        <div class="p-6 sm:p-7 sm:border-r sm:border-b border-slate-200 space-y-2.5">
                            <x-icon name="shield-check" class="w-5 h-5 text-[#15803d]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Integrity</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                We believe in doing what is right, building trust, and maintaining the highest standards of professional and ethical conduct.
                            </p>
                        </div>
                        <div class="p-6 sm:p-7 sm:border-b border-slate-200 space-y-2.5">
                            <x-icon name="search" class="w-5 h-5 text-[#2563eb]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Transparency</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                We value openness, honesty, and accountability in every interaction, decision, and business relationship.
                            </p>
                        </div>
                        <div class="p-6 sm:p-7 sm:border-r border-slate-200 space-y-2.5">
                            <x-icon name="leaf" class="w-5 h-5 text-[#15803d]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Sustainability</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                We promote responsible business practices that balance economic growth, social well-being, and environmental protection.
                            </p>
                        </div>
                        <div class="p-6 sm:p-7 space-y-2.5">
                            <x-icon name="lightbulb" class="w-5 h-5 text-[#c65d21]" />
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Innovation</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                We embrace creativity, technology, and continuous improvement to develop meaningful solutions for evolving challenges.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. LEADERSHIP & CORE TEAM (ASYMMETRIC ROSTER) --}}
    <section id="leadership" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="agri-container space-y-10">
            <div class="max-w-2xl space-y-2">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#00875a]">Governance</p>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                    Leadership Team
                </h2>
                <p class="text-sm sm:text-base text-slate-600">
                    Steering innovation, strategic governance, and technology architecture.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 border-y border-slate-200 py-8">
                {{-- Featured Founder Row --}}
                <div class="lg:col-span-6 lg:pr-8 lg:border-r border-slate-200 flex items-start gap-5">
                    <div class="h-16 w-16 rounded-xl bg-[#0c365b] text-white flex items-center justify-center font-extrabold text-2xl shrink-0">
                        ST
                    </div>
                    <div class="space-y-2">
                        <div>
                            <h3 class="text-2xl font-extrabold text-[#0c365b]">Snehal Talati</h3>
                            <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider mt-0.5">Founder &amp; CEO</p>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            Leading Nxtperson's cross-vertical strategy, institutional partnerships, and sustainable growth mandate.
                        </p>
                    </div>
                </div>

                {{-- Stacked Leadership Members --}}
                <div class="lg:col-span-6 divide-y divide-slate-200">
                    <div class="pb-6 flex items-start gap-4">
                        <div class="h-12 w-12 rounded-xl bg-[#14532d] text-white flex items-center justify-center font-extrabold text-lg shrink-0">
                            RT
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Rajesh Talati</h3>
                            <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider">Co-Advisor &amp; Director</p>
                        </div>
                    </div>
                    <div class="pt-6 flex items-start gap-4">
                        <div class="h-12 w-12 rounded-xl bg-[#c65d21] text-white flex items-center justify-center font-extrabold text-lg shrink-0">
                            KB
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-lg font-extrabold text-[#0c365b]">Karan Bhatt</h3>
                            <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider">Technology Partner &amp; Co-Founder</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Single-Line Core Team Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-4 bg-[#f8fafc] border border-slate-200 rounded-xl px-6 py-4">
                <div class="flex items-center gap-4">
                    <div class="h-10 w-10 rounded-lg bg-white border border-slate-200 text-[#0c365b] flex items-center justify-center font-extrabold text-sm">
                        DL
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-[#0c365b]">Dilkhush Labana</h3>
                        <p class="text-xs text-slate-500">Core Team</p>
                    </div>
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

                <ul class="grid grid-cols-2 sm:grid-cols-5 border-y border-slate-300 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 bg-white">
                    <li class="px-5 py-6 text-center">
                        <span class="block text-base font-extrabold text-[#14532d]">iHub</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-6 text-center">
                        <span class="block text-base font-extrabold text-[#102a56]">AIC</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-6 text-center">
                        <span class="block text-base font-extrabold text-slate-900">Adani</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-6 text-center">
                        <span class="block text-base font-extrabold text-[#0f766e]">IFFCO</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
                    </li>
                    <li class="px-5 py-6 text-center col-span-2 sm:col-span-1">
                        <span class="block text-base font-extrabold text-[#9a4617]">GSFC</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Partner Organization</span>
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
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Work with Nxtperson</h2>
                <p class="text-sm sm:text-base text-slate-200">
                    Connect with our team for enterprise IT systems, agricultural sourcing, or commercial packaging enquiries.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('contact.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold text-sm transition-colors">
                    <span>Contact Us</span>
                </a>
                <a href="{{ route('partner-network.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg border border-white/35 hover:bg-white/10 text-white font-bold text-sm transition-colors">
                    <span>Partner Network</span>
                </a>
            </div>
        </div>
    </section>

</div>
@endsection

@extends('layouts.app')

@section('title', 'About Us - Nxtperson Private Limited')
@section('meta_description', 'About Nxtperson Private Limited: Technology for Progress. Innovation for Impact. Sustainability for the Future. Operating across IT, Agriculture, and Food Packaging.')

@section('content')
<div class="bg-white text-stone-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">

    <!-- Top Breadcrumb Strip -->
    <header class="border-b border-stone-100 bg-stone-50/60 py-4">
        <div class="agri-container">
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <nav class="flex items-center gap-2 text-stone-500" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-emerald-700 transition-colors">Home</a>
                    <span class="text-stone-300">/</span>
                    <span class="text-emerald-800 font-semibold">About Us</span>
                </nav>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/60 font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>AI • Technology • Sustainability</span>
                </div>
            </div>
        </div>
    </header>

    <!-- SECTION 1: HERO & CORPORATE INTRODUCTION -->
    <section class="py-12 sm:py-16 lg:py-20 bg-gradient-to-b from-stone-50/50 via-white to-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <!-- Left: Official Corporate Narrative -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100/70 text-emerald-900 text-xs font-bold tracking-wide uppercase">
                        <x-icon name="shield-check" class="w-4 h-4 text-emerald-800" />
                        <span>About Nxtperson Private Limited</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-[#0c365b] tracking-tight leading-[1.15]">
                        Technology for Progress.<br>
                        <span class="text-[#00875a]">Innovation for Impact.</span><br>
                        Sustainability for the Future.
                    </h1>

                    <p class="text-base sm:text-lg text-slate-700 font-normal leading-relaxed">
                        Nxtperson Private Limited is an AI-driven, technology and innovation-focused startup established in 2026 with a simple yet powerful belief: technology and innovation can create a positive change in society when driven by sustainable practices.
                    </p>

                    <div class="space-y-4 text-slate-600 text-sm sm:text-base leading-relaxed">
                        <p>
                            We bring together artificial intelligence, technology, and innovative business solutions to address real-world challenges, empower businesses, and improve people's lives.
                        </p>
                        <p>
                            Operating across three business verticals — <strong>IT & Technology Solutions</strong>, <strong>Agriculture</strong>, and <strong>Food Packaging</strong> — we aim to bridge the gap between traditional practices and modern advancements while creating opportunities for sustainable growth.
                        </p>
                        <p>
                            Our business philosophy is built around the principle of <strong>People, Profit, and Planet</strong>. We believe that business success should go beyond financial growth to create meaningful social impact and environmental responsibility. At Nxtperson, we are committed to making sustainability an integral part of everyday business and life, contributing towards a better future for millions of people.
                        </p>
                    </div>

                    <!-- Official Tagline Badge -->
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-900 font-bold text-sm flex items-center gap-2.5">
                        <x-icon name="leaf" class="w-5 h-5 text-emerald-700 shrink-0" />
                        <span>Digitising Agriculture, Empowering Farmer</span>
                    </div>
                </div>

                <!-- Right: Visual Highlight Card -->
                <div class="lg:col-span-5">
                    <div class="relative group">
                        <div class="absolute -inset-2 bg-gradient-to-tr from-emerald-100 via-amber-50 to-emerald-50 rounded-[2.2rem] filter blur-xl opacity-70 group-hover:opacity-90 transition-opacity"></div>
                        
                        <div class="relative rounded-3xl overflow-hidden border border-stone-200/90 bg-white shadow-xl">
                            <picture>
                                <source srcset="{{ asset('images/about/farmer_story.webp') }}" type="image/webp">
                                <img src="{{ asset('images/about/farmer_story.jpg') }}" 
                                     alt="Indian agricultural empowerment through technology and sustainability" 
                                     class="w-full h-80 sm:h-96 lg:h-[460px] object-cover object-top group-hover:scale-[1.02] transition-transform duration-500 ease-out">
                            </picture>

                            <div class="p-5 bg-gradient-to-t from-stone-900/95 via-stone-900/70 to-transparent absolute inset-x-0 bottom-0 text-white">
                                <div class="inline-flex items-center gap-1.5 text-xs text-emerald-300 font-bold mb-1">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                    <span>Innovating Today for a Sustainable Tomorrow</span>
                                </div>
                                <p class="text-xs sm:text-sm text-stone-200 leading-snug">
                                    Ground-level transformation across Gujarat and India through sustainable, tech-enabled enterprise solutions.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: OUR BEGINNING - A VISION FOR CHANGE -->
    <section class="py-14 sm:py-16 bg-slate-50 border-y border-slate-200/80">
        <div class="agri-container">
            <div class="max-w-4xl mx-auto text-center space-y-4">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Our Origin Story
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#0c365b] tracking-tight">
                    Our Beginning — A Vision for Change
                </h2>
                <div class="space-y-4 text-slate-700 text-base sm:text-lg leading-relaxed text-left sm:text-center pt-2">
                    <p>
                        Nxtperson began in 2026 with a simple concept: to bring positive change to society through technology, innovation, and sustainable practices.
                    </p>
                    <p>
                        We believe that meaningful innovation is not just about creating new products or services; it is about solving real problems, improving lives, and building a future where businesses and communities grow responsibly.
                    </p>
                    <p>
                        This belief drives our journey to develop solutions that create measurable value for people, businesses, and the planet.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: VISION & MISSION -->
    <section id="vision" class="py-16 bg-[#071f37] text-white">
        <div class="agri-container">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 lg:gap-12">
                <!-- Vision -->
                <div class="bg-[#0c365b]/70 p-8 sm:p-10 rounded-3xl border border-slate-700/80 space-y-4 shadow-xl">
                    <div class="flex items-center gap-2">
                        <span class="h-8 w-8 rounded-xl bg-[#00875a]/30 border border-[#00875a]/50 text-[#34d399] flex items-center justify-center">
                            <x-icon name="lightbulb" class="w-4 h-4" />
                        </span>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#34d399]">Our Vision</span>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-black tracking-tight text-white leading-snug">
                        Empower Businesses. Improve Millions of Lives.
                    </h3>
                    <p class="text-slate-300 text-base leading-relaxed">
                        To empower businesses through technology and innovation while improving millions of lives by making sustainability an integral part of everyday living and contributing towards a better, more sustainable future.
                    </p>
                </div>

                <!-- Mission -->
                <div class="bg-[#0c365b]/70 p-8 sm:p-10 rounded-3xl border border-slate-700/80 space-y-4 shadow-xl">
                    <div class="flex items-center gap-2">
                        <span class="h-8 w-8 rounded-xl bg-[#00875a]/30 border border-[#00875a]/50 text-[#34d399] flex items-center justify-center">
                            <x-icon name="shield-check" class="w-4 h-4" />
                        </span>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#34d399]">Our Mission</span>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-black tracking-tight text-white leading-snug">
                        Build Measurable Value for Customers & Communities.
                    </h3>
                    <p class="text-slate-300 text-base leading-relaxed">
                        To build measurable value for customers, partners, and communities through innovative, technology-driven, and sustainable solutions that create lasting economic, social, and environmental impact.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: OUR CORE VALUES -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Guiding Principles
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Our Core Values
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    The fundamental tenets that anchor every decision, partnership, and engineering milestone.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- 1. Integrity -->
                <div class="p-6 rounded-2xl bg-stone-50 border border-stone-200/90 hover:border-emerald-300 transition-all hover:shadow-md space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center">
                        <x-icon name="shield-check" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Integrity</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        We believe in doing what is right, building trust, and maintaining the highest standards of professional and ethical conduct.
                    </p>
                </div>

                <!-- 2. Transparency -->
                <div class="p-6 rounded-2xl bg-stone-50 border border-stone-200/90 hover:border-emerald-300 transition-all hover:shadow-md space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center">
                        <x-icon name="search" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Transparency</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        We value openness, honesty, and accountability in every interaction, decision, and business relationship.
                    </p>
                </div>

                <!-- 3. Sustainability -->
                <div class="p-6 rounded-2xl bg-stone-50 border border-stone-200/90 hover:border-emerald-300 transition-all hover:shadow-md space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center">
                        <x-icon name="leaf" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Sustainability</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        We promote responsible business practices that balance economic growth, social well-being, and environmental protection.
                    </p>
                </div>

                <!-- 4. Innovation -->
                <div class="p-6 rounded-2xl bg-stone-50 border border-stone-200/90 hover:border-emerald-300 transition-all hover:shadow-md space-y-3">
                    <div class="h-10 w-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center">
                        <x-icon name="lightbulb" class="w-5 h-5" />
                    </div>
                    <h3 class="text-lg font-bold text-[#0c365b]">Innovation</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        We embrace creativity, technology, and continuous improvement to develop meaningful solutions for evolving challenges.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: PHILOSOPHY - PEOPLE, PROFIT & PLANET -->
    <section class="py-16 sm:py-20 bg-slate-50 border-y border-slate-200/80">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Triple Bottom Line
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Our Philosophy — People, Profit & Planet
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    We believe sustainable business growth comes from creating a balanced harmony between three essential pillars:
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Pillar 1: People -->
                <div class="bg-white p-8 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-12 w-12 rounded-2xl bg-emerald-50 text-[#00875a] flex items-center justify-center border border-emerald-100 font-black text-xl">
                        1
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">People</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Improving lives, empowering communities, and creating meaningful opportunities across rural and urban landscapes.
                    </p>
                </div>

                <!-- Pillar 2: Profit -->
                <div class="bg-white p-8 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-12 w-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center border border-blue-100 font-black text-xl">
                        2
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Profit</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Building responsible, scalable, and financially sustainable businesses that deliver durable economic prosperity.
                    </p>
                </div>

                <!-- Pillar 3: Planet -->
                <div class="bg-white p-8 rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-12 w-12 rounded-2xl bg-teal-50 text-teal-700 flex items-center justify-center border border-teal-100 font-black text-xl">
                        3
                    </div>
                    <h3 class="text-xl font-bold text-[#0c365b]">Planet</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Encouraging environmentally responsible practices, sustainable agriculture, and protecting planetary resources for future generations.
                    </p>
                </div>
            </div>

            <div class="mt-10 p-6 rounded-2xl bg-emerald-900 text-white max-w-4xl mx-auto text-center space-y-2">
                <p class="text-sm sm:text-base font-semibold text-emerald-100">
                    "For us, sustainability is not just a business objective; it is a responsibility that shapes how we think, innovate, and grow."
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 6: OUR COMMITMENT -->
    <section class="py-16 bg-white">
        <div class="agri-container">
            <div class="max-w-4xl mx-auto rounded-3xl bg-gradient-to-br from-[#0c365b] to-[#071f37] text-white p-8 sm:p-12 shadow-xl space-y-5 text-center">
                <span class="text-xs font-bold uppercase tracking-wider text-[#34d399] bg-[#00875a]/30 px-3.5 py-1 rounded-full border border-[#00875a]/50">
                    Our Pledge
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight">
                    Our Commitment
                </h2>
                <p class="text-slate-200 text-base sm:text-lg leading-relaxed max-w-2xl mx-auto">
                    At Nxtperson, we see technology as an enabler, innovation as a driving force, and sustainability as our responsibility.
                </p>
                <p class="text-slate-300 text-sm sm:text-base leading-relaxed max-w-2xl mx-auto">
                    Through our business verticals, we aspire to create solutions that make a difference, empower people, strengthen businesses, and contribute to a sustainable society.
                </p>
                <div class="pt-4">
                    <span class="inline-block px-5 py-2.5 rounded-full bg-[#00875a] text-white font-black text-sm tracking-wide">
                        Nxtperson – Innovating Today for a Sustainable Tomorrow.
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 7: LEADERSHIP & CORE TEAM -->
    <section id="leadership" class="py-16 sm:py-20 bg-stone-50 border-y border-stone-200/80">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Our Team
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Leadership Team
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Steering innovation, strategic governance, and technology architecture.
                </p>
            </div>

            <!-- Leadership Grid (3 Columns) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- 1. Snehal Talati -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-16 w-16 rounded-2xl bg-[#0c365b] text-white flex items-center justify-center font-black text-2xl shadow-sm">
                        ST
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-[#0c365b]">Snehal Talati</h3>
                        <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider mt-0.5">Founder & CEO</p>
                    </div>
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full cursor-default" title="LinkedIn profile pending official confirmation">
                            <x-icon name="briefcase" class="w-3.5 h-3.5 text-slate-400" />
                            <span>LinkedIn Profile</span>
                            <span class="text-[10px] text-slate-400 font-normal">(Pending Confirmation)</span>
                        </span>
                    </div>
                </div>

                <!-- 2. Rajesh Talati -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-16 w-16 rounded-2xl bg-[#00875a] text-white flex items-center justify-center font-black text-2xl shadow-sm">
                        RT
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-[#0c365b]">Rajesh Talati</h3>
                        <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider mt-0.5">Co-Advisor & Director</p>
                    </div>
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full cursor-default" title="LinkedIn profile pending official confirmation">
                            <x-icon name="briefcase" class="w-3.5 h-3.5 text-slate-400" />
                            <span>LinkedIn Profile</span>
                            <span class="text-[10px] text-slate-400 font-normal">(Pending Confirmation)</span>
                        </span>
                    </div>
                </div>

                <!-- 3. Karan Bhatt -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-sm hover:shadow-md transition-all space-y-4">
                    <div class="h-16 w-16 rounded-2xl bg-amber-600 text-white flex items-center justify-center font-black text-2xl shadow-sm">
                        KB
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-[#0c365b]">Karan Bhatt</h3>
                        <p class="text-xs font-bold text-[#00875a] uppercase tracking-wider mt-0.5">Technology Partner & Co-Founder</p>
                    </div>
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full cursor-default" title="LinkedIn profile pending official confirmation">
                            <x-icon name="briefcase" class="w-3.5 h-3.5 text-slate-400" />
                            <span>LinkedIn Profile</span>
                            <span class="text-[10px] text-slate-400 font-normal">(Pending Confirmation)</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Core Team Section -->
            <div class="mt-14 pt-12 border-t border-stone-200/80">
                <div class="max-w-3xl mx-auto text-center mb-8">
                    <h3 class="text-2xl font-black text-[#0c365b] tracking-tight">
                        Core Team
                    </h3>
                </div>

                <div class="max-w-md mx-auto bg-white rounded-2xl p-6 border border-stone-200/90 shadow-xs flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="h-12 w-12 rounded-xl bg-slate-100 text-[#0c365b] flex items-center justify-center font-black text-lg">
                            DL
                        </div>
                        <div>
                            <h4 class="text-base font-bold text-[#0c365b]">Dilsukh Labana</h4>
                            <p class="text-xs text-slate-500 font-medium">Core Team</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold cursor-default" title="LinkedIn Profile pending official confirmation">
                        <x-icon name="briefcase" class="w-3.5 h-3.5 text-slate-400" />
                        <span class="text-[11px]">(Pending Confirmation)</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 8: NXTPERSON AT A GLANCE -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-12">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Key Metrics
                </span>
                <h2 class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight mt-3">
                    Nxtperson At a Glance
                </h2>
                <p class="text-slate-600 text-base mt-2">
                    Measurable progress across technology development, industry projects, and field reach.
                </p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <!-- Stat 1 -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 text-center space-y-2">
                    <div class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight">25+</div>
                    <div class="text-xs sm:text-sm font-bold text-slate-700">Products & Solutions</div>
                    <p class="text-[11px] text-slate-500">Across IT, Agriculture and Food Packaging</p>
                </div>

                <!-- Stat 2 -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 text-center space-y-2">
                    <div class="text-3xl sm:text-4xl font-black text-[#0c365b] tracking-tight">20+</div>
                    <div class="text-xs sm:text-sm font-bold text-slate-700">Projects in 5 Industry</div>
                    <p class="text-[11px] text-slate-500">Active enterprise and sector rollouts</p>
                </div>

                <!-- Stat 3 -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 text-center space-y-2">
                    <div class="text-3xl sm:text-4xl font-black text-[#00875a] tracking-tight">3</div>
                    <div class="text-xs sm:text-sm font-bold text-slate-700">Business Verticals</div>
                    <p class="text-[11px] text-slate-500">IT Solutions, Agriculture & Food Packaging</p>
                </div>

                <!-- Stat 4 -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 text-center space-y-2">
                    <div class="text-3xl sm:text-4xl font-black text-[#00875a] tracking-tight">2026</div>
                    <div class="text-xs sm:text-sm font-bold text-slate-700">Established</div>
                    <p class="text-[11px] text-slate-500">AI, Technology & Innovation Startup</p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 9: PARTNER ECOSYSTEM -->
    <section class="py-16 bg-slate-50 border-t border-slate-200/80">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-[#00875a] bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Collaborative Reach
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#0c365b] tracking-tight mt-3">
                    Partner Ecosystem
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-2">
                    Collaborating with leading incubators, agricultural federations, and enterprise leaders.
                </p>
            </div>

            <!-- Partner Logos / Names Banner -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4 sm:gap-6 items-center">
                <!-- iHub -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex flex-col items-center justify-center text-center">
                    <div class="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-800 flex items-center justify-center font-black text-sm mb-2">
                        iHub
                    </div>
                    <span class="text-sm font-bold text-slate-800">iHub</span>
                    <span class="text-[10px] text-slate-500">Partner Organization</span>
                </div>

                <!-- AIC -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex flex-col items-center justify-center text-center">
                    <div class="h-10 w-10 rounded-xl bg-blue-50 text-blue-800 flex items-center justify-center font-black text-sm mb-2">
                        AIC
                    </div>
                    <span class="text-sm font-bold text-slate-800">AIC</span>
                    <span class="text-[10px] text-slate-500">Partner Organization</span>
                </div>

                <!-- Adani -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex flex-col items-center justify-center text-center">
                    <div class="h-10 w-10 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center font-black text-sm mb-2">
                        ADANI
                    </div>
                    <span class="text-sm font-bold text-slate-800">Adani</span>
                    <span class="text-[10px] text-slate-500">Partner Organization</span>
                </div>

                <!-- IFFCO -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex flex-col items-center justify-center text-center">
                    <div class="h-10 w-10 rounded-xl bg-teal-50 text-teal-800 flex items-center justify-center font-black text-sm mb-2">
                        IFFCO
                    </div>
                    <span class="text-sm font-bold text-slate-800">IFFCO</span>
                    <span class="text-[10px] text-slate-500">Partner Organization</span>
                </div>

                <!-- GSFC -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex flex-col items-center justify-center text-center">
                    <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-800 flex items-center justify-center font-black text-sm mb-2">
                        GSFC
                    </div>
                    <span class="text-sm font-bold text-slate-800">GSFC</span>
                    <span class="text-[10px] text-slate-500">Partner Organization</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 10: CORE AGRICULTURAL CHALLENGES WE ADDRESS (Preserves Regression Compatibility) -->
    <section class="py-14 sm:py-16 bg-white border-t border-slate-200">
        <div class="agri-container">
            <div class="max-w-3xl mx-auto text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100/70 px-3.5 py-1 rounded-full">
                    Problem Statement
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-[#0c365b] tracking-tight mt-3">
                    Agricultural Challenges We Address
                </h2>
                <p class="text-slate-600 text-sm mt-1">Resolving the structural bottlenecks across the Indian farm-to-fork value chain.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- 1 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Fragmented Landholdings</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Over 86% of Indian farmers are smallholders lacking bargaining power and collective scale.
                    </p>
                </div>

                <!-- 2 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Post-Harvest Losses</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Over ₹90,000 Crore of agricultural produce is lost annually due to delayed supply chains and absent farm-gate grading.
                    </p>
                </div>

                <!-- 3 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Climate Volatility & Water Scarcity</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Erratic rainfall patterns and depleting water tables require precision irrigation and weather alerts.
                    </p>
                </div>

                <!-- 4 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Inadequate Farm-Gate Grading</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Subjective manual inspection causes severe price deductions and unrewarded quality produce.
                    </p>
                </div>

                <!-- 5 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Middlemen Dependency & Price Opacity</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Multiple uncoordinated intermediaries compress farmer realization while inflating consumer prices.
                    </p>
                </div>

                <!-- 6 -->
                <div class="p-5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-2">
                    <h4 class="text-sm font-bold text-[#0c365b]">Input Information Gaps</h4>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Limited access to verified seeds, genuine fertilizers, and timely crop protection diagnostics.
                    </p>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

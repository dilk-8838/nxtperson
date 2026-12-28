@extends('layouts.app')

@section('title', 'Nxtperson Private Limited — IT & Technology, Agriculture, Packaging & Paper Products')
@section('meta_description', 'Nxtperson Private Limited operates across IT & Technology Service, Agriculture & Agritech, and Packaging & Paper Products.')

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
                <span>Our Business Verticals</span>
            </div>
            <h2 class="text-3xl sm:text-4xl lg:text-[2.5rem] font-extrabold text-[#0c365b] tracking-tight leading-[1.15]">
                Three Distinct Industry Solutions.
                <span class="block text-[#00875a] mt-1">One Unified Vision for Sustainable Impact.</span>
            </h2>
            <p class="text-base sm:text-lg text-slate-600 mt-4 leading-relaxed max-w-2xl mx-auto">
                Operating across IT &amp; Technology Service, Agriculture &amp; Agritech, and Packaging &amp; Paper Products to bridge traditional practices with modern, measurable execution.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
            <!-- VERTICAL 01: IT & Technology Service (Midnight Navy / Electric Blue / Cyan) -->
            <article class="bg-[#f8fbff] rounded-2xl border border-[#d8e4f5] shadow-xs hover:shadow-xl hover:border-[#2563eb] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up">
                <div>
                    <div class="relative aspect-[16/9] bg-[#071426] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/hero-technology.webp')) ? asset('images/generated/hero-technology.webp') : asset('images/services/satellite_land_mapping.jpg') }}"
                             alt="Enterprise IT infrastructure and glass server architecture"
                             width="1344" height="756"
                             loading="eager"
                             decoding="async"
                             class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#071426]/85 via-[#071426]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-[#eff6ff] bg-[#102a56]/90 border border-[#06b6d4]/40 px-3 py-1 rounded-full">Vertical 01</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#bfdbfe]">Enterprise Software &amp; Security</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#102a56] leading-snug">IT &amp; Technology Service</h2>
                        <p class="text-sm text-[#3c4f6b] leading-relaxed">
                            Empowering startups and enterprises through practical technology: IT consulting, custom supply chain ERP, web development, cloud hosting, design, and hardware integration.
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#071426]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('services.it-technology') }}#consulting" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">IT Consulting &amp; Transformation</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('services.it-technology') }}#erp" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">Custom ERP &amp; Enterprise Software</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#2563eb] shrink-0"></span>
                                <a href="{{ route('products.it') }}" class="hover:text-[#2563eb] focus-visible:outline-hidden focus-visible:underline transition-colors">CCTV, POS, Firewalls &amp; LED Displays</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#d8e4f5]">
                    <a href="{{ route('services.it-technology') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#2563eb] hover:bg-[#102a56] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#2563eb]">
                        <span>Explore IT Solutions</span>
                    </a>
                </div>
            </article>

            <!-- VERTICAL 02: Agriculture & Agritech (Forest Green / Sage / Earth) -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] shadow-xs hover:shadow-xl hover:border-[#15803d] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up" style="animation-delay: 60ms;">
                <div>
                    <div class="relative aspect-[16/9] bg-[#14532d] overflow-hidden">
                        <img src="{{ asset('images/hero/hero_field_panoramic.jpg') }}"
                             alt="Indian agricultural farmland representing NxtPerson Agriculture and Agritech"
                             width="640" height="360"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#14532d]/85 via-[#14532d]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#14532d]/90 border border-white/25 px-3 py-1 rounded-full backdrop-blur-xs">Vertical 02</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#eaf4e8]">Farm-Gate to Institutional Markets</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#14532d] leading-snug">Agriculture &amp; Agritech</h2>
                        <p class="text-sm text-[#3f5a47] leading-relaxed">
                            From seed to market, empowering farmers, FPOs, agripreneurs, and institutional buyers with digital trade, precision agronomy, soil testing, and quality grading.
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#14281b]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.farmer') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">Farmer Services (Nxtperson Kisan App)</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.agripreneur') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">Agripreneur Services (FPO Aggregation)</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#15803d] shrink-0"></span>
                                <a href="{{ route('services.agriculture.institutional-buyers') }}" class="hover:text-[#15803d] focus-visible:outline-hidden focus-visible:underline transition-colors">Institutional Buyer Procurement Suite</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#d4e4d0]/80">
                    <a href="{{ route('services.agriculture') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#15803d] hover:bg-[#14532d] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#15803d]">
                        <span>Explore Agriculture Services</span>
                    </a>
                </div>
            </article>

            <!-- VERTICAL 03: Food Packaging & Disposable (Burnt Orange / Cream / Beige / Charcoal) -->
            <article class="bg-[#fff8ee] rounded-2xl border border-[#e5d5bc] shadow-xs hover:shadow-xl hover:border-[#c65d21] transition-all flex flex-col justify-between overflow-hidden group theme-card-elevate theme-fade-up" style="animation-delay: 120ms;">
                <div>
                    <div class="relative aspect-[16/9] bg-[#292524] overflow-hidden">
                        <img src="{{ file_exists(public_path('images/generated/hero-packaging.webp')) ? asset('images/generated/hero-packaging.webp') : asset('images/about/farm_vision.jpg') }}"
                             alt="Commercial food packaging arrangement with bagasse tableware, kraft bags, paper cups and aluminium containers"
                             width="1344" height="756"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover object-right group-hover:scale-[1.03] transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#292524]/85 via-[#292524]/20 to-transparent"></div>
                        <span class="absolute top-3.5 left-3.5 text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#292524]/90 border border-[#ea8a2f]/40 px-3 py-1 rounded-full">Vertical 03</span>
                        <span class="absolute bottom-3 left-3.5 right-3.5 text-xs font-semibold text-[#ffedd5]">Takeaway &amp; Commercial Supplies</span>
                    </div>
                    <div class="p-6 sm:p-7 space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#292524] leading-snug">Packaging &amp; Paper Products</h2>
                        <p class="text-sm text-[#5c534a] leading-relaxed">
                            Commercial packaging and disposable solutions: sugarcane-fibre bagasse tableware, paper cups and wraps, aluminium foil containers, and takeaway essentials.
                        </p>
                        <ul class="pt-2 space-y-2 text-xs font-semibold text-[#292524]">
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#bagasse" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">Bagasse Bowls, Plates &amp; Meal Trays</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#paper" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">Paper Cups, Boxes &amp; Carry Bags</a>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#c65d21] shrink-0"></span>
                                <a href="{{ route('products.food-packaging') }}#aluminium" class="hover:text-[#c65d21] focus-visible:outline-hidden focus-visible:underline transition-colors">Aluminium Foil Containers &amp; Rolls</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-5 border-t border-[#e5d5bc]">
                    <a href="{{ route('services.food-packaging') }}" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-[#c65d21] hover:bg-[#292524] text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#c65d21]">
                        <span>Explore Packaging Products</span>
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
                <div class="text-sm font-bold text-slate-800 mt-1">Products &amp; Solutions</div>
                <p class="text-xs text-slate-600 mt-0.5">Across IT, Agriculture &amp; Packaging</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#0c365b]">20+</div>
                <div class="text-sm font-bold text-slate-800 mt-1">Projects in 5 Industries</div>
                <p class="text-xs text-slate-600 mt-0.5">Active enterprise rollouts</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a]">3</div>
                <div class="text-sm font-bold text-slate-800 mt-1">Business Verticals</div>
                <p class="text-xs text-slate-600 mt-0.5">IT, Agriculture &amp; Packaging</p>
            </div>
            <div class="p-6 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <div class="text-3xl sm:text-4xl font-extrabold text-[#00875a]">2026</div>
                <div class="text-sm font-bold text-slate-800 mt-1">Established</div>
                <p class="text-xs text-slate-600 mt-0.5">Technology &amp; Innovation</p>
            </div>
        </div>

        <!-- Partner Ecosystem Strip -->
        <div class="pt-6 border-t border-slate-200/80">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600 shrink-0">
                    Partner Ecosystem:
                </span>
                <div class="flex items-center gap-3 sm:gap-5 flex-wrap justify-center text-xs font-extrabold text-slate-800">
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">iHub</span>
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">AIC</span>
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">Adani</span>
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">IFFCO</span>
                    <span class="px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs">GSFC</span>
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
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">Better Market Access</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">Directly connect with verified buyers and suppliers.</p>
                </div>
            </div>

            <!-- 2. Transparent Trade -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="shield-check" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">Transparent Trade</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">Quality, quantity and pricing with complete transparency.</p>
                </div>
            </div>

            <!-- 3. Higher Productivity -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="trending-up" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">Higher Productivity</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">Access to inputs, services and expert advisory.</p>
                </div>
            </div>

            <!-- 4. Climate Resilience -->
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="sprout" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">Climate Resilience</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">Data-driven insights for sustainable farming.</p>
                </div>
            </div>

            <!-- 5. Stronger Value Chain -->
            <div class="flex items-start gap-3 sm:col-span-2 lg:col-span-1">
                <div class="h-10 w-10 rounded-xl bg-[#e6f6ee] text-[#00875a] flex items-center justify-center shrink-0">
                    <x-icon name="handshake" class="w-5 h-5" />
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#0c365b] leading-snug">Stronger Value Chain</h3>
                    <p class="text-xs text-slate-600 leading-relaxed mt-0.5">End-to-end support from farm to market.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

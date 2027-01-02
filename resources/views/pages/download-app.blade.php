@extends('layouts.app')

@section('title', 'Download NxTPerson App | NxTPerson Agritech')
@section('meta_description', 'Download the NxTPerson app to discover agricultural products, connect with buyers and sellers, manage orders, and access agricultural services.')

@section('content')
<div class="bg-white min-h-screen text-slate-900">

    {{-- SECTION A: HERO SECTION --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-[#071f37] via-[#0c365b] to-[#071f37] text-white pt-10 sm:pt-16 pb-20 sm:pb-28">
        {{-- Subtle background geometric ambient glow --}}
        <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full bg-[#00875a]/20 blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/2 -right-32 w-96 h-96 rounded-full bg-[#ff7a00]/15 blur-3xl pointer-events-none"></div>

        <div class="agri-container relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                
                {{-- Left Column: Hero Copy & Actions --}}
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-[#34d399]">
                        <span class="w-2 h-2 rounded-full bg-[#34d399] animate-pulse"></span>
                        <span>Official Mobile Platform</span>
                        <span class="text-white/40">•</span>
                        <span class="text-slate-200">Android • iOS • Web</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl md:text-5xl xl:text-6xl font-extrabold tracking-tight leading-[1.12]">
                        Your Agriculture Marketplace. <br class="hidden sm:inline">
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-300 via-teal-200 to-amber-300">
                            Now in Your Pocket.
                        </span>
                    </h1>

                    <p class="text-slate-200 text-sm sm:text-base md:text-lg leading-relaxed max-w-2xl mx-auto lg:mx-0 font-normal">
                        Discover agricultural products, connect directly with buyers and sellers, manage your orders, and access essential agricultural services — all from one convenient application.
                    </p>

                    {{-- CTA Buttons --}}
                    <div class="pt-2 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5">
                        <a href="#download-options" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-gradient-to-r from-[#ff7a00] to-[#ea580c] hover:from-[#ea580c] hover:to-[#c2410c] text-white font-bold text-sm sm:text-base shadow-lg shadow-orange-950/30 transition-all transform hover:-translate-y-0.5 active:translate-y-0">
                            <span><x-icon name="smartphone" class="w-4 h-4 inline-block" /></span>
                            <span>Download the App</span>
                        </a>

                        <a href="#app-features" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/15 text-white border border-white/20 font-semibold text-sm sm:text-base backdrop-blur-xs transition-all">
                            <span>Explore Features</span>
                            <span>↓</span>
                        </a>
                    </div>

                    {{-- Supporting trust line --}}
                    <div class="pt-3 flex flex-wrap items-center justify-center lg:justify-start gap-4 text-xs text-slate-300">
                        <div class="flex items-center gap-1.5">
                            <span class="text-emerald-400 font-bold"><x-icon name="check-circle" class="nxi-plain w-5 h-5 inline-block" /></span>
                            <span>Zero Storage Footprint (PWA)</span>
                        </div>
                        <span class="text-slate-500">•</span>
                        <div class="flex items-center gap-1.5">
                            <span class="text-emerald-400 font-bold"><x-icon name="check-circle" class="nxi-plain w-5 h-5 inline-block" /></span>
                            <span>Instant Updates</span>
                        </div>
                        <span class="text-slate-500">•</span>
                        <div class="flex items-center gap-1.5">
                            <span class="text-emerald-400 font-bold"><x-icon name="check-circle" class="nxi-plain w-5 h-5 inline-block" /></span>
                            <span>Accessible across All Devices</span>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Interactive Smartphone Mockup --}}
                <div class="lg:col-span-5 flex justify-center lg:justify-end">
                    <div class="relative w-full max-w-[320px] sm:max-w-[340px]">
                        
                        {{-- Ambient Phone Shadow --}}
                        <div class="absolute -inset-4 bg-gradient-to-r from-emerald-500/20 via-orange-500/20 to-teal-500/20 rounded-[3rem] blur-2xl opacity-70"></div>

                        {{-- Phone Chassis --}}
                        <div class="relative rounded-[2.8rem] bg-slate-900 p-3 sm:p-3.5 shadow-2xl border-4 border-slate-700/80 ring-1 ring-white/20">
                            
                            {{-- Dynamic Island / Camera & Speaker notch --}}
                            <div class="absolute top-5 left-1/2 -translate-x-1/2 w-28 h-5 bg-black rounded-full z-30 flex items-center justify-between px-3">
                                <div class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></div>
                                <div class="w-10 h-1 bg-slate-800 rounded-full"></div>
                                <div class="w-2 h-2 rounded-full bg-emerald-500/40"></div>
                            </div>

                            {{-- Phone Screen Content --}}
                            <div class="relative rounded-[2.2rem] bg-stone-50 text-slate-900 overflow-hidden border border-slate-800 flex flex-col h-[560px] sm:h-[600px] select-none text-left">
                                
                                {{-- Phone Status Bar --}}
                                <div class="pt-2 px-6 pb-2 flex justify-between items-center text-[10px] font-bold text-slate-700 bg-white border-b border-stone-200/60 z-20">
                                    <span>9:41</span>
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <span>5G</span>
                                        <span><x-icon name="bolt" class="w-4 h-4 inline-block" /></span>
                                        <span><x-icon name="bolt" class="w-4 h-4 inline-block" /></span>
                                    </div>
                                </div>

                                {{-- In-App Header --}}
                                <div class="p-3 bg-gradient-to-r from-[#071f37] to-[#0c365b] text-white flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <div class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center p-0.5 border border-white/20">
                                            <img src="{{ asset('images/logo-mark.png') }}" alt="Logo" class="w-full h-full object-contain">
                                        </div>
                                        <div>
                                            <span class="block text-xs font-extrabold tracking-tight">NxTPerson</span>
                                            <span class="text-[8px] text-emerald-300 font-semibold block -mt-0.5">Gujarat AgriTech</span>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-[#00875a] text-white">Farmer Suresh</span>
                                </div>

                                {{-- Screen Scrollable Body --}}
                                <div class="p-3 space-y-3 overflow-hidden flex-1 bg-stone-100/70">
                                    
                                    {{-- Mini Quick Action Bar --}}
                                    <div class="grid grid-cols-3 gap-1.5 text-center">
                                        <div class="p-2 bg-white rounded-xl border border-stone-200/80 shadow-2xs">
                                            <span class="text-sm block"><x-icon name="camera" class="w-5 h-5 inline-block" /></span>
                                            <span class="text-[9px] font-bold text-slate-800 block leading-tight">AI Grading</span>
                                        </div>
                                        <div class="p-2 bg-white rounded-xl border border-stone-200/80 shadow-2xs">
                                            <span class="text-sm block"><x-icon name="trending-up" class="w-5 h-5 inline-block" /></span>
                                            <span class="text-[9px] font-bold text-slate-800 block leading-tight">Mandi APMC</span>
                                        </div>
                                        <div class="p-2 bg-white rounded-xl border border-stone-200/80 shadow-2xs">
                                            <span class="text-sm block"><x-icon name="microscope" class="w-5 h-5 inline-block" /></span>
                                            <span class="text-[9px] font-bold text-slate-800 block leading-tight">Crop Care</span>
                                        </div>
                                    </div>

                                    {{-- Live Mandi Rate Pill --}}
                                    <div class="p-2.5 rounded-xl bg-gradient-to-r from-emerald-950 to-teal-900 text-white text-xs shadow-xs flex items-center justify-between">
                                        <div>
                                            <span class="text-[9px] text-emerald-300 uppercase font-bold block">APMC Gondal Benchmark</span>
                                            <span class="font-extrabold text-xs">Shankar-6 Cotton: ₹7,450/qtl</span>
                                        </div>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-500/30 text-emerald-300 font-mono text-[9px] font-bold">+2.4%</span>
                                    </div>

                                    {{-- Mock Farm Produce Lot Card --}}
                                    <div class="p-2.5 bg-white rounded-xl border border-stone-200/90 shadow-xs space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[9px] font-bold text-stone-500 uppercase">Produce Lot #1042</span>
                                            <span class="px-1.5 py-0.2 rounded-full text-[8px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">Certified Grade A</span>
                                        </div>
                                        <div class="text-xs font-extrabold text-slate-900">Bt Cotton Shankar-6 (1,000 kg)</div>
                                        <div class="text-[10px] text-stone-500 flex justify-between">
                                            <span>Rajkot District</span>
                                            <span class="font-bold text-emerald-700">₹75.00 / kg</span>
                                        </div>
                                        <div class="w-full bg-stone-100 h-1.5 rounded-full overflow-hidden">
                                            <div class="bg-emerald-600 h-full w-4/5 rounded-full"></div>
                                        </div>
                                        <span class="text-[8px] text-stone-500 block text-right">800 kg Reserved by Saurashtra Agro</span>
                                    </div>

                                    {{-- Mock Commercial Order Card --}}
                                    <div class="p-2.5 bg-white rounded-xl border border-stone-200/90 shadow-xs space-y-1">
                                        <div class="flex items-center justify-between text-[10px]">
                                            <span class="font-bold text-slate-800">PO #DELIVERED-8492</span>
                                            <span class="text-emerald-700 font-bold">Escrow Settled</span>
                                        </div>
                                        <div class="text-[10px] text-stone-500">1,000 kg Cotton • Handover Complete</div>
                                    </div>
                                </div>

                                {{-- Mock Bottom Nav Dock --}}
                                <div class="bg-white border-t border-stone-200 p-2 flex justify-around text-center text-[8px] font-bold text-stone-500">
                                    <div class="text-emerald-800">
                                        <span class="text-xs block"><x-icon name="crop" class="w-3.5 h-3.5 inline-block" /></span>
                                        <span>Home</span>
                                    </div>
                                    <div>
                                        <span class="text-xs block"><x-icon name="store" class="w-3.5 h-3.5 inline-block" /></span>
                                        <span>Shop</span>
                                    </div>
                                    <div>
                                        <span class="text-xs block"><x-icon name="chat" class="w-3.5 h-3.5 inline-block" /></span>
                                        <span>Charcha</span>
                                    </div>
                                    <div>
                                        <span class="text-xs block"><x-icon name="box" class="w-3.5 h-3.5 inline-block" /></span>
                                        <span>Orders</span>
                                    </div>
                                    <div>
                                        <span class="text-xs block"><x-icon name="user" class="w-3.5 h-3.5 inline-block" /></span>
                                        <span>Profile</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <x-section-bar :items="[
        'download-options' => __('sections.ways'),
        'app-features' => __('sections.features'),
        'how-to-install' => __('sections.install'),
        'faq' => __('sections.faq'),
    ]" />

    {{-- SECTION B: DOWNLOAD OPTIONS --}}
    <section id="download-options" class="py-16 sm:py-24 bg-stone-50/70 border-b border-stone-200">
        <div class="agri-container">
            <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-16">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 inline-block mb-3">
                    Multi-Platform Access
                </span>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Choose How You Want to Use NxTPerson
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm md:text-base mt-2">
                    Install NxTPerson on your device for immediate offline access, fast loading, and real-time agricultural trade updates.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 max-w-6xl mx-auto">
                
                {{-- OPTION 1: ANDROID --}}
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-stone-200/90 shadow-sm flex flex-col justify-between hover:border-emerald-600/40 hover:shadow-md transition-all">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center justify-center text-2xl">
                                <x-icon name="gear" class="w-4 h-4 inline-block" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-200">
                                Android
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Android Smartphone</h3>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">
                                Experience full-screen agricultural trade on your Android device. Install directly via our Progressive Web App or download the official APK.
                            </p>
                        </div>

                        {{-- Technical Specs --}}
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70 text-xs space-y-1 text-slate-600">
                            <div class="flex justify-between">
                                <span class="font-medium">Compatibility:</span>
                                <span class="font-bold text-slate-800">{{ $config['android']['min_version'] }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium">Storage Needed:</span>
                                <span class="font-bold text-slate-800">
                                    @if(!empty($config['android']['apk_url']))
                                        &lt; 1 MB (PWA) / {{ $config['android']['file_size'] }} (APK)
                                    @else
                                        &lt; 1 MB (Instant Web App)
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Status Banner / Distribution Note --}}
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                            <strong>Distribution Status:</strong> {{ $config['android']['status_note'] }}
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="pt-6 space-y-2.5 border-t border-stone-100 mt-4">
                        @if(!empty($config['android']['apk_url']))
                            <a href="{{ $config['android']['apk_url'] }}" target="_blank" rel="noopener noreferrer" download class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition-colors">
                                <span><x-icon name="box" class="w-4 h-4 inline-block" /></span>
                                <span>Download Official APK ({{ $config['android']['file_size'] }})</span>
                            </a>
                        @endif

                        @if(!empty($config['android']['play_store_url']))
                            <a href="{{ $config['android']['play_store_url'] }}" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-xs transition-colors">
                                <span><x-icon name="play" class="w-3.5 h-3.5 inline-block" /></span>
                                <span>Get on Google Play</span>
                            </a>
                        @endif

                        <button type="button" onclick="triggerPwaInstall()" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-xs shadow-xs transition-colors cursor-pointer">
                            <span><x-icon name="bolt" class="w-4 h-4 inline-block" /></span>
                            <span>Install Android Web App</span>
                        </button>

                        <p class="text-[10px] text-center text-stone-500">
                            Works directly in Chrome, Brave, and Samsung Internet.
                        </p>
                    </div>
                </div>

                {{-- OPTION 2: IPHONE / IOS --}}
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-stone-200/90 shadow-sm flex flex-col justify-between hover:border-emerald-600/40 hover:shadow-md transition-all">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-800 border border-slate-200 flex items-center justify-center text-2xl">
                                <x-icon name="leaf" class="w-4 h-4 inline-block" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                Apple iOS
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">iPhone &amp; iPad</h3>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">
                                Pin NxTPerson to your iOS Home Screen for a fluid, app-like experience with no storage downloads or App Store credentials required.
                            </p>
                        </div>

                        {{-- Technical Specs --}}
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70 text-xs space-y-1 text-slate-600">
                            <div class="flex justify-between">
                                <span class="font-medium">Compatibility:</span>
                                <span class="font-bold text-slate-800">{{ $config['ios']['min_version'] }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium">Browser:</span>
                                <span class="font-bold text-slate-800">Apple Safari Required</span>
                            </div>
                        </div>

                        {{-- Status Banner --}}
                        <div class="p-2.5 rounded-xl bg-blue-50 border border-blue-200 text-[11px] text-blue-900">
                            <strong>Distribution Status:</strong> {{ $config['ios']['status_note'] }}
                        </div>
                    </div>

                    {{-- Actions & Guide Link --}}
                    <div class="pt-6 space-y-2.5 border-t border-stone-100 mt-4">
                        @if(!empty($config['ios']['app_store_url']))
                            <a href="{{ $config['ios']['app_store_url'] }}" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-black hover:bg-slate-900 text-white font-bold text-xs shadow-xs transition-colors">
                                <span></span>
                                <span>Download on the App Store</span>
                            </a>
                        @endif

                        <button type="button" onclick="showIosInstructions()" class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs shadow-xs transition-colors cursor-pointer">
                            <span><x-icon name="smartphone" class="w-4 h-4 inline-block" /></span>
                            <span>View 3-Step iPhone Setup</span>
                        </button>

                        <p class="text-[10px] text-center text-stone-500">
                            Instant home screen launch via Safari Share button.
                        </p>
                    </div>
                </div>

                {{-- OPTION 3: INSTANT WEB APP (PWA) --}}
                <div class="bg-gradient-to-b from-white to-emerald-50/40 rounded-3xl p-6 sm:p-7 border-2 border-emerald-600/40 shadow-md flex flex-col justify-between relative overflow-hidden">
                    {{-- Highlight Badge --}}
                    <div class="absolute -top-1 -right-1 bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-[9px] font-extrabold uppercase px-3 py-1 rounded-bl-xl shadow-xs">
                        Recommended
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-700 text-white flex items-center justify-center text-2xl shadow-sm">
                                <x-icon name="bolt" class="w-4 h-4 inline-block" />
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-200 text-emerald-950 border border-emerald-300">
                                Instant PWA
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Install as Web App</h3>
                            <p class="text-xs sm:text-sm text-slate-600 mt-1 leading-relaxed">
                                Install directly into your phone or PC with one click. Automatic background updates, zero storage overhead, and offline capabilities.
                            </p>
                        </div>

                        {{-- Technical Specs --}}
                        <div class="p-3 rounded-xl bg-white/80 border border-emerald-200 text-xs space-y-1 text-slate-600">
                            <div class="flex justify-between">
                                <span class="font-medium">Supported Browsers:</span>
                                <span class="font-bold text-emerald-900">Chrome, Edge, Brave</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium">App Installation:</span>
                                <span class="font-bold text-emerald-900" id="pwa-status-text">Ready to Install</span>
                            </div>
                        </div>

                        {{-- Live detection badge --}}
                        <div id="pwa-detection-box" class="p-2.5 rounded-xl bg-emerald-100/70 border border-emerald-300 text-[11px] text-emerald-950 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span id="pwa-detection-msg">Browser supports instant web installation.</span>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="pt-6 space-y-2.5 border-t border-emerald-200/60 mt-4">
                        <button type="button" 
                                id="pwa-install-btn" 
                                onclick="triggerPwaInstall()" 
                                class="w-full inline-flex items-center justify-center gap-2 py-3.5 px-4 rounded-xl bg-[#00875a] hover:bg-[#065f46] text-white font-extrabold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all cursor-pointer">
                            <span id="pwa-btn-icon"><x-icon name="bolt" class="w-4 h-4 inline-block" /></span>
                            <span id="pwa-btn-text">Install NxTPerson App Now</span>
                        </button>

                        <p class="text-[10px] text-center text-stone-500">
                            Fast 1-click install. No storage consumption or APK warnings.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- SECTION C: APP FEATURES --}}
    <section id="app-features" class="py-16 sm:py-24 bg-white">
        <div class="agri-container">
            <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-16">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-orange-100 text-orange-900 border border-orange-200 inline-block mb-3">
                    Unified Experience
                </span>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Everything You Need, One App
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm md:text-base mt-2">
                    A comprehensive digital ecosystem built specifically for Gujarat and India's agricultural value chain.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7">
                @foreach($features as $feat)
                    <div class="p-6 rounded-3xl bg-stone-50 border border-stone-200/90 hover:bg-white hover:border-emerald-600/50 hover:shadow-md transition-all group flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="p-2.5 rounded-2xl bg-white border border-stone-200 shadow-2xs group-hover:scale-110 transition-transform flex items-center justify-center">
                                    <x-icon :name="$feat['icon']" class="w-7 h-7 text-emerald-700" />
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white text-stone-600 border border-stone-200 capitalize">
                                    {{ $feat['tag'] }}
                                </span>
                            </div>
                            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 group-hover:text-emerald-900 transition-colors">
                                {{ $feat['title'] }}
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                {{ $feat['description'] }}
                            </p>
                        </div>
                        <div class="pt-4 mt-2 border-t border-stone-200/60 flex items-center gap-1.5 text-xs font-bold text-[#0c365b] group-hover:text-emerald-700">
                            <span>Available on mobile</span>
                            <span class="group-hover:translate-x-1 transition-transform">→</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION D: HOW TO INSTALL --}}
    <section id="how-to-install" class="py-16 sm:py-24 bg-stone-50/70 border-y border-stone-200">
        <div class="agri-container max-w-5xl">
            <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 inline-block mb-3">
                    Quick Setup
                </span>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">
                    How to Get Started in 3 Simple Steps
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm md:text-base mt-2">
                    Follow the platform instructions below to add NxTPerson directly to your home screen.
                </p>

                {{-- Platform Switcher Tabs --}}
                <div class="inline-flex items-center p-1 bg-stone-200/80 rounded-2xl mt-6 max-w-md w-full justify-center">
                    <button type="button" onclick="switchPlatformTab('android')" id="tab-btn-android" class="flex-1 py-2 px-3 text-xs font-bold rounded-xl transition-all bg-white text-emerald-950 shadow-xs cursor-pointer">
                        <x-icon name="gear" class="w-4 h-4 inline-block" /> Android
                    </button>
                    <button type="button" onclick="switchPlatformTab('ios')" id="tab-btn-ios" class="flex-1 py-2 px-3 text-xs font-bold rounded-xl transition-all text-stone-600 hover:text-slate-900 cursor-pointer">
                        <x-icon name="leaf" class="w-4 h-4 inline-block" /> iPhone (iOS)
                    </button>
                    <button type="button" onclick="switchPlatformTab('pwa')" id="tab-btn-pwa" class="flex-1 py-2 px-3 text-xs font-bold rounded-xl transition-all text-stone-600 hover:text-slate-900 cursor-pointer">
                        <x-icon name="gear" class="w-4 h-4 inline-block" /> Desktop PWA
                    </button>
                </div>
            </div>

            {{-- Tab 1: Android Steps --}}
            <div id="tab-content-android" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-900 font-extrabold flex items-center justify-center text-base">
                        1
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Visit NxTPerson in Chrome</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Open <strong class="text-slate-800">nxtperson.com</strong> in Google Chrome or any modern Android browser.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-900 font-extrabold flex items-center justify-center text-base">
                        2
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Tap 'Install' or Menu</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Tap the banner saying <strong class="text-slate-800">"Add to Home Screen"</strong> or click the 3-dot menu and select <strong class="text-slate-800">"Install app"</strong>.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-900 font-extrabold flex items-center justify-center text-base">
                        3
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Launch from Home Screen</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        The NxTPerson icon appears on your home screen. Tap anytime for instant full-screen agricultural trading.
                    </p>
                </div>
            </div>

            {{-- Tab 2: iPhone / iOS Steps --}}
            <div id="tab-content-ios" class="hidden grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-slate-200 text-slate-900 font-extrabold flex items-center justify-center text-base">
                        1
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Open in Safari Browser</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Navigate to <strong class="text-slate-800">nxtperson.com</strong> using Apple Safari on your iPhone or iPad.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-slate-200 text-slate-900 font-extrabold flex items-center justify-center text-base">
                        2
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Tap Share &amp; Add to Home</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Tap the <strong class="text-slate-800">Share</strong> icon (square with arrow pointing up) at the bottom toolbar, scroll down and tap <strong class="text-slate-800">"Add to Home Screen"</strong>.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-slate-200 text-slate-900 font-extrabold flex items-center justify-center text-base">
                        3
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Confirm &amp; Launch</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Tap <strong class="text-slate-800">"Add"</strong> in the top-right corner. The NxTPerson icon will appear right alongside your other iOS apps.
                    </p>
                </div>
            </div>

            {{-- Tab 3: Desktop PWA Steps --}}
            <div id="tab-content-pwa" class="hidden grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-teal-100 text-teal-900 font-extrabold flex items-center justify-center text-base">
                        1
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Open Chrome or Edge</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Load <strong class="text-slate-800">nxtperson.com</strong> on your desktop or laptop running Windows, macOS, or Linux.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-teal-100 text-teal-900 font-extrabold flex items-center justify-center text-base">
                        2
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Click Install in URL Bar</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Look for the small <strong class="text-slate-800">Install icon (computer with down arrow)</strong> on the right side of your browser URL bar.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-3xl border border-stone-200/90 shadow-2xs space-y-3">
                    <div class="w-10 h-10 rounded-2xl bg-teal-100 text-teal-900 font-extrabold flex items-center justify-center text-base">
                        3
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">Standalone Window</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Confirm installation. NxTPerson runs in its own dedicated, clean window with taskbar and dock pinning.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION E: QR CODE SECTION --}}
    <section class="py-16 sm:py-24 bg-gradient-to-r from-[#071f37] via-[#0c365b] to-[#071f37] text-white">
        <div class="agri-container max-w-4xl">
            <div class="bg-white/10 backdrop-blur-md rounded-3xl p-8 sm:p-12 border border-white/20 shadow-2xl">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                    
                    {{-- QR Code Visual with High Contrast & Quiet Zone --}}
                    <div class="md:col-span-5 flex flex-col items-center justify-center">
                        <div class="p-4 bg-white rounded-3xl shadow-xl border-4 border-emerald-400/30 max-w-[240px] w-full">
                            <div class="aspect-square w-full flex items-center justify-center">
                                {!! $qrSvg !!}
                            </div>
                            <div class="mt-2 text-center">
                                <span class="text-[10px] font-bold text-slate-800 uppercase tracking-wider block">Scan with Phone Camera</span>
                                <span class="text-[9px] text-slate-500">Opens Download Page Instantly</span>
                            </div>
                        </div>
                    </div>

                    {{-- Text & Direct Clickable Link Fallback --}}
                    <div class="md:col-span-7 space-y-4 text-center md:text-left">
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 inline-block">
                            Instant Mobile Sync
                        </span>

                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                            Get NxTPerson on Your Phone
                        </h2>

                        <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                            Scan the QR code using your mobile camera or barcode scanner to open the NxTPerson download page directly on your phone.
                        </p>

                        {{-- Direct URL Fallback Card with Copy Link --}}
                        <div class="p-3.5 rounded-2xl bg-[#071f37]/80 border border-white/15 space-y-2">
                            <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider block">
                                Direct Destination Link:
                            </span>
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <a href="{{ $qrTargetUrl }}" class="text-xs sm:text-sm font-mono font-bold text-emerald-300 hover:text-emerald-200 underline break-all">
                                    {{ $qrTargetUrl }}
                                </a>
                                <button type="button" 
                                        data-copy-url="{{ $qrTargetUrl }}" 
                                        id="copy-link-btn" 
                                        class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-white border border-white/20 transition-colors shrink-0 cursor-pointer">
                                    Copy Link
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 pt-2 text-xs text-slate-300">
                            <span><x-icon name="gear" class="w-4 h-4 inline-block" /> Android Compatible</span>
                            <span>•</span>
                            <span><x-icon name="leaf" class="w-4 h-4 inline-block" /> iOS Safari Compatible</span>
                            <span>•</span>
                            <span><x-icon name="shield-check" class="w-4 h-4 inline-block" /> Encrypted TLS</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- SECTION F: FAQ SECTION --}}
    <section id="faq" class="py-16 sm:py-24 bg-white">
        <div class="agri-container max-w-3xl">
            <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-14">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200 inline-block mb-3">
                    Answers &amp; Help
                </span>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Frequently Asked Questions
                </h2>
                <p class="text-slate-600 text-xs sm:text-sm md:text-base mt-2">
                    Everything you need to know about downloading, installing, and using NxTPerson on mobile devices.
                </p>
            </div>

            {{-- Accordion Group --}}
            <div class="space-y-3.5" id="faq-accordion-container">
                @foreach($faqs as $idx => $faq)
                    <div class="faq-item rounded-2xl border border-stone-200 overflow-hidden bg-stone-50/50 transition-colors">
                        <button type="button" 
                                class="faq-trigger w-full flex items-center justify-between p-4 sm:p-5 text-left text-xs sm:text-sm font-extrabold text-slate-900 hover:bg-stone-100 transition-colors cursor-pointer"
                                aria-expanded="false" 
                                aria-controls="faq-panel-{{ $idx }}"
                                onclick="toggleFaq({{ $idx }})">
                            <span class="pr-4">{{ $faq['q'] }}</span>
                            <span class="faq-icon w-6 h-6 rounded-full bg-stone-200 text-stone-700 flex items-center justify-center shrink-0 font-bold transition-transform duration-200 text-xs">
                                +
                            </span>
                        </button>
                        <div id="faq-panel-{{ $idx }}" class="faq-content hidden px-4 sm:px-5 pb-5 text-xs sm:text-sm text-slate-600 leading-relaxed border-t border-stone-200/60 pt-3 bg-white">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Support callout --}}
            <div class="mt-10 p-5 rounded-3xl bg-stone-100 border border-stone-200 text-center space-y-2">
                <span class="text-sm font-bold text-slate-900 block">Still have questions about installation?</span>
                <p class="text-xs text-slate-600">
                    Reach out to our agritech support team or talk directly to our senior advisory experts.
                </p>
                <div class="pt-1 flex items-center justify-center gap-3">
                    <a href="{{ route('advisory.expert') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#007a51] underline">
                        Talk to Agri Expert →
                    </a>
                    <span class="text-stone-300">•</span>
                    <a href="{{ route('about') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#007a51] underline">
                        About NxTPerson →
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>

{{-- CLIENT-SIDE JAVASCRIPT: PWA INSTALLATION, FAQ ACCORDION, COPY URL, PLATFORM TABS --}}
<script>
    let deferredPrompt = null;

    // 1. Listen for PWA beforeinstallprompt event
    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome 67 and earlier from automatically showing the prompt
        e.preventDefault();
        deferredPrompt = e;
        
        // Update UI to highlight active install button
        const installBtn = document.getElementById('pwa-install-btn');
        const detectionMsg = document.getElementById('pwa-detection-msg');
        const statusText = document.getElementById('pwa-status-text');

        if (statusText) statusText.innerText = 'Ready to Install';
        if (detectionMsg) detectionMsg.innerText = '1-Click installation available for your browser.';
        if (installBtn) {
            installBtn.classList.remove('opacity-70');
            installBtn.classList.add('animate-pulse');
            setTimeout(() => installBtn.classList.remove('animate-pulse'), 3000);
        }
    });

    // 2. Check if already running in standalone mode
    function isAppInstalled() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Secure copy link button handler (avoids inline JS string interpolation)
        const copyBtn = document.getElementById('copy-link-btn');
        if (copyBtn) {
            copyBtn.addEventListener('click', () => {
                const targetUrl = copyBtn.getAttribute('data-copy-url');
                if (targetUrl) {
                    copyDestinationUrl(targetUrl);
                }
            });
        }

        if (isAppInstalled()) {
            const btnText = document.getElementById('pwa-btn-text');
            const btnIcon = document.getElementById('pwa-btn-icon');
            const statusText = document.getElementById('pwa-status-text');
            const detectionBox = document.getElementById('pwa-detection-box');

            if (btnText) btnText.innerText = ' App Already Installed';
            if (btnIcon) btnIcon.innerText = '';
            if (statusText) statusText.innerText = 'Active (Installed)';
            if (detectionBox) {
                detectionBox.innerHTML = '<span class="text-emerald-800 font-bold"> NxTPerson is running as an installed application.</span>';
            }
        }
    });

    // 3. Trigger Native PWA Installation Prompt
    async function triggerPwaInstall() {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                const btnText = document.getElementById('pwa-btn-text');
                if (btnText) btnText.innerText = 'Installing NxtPerson...';
            }
            deferredPrompt = null;
        } else {
            // Fallback: Check user device and show specific guidance
            const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            if (isIos) {
                showIosInstructions();
            } else {
                alert("To install NxTPerson:\n1. Tap your browser menu (⋮ in Chrome or Edge)\n2. Select 'Install app' or 'Add to Home screen'\n3. Enjoy instant full-screen access!");
            }
        }
    }

    // 4. Handle appinstalled event
    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        const btnText = document.getElementById('pwa-btn-text');
        const btnIcon = document.getElementById('pwa-btn-icon');
        if (btnText) btnText.innerText = ' NxTPerson Installed!';
        if (btnIcon) btnIcon.innerText = '';
        alert('NxTPerson has been installed on your home screen!');
    });

    // 5. iOS Instructions Helper
    function showIosInstructions() {
        switchPlatformTab('ios');
        const section = document.getElementById('how-to-install');
        if (section) {
            section.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // 6. Platform Switcher Tabs in Section D
    function switchPlatformTab(platform) {
        const tabs = ['android', 'ios', 'pwa'];
        tabs.forEach(t => {
            const content = document.getElementById('tab-content-' + t);
            const btn = document.getElementById('tab-btn-' + t);
            if (t === platform) {
                content?.classList.remove('hidden');
                content?.classList.add('grid');
                btn?.classList.add('bg-white', 'text-emerald-950', 'shadow-xs');
                btn?.classList.remove('text-stone-600');
            } else {
                content?.classList.add('hidden');
                content?.classList.remove('grid');
                btn?.classList.remove('bg-white', 'text-emerald-950', 'shadow-xs');
                btn?.classList.add('text-stone-600');
            }
        });
    }

    // 7. Copy Destination URL Helper
    function copyDestinationUrl(url) {
        navigator.clipboard.writeText(url).then(() => {
            const btn = document.getElementById('copy-link-btn');
            if (btn) {
                const oldText = btn.innerText;
                btn.innerText = ' Copied!';
                btn.classList.add('bg-emerald-600', 'text-white');
                setTimeout(() => {
                    btn.innerText = oldText;
                    btn.classList.remove('bg-emerald-600', 'text-white');
                }, 2000);
            }
        }).catch(() => {
            prompt('Copy this download link:', url);
        });
    }

    // 8. FAQ Accordion Toggle
    function toggleFaq(idx) {
        const panel = document.getElementById('faq-panel-' + idx);
        const item = panel?.closest('.faq-item');
        const trigger = item?.querySelector('.faq-trigger');
        const icon = item?.querySelector('.faq-icon');

        if (!panel) return;

        const isExpanded = trigger.getAttribute('aria-expanded') === 'true';

        // Close all other panels for a clean accordion
        document.querySelectorAll('.faq-item').forEach(otherItem => {
            const otherPanel = otherItem.querySelector('.faq-content');
            const otherTrigger = otherItem.querySelector('.faq-trigger');
            const otherIcon = otherItem.querySelector('.faq-icon');
            if (otherPanel && otherPanel !== panel) {
                otherPanel.classList.add('hidden');
                otherTrigger?.setAttribute('aria-expanded', 'false');
                if (otherIcon) otherIcon.innerText = '+';
                otherItem.classList.remove('border-emerald-600', 'bg-emerald-50/20');
            }
        });

        if (isExpanded) {
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            if (icon) icon.innerText = '+';
            item.classList.remove('border-emerald-600', 'bg-emerald-50/20');
        } else {
            panel.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            if (icon) icon.innerText = '−';
            item.classList.add('border-emerald-600', 'bg-emerald-50/20');
        }
    }
</script>
@endsection


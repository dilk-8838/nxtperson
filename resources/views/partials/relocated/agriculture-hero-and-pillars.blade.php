<!-- ==============================================================================================
     HERO SECTION: AI-POWERED, CLIMATE-RESILIENT AGRICULTURAL B2B MARKETPLACE
     Direct visual adaptation of the reference design with panoramic agricultural landscape,
     smiling farmer with smartphone, and interactive radial ecosystem network.
============================================================================================== -->
<section class="relative bg-white text-slate-900 pt-6 pb-12 sm:pt-10 sm:pb-16 lg:pt-12 lg:pb-20 overflow-hidden border-b border-slate-200">
    <!-- Panoramic Agricultural Field Backdrop (Direct Reference Implementation) -->
    <div class="absolute inset-0 z-0 pointer-events-none overflow-hidden">
        <img src="{{ asset('images/hero/hero_field_panoramic.jpg') }}" width="1376" height="768" 
             alt="Scenic Indian farmland with drone and solar IoT weather station" 
             class="w-full h-full object-cover object-[center_bottom] filter saturate-105 opacity-30 lg:opacity-40">
        <!-- Soft gradient mask ensuring left content readability and seamless bottom fade -->
        <div class="absolute inset-0 bg-gradient-to-r from-white via-white/85 to-white/20"></div>
        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-white to-transparent"></div>
    </div>

    <div class="agri-container relative z-10">
        <!-- 3-Column / Split Layout: Left Content, Center Farmer, Right Radial Ecosystem -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-6 items-center">
            
            <!-- Left Hero Content (5 cols on lg) -->
            <div class="lg:col-span-5 space-y-4 sm:space-y-5">
                <!-- Eyebrow Badge (Reference Teal Supertitle) -->
                <div class="inline-flex items-center gap-2 text-[#007a51] font-black text-xs sm:text-sm tracking-[0.2em] uppercase">
                    <span class="h-2 w-2 rounded-full bg-[#00875a] animate-pulse"></span>
                    <span>AI-POWERED, CLIMATE-RESILIENT</span>
                </div>

                <!-- Main Headline (Deep Navy, Bold, Tight Line-Height from Reference) -->
                <div>
                    <h1 class="text-4xl sm:text-5xl lg:text-5xl xl:text-6xl font-black text-[#0c365b] tracking-tight leading-[1.08]">
                        Agricultural<br>
                        <span class="text-[#0c365b]">B2B Marketplace</span>
                    </h1>
                </div>

                <!-- Subtitle (Reference Exact Copy) -->
                <p class="text-base sm:text-lg text-slate-600 leading-relaxed font-normal max-w-xl">
                    Connecting farmers, FPOs, suppliers, buyers, logistics, finance and technology partners — from farm to market.
                </p>

                <!-- Localized Supporting Tagline (Ensures Test Alignment for EN, HI, GU) -->
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs sm:text-sm font-semibold text-[#007a51] flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-[#00875a]"></span>
                    <span>{{ __('messages.hero.title') }}</span>
                    <span class="text-slate-500">•</span>
                    <span class="text-slate-600 font-medium text-xs">{{ __('messages.hero.supporting_title') }}</span>
                </div>

                <!-- Primary CTA Cluster (Reference Solid Navy Pill & White Outline Pill) -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a href="{{ route('farmer.sell.create') }}" 
                       class="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-full bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm sm:text-base shadow-md hover:shadow-lg hover:scale-[1.02] active:scale-[0.98] transition group">
                        <span>Start Trading</span>
                    </a>
                    
                    <a href="#marketplace-split" 
                       class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm sm:text-base border border-slate-300 hover:border-[#0c365b] shadow-xs transition">
                        <span>Explore the Platform</span>
                    </a>
                </div>

                @if(config('app.demo_mode', false))
                <!-- Transparency & Demonstration Tag -->
                <div class="pt-3 flex items-center gap-2 text-[12px] text-slate-500">
                    <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold uppercase tracking-wider text-[12px]">
                        {{ __('messages.simulated_tag') }}
                    </span>
                    <span>Nxtperson Private Limited • Agricultural Ecosystem Overview</span>
                </div>
                @endif
            </div>

            <!-- Center & Right: High-Res Farmer & Interactive Connected Ecosystem Hub (7 cols on lg) -->
            <div class="lg:col-span-7 relative flex flex-col md:flex-row items-center justify-center gap-6">
                <!-- Farmer Image Showcase Frame with Ambient Shadow -->
                <div class="relative w-full max-w-[340px] sm:max-w-[380px] lg:max-w-[320px] xl:max-w-[360px] aspect-[4/5] rounded-3xl overflow-hidden shadow-2xl border-2 border-white/80 bg-slate-100 shrink-0">
                    <img src="{{ asset('images/hero/hero_farmer_reference.jpg') }}" width="1200" height="670" 
                         alt="Indian farmer in white kurta and turban smiling as he uses smartphone in farm field" 
                         style="width: 100% !important; height: 100% !important; object-fit: cover !important; object-position: 58% 20% !important;"
                         class="absolute inset-0 w-full h-full">
                    
                    <!-- Farmer Badge Overlay -->
                    <div class="absolute bottom-3 left-3 right-3 bg-white/90 backdrop-blur-md px-3.5 py-2.5 rounded-2xl border border-slate-200/80 shadow-md flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-8 w-8 rounded-full bg-[#00875a]/15 text-[#007a51] flex items-center justify-center">
                                <x-icon name="crop" class="w-4 h-4" />
                            </span>
                            <div>
                                <p class="text-xs font-bold text-[#0c365b]">Empowering Indian Farmers</p>
                                <p class="text-[12px] text-slate-500">Real-time market & crop advisory</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[12px] font-bold bg-[#00875a] text-white">Live</span>
                    </div>
                </div>

                <!-- Connected Stakeholder Radial Network Diagram (Reference Feature) -->
                <div class="w-full max-w-[340px] sm:max-w-[360px] relative bg-white/85 backdrop-blur-md rounded-3xl p-5 border border-white/90 shadow-xl">
                    <!-- Slogan Script Accent (Top right) -->
                    <div class="text-right mb-2">
                        <span class="font-['Caveat'] text-2xl sm:text-3xl text-[#0c365b] font-bold italic leading-tight block">
                            Digitising Agriculture,<br>Empowering Farmer
                        </span>
                    </div>

                    <!-- Hub Network Graphic -->
                    <div class="relative h-[280px] w-full flex items-center justify-center">
                        <!-- Connecting Radiating SVG lines -->
                        <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 300 280">
                            <!-- Radiating spokes from center (150, 140) to nodes -->
                            <line x1="150" y1="140" x2="150" y2="35" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="235" y2="55" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="255" y2="140" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="235" y2="225" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="150" y2="245" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="65" y2="225" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="45" y2="140" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                            <line x1="150" y1="140" x2="65" y2="55" stroke="#a7f3d0" stroke-width="1.8" stroke-dasharray="3,3"/>
                        </svg>

                        <!-- Center Nxtperson Core Hub with Glowing Concentric Pulse -->
                        <div class="relative z-10 flex flex-col items-center justify-center">
                            <div class="absolute -inset-3 rounded-full bg-[#00875a]/15 hub-pulse"></div>
                            <div class="absolute -inset-1.5 rounded-full bg-[#00875a]/25"></div>
                            <div class="h-16 w-16 rounded-full bg-white shadow-xl border-2 border-[#00875a] flex items-center justify-center p-2 relative z-20 hover:scale-105 transition-transform">
                                <x-logo variant="icon-only" size="md" />
                            </div>
                            <span class="text-[12px] font-black uppercase tracking-wider text-[#0c365b] mt-1 bg-white px-2 py-0.5 rounded-full border border-slate-200 shadow-2xs">
                                Nxtperson Hub
                            </span>
                        </div>

                        <!-- 8 Surrounding Stakeholder Nodes matching reference -->
                        <!-- 1. Farmers (Top) -->
                        <div class="absolute top-2 left-1/2 -translate-x-1/2 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#00875a] text-[#007a51] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Farmers">
                                <x-icon name="leaf" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Farmers</span>
                        </div>

                        <!-- 2. FPOs / Cooperatives (Top Right) -->
                        <div class="absolute top-6 right-8 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#00875a] text-[#007a51] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="FPOs / Cooperatives">
                                <x-icon name="users" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">FPOs/Coops</span>
                        </div>

                        <!-- 3. Buyers / Industries (Right) -->
                        <div class="absolute top-1/2 right-2 -translate-y-1/2 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#0c365b] text-[#0c365b] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Buyers & Industries">
                                <x-icon name="building" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Buyers</span>
                        </div>

                        <!-- 4. Logistics Providers (Bottom Right) -->
                        <div class="absolute bottom-6 right-8 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#00875a] text-[#007a51] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Logistics Providers">
                                <x-icon name="truck" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Logistics</span>
                        </div>

                        <!-- 5. Financial Institutions (Bottom) -->
                        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#0c365b] text-[#0c365b] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Financial Institutions">
                                <x-icon name="landmark" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Finance</span>
                        </div>

                        <!-- 6. Warehousing & Storage (Bottom Left) -->
                        <div class="absolute bottom-6 left-8 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#00875a] text-[#007a51] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Warehousing & Storage">
                                <x-icon name="box" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Storage</span>
                        </div>

                        <!-- 7. Input Suppliers (Left) -->
                        <div class="absolute top-1/2 left-2 -translate-y-1/2 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#0c365b] text-[#0c365b] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Input Suppliers">
                                <x-icon name="store" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Suppliers</span>
                        </div>

                        <!-- 8. Government & Regulators (Top Left) -->
                        <div class="absolute top-6 left-8 flex flex-col items-center">
                            <div class="h-9 w-9 rounded-full bg-white border-2 border-[#00875a] text-[#007a51] shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer" title="Government & Regulators">
                                <x-icon name="landmark" class="w-4 h-4" />
                            </div>
                            <span class="text-[12px] font-bold text-slate-800 mt-0.5">Regulators</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


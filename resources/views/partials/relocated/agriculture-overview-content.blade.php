<section id="solutions-section" class="py-16 bg-white border-b border-slate-200">
    <div class="agri-container">
        <div class="max-w-3xl mb-12 space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#007a51]">
                Core Capabilities
            </p>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                Integrated Capabilities Across the Agricultural Value Chain
            </h2>
            <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                Four complementary operational capabilities connecting farm decisions, produce quality, local input discovery, and structured market access.
            </p>
        </div>

        <!-- 4-Capability Editorial Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
            <!-- Quality Assurance & Farm-Gate Grading -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] p-7 flex flex-col justify-between space-y-5 hover:border-[#15803d] transition-colors">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="h-11 w-11 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center">
                            <x-icon name="microscope" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                            Phased Rollout
                        </span>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#0c365b] leading-snug">
                        Quality Assurance &amp; Farm-Gate Grading
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Subjective manual grading creates disputes and post-harvest value loss. Computer-vision inspection workflows standardize Grade A/B/C assessments and QR-based lot records at the farm gate, helping growers and buyers agree on transparent quality terms.
                    </p>
                </div>
                <div class="pt-4 border-t border-[#d4e4d0] flex items-center justify-between">
                    <a href="{{ route('solutions.quality-grading') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#15803d] inline-flex items-center gap-1">
                        <span>Read Grading Architecture</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                    <span class="text-[11px] text-slate-500">Blueprint</span>
                </div>
            </article>

            <!-- Precision Agriculture & Smart Irrigation -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] p-7 flex flex-col justify-between space-y-5 hover:border-[#15803d] transition-colors">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="h-11 w-11 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center">
                            <x-icon name="satellite" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-[#007a51] border border-emerald-200">
                            Available Now
                        </span>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#0c365b] leading-snug">
                        Precision Agriculture &amp; Smart Irrigation
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Variable rainfall and inefficient spraying raise input costs. Combining satellite canopy monitoring (Sentinel-2 NDVI) with local weather guidance gives growers practical field visibility to plan irrigation and spray timing more effectively.
                    </p>
                </div>
                <div class="pt-4 border-t border-[#d4e4d0] flex items-center justify-between">
                    <a href="{{ route('solutions.precision-agri') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#15803d] inline-flex items-center gap-1">
                        <span>Explore Precision Agri</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                    <span class="text-[11px] text-slate-500">Weather &amp; Field Views</span>
                </div>
            </article>

            <!-- AI Advisory & Digital Farmer Platform -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] p-7 flex flex-col justify-between space-y-5 hover:border-[#15803d] transition-colors">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="h-11 w-11 rounded-xl bg-emerald-100 text-[#007a51] flex items-center justify-center">
                            <x-icon name="leaf" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-[#007a51] border border-emerald-200">
                            Available Now
                        </span>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#0c365b] leading-snug">
                        Crop Advisory &amp; Digital Farmer Support
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Timely, understandable crop guidance is hard to access in local languages. Regional-language advisories (English, Hindi, and Gujarati), photo-based disease triage, and structured ticket escalation help farmers respond earlier to field issues.
                    </p>
                </div>
                <div class="pt-4 border-t border-[#d4e4d0] flex items-center justify-between">
                    <a href="{{ route('solutions.digital-farmer') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#15803d] inline-flex items-center gap-1">
                        <span>Try Advisory Tools</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                    <span class="text-[11px] text-slate-500">Guidance &amp; Tickets</span>
                </div>
            </article>

            <!-- Integrated Digital Agricultural Marketplace -->
            <article class="bg-[#fafcf7] rounded-2xl border border-[#d4e4d0] p-7 flex flex-col justify-between space-y-5 hover:border-[#15803d] transition-colors">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="h-11 w-11 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center">
                            <x-icon name="shopping-cart" class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                            Inputs Live • Produce Phased
                        </span>
                    </div>
                    <h3 class="text-xl font-extrabold text-[#0c365b] leading-snug">
                        Integrated Agricultural Marketplace
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Fragmented sourcing obscures pricing and supplier reliability. The marketplace connects certified input manufacturers and local distributors with farmers, while supporting phased B2B produce trade for FPOs and institutional buyers.
                    </p>
                </div>
                <div class="pt-4 border-t border-[#d4e4d0] flex items-center justify-between">
                    <a href="{{ route('solutions.marketplace') }}" class="text-xs font-bold text-[#0c365b] hover:text-[#15803d] inline-flex items-center gap-1">
                        <span>View Marketplace Scope</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                    <span class="text-[11px] text-slate-500">Inputs &amp; B2B Trade</span>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ==============================================================================================
     SECTION: HOW NXTPERSON WORKS (8 Stages across 3 Phases)
============================================================================================== -->
<section id="how-it-works" class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="agri-container">
        <div class="max-w-3xl mb-12">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-2">
                <x-icon name="trending-up" class="w-3.5 h-3.5 inline-block" /> Operational Journey
            </span>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                How NxTPerson Works
            </h2>
            <p class="text-sm sm:text-base text-slate-600 mt-2">
                The agricultural value chain structured across eight sequential stages within three core phases, distinguishing currently available services from upcoming phased capabilities.
            </p>
        </div>

        <div class="space-y-8">
            <!-- Phase 1 -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-2xs">
                <div class="flex items-center justify-between pb-3 mb-5 border-b border-slate-100">
                    <span class="text-xs font-black uppercase tracking-wider text-[#007a51]">Registration & Assessment</span>
                    <span class="text-xs text-slate-500">Pre-Sowing & Baseline</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-slate-900 text-sm inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="users" class="w-5 h-5" /></span>Farmer Registration</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Available</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Mobile OTP login, district and taluka profiling, crop selection, and plot boundary registration.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-slate-900 text-sm inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="map-pin" class="w-5 h-5" /></span>Farm Assessment</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-sky-100 text-sky-800">Weather &amp; Advisory</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Baseline soil health indicators, historical vegetative vigours, and micro-climate risk profiles.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Phase 2 -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-2xs">
                <div class="flex items-center justify-between pb-3 mb-5 border-b border-slate-100">
                    <span class="text-xs font-black uppercase tracking-wider text-[#0c365b]">Precision Farming & Digital Services</span>
                    <span class="text-xs text-slate-500">Growing Season Management</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-slate-900 text-sm inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="cloud-sun" class="w-5 h-5" /></span>Precision Agriculture</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Available</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Hyper-local weather forecasts, optimal spray windows, and satellite NDVI vegetative monitoring.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-slate-900 text-sm inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="microscope" class="w-5 h-5" /></span>Digital Advisory</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Available</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Leaf photo pest scanning, bio-fertilizer dosage recommendations, and senior agronomist consultations.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Phase 3 -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-2xs">
                <div class="flex items-center justify-between pb-3 mb-5 border-b border-slate-100">
                    <span class="text-xs font-black uppercase tracking-wider text-purple-700">Market & Finance Access</span>
                    <span class="text-xs text-slate-500">Harvest, Sourcing & Trade</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="font-bold text-slate-900 text-xs inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="camera" class="w-5 h-5" /></span>Quality Assessment</span>
                            <span class="text-[10px] whitespace-nowrap font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900">Phased Rollout</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Farm-gate optical produce inspection and QR grade certificate issuance.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="font-bold text-slate-900 text-xs inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="shopping-cart" class="w-5 h-5" /></span>Marketplace Access</span>
                            <span class="text-[10px] whitespace-nowrap font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">Inputs Available</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Input discovery is available today; expanded produce listing and FPO bulk trade continue rolling out in phases.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="font-bold text-slate-900 text-xs inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="truck" class="w-5 h-5" /></span>Logistics & Finance</span>
                            <span class="text-[10px] whitespace-nowrap font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">Phased Rollout</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Cold storage booking, freight dispatch, and digital trade escrow settlement.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="font-bold text-slate-900 text-xs inline-flex items-center gap-2.5 min-w-0"><span class="h-9 w-9 rounded-lg bg-[#eaf4e8] text-[#15803d] flex items-center justify-center shrink-0"><x-icon name="building" class="w-5 h-5" /></span>Institutional Offtake</span>
                            <span class="text-[10px] whitespace-nowrap font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">Phased Rollout</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Direct buyer contracts for food processors, spinning mills, and export corridors.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==============================================================================================
     SECTION: STAKEHOLDER ECOSYSTEM (Visual Hub)
============================================================================================== -->
<section id="ecosystem-section" class="py-16 bg-white border-b border-slate-200">
    <div class="agri-container">
        <div class="max-w-3xl mb-12">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-2">
                <x-icon name="globe" class="w-3.5 h-3.5 inline-block" /> Connected Value Chain
            </span>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-[#0c365b] tracking-tight">
                The Agricultural Value Chain Ecosystem
            </h2>
            <p class="text-sm sm:text-base text-slate-600 mt-2">
                NxTPerson Private Limited positions itself at the center of the agricultural ecosystem, uniting multiple stakeholders into a cohesive digital workflow.
            </p>
        </div>

        <!-- Visual Grid of 10 Stakeholders around NxTPerson Central Hub -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="crop" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Farmers</strong>
                <span class="text-[10px] text-slate-500">Producers & Growers</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="handshake" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">FPOs & Cooperatives</strong>
                <span class="text-[10px] text-slate-500">Yield Aggregators</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="building" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Input Manufacturers</strong>
                <span class="text-[10px] text-slate-500">Seeds & Fertilizers</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="store" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Produce Buyers</strong>
                <span class="text-[10px] text-slate-500">Processors & Retail</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="user" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Agri Advisors</strong>
                <span class="text-[10px] text-slate-500">Agronomists & Labs</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="gear" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Equipment Providers</strong>
                <span class="text-[10px] text-slate-500">Irrigation & Hardware</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="box" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Cold Storage</strong>
                <span class="text-[10px] text-slate-500">Post-Harvest Hubs</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="truck" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Logistics Partners</strong>
                <span class="text-[10px] text-slate-500">Rural Freight & Fleet</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="credit-card" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">Financial Institutions</strong>
                <span class="text-[10px] text-slate-500">Credit & Insurance</span>
            </div>

            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 text-center hover:border-emerald-400 hover:shadow-xs transition-all">
                <span class="flex justify-center mb-1 text-emerald-700"><x-icon name="landmark" class="w-7 h-7" /></span>
                <strong class="text-xs text-slate-900 block font-bold">APMCs & Regulators</strong>
                <span class="text-[10px] text-slate-500">Mandi Benchmarks</span>
            </div>
        </div>

        <div class="mt-8 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4 text-xs">
            <span class="text-slate-500 italic">
                * Illustrates NxTPerson's agricultural stakeholder network model; no exclusive commercial partnerships are implied.
            </span>
            <a href="{{ route('ecosystem.index') }}" class="font-bold text-[#0c365b] hover:text-[#007a51] flex items-center gap-1">
                <span>View Complete Ecosystem Architecture</span>
            </a>
        </div>
    </div>
</section>


{{-- OPERATIONAL FARMER SERVICES (Retained Working Functionality, Reorganized for J1) --}}
<div id="farmer-services-suite">

    {{-- 1. DAILY WEATHER SNAPSHOT BAR --}}
    <div class="bg-[#eaf4e8]/55 py-8 border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="bg-white rounded-xl border border-[#d4e4d0] p-4 sm:p-5">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 items-center">
                    <div class="lg:col-span-5 flex flex-wrap sm:flex-nowrap items-center justify-between gap-4 border-b lg:border-b-0 lg:border-r border-[#d4e4d0] pb-4 lg:pb-0 lg:pr-6">
                        <div class="flex items-center gap-3">
                            <div class="h-12 w-12 rounded-xl bg-[#eaf4e8] border border-[#b6d1b0] flex items-center justify-center shrink-0 text-[#15803d]">
                                <x-icon name="cloud-sun" class="w-6 h-6" />
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-[#15803d] flex items-center gap-1.5">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#15803d]"></span>
                                        {{ __('messages.weather.title') }}
                                    </span>
                                    @if(config('app.demo_mode', false) && ! app()->isProduction())
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ __('messages.simulated_tag') }}
                                    </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-slate-900 mt-0.5">{{ $weatherSummary['district'] ?? 'Live Weather Telemetry Unavailable' }}</h3>
                            </div>
                        </div>
                        @if($weatherSummary)
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-[#14532d] tabular-nums">{{ $weatherSummary['temperature'] }}°C</span>
                            <span class="text-xs font-medium text-[#14532d] bg-[#eaf4e8] px-2 py-0.5 rounded-md border border-[#b6d1b0]">
                                Spray: {{ $weatherSummary['spray_window'] }}
                            </span>
                        </div>
                        @else
                        <div class="text-xs text-slate-500 font-medium">Live meteorological feed unavailable in production.</div>
                        @endif
                    </div>

                    @if($weatherSummary)
                    <div class="lg:col-span-3 grid grid-cols-3 gap-2 text-center text-xs border-b lg:border-b-0 lg:border-r border-[#d4e4d0] pb-4 lg:pb-0 lg:pr-4">
                        <div class="bg-[#fafcf7] py-1.5 px-2 rounded-lg border border-[#d4e4d0]">
                            <span class="text-slate-500 text-[10px] block">Humidity</span>
                            <span class="font-bold text-slate-800 tabular-nums">{{ $weatherSummary['humidity'] }}%</span>
                        </div>
                        <div class="bg-[#fafcf7] py-1.5 px-2 rounded-lg border border-[#d4e4d0]">
                            <span class="text-slate-500 text-[10px] block">Wind NW</span>
                            <span class="font-bold text-slate-800 tabular-nums">{{ $weatherSummary['wind_speed'] }} km/h</span>
                        </div>
                        <div class="bg-[#fafcf7] py-1.5 px-2 rounded-lg border border-[#d4e4d0]">
                            <span class="text-slate-500 text-[10px] block">Rain Chance</span>
                            <span class="font-bold text-slate-800 tabular-nums">{{ $weatherSummary['rainfall_prob'] }}%</span>
                        </div>
                    </div>

                    <div class="lg:col-span-4 flex items-center justify-between gap-3">
                        <div class="grid grid-cols-4 gap-1.5 flex-1 text-center">
                            @foreach($weatherSummary['next_forecast'] as $fc)
                                <div class="p-1.5 rounded-lg bg-[#fafcf7] border border-[#d4e4d0]">
                                    <span class="text-[9px] text-slate-500 block leading-tight">{{ $fc['day'] }}</span>
                                    <x-icon :name="$fc['icon'] ?? 'cloud-sun'" class="w-4 h-4 mx-auto my-0.5 text-amber-700" />
                                    <span class="text-[10px] font-bold text-slate-800 block tabular-nums">{{ $fc['temp'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ route('weather.index') }}" class="shrink-0 px-3 py-2 text-xs font-bold text-[#14532d] hover:bg-[#eaf4e8] rounded-lg transition-colors" title="View Full Weather Advisory">
                            Details
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 2. INTERACTIVE SIMULATED AI CROP DIAGNOSTIC WORKBENCH --}}
    @if(config('app.demo_mode', false))
    <section id="ai-diagnostic-demo" class="py-14 sm:py-16 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-4 space-y-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 text-amber-900 border border-amber-200 text-[11px] font-bold">
                        {{ __('messages.simulated_tag') }}
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                        {{ __('messages.modules.advisory_title') }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('messages.modules.advisory_desc') }}
                    </p>
                    <p class="text-xs text-slate-500 leading-relaxed pt-2 border-t border-[#d4e4d0]">
                        Select a Gujarat crop and visible symptom to inspect a simulated diagnostic workflow with agronomist escalation.
                    </p>
                </div>

                <div class="lg:col-span-8 bg-[#fafcf7] rounded-xl border border-[#d4e4d0] p-5 sm:p-7">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                        <div class="md:col-span-5 space-y-4">
                            <div>
                                <label for="diagnostic-crop-select" class="block text-xs font-bold text-[#14532d] uppercase tracking-wider mb-1.5">
                                    Select Gujarat Crop
                                </label>
                                <select id="diagnostic-crop-select" class="w-full rounded-lg border border-[#b6d1b0] bg-white py-2.5 px-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                                    <option value="cotton">Cotton (કપાસ / कपास) - Rajkot/Surendranagar</option>
                                    <option value="banana">Banana (કેળા / केला) - Anand/Bharuch</option>
                                    <option value="potato">Potato (બટાકા / आलू) - Deesa/Banaskantha</option>
                                    <option value="tomato">Tomato (ટામેટા / टमाटर) - Surat/Navsari</option>
                                    <option value="chilli">Chilli (મરચા / मिर्च) - Gondal/Amreli</option>
                                    <option value="rice">Rice (ડાંગર / चावल) - Kheda/Anand</option>
                                    <option value="grain">Wheat (ઘઉં / गेहूं) - Bhal/Ahmedabad</option>
                                    <option value="cauliflower">Cauliflower (ફૂલકોબી / फूलगोभी) - Vadodara</option>
                                </select>
                            </div>

                            <div>
                                <label for="diagnostic-symptom-select" class="block text-xs font-bold text-[#14532d] uppercase tracking-wider mb-1.5">
                                    Visual Symptom Observed
                                </label>
                                <select id="diagnostic-symptom-select" class="w-full rounded-lg border border-[#b6d1b0] bg-white py-2.5 px-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-[#15803d] focus:outline-hidden">
                                    <option value="bollworm">Holes in bolls / dropping squares</option>
                                    <option value="curl">Upward leaf curling &amp; stunted growth</option>
                                    <option value="blight">Water-soaked brown necrotic lesions</option>
                                    <option value="wilt">Yellowing foliage &amp; vascular browning</option>
                                    <option value="rust">Rust-colored powdery pustules</option>
                                </select>
                            </div>

                            <button type="button" id="run-ai-scan-btn" class="w-full min-h-[44px] py-2.5 px-4 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors flex items-center justify-center gap-2">
                                <x-icon name="bolt" class="w-4 h-4 inline-block" />
                                <span>Run Demonstration AI Scan</span>
                            </button>
                        </div>

                        <div class="md:col-span-7 bg-white rounded-lg border border-[#d4e4d0] p-5 space-y-3">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <span class="text-xs font-bold text-slate-600 uppercase tracking-wide">Diagnosis Output</span>
                                <span id="ai-status-badge" class="px-2 py-0.5 rounded text-[11px] font-bold bg-[#eaf4e8] text-[#14532d]">
                                    Sample Demonstration Match
                                </span>
                            </div>

                            <div id="ai-result-content" class="space-y-3 text-sm">
                                <div class="p-3 rounded-lg bg-[#fafcf7] border border-[#d4e4d0]">
                                    <span class="text-xs text-[#15803d] font-semibold block">Detected Primary Pest/Condition</span>
                                    <h4 id="ai-detected-title" class="text-base font-bold text-[#14532d] mt-0.5">
                                        Pink Bollworm (Pectinophora gossypiella)
                                    </h4>
                                    <p id="ai-detected-desc" class="text-xs text-[#3f5a47] mt-1">
                                        Early larval penetration in squares and developing bolls. Threshold exceeded (&gt;10% rosette flowers).
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                        <span class="text-slate-500 font-semibold block text-[10px]">Recommended Bio-Intervention</span>
                                        <span id="ai-solution" class="font-bold text-slate-900 block mt-0.5">Pheromone traps (8/acre) + Neem Azadirachtin 10,000 ppm</span>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                                        <span class="text-slate-500 font-semibold block text-[10px]">Agronomist Escalation Status</span>
                                        <span id="ai-escalation" class="font-bold text-[#15803d] block mt-0.5">Triage Level 1 · Routine Monitoring</span>
                                    </div>
                                </div>

                                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <a href="{{ route('advisory.index') }}" class="font-bold text-[#14532d] hover:text-[#15803d] hover:underline">
                                        Open Full Advisory Ticket &amp; Photo Upload
                                    </a>
                                    <span class="text-[10px] text-slate-500 font-mono">Model: NxtAgri-Vision-v2.4 (Simulated)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- 3. APMC MANDI PRICE INTELLIGENCE TABLE --}}
    <section id="mandi-section" class="py-16 bg-[#fafcf7] border-b border-[#d4e4d0] overflow-hidden">
        <div class="agri-container min-w-0 max-w-full">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Market Discovery</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                        {{ __('messages.modules.mandi_title') }}
                    </h2>
                    <p class="text-sm text-slate-600 max-w-xl">
                        Seeded reference price discovery from prominent Gujarat APMC market yards for transparent selling decisions.
                    </p>
                </div>
                <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs max-w-xs">
                    @if(config('app.demo_mode', false))
                        <strong>Sample Gujarat Data:</strong> APMC rates shown are seeded demonstration records for October 2026.
                    @else
                        <strong>Gujarat APMC Feed:</strong> Market rates reflect latest verified yard entries.
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden">
                <div tabindex="0" class="overflow-x-auto w-full max-w-full">
                    <table class="w-full text-left border-collapse text-sm min-w-[600px]">
                        <thead>
                            <tr class="bg-[#eaf4e8]/60 border-b border-[#d4e4d0] text-xs font-bold text-[#14532d] uppercase tracking-wider">
                                <th scope="col" class="py-3.5 px-4 sm:px-6">Commodity &amp; Variety</th>
                                <th scope="col" class="py-3.5 px-4">Market Yard</th>
                                <th scope="col" class="py-3.5 px-4">Arrivals</th>
                                <th scope="col" class="py-3.5 px-4">Min Price</th>
                                <th scope="col" class="py-3.5 px-4">Modal Price</th>
                                <th scope="col" class="py-3.5 px-4">Max Price</th>
                                <th scope="col" class="py-3.5 px-4 text-right pr-6">Trend</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($mandiRates as $mandi)
                                @php
                                    $commodity = $mandi->commodity_name ?? $mandi['crop'] ?? 'Cotton';
                                    $yard = $mandi->yard_name ?? $mandi['yard'] ?? 'APMC Rajkot';
                                    $arrival = $mandi->arrival_quantity ?? $mandi['arrival'] ?? 'N/A';
                                    $min = $mandi->min_price ?? $mandi['min'] ?? 0;
                                    $modal = $mandi->modal_price ?? $mandi['modal'] ?? 0;
                                    $max = $mandi->max_price ?? $mandi['max'] ?? 0;
                                    $trend = $mandi->trend_percentage ?? $mandi['trend'] ?? '+0.0%';
                                @endphp
                                <tr class="hover:bg-[#eaf4e8]/35 transition-colors">
                                    <td class="py-3.5 px-4 sm:px-6 font-bold text-slate-900 flex items-center gap-2">
                                        <span class="h-2 w-2 rounded-full bg-[#15803d]"></span>
                                        {{ $commodity }}
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 font-medium">{{ $yard }}</td>
                                    <td class="py-3.5 px-4 text-slate-500 text-xs tabular-nums">{{ $arrival }}</td>
                                    <td class="py-3.5 px-4 text-slate-600 tabular-nums">₹{{ number_format((float) $min) }}</td>
                                    <td class="py-3.5 px-4 font-extrabold text-[#14532d] tabular-nums">₹{{ number_format((float) $modal) }} / Qtl</td>
                                    <td class="py-3.5 px-4 text-slate-600 tabular-nums">₹{{ number_format((float) $max) }}</td>
                                    <td class="py-3.5 px-4 text-right pr-6">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold tabular-nums {{ str_contains($trend, '+') ? 'bg-[#eaf4e8] text-[#14532d]' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $trend }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="py-3 px-4 sm:px-6 bg-[#fafcf7] border-t border-[#d4e4d0] flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                    <span>Displaying 6 Gujarat APMC benchmarks (Rajkot, Gondal, Unjha, Deesa, Anand)</span>
                    <a href="{{ route('mandi.index') }}" class="font-bold text-[#14532d] hover:text-[#15803d]">
                        Open Advanced Mandi Price Trends &amp; History
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. SOIL TESTING & APPOINTMENT BOOKING --}}
    <section id="know-your-soil-section" class="py-16 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-6">
                    <div class="relative rounded-xl overflow-hidden border border-[#d4e4d0] aspect-[16/10] bg-slate-100">
                        <img src="{{ asset('images/services/soil_sampling_cadastral.jpg') }}"
                             alt="Aerial view of agricultural farm parcel with soil moisture and soil classification zones"
                             width="800"
                             height="500"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover">
                        <div class="absolute bottom-3 left-3 right-3 bg-white/95 px-3.5 py-2 rounded-lg border border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-bold text-[#14532d]">Soil Classification &amp; Moisture Sampling</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-[#eaf4e8] text-[#14532d]">Expert Field Visit</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 space-y-5">
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Diagnostic Soil Health Testing</p>
                        <h3 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight">
                            Know Your Soil — Expert On-Site Sampling
                        </h3>
                        <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                            Book an appointment for certified agricultural experts to visit your farm parcel, collect GPS-tagged core soil samples, and deliver an accredited laboratory report tailored to your crops.
                        </p>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 border-y border-[#d4e4d0] py-4 text-xs">
                        <div>
                            <dt class="font-bold text-[#0c365b]">On-Location Expert Visit</dt>
                            <dd class="text-slate-600">Agronomists visit your farm parcel directly</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#0c365b]">Multi-Point Core Sampling</dt>
                            <dd class="text-slate-600">Representative depth-calibrated samples</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#0c365b]">14+ Parameter Lab Analysis</dt>
                            <dd class="text-slate-600">NPK, pH, EC, Organic Carbon &amp; Zinc</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-[#0c365b]">Fertilizer Optimization</dt>
                            <dd class="text-slate-600">Balanced application guidance for lower waste</dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('soil.index', ['book' => 'true']) }}"
                           id="home-know-your-soil-btn"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-[#b0511a] hover:bg-[#9a4617] text-white font-extrabold text-sm transition-colors">
                            <x-icon name="microscope" class="w-4 h-4 text-white" />
                            <span>Know Your Soil</span>
                        </a>
                        <a href="{{ route('soil.index') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-white hover:bg-[#fafcf7] text-[#14532d] font-bold text-sm border border-[#b6d1b0] transition-colors">
                            <span>View Testing Packages</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. UNIFIED SATELLITE FIELD HEALTH & LAND MAPPING --}}
    <section id="satellite-section" class="py-16 bg-[#fafcf7] border-b border-[#d4e4d0]">
        <div class="agri-container space-y-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-5">
                    @if(config('app.demo_mode', false))
                    <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-amber-50 text-amber-900 border border-amber-200 text-[11px] font-bold">
                        {{ __('messages.simulated_tag') }} · Demonstration Telemetry
                    </span>
                    @endif
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#14532d]">
                        {{ __('messages.modules.satellite_title') }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ __('messages.modules.satellite_desc') }}
                    </p>

                    <div class="rounded-xl overflow-hidden border border-[#d4e4d0] aspect-[16/9] relative bg-slate-100">
                        <picture>
                            <source srcset="{{ asset('images/services/satellite_monitoring.webp') }}" type="image/webp">
                            <img src="{{ asset('images/services/satellite_monitoring.jpg') }}"
                                 alt="Elevated aerial field monitoring of crop canopy and irrigation layout"
                                 width="700"
                                 height="400"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-full object-cover">
                        </picture>
                        <div class="absolute bottom-2.5 left-3 bg-slate-900/85 text-white text-[10px] px-2.5 py-1 rounded font-medium">
                            Canopy Vigour &amp; Soil Moisture Monitoring
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="p-3 rounded-lg bg-[#eaf4e8] border border-[#b6d1b0]">
                            <span class="text-[#14532d] font-extrabold text-xl tabular-nums">78%</span>
                            <span class="text-slate-700 block text-[11px] font-semibold mt-0.5">Zone A · High</span>
                        </div>
                        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200">
                            <span class="text-amber-800 font-extrabold text-xl tabular-nums">14%</span>
                            <span class="text-slate-700 block text-[11px] font-semibold mt-0.5">Zone B · Watch</span>
                        </div>
                        <div class="p-3 rounded-lg bg-orange-50 border border-orange-200">
                            <span class="text-orange-800 font-extrabold text-xl tabular-nums">8%</span>
                            <span class="text-slate-700 block text-[11px] font-semibold mt-0.5">Zone C · Deficit</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="p-5 sm:p-6 rounded-xl bg-white border border-[#d4e4d0] space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 text-xs">
                            <span class="font-bold text-slate-900">Plot #GJ-RKT-402 (Cotton 4.5 Ha)</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                                Simulated Model
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600 tabular-nums">
                                <span>Bare Soil (0.15)</span>
                                <span>Moderate (0.50)</span>
                                <span>Dense Vigour (0.85)</span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-gradient-to-r from-orange-400 via-amber-300 to-emerald-600"></div>
                        </div>

                        <div class="aspect-video rounded-lg bg-[#eaf4e8]/55 border border-[#b6d1b0] p-4 flex flex-col justify-between">
                            <div class="flex justify-between items-start gap-2">
                                <span class="text-[11px] px-2 py-0.5 rounded bg-white text-[#14532d] font-bold border border-[#b6d1b0]">Zone A: NDVI 0.74</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-white text-amber-800 font-bold border border-amber-300">Zone B: NDVI 0.48</span>
                            </div>
                            <div class="text-center">
                                <span class="text-xs font-bold text-slate-800 bg-white/95 px-3 py-1 rounded-full border border-slate-300">
                                    Simulated Spectral Vegetation Layer
                                </span>
                            </div>
                            <div class="flex justify-between items-end gap-2">
                                <span class="text-[11px] text-slate-700 font-semibold bg-white px-2 py-0.5 rounded border border-slate-200">Moisture Index: 62%</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-white text-orange-800 font-bold border border-orange-300">Zone C: NDVI 0.28</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-500 italic">
                            * Explicit Demonstration Notice: Satellite spectral reflectance and zonal polygons are simulated demonstration models.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Compact Cadastral Land Mapping Strip --}}
            <div id="satellite-land-mapping-section" class="bg-white rounded-xl border border-[#d4e4d0] p-5 sm:p-7 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-7 space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#2563eb]">Orbital Geospatial Intelligence · Sentinel-2</p>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-[#0c365b]">Satellite Land Mapping</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Demarcate cadastral parcel boundaries with 10-meter multispectral radiometry (NDVI &amp; NDWI layers) to track vegetation health and water stress.
                    </p>
                    <div class="pt-2 flex flex-wrap gap-3">
                        <a href="{{ route('satellite.index') }}"
                           id="home-satellite-land-mapping-btn"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#0c365b] hover:bg-[#071f37] text-white font-bold text-sm transition-colors">
                            <x-icon name="satellite" class="w-4 h-4" />
                            <span>Explore Satellite Land Mapping</span>
                        </a>
                        <a href="{{ route('solutions.index') }}#platform-layers"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white hover:bg-slate-50 text-[#0c365b] font-bold text-sm border border-slate-300 transition-colors">
                            <span>View Spatial Specs</span>
                        </a>
                    </div>
                </div>
                <div class="lg:col-span-5">
                    <div class="rounded-lg overflow-hidden border border-slate-200 aspect-[16/10] bg-slate-100">
                        <img src="{{ asset('images/services/satellite_land_mapping.jpg') }}"
                             alt="Aerial satellite view of agricultural farm parcel with white GPS location pins and demarcated boundaries"
                             width="800"
                             height="500"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. 8 ESSENTIAL GUJARAT CROPS --}}
    <section id="crops-section" class="py-16 bg-white border-b border-[#d4e4d0]">
        <div class="agri-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d]">Tailored Agronomy</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#14532d] tracking-tight mt-1">
                        8 Essential Gujarat Crops
                    </h2>
                    <p class="text-sm text-slate-600 mt-1 max-w-xl">
                        Dedicated monitoring, market discovery, and protection protocols tailored for Gujarat's key commodities.
                    </p>
                </div>
                <div class="text-xs text-slate-600">
                    <span class="font-semibold text-slate-800">Language view:</span>
                    @if($currentLocale === 'gu') ગુજરાતી આવૃત્તિ
                    @elseif($currentLocale === 'hi') हिंदी संस्करण
                    @else English Edition
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($crops as $crop)
                    <x-crop-card :crop="$crop" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. INPUTS & LOCAL DISTRIBUTOR DIRECTORY --}}
    <section id="inputs-directory" class="py-16 bg-[#fafcf7]">
        <div class="agri-container">
            <div class="bg-white rounded-xl p-6 sm:p-10 border border-[#d4e4d0] grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#15803d]">Demonstration Dealer Directory · Gujarat Talukas</p>
                    <h3 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#14532d]">
                        {{ __('messages.modules.distributors_title') }}
                    </h3>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-2xl">
                        Discover local agricultural stockists and dealers across Saurashtra, Central, and North Gujarat by pincode for bio-fertilizers, hybrid seeds, and irrigation inputs.
                    </p>
                    <div class="pt-2 flex flex-wrap gap-3">
                        <a href="{{ route('distributors.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-sm transition-colors">
                            <x-icon name="map-pin" class="w-4 h-4" />
                            <span>Find Distributors by Pincode</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-white hover:bg-[#eaf4e8]/50 text-[#14532d] font-bold text-sm border border-[#14532d] transition-colors">
                            <x-icon name="box" class="w-4 h-4" />
                            <span>Browse Agricultural Products</span>
                        </a>
                    </div>
                    <p class="text-xs text-slate-500 italic">
                        * Demonstration Directory: Dealer listings and product availability are sample records provided for evaluation.
                    </p>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-xl overflow-hidden border border-[#d4e4d0] aspect-[4/3] bg-slate-100">
                        <picture>
                            <source srcset="{{ asset('images/distributors/agri_store.webp') }}" type="image/webp">
                            <img src="{{ asset('images/distributors/agri_store.jpg') }}"
                                 alt="Agricultural input store with seeds, fertilizers and crop protection products"
                                 width="600"
                                 height="450"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-full object-cover">
                        </picture>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

@if(config('app.demo_mode', false))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cropSelect = document.getElementById('diagnostic-crop-select');
        const symptomSelect = document.getElementById('diagnostic-symptom-select');
        const scanBtn = document.getElementById('run-ai-scan-btn');
        const detectedTitle = document.getElementById('ai-detected-title');
        const detectedDesc = document.getElementById('ai-detected-desc');
        const solution = document.getElementById('ai-solution');
        const escalation = document.getElementById('ai-escalation');
        const badge = document.getElementById('ai-status-badge');

        const diagnosisRules = @json($diagnosticRules);

        if (scanBtn) {
            scanBtn.addEventListener('click', function () {
                scanBtn.disabled = true;
                scanBtn.innerHTML = '<svg class="w-4 h-4 inline-block animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg> <span>Analyzing leaf symptoms...</span>';

                setTimeout(function () {
                    const crop = cropSelect.value;
                    const symptom = symptomSelect.value;
                    const key = `${crop}-${symptom}`;

                    const data = diagnosisRules[key] || {
                        title: `${crop.toUpperCase()} Pest/Pathogen Stress`,
                        desc: `Symptom "${symptom}" matched against Gujarat agricultural knowledge base.`,
                        solution: 'Organic bio-fertilizer foliar application & soil moisture optimization.',
                        escalation: 'Triage Level 1 • Demo Advisory Verified',
                        confidence: 'Demonstration Rule Match'
                    };

                    detectedTitle.textContent = data.title;
                    detectedDesc.textContent = data.desc;
                    solution.textContent = data.solution;
                    escalation.textContent = data.escalation;
                    badge.textContent = data.confidence;

                    scanBtn.disabled = false;
                    scanBtn.innerHTML = '<svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg> <span>Run Demonstration AI Scan</span>';
                }, 600);
            });
        }
    });
</script>
@endif

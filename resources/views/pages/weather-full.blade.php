@extends('layouts.app')

@section('title', 'Agro Weather & 7-Day Spray Windows - Gujarat • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47] mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Agro Weather Intelligence</span>
        </nav>

        @if(config('app.demo_mode', false) && ! app()->isProduction())
        <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="cloud-sun" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <span class="font-bold">{{ __('messages.simulated_tag') }}:</span>
                Micro-climate telemetry, 7-day spray suitability windows, and soil moisture calculations are demonstration sample records for Gujarat agro-climatic zones.
            </div>
        </div>
        @endif

        {{-- HEADER & ACCESSIBLE DISTRICT SELECTOR --}}
        <header class="mb-8 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#2563eb] inline-flex items-center gap-1.5">
                        <x-icon name="satellite" class="w-4 h-4" />
                        <span>Gujarat IMD &amp; Automatic Weather Station (AWS) Grid</span>
                    </p>
                    <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                        Agro-Meteorological Advisory &amp; Spray Forecast
                    </h1>
                    @if($weather)
                    <p class="text-xs sm:text-sm text-slate-600">
                        Zone: <strong class="text-slate-900">{{ $weather->zone_name }}</strong>
                    </p>
                    @endif
                </div>
            </div>

            <nav aria-label="District weather selector" class="flex items-center gap-1.5 overflow-x-auto snap-x pb-1 bg-white p-1.5 rounded-xl border border-[#d4e4d0]">
                @foreach($districts as $d)
                    <a href="{{ route('weather.index', ['district' => $d]) }}"
                       @if($selectedDistrict === $d) aria-current="page" @endif
                       class="snap-start px-3.5 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-colors inline-flex items-center gap-1.5 focus-visible:ring-2 focus-visible:ring-[#15803d] {{ $selectedDistrict === $d ? 'bg-[#14532d] text-white' : 'text-slate-700 hover:bg-[#eaf4e8]' }}">
                        <x-icon name="map-pin" class="w-3.5 h-3.5" />
                        <span>{{ $d }}</span>
                    </a>
                @endforeach
            </nav>
        </header>

        @if($weather)
        {{-- PRIMARY NUMERICAL WEATHER DASHBOARD (5/7 SPLIT) --}}
        <section class="bg-white rounded-2xl border border-[#d4e4d0] overflow-hidden mb-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                {{-- Left (5 cols): Primary Reading & Spray Window Decision --}}
                <div class="lg:col-span-5 bg-[#14532d] text-white p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-0.5 rounded bg-white/15 text-[#dcfce7] font-bold">Current Telemetry</span>
                            <span class="text-emerald-200">{{ $weather->district }} Station</span>
                        </div>

                        <div class="flex items-baseline gap-4">
                            <span class="text-5xl sm:text-6xl font-extrabold tracking-tight tabular-nums leading-none">
                                {{ $weather->temperature }}°C
                            </span>
                            <div class="space-y-0.5">
                                <div class="text-base font-bold text-[#86efac]">{{ $weather->condition }}</div>
                                <div class="text-xs text-emerald-100/90 tabular-nums">Heat Index: {{ $weather->heat_index }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-white/10 border border-[#86efac]/35 space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#86efac] inline-flex items-center gap-1.5">
                            <x-icon name="shield-check" class="w-4 h-4" />
                            <span>Chemical &amp; Bio-Spray Window</span>
                        </div>
                        <div class="text-base sm:text-lg font-extrabold text-white">{{ $weather->spray_window }}</div>
                    </div>
                </div>

                {{-- Right (7 cols): 2x3 Hairline Telemetry Spec Grid --}}
                <dl class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-3 divide-y sm:divide-y-0 divide-[#d4e4d0] bg-white">
                    <div class="p-5 sm:p-6 border-r sm:border-b border-[#d4e4d0] space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">Relative Humidity</dt>
                        <dd class="text-2xl font-extrabold text-[#0c365b] tabular-nums">{{ $weather->humidity }}%</dd>
                        <dd class="text-[11px] text-slate-500">Current feed reading</dd>
                    </div>

                    <div class="p-5 sm:p-6 sm:border-r sm:border-b border-[#d4e4d0] space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">Wind Vector</dt>
                        <dd class="text-2xl font-extrabold text-[#0c365b] tabular-nums">{{ $weather->wind_speed }} km/h</dd>
                        <dd class="text-[11px] text-slate-600 font-medium">Heading: {{ $weather->wind_direction }}</dd>
                    </div>

                    <div class="p-5 sm:p-6 border-r sm:border-r-0 sm:border-b border-[#d4e4d0] space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">Rain Probability</dt>
                        <dd class="text-2xl font-extrabold text-[#0c365b] tabular-nums">{{ $weather->rainfall_probability }}%</dd>
                        <dd class="text-[11px] text-slate-500">Current feed reading</dd>
                    </div>

                    <div class="p-5 sm:p-6 sm:border-r border-[#d4e4d0] space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">Root Soil Moisture</dt>
                        <dd class="text-base font-extrabold text-[#0c365b] pt-1">{{ $weather->soil_moisture }}</dd>
                        <dd class="text-[11px] text-slate-500">Reported soil reading</dd>
                    </div>

                    <div class="p-5 sm:p-6 border-r border-[#d4e4d0] space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">Dew Point</dt>
                        <dd class="text-base font-bold text-slate-500 pt-1">Unavailable</dd>
                        <dd class="text-[11px] text-slate-500">Not provided by feed</dd>
                    </div>

                    <div class="p-5 sm:p-6 space-y-1">
                        <dt class="text-xs font-semibold text-slate-500">UV Radiation</dt>
                        <dd class="text-base font-bold text-slate-500 pt-1">Unavailable</dd>
                        <dd class="text-[11px] text-slate-500">Not provided by feed</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- HOURLY FIELD SPRAYING TIMELINE --}}
        <section class="bg-white rounded-xl border border-[#d4e4d0] p-6 sm:p-7 mb-8 space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-[#14532d] flex items-center gap-2">
                        <x-icon name="clock" class="w-4 h-4 text-[#15803d]" />
                        <span>Hourly Field Spraying Suitability (Next 12 Hours)</span>
                    </h2>
                    <p class="text-xs text-slate-600 mt-0.5">Evaluated against droplet drift, evaporation, and foliar absorption thresholds.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold">
                    <span class="px-2.5 py-1 rounded bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]">Target: 6 to 10 km/h wind</span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full bg-[#15803d]"></span>Optimal</span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Caution</span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Avoid</span>
                </div>
            </div>

            <ol tabindex="0" class="flex md:grid md:grid-cols-7 gap-2.5 overflow-x-auto snap-x pb-1">
                @foreach($hourlySpray as $hs)
                    <li class="snap-start shrink-0 w-28 md:w-auto p-3 rounded-lg border text-center {{ $hs['color'] === 'emerald' ? 'bg-[#eaf4e8]/55 border-[#b6d1b0] text-[#14532d]' : ($hs['color'] === 'amber' ? 'bg-amber-50 border-amber-200 text-amber-950' : 'bg-rose-50 border-rose-200 text-rose-950') }}">
                        <div class="font-bold text-xs tabular-nums">{{ $hs['time'] }}</div>
                        <div class="text-lg font-extrabold my-1 tabular-nums">{{ $hs['temp'] }}</div>
                        <div class="text-[10px] text-slate-600 mb-2 tabular-nums">Wind: {{ $hs['wind'] }}</div>
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold {{ $hs['color'] === 'emerald' ? 'bg-[#14532d] text-white' : ($hs['color'] === 'amber' ? 'bg-amber-200 text-amber-950' : 'bg-rose-200 text-rose-950') }}">
                            {{ $hs['status'] }}
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- 7-DAY AGRO-CLIMATIC OUTLOOK (DESKTOP TABLE + MOBILE CARDS) --}}
        <section class="bg-white rounded-xl border border-[#d4e4d0] p-6 sm:p-7 mb-8">
            <div class="mb-5">
                <h2 class="text-lg font-extrabold text-[#14532d] flex items-center gap-2">
                    <x-icon name="calendar" class="w-4 h-4 text-[#15803d]" />
                    <span>7-Day Gujarat Agro Zone Outlook</span>
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">Synchronized with regional agricultural university crop protection schedules.</p>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <caption class="sr-only">Seven day agro-climatic outlook for {{ $weather->district }}</caption>
                    <thead class="bg-[#fafcf7] text-[#14532d] font-bold uppercase text-[10px] tracking-wider border-b border-[#d4e4d0]">
                        <tr>
                            <th scope="col" class="py-3 px-4">Forecast Day</th>
                            <th scope="col" class="py-3 px-4">Weather Condition</th>
                            <th scope="col" class="py-3 px-4">Temp Range</th>
                            <th scope="col" class="py-3 px-4">Rain Probability</th>
                            <th scope="col" class="py-3 px-4">Avg Wind</th>
                            <th scope="col" class="py-3 px-4 text-right">Spray Advisory</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($weather->forecast_json ?? [] as $fc)
                            <tr class="hover:bg-[#fafcf7] transition-colors">
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $fc['day'] }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <x-icon :name="str_contains($fc['icon'] ?? '', 'sun') ? 'sun' : 'cloud-sun'" class="w-4 h-4 text-amber-700 shrink-0" />
                                        <span class="font-medium text-slate-700">{{ $fc['condition'] ?? 'Condition unavailable' }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900 tabular-nums">{{ $fc['temp'] }}</td>
                                <td class="py-3.5 px-4 text-blue-700 font-semibold tabular-nums">{{ $fc['pop'] ?? '—' }}</td>
                                <td class="py-3.5 px-4 font-mono text-slate-600 tabular-nums">{{ $fc['wind'] ?? '—' }}</td>
                                <td class="py-3.5 px-4 text-right">
                                    <span class="inline-block px-2.5 py-0.5 rounded text-[10px] font-bold {{ ($fc['spray'] ?? '') === 'Optimal' ? 'bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $fc['spray'] ?? 'Normal' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden space-y-2.5">
                @foreach($weather->forecast_json ?? [] as $fc)
                    <article class="border border-[#d4e4d0] rounded-lg p-3.5 bg-[#fafcf7] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-slate-900 flex items-center gap-2">
                                <x-icon :name="str_contains($fc['icon'] ?? '', 'sun') ? 'sun' : 'cloud-sun'" class="w-4 h-4 text-amber-700" />
                                <span>{{ $fc['day'] }}</span>
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($fc['spray'] ?? '') === 'Optimal' ? 'bg-[#eaf4e8] text-[#14532d]' : 'bg-slate-200 text-slate-700' }}">
                                {{ $fc['spray'] ?? 'Normal' }}
                            </span>
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-xs">
                            <div><dt class="text-[10px] text-slate-500">Temp</dt><dd class="font-bold text-slate-900 tabular-nums">{{ $fc['temp'] }}</dd></div>
                            <div><dt class="text-[10px] text-slate-500">Rain</dt><dd class="font-bold text-blue-700 tabular-nums">{{ $fc['pop'] ?? '—' }}</dd></div>
                            <div><dt class="text-[10px] text-slate-500">Wind</dt><dd class="font-bold text-slate-700 tabular-nums">{{ $fc['wind'] ?? '—' }}</dd></div>
                        </dl>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- ACTIONABLE ADVISORY PAIR --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <article class="bg-white rounded-xl border border-[#d4e4d0] border-l-4 border-l-rose-600 p-6 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <h2 class="flex items-center gap-2 text-rose-800 font-extrabold text-sm">
                        <x-icon name="info" class="w-4 h-4" />
                        <span>Micro-Climate Crop Pathology Alert</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        High relative humidity (&gt;60%) combined with evening temperature drops creates favorable spore germination conditions for <strong>Early Blight in Potato</strong> and <strong>Sigatoka Leaf Spot in Banana</strong> in Central and North Gujarat.
                    </p>
                </div>
                <a href="{{ route('advisory.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#14532d] hover:underline">
                    <span>Submit Crop Photos for AI Diagnosis</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </article>

            <article class="bg-white rounded-xl border border-[#d4e4d0] border-l-4 border-l-[#15803d] p-6 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <h2 class="flex items-center gap-2 text-[#14532d] font-extrabold text-sm">
                        <x-icon name="bolt" class="w-4 h-4" />
                        <span>Irrigation Management Suggestion</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Root soil moisture in {{ $weather->district }} is currently at {{ $weather->soil_moisture }}. With low rainfall probability ({{ $weather->rainfall_probability }}%), maintain scheduled drip intervals for cotton and horticulture crops.
                    </p>
                </div>
                <a href="{{ route('products.index', ['category' => 'irrigation-tools']) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#14532d] hover:underline">
                    <span>Find Certified Drip Irrigation Stockists</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </article>
        </section>
        @else
        <div class="bg-white rounded-xl border border-[#d4e4d0] p-8 text-center mb-8">
            <h2 class="text-lg font-bold text-slate-900 mb-2">Live Weather Telemetry Unavailable</h2>
            <p class="text-sm text-slate-600 max-w-xl mx-auto">
                Live meteorological data is currently unavailable for {{ $selectedDistrict }}. No simulated or fallback weather telemetry is displayed in production.
            </p>
        </div>
        @endif
    </div>
</div>
@endsection

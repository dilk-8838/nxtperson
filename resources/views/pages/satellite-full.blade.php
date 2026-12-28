@extends('layouts.app')

@section('title', 'Sentinel-2 Satellite NDVI Vegetative Monitoring - Gujarat • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-[#fafcf7] min-h-screen">
    <div class="agri-container space-y-6">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-[#3f5a47]" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#15803d] transition-colors">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('services.agriculture') }}" class="hover:text-[#15803d] transition-colors">Agriculture</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#14532d] font-bold">Satellite Field Health &amp; NDVI</span>
        </nav>

        {{-- Prominent Sample / Simulated Notice --}}
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
            <x-icon name="satellite" class="w-5 h-5 text-amber-800 shrink-0 mt-0.5" />
            <div class="text-xs sm:text-sm text-amber-900">
                <span class="font-bold">{{ __('messages.simulated_tag') }}:</span>
                Sentinel-2 multispectral imagery, vegetative indices (NDVI/NDWI), coordinates, and zone breakdowns shown below are simulated demonstration outputs — not live satellite acquisitions.
            </div>
        </div>

        {{-- Header & Accessible Plot Selector --}}
        <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
            <div class="space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#15803d] inline-flex items-center gap-1.5">
                    <x-icon name="satellite" class="w-4 h-4" />
                    <span>Sentinel-2 10-Meter Multi-Spectral Radiometry (Demo)</span>
                </p>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#14532d] tracking-tight">
                    Satellite Field Health &amp; Biomass Mapping
                </h1>
                <p class="text-xs sm:text-sm text-slate-600">
                    Explore simulated canopy vigor, moisture stress zones, and spectral band views across sample Gujarat plots.
                </p>
            </div>

            <div class="bg-white px-4 py-3 rounded-xl border border-[#d4e4d0] flex flex-wrap items-center gap-2.5 shrink-0">
                <label for="plot-select" class="text-xs font-bold text-[#14532d]">Enrolled Plot:</label>
                <select id="plot-select" class="text-xs font-bold rounded-lg border border-slate-300 py-2 px-3 focus:ring-2 focus:ring-[#15803d] bg-[#fafcf7] text-slate-800">
                    <option value="plot1" selected>Plot 1: Bt-Cotton (Rajkot, 4.2 Acres)</option>
                    <option value="plot2">Plot 2: Grand Naine Banana (Anand, 2.5 Acres)</option>
                    <option value="plot3">Plot 3: Kufri Jyoti Potato (Deesa, 3.0 Acres)</option>
                </select>
            </div>
        </header>

        {{-- 4/8 GEOSPATIAL WORKBENCH --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- LEFT CONTROLS SIDEBAR (4 cols) --}}
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
                {{-- Spectral Band Switcher --}}
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 space-y-4">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#14532d] flex items-center gap-1.5">
                        <x-icon name="flask" class="w-4 h-4 text-[#15803d]" />
                        <span>Spectral Band Radiometry</span>
                    </h2>

                    <div class="space-y-2" id="layer-selector" role="group" aria-label="Spectral layers">
                        <button type="button" data-layer="ndvi" aria-pressed="true" class="w-full text-left p-3 rounded-lg border border-[#15803d] bg-[#eaf4e8] text-[#14532d] font-bold text-xs transition-colors flex items-center justify-between cursor-pointer focus-visible:ring-2 focus-visible:ring-[#15803d]">
                            <span>
                                <span class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-[#15803d]"></span>
                                    <span>NDVI (Vegetative Health)</span>
                                </span>
                                <span class="block text-[10px] text-[#3f5a47] font-normal mt-0.5 pl-4">NIR vs Red chlorophyll absorption</span>
                            </span>
                            <span class="layer-check text-[#15803d]"><x-icon name="check-circle" class="w-4 h-4" /></span>
                        </button>

                        <button type="button" data-layer="ndwi" aria-pressed="false" class="w-full text-left p-3 rounded-lg border border-[#d4e4d0] bg-white hover:bg-[#fafcf7] text-slate-700 font-bold text-xs transition-colors flex items-center justify-between cursor-pointer focus-visible:ring-2 focus-visible:ring-[#15803d]">
                            <span>
                                <span class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>
                                    <span>NDWI (Canopy Moisture)</span>
                                </span>
                                <span class="block text-[10px] text-slate-500 font-normal mt-0.5 pl-4">Short-Wave IR leaf water content</span>
                            </span>
                            <span class="layer-check hidden text-[#15803d]"><x-icon name="check-circle" class="w-4 h-4" /></span>
                        </button>

                        <button type="button" data-layer="rgb" aria-pressed="false" class="w-full text-left p-3 rounded-lg border border-[#d4e4d0] bg-white hover:bg-[#fafcf7] text-slate-700 font-bold text-xs transition-colors flex items-center justify-between cursor-pointer focus-visible:ring-2 focus-visible:ring-[#15803d]">
                            <span>
                                <span class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-600"></span>
                                    <span>True-Color Natural RGB</span>
                                </span>
                                <span class="block text-[10px] text-slate-500 font-normal mt-0.5 pl-4">Visual high-resolution style preview</span>
                            </span>
                            <span class="layer-check hidden text-[#15803d]"><x-icon name="check-circle" class="w-4 h-4" /></span>
                        </button>
                    </div>

                    {{-- Threshold Slider --}}
                    <div class="pt-4 border-t border-[#d4e4d0] space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <label for="threshold-slider" class="font-bold text-slate-700">Canopy Sensitivity Cutoff</label>
                            <span id="threshold-val" aria-live="polite" class="font-mono font-bold text-[#14532d] tabular-nums">0.55 NDVI</span>
                        </div>
                        <input type="range" id="threshold-slider" min="0.20" max="0.85" step="0.05" value="0.55" aria-describedby="threshold-scale" class="w-full accent-[#15803d] cursor-pointer">
                        <div id="threshold-scale" class="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                            <span>0.20 (Barren)</span>
                            <span>0.55</span>
                            <span>0.85 (Dense)</span>
                        </div>
                    </div>
                </div>

                {{-- Sample Overpass Archive --}}
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 space-y-3">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#14532d] flex items-center gap-1.5">
                        <x-icon name="satellite" class="w-4 h-4 text-[#15803d]" />
                        <span>Overpass Archive (Sample)</span>
                    </h2>
                    <ul class="divide-y divide-[#d4e4d0] text-xs">
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#14532d]">20 Oct 2026 (Selected)</div>
                                <div class="text-[10px] text-slate-500">Sample pass · 0% cloud demo</div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0]">Sample</span>
                        </li>
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800">15 Oct 2026</div>
                                <div class="text-[10px] text-slate-500">Sample archive entry</div>
                            </div>
                            <span class="text-[10px] text-slate-500 font-mono">Archive</span>
                        </li>
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800">10 Oct 2026</div>
                                <div class="text-[10px] text-slate-500">Sample archive entry</div>
                            </div>
                            <span class="text-[10px] text-slate-500 font-mono">Archive</span>
                        </li>
                    </ul>
                </div>
            </aside>

            {{-- RIGHT MAP VISUALIZER & ZONE SUMMARY (8 cols) --}}
            <main class="lg:col-span-8 space-y-6">
                <section class="bg-[#0d3b20] rounded-xl p-5 sm:p-7 text-white border border-[#14532d] space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-white/15">
                        <div>
                            <h2 id="plot-title" class="font-extrabold text-sm sm:text-base text-white">
                                Suresh Patel — Parcel #GJ-RJK-042 (Bt-Cotton)
                            </h2>
                            <p id="plot-meta" class="text-[11px] text-emerald-200 tabular-nums">Coordinates: 22.3039° N, 70.8022° E · Saurashtra Zone (Sample)</p>
                        </div>
                        <span class="px-3 py-1 rounded-md text-xs font-bold bg-black/35 text-[#86efac] border border-[#86efac]/30 tabular-nums">
                            Sample Mean NDVI: <span id="mean-ndvi">0.74</span>
                        </span>
                    </div>

                    {{-- Simulated Field Boundary Canvas --}}
                    <div class="relative w-full aspect-16/9 bg-stone-950 rounded-xl border border-white/15 overflow-hidden flex items-center justify-center p-4">
                        <div id="field-render" role="img" aria-label="Simulated NDVI spectral visualization for Parcel #GJ-RJK-042" class="relative w-full h-full max-w-xl rounded-xl overflow-hidden border-2 border-[#86efac]/80 flex flex-col justify-between p-4 transition-all duration-500" style="background: radial-gradient(circle at 65% 45%, #2d6a4f 0%, #1b4332 50%, #d97706 85%, #b91c1c 100%);">
                            <div class="absolute inset-0 bg-[linear-gradient(to_right,#ffffff12_1px,transparent_1px),linear-gradient(to_bottom,#ffffff12_1px,transparent_1px)] bg-[size:32px_32px]"></div>

                            <div class="relative z-10 flex items-center justify-between gap-2 text-[10px]">
                                <span id="plot-border-tag" class="px-2 py-0.5 rounded bg-black/65 text-white border border-white/20 font-bold tabular-nums">North Border: 210m (Sample)</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-500 text-[#052e16] font-bold">Zone A: Dense Canopy</span>
                            </div>

                            <div class="relative z-10 text-center my-auto">
                                <div class="inline-block p-3.5 rounded-xl bg-black/55 border border-white/15">
                                    <div class="text-[11px] text-emerald-100">Simulated Spectral View</div>
                                    <div id="active-layer-tag" aria-live="polite" class="text-lg sm:text-xl font-extrabold text-[#86efac] mt-0.5">NDVI Vegetative Index</div>
                                    <div class="text-[10px] text-slate-300 mt-0.5">Illustrative 10m grid overlay</div>
                                </div>
                            </div>

                            <div class="relative z-10 flex items-center justify-between gap-2 text-[10px]">
                                <span class="px-2 py-0.5 rounded bg-amber-400 text-stone-950 font-bold">Zone C: Moisture Stress (Sample)</span>
                                <span id="plot-area-tag" class="bg-black/65 px-2 py-0.5 rounded text-white font-bold tabular-nums">Parcel Area: 4.2 Acres</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/15 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-emerald-100 tabular-nums">
                            <span>0.10 Bare Soil / Water</span>
                            <span>0.40 Moderate</span>
                            <span>0.70 Dense Foliage</span>
                            <span>0.85+ High Vigor</span>
                        </div>
                        <div class="h-3 w-full rounded-full" style="background: linear-gradient(to right, #b91c1c, #d97706, #eab308, #84cc16, #22c55e, #15803d);" aria-hidden="true"></div>
                    </div>
                </section>

                {{-- Zone Breakdown Summary --}}
                <dl id="zone-breakdown" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-xl border border-[#d4e4d0] p-4 space-y-1">
                        <dt class="flex items-center justify-between text-xs font-bold text-[#14532d]">
                            <span>Zone A: Prime Canopy</span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#15803d]"></span>
                        </dt>
                        <dd id="zone-a-val" class="text-2xl font-extrabold text-slate-900 tabular-nums">2.8 Acres</dd>
                        <dd id="zone-a-note" class="text-[11px] text-[#15803d] font-medium">67% of sample plot</dd>
                    </div>

                    <div class="bg-white rounded-xl border border-[#d4e4d0] p-4 space-y-1">
                        <dt class="flex items-center justify-between text-xs font-bold text-amber-900">
                            <span>Zone B: Moderate Vigor</span>
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        </dt>
                        <dd id="zone-b-val" class="text-2xl font-extrabold text-slate-900 tabular-nums">1.0 Acre</dd>
                        <dd id="zone-b-note" class="text-[11px] text-slate-600">24% of sample plot</dd>
                    </div>

                    <div class="bg-rose-50/40 rounded-xl border border-rose-200 p-4 space-y-1">
                        <dt class="flex items-center justify-between text-xs font-bold text-rose-900">
                            <span>Zone C: Water Stress</span>
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>
                        </dt>
                        <dd id="zone-c-val" class="text-2xl font-extrabold text-rose-800 tabular-nums">0.4 Acre</dd>
                        <dd id="zone-c-note" class="text-[11px] text-rose-700 font-medium">9% of sample plot</dd>
                    </div>
                </dl>

                {{-- Simulated Agronomy Action Bar --}}
                <div class="bg-white rounded-xl border border-[#d4e4d0] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-extrabold text-[#0c365b] text-sm">Sample Precision Agronomy Note (Demonstration)</h3>
                        <p class="text-xs text-slate-600 mt-1 max-w-lg">
                            Example workflow: review highlighted stress sectors with your agronomist before adjusting irrigation schedules.
                        </p>
                    </div>
                    <a href="{{ route('advisory.index') }}" class="min-h-[42px] inline-flex items-center justify-center px-4 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold text-xs whitespace-nowrap transition-colors">
                        Log Crop Advisory Ticket
                    </a>
                </div>
            </main>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const plotSelect = document.getElementById('plot-select');
    const plotTitle = document.getElementById('plot-title');
    const plotMeta = document.getElementById('plot-meta');
    const plotBorderTag = document.getElementById('plot-border-tag');
    const plotAreaTag = document.getElementById('plot-area-tag');
    const meanNdvi = document.getElementById('mean-ndvi');
    const fieldRender = document.getElementById('field-render');
    const slider = document.getElementById('threshold-slider');
    const thresholdVal = document.getElementById('threshold-val');
    const layerButtons = document.querySelectorAll('#layer-selector button');
    const activeLayerTag = document.getElementById('active-layer-tag');

    const zoneAVal = document.getElementById('zone-a-val');
    const zoneANote = document.getElementById('zone-a-note');
    const zoneBVal = document.getElementById('zone-b-val');
    const zoneBNote = document.getElementById('zone-b-note');
    const zoneCVal = document.getElementById('zone-c-val');
    const zoneCNote = document.getElementById('zone-c-note');

    const plots = {
        plot1: {
            title: 'Suresh Patel — Parcel #GJ-RJK-042 (Bt-Cotton)',
            meta: 'Coordinates: 22.3039° N, 70.8022° E · Saurashtra Zone (Sample)',
            border: 'North Border: 210m (Sample)',
            area: 'Parcel Area: 4.2 Acres',
            mean: '0.74',
            zones: ['2.8 Acres', '67% of sample plot', '1.0 Acre', '24% of sample plot', '0.4 Acre', '9% of sample plot'],
            bg: 'radial-gradient(circle at 65% 45%, #2d6a4f 0%, #1b4332 50%, #d97706 85%, #b91c1c 100%)'
        },
        plot2: {
            title: 'Suresh Patel — Parcel #GJ-AND-119 (Grand Naine Banana)',
            meta: 'Sample preview plot · Anand Zone (detailed telemetry pending)',
            border: 'Boundary preview (Sample)',
            area: 'Parcel Area: 2.5 Acres',
            mean: '0.81',
            zones: ['—', 'Demo preview pending', '—', 'Demo preview pending', '—', 'Demo preview pending'],
            bg: 'radial-gradient(circle at 50% 50%, #1b4332 0%, #2d6a4f 60%, #52b788 85%, #d97706 100%)'
        },
        plot3: {
            title: 'Suresh Patel — Parcel #GJ-BK-304 (Kufri Jyoti Potato)',
            meta: 'Sample preview plot · Banaskantha Zone (detailed telemetry pending)',
            border: 'Boundary preview (Sample)',
            area: 'Parcel Area: 3.0 Acres',
            mean: '0.66',
            zones: ['—', 'Demo preview pending', '—', 'Demo preview pending', '—', 'Demo preview pending'],
            bg: 'radial-gradient(circle at 40% 60%, #52b788 0%, #d97706 50%, #b91c1c 80%, #7f1d1d 100%)'
        }
    };

    let currentPlot = 'plot1';
    let currentLayer = 'ndvi';

    function renderView() {
        const p = plots[currentPlot] || plots.plot1;
        plotTitle.textContent = p.title;
        plotMeta.textContent = p.meta;
        plotBorderTag.textContent = p.border;
        plotAreaTag.textContent = p.area;
        meanNdvi.textContent = p.mean;
        [zoneAVal.textContent, zoneANote.textContent, zoneBVal.textContent, zoneBNote.textContent, zoneCVal.textContent, zoneCNote.textContent] = p.zones;

        if (currentLayer === 'ndwi') {
            activeLayerTag.textContent = 'NDWI Canopy Water Moisture';
            fieldRender.style.background = 'radial-gradient(circle at 55% 45%, #1d4ed8 0%, #3b82f6 50%, #93c5fd 80%, #dbeafe 100%)';
        } else if (currentLayer === 'rgb') {
            activeLayerTag.textContent = 'True-Color Sentinel-2 Style Preview';
            fieldRender.style.background = 'radial-gradient(circle at 50% 50%, #15803d 0%, #166534 60%, #3f6212 90%, #854d0e 100%)';
        } else {
            activeLayerTag.textContent = 'NDVI Vegetative Index';
            fieldRender.style.background = p.bg;
        }
        fieldRender.setAttribute('aria-label', `Simulated ${currentLayer.toUpperCase()} spectral visualization for ${p.title}`);
    }

    plotSelect.addEventListener('change', function() {
        currentPlot = this.value;
        renderView();
    });

    slider.addEventListener('input', function() {
        thresholdVal.textContent = parseFloat(this.value).toFixed(2) + ' NDVI';
    });

    layerButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            currentLayer = this.getAttribute('data-layer');
            layerButtons.forEach(b => {
                const isActive = b === this;
                b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                b.classList.toggle('border-[#15803d]', isActive);
                b.classList.toggle('bg-[#eaf4e8]', isActive);
                b.classList.toggle('text-[#14532d]', isActive);
                b.classList.toggle('border-[#d4e4d0]', !isActive);
                b.classList.toggle('bg-white', !isActive);
                b.classList.toggle('text-slate-700', !isActive);
                const iconWrap = b.querySelector('.layer-check');
                if (iconWrap) iconWrap.classList.toggle('hidden', !isActive);
            });
            renderView();
        });
    });
});
</script>
@endsection

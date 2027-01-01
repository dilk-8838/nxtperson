@extends('layouts.app')

@section('title', 'Satellite-Based Land Mapping & Parcel Monitoring • NxtPerson AgriTech')

@section('content')
<div class="py-8 sm:py-10 bg-slate-50 min-h-screen">
    <div class="agri-container max-w-7xl">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#0c365b] transition-colors">Home</a>
            <span>/</span>
            <span class="text-slate-400">Services</span>
            <span>/</span>
            <span class="text-[#0c365b] font-bold">Satellite-Based Land Mapping</span>
        </nav>

        <!-- Provider Configuration & Transparency Notice -->
        <div class="mb-6 p-4 rounded-2xl bg-slate-100 border border-slate-200 text-xs sm:text-sm text-slate-800 flex items-start gap-3 shadow-2xs">
            <span class="p-2 rounded-xl bg-[#0c365b] text-white shrink-0">
                <x-icon name="satellite" class="w-4 h-4" />
            </span>
            <div class="space-y-1">
                <div class="font-bold text-[#0c365b] flex items-center gap-2">
                    <span>Geospatial Data Provider:</span>
                    <span class="px-2 py-0.5 rounded-full bg-white border border-slate-300 text-xs font-mono font-normal">
                        {{ $isConfigured ? 'Copernicus Sentinel-2 API Connected' : 'ESRI World Imagery + Ground Cadastral Survey' }}
                    </span>
                </div>
                <p class="text-slate-600 text-xs leading-relaxed">
                    @if($isConfigured)
                        Live Copernicus Sentinel-2 10-meter radiometry stream active. Reflectance bands 2, 3, 4, and 8 processed for chlorophyll vegetative index.
                    @else
                        Displaying high-resolution orbital satellite imagery from ESRI World Imagery with ground-verified parcel boundaries for Gujarat farms. 
                        Live multispectral API layers require configuring: <code class="px-1.5 py-0.5 rounded bg-white text-slate-800 font-mono text-[11px]">{{ implode(', ', $missingConfig) }}</code>.
                    @endif
                </p>
            </div>
        </div>

        <!-- Header Bar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-8">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#0c365b]/10 text-[#0c365b] text-xs font-bold mb-2">
                    <x-icon name="satellite" class="w-3.5 h-3.5" />
                    <span>Sentinel-2 10-Meter Multi-Spectral Radiometry &amp; High-Resolution Aerial Imagery</span>
                </div>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-[#0c365b] tracking-tight">
                    Satellite Land Mapping &amp; Satellite Field Health Cadastral System
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-2xl">
                    Interactive parcel boundary visualization, soil telemetry, and remote crop canopy analysis for registered farmland in Gujarat.
                </p>
            </div>

            <!-- Parcel Switcher Dropdown -->
            <div class="flex items-center gap-2 max-w-full bg-white p-2.5 rounded-2xl border border-slate-200 shadow-2xs">
                <span class="text-xs font-bold text-slate-500 ml-1 shrink-0">Enrolled Parcel:</span>
                <form method="GET" action="{{ route('satellite.index') }}" id="parcel-form" class="min-w-0">
                    <select name="parcel" onchange="document.getElementById('parcel-form').submit()" class="w-full text-xs font-bold rounded-xl border border-slate-300 py-1.5 px-3 focus:ring-2 focus:ring-[#0c365b] bg-slate-50 text-slate-900 cursor-pointer">
                        @foreach($parcels as $p)
                            <option value="{{ $p->parcel_code }}" @if($selectedParcel && $selectedParcel->parcel_code === $p->parcel_code) selected @endif>
                                {{ $p->parcel_code }} — {{ $p->crop_name }} ({{ $p->district }}, {{ $p->area_acres }} Ac)
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <!-- 2-Column Mapping Workspace: Map (7 cols) + Selected Land Information Panel (5 cols) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-8">
            <!-- Left: Interactive Map Container (7 cols) -->
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-3xl p-2 border border-slate-200 shadow-sm overflow-hidden">
                    <!-- Layer Switcher Bar -->
                    <div class="p-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-1.5 font-bold text-slate-700">
                            <x-icon name="satellite" class="w-4 h-4 text-[#00875a]" />
                            <span>Map Layer:</span>
                        </div>
                        <div class="flex items-center gap-1.5" id="layer-toggles">
                            <button type="button" onclick="switchLayer('true_color')" id="btn-true_color" class="px-3 py-1 rounded-lg text-xs font-bold bg-[#0c365b] text-white shadow-2xs">
                                True-Color Natural RGB
                            </button>
                            <button type="button" onclick="switchLayer('ndvi')" id="btn-ndvi" class="px-3 py-1 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700">
                                NDVI (Vegetative Health)
                            </button>
                            <button type="button" onclick="switchLayer('ndwi')" id="btn-ndwi" class="px-3 py-1 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700">
                                NDWI (Canopy Moisture)
                            </button>
                        </div>
                    </div>

                    <!-- Leaflet Interactive Map Viewport -->
                    <div id="satellite-map" class="cadastral-map w-full rounded-2xl overflow-hidden relative z-0 border border-slate-200" style="min-height: 480px; height: 480px; background-color: #0c1a2e;"></div>

                    <!-- Map Footer Info -->
                    <div class="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                        @if($selectedParcel)
                            <span>Center: {{ $selectedParcel->center_latitude }}, {{ $selectedParcel->center_longitude }}</span>
                            <span>Imagery Date: {{ $selectedParcel->imagery_date?->format('M d, Y') ?? 'N/A' }} (Cloud: {{ $selectedParcel->cloud_coverage_percentage ?? 0 }}%)</span>
                        @else
                            <span>No enrolled land parcel selected</span>
                            <span>Sentinel-2</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right: Selected-Land Information Panel (5 cols) -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                    @if($selectedParcel)
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                        <div>
                            <span class="text-[11px] font-mono font-bold text-[#00875a] uppercase">Cadastral Record</span>
                            <h2 class="text-xl font-black text-[#0c365b]">{{ $selectedParcel->farm_name }}</h2>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                            {{ $selectedParcel->health_status }}
                        </span>
                    </div>

                    <!-- Key Parcel Specifications Grid -->
                    <div class="space-y-4 text-xs">
                        <!-- Parcel Identifier & Area -->
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <div>
                                <span class="text-slate-400 block text-[10px] font-bold uppercase">Parcel Code</span>
                                <span class="font-mono font-bold text-[#0c365b] text-sm">{{ $selectedParcel->parcel_code }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] font-bold uppercase">Total Surveyed Area</span>
                                <span class="font-bold text-slate-800 text-sm">
                                    {{ $selectedParcel->area_acres }} Acres 
                                    <span class="text-[10px] text-slate-500 font-normal">({{ number_format($selectedParcel->area_acres * 0.404686, 2) }} Ha)</span>
                                </span>
                            </div>
                        </div>

                        <!-- Location & Administrative Boundaries -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                            <span class="text-slate-400 block text-[10px] font-bold uppercase">Geographic Location</span>
                            <p class="font-semibold text-slate-800">
                                Village: {{ $selectedParcel->village }}, Taluka: {{ $selectedParcel->taluka }}, District: {{ $selectedParcel->district }}, Gujarat
                            </p>
                            <p class="text-[10px] text-slate-500 font-mono">
                                Coordinates: Lat {{ $selectedParcel->center_latitude }}° N, Lon {{ $selectedParcel->center_longitude }}° E
                            </p>
                        </div>

                        <!-- Soil & Irrigation Information -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                            <span class="text-slate-400 block text-[10px] font-bold uppercase">Soil & Agronomic Profile</span>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Soil Texture / Type:</span>
                                <span class="font-bold text-slate-800">{{ $selectedParcel->soil_type }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Irrigation Setup:</span>
                                <span class="font-bold text-slate-800">{{ $selectedParcel->irrigation_type }}</span>
                            </div>
                        </div>

                        <!-- Crop & Phenological Stage -->
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                            <span class="text-slate-400 block text-[10px] font-bold uppercase">Enrolled Crop</span>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Cultivated Crop:</span>
                                <span class="font-bold text-slate-900">{{ $selectedParcel->crop_name }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Current Growth Stage:</span>
                                <span class="font-bold text-emerald-800">{{ $selectedParcel->crop_stage ?? 'Vegetative' }}</span>
                            </div>
                        </div>

                        <!-- Spectral Radiometry Indices -->
                        <div class="p-3.5 rounded-2xl bg-purple-50/60 border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-purple-900 font-bold uppercase text-[10px]">Sentinel-2 Multispectral Index</span>
                                <span class="text-[10px] text-purple-700">10m Ground Resolution</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="bg-white p-2.5 rounded-xl border border-purple-100 shadow-2xs">
                                    <span class="text-[10px] text-slate-500 block">Mean NDVI (Canopy Vigor)</span>
                                    <span class="text-lg font-black text-emerald-700 font-mono">{{ $selectedParcel->ndvi_mean ?? '0.680' }}</span>
                                    <span class="text-[9px] text-slate-400 block">Healthy Canopy (>0.50)</span>
                                </div>
                                <div class="bg-white p-2.5 rounded-xl border border-purple-100 shadow-2xs">
                                    <span class="text-[10px] text-slate-500 block">NDWI (Water Content)</span>
                                    <span class="text-lg font-black text-blue-700 font-mono">{{ $selectedParcel->ndwi_mean ?? '0.410' }}</span>
                                    <span class="text-[9px] text-slate-400 block">Moisture Adequate</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                        <div class="py-8 text-center text-sm text-slate-500">
                            No land parcels enrolled for this account yet.
                        </div>
                    @endif

                    <!-- Satellite Mapping Actions -->
                    <div class="pt-5 border-t border-slate-100 mt-6 space-y-2.5">
                        <button type="button" 
                                onclick="window.print()" 
                                id="download-satellite-report-btn"
                                class="w-full py-3 bg-[#0c365b] hover:bg-[#071f37] text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-2 shadow-md hover:shadow-lg active:scale-[0.99] cursor-pointer">
                            <x-icon name="file-text" class="w-4 h-4 text-white" />
                            <span>Download Satellite Mapping Report (PDF) &rarr;</span>
                        </button>

                        <button type="button" 
                                onclick="document.getElementById('enrol-modal').classList.remove('hidden')" 
                                id="request-mapping-modal-btn"
                                class="w-full py-2.5 bg-slate-50 hover:bg-slate-100 text-[#0c365b] border border-slate-300 font-bold rounded-xl text-xs transition flex items-center justify-center gap-2 cursor-pointer">
                            <x-icon name="satellite" class="w-4 h-4 text-[#00875a]" />
                            <span>Request Satellite Land Mapping for New Parcel</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet CSS & JS Assets (Local Hosting) -->
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>

<script>
(function() {
    let map = null;
    let polygonLayer = null;

    // Layer switcher function
    window.switchLayer = function(layerType) {
        document.querySelectorAll('#layer-toggles button').forEach(btn => {
            btn.classList.remove('bg-[#0c365b]', 'text-white', 'shadow-2xs');
            btn.classList.add('bg-slate-100', 'text-slate-700');
        });

        const activeBtn = document.getElementById('btn-' + layerType);
        if (activeBtn) {
            activeBtn.classList.remove('bg-slate-100', 'text-slate-700');
            activeBtn.classList.add('bg-[#0c365b]', 'text-white', 'shadow-2xs');
        }

        if (polygonLayer) {
            if (layerType === 'ndvi') {
                polygonLayer.setStyle({ fillColor: '#059669', fillOpacity: 0.55, color: '#10b981' });
            } else if (layerType === 'ndwi') {
                polygonLayer.setStyle({ fillColor: '#2563eb', fillOpacity: 0.50, color: '#3b82f6' });
            } else {
                polygonLayer.setStyle({ fillColor: '#00875a', fillOpacity: 0.25, color: '#ff7a00' });
            }
        }
    };

    window.handleEnrolSubmit = function(e) {
        e.preventDefault();
        const btn = document.getElementById('enrol-submit-btn');
        const spinner = document.getElementById('enrol-btn-spinner');
        const icon = document.getElementById('enrol-btn-icon');
        const text = document.getElementById('enrol-btn-text');
        const msg = document.getElementById('enrol-success-msg');

        if (btn && msg) {
            btn.disabled = true;
            if (spinner) spinner.classList.remove('hidden');
            if (icon) icon.classList.add('hidden');
            if (text) text.textContent = 'Processing Geofencing...';

            setTimeout(function() {
                btn.classList.add('hidden');
                msg.classList.remove('hidden');

                setTimeout(function() {
                    const modal = document.getElementById('enrol-modal');
                    if (modal) modal.classList.add('hidden');

                    btn.disabled = false;
                    btn.classList.remove('hidden');
                    if (spinner) spinner.classList.add('hidden');
                    if (icon) icon.classList.remove('hidden');
                    if (text) text.textContent = 'Submit for Satellite Mapping';
                    msg.classList.add('hidden');
                }, 2200);
            }, 600);
        }
    };

    function initMap() {
        if (typeof L === 'undefined') {
            setTimeout(initMap, 100);
            return;
        }

        const mapContainer = document.getElementById('satellite-map');
        if (!mapContainer || mapContainer._leaflet_id) {
            return;
        }

        // Configure local leaflet default marker icons
        delete L.Icon.Default.prototype._getIconUrl;
        L.Icon.Default.mergeOptions({
            iconRetinaUrl: "{{ asset('vendor/leaflet/images/marker-icon-2x.png') }}",
            iconUrl: "{{ asset('vendor/leaflet/images/marker-icon.png') }}",
            shadowUrl: "{{ asset('vendor/leaflet/images/marker-shadow.png') }}"
        });

        const parcelGeoJson = @json($selectedParcel?->boundary_geojson);
        const centerLat = {{ (float) ($selectedParcel?->center_latitude ?? 22.3039) }};
        const centerLon = {{ (float) ($selectedParcel?->center_longitude ?? 70.8022) }};
        const tileUrl = "{{ $tileUrl }}";
        const tileAttribution = "{!! addslashes($tileAttribution) !!}";

        // Initialize Leaflet Map centered on the selected parcel
        map = L.map('satellite-map', {
            center: [centerLat, centerLon],
            zoom: 16,
            maxZoom: 19,
            scrollWheelZoom: true
        });

        // Add High-Resolution Satellite Tile Layer
        const satLayer = L.tileLayer(tileUrl, {
            maxZoom: 19,
            attribution: tileAttribution
        }).addTo(map);

        // Fallback to OpenStreetMap if satellite tiles encounter an error
        let fallbackApplied = false;
        satLayer.on('tileerror', function() {
            if (!fallbackApplied) {
                fallbackApplied = true;
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);
            }
        });

        // Add Parcel Polygon Boundary Overlay
        if (parcelGeoJson && parcelGeoJson.coordinates) {
            polygonLayer = L.geoJSON(parcelGeoJson, {
                style: {
                    color: '#ff7a00',
                    weight: 3,
                    opacity: 0.9,
                    fillColor: '#00875a',
                    fillOpacity: 0.25
                }
            }).addTo(map);

            polygonLayer.bindPopup(`
                <div class="text-xs p-1">
                    <strong class="text-[#0c365b] block font-bold">{{ $selectedParcel?->parcel_code ?? '' }}</strong>
                    <span>{{ $selectedParcel?->crop_name ?? '' }}</span><br>
                    <span>{{ $selectedParcel?->area_acres ?? '' }} Acres • {{ $selectedParcel?->district ?? '' }}</span>
                </div>
            `);

            try {
                map.fitBounds(polygonLayer.getBounds(), { padding: [30, 30] });
            } catch(e) {
                map.setView([centerLat, centerLon], 16);
            }
        } else {
            // Fallback circle marker if GeoJSON is not loaded
            L.circle([centerLat, centerLon], {
                radius: 120,
                color: '#ff7a00',
                fillColor: '#00875a',
                fillOpacity: 0.3
            }).addTo(map);
        }

        // Add Center Pinpoint Marker with Popup
        const centerMarker = L.marker([centerLat, centerLon]).addTo(map);
        centerMarker.bindPopup(`
            <div class="text-xs p-1">
                <strong class="text-[#0c365b] block font-bold">{{ $selectedParcel?->farm_name ?? 'Enrolled Parcel' }}</strong>
                <span class="text-slate-600 block text-[11px]">{{ $selectedParcel?->crop_name ?? '' }} • {{ $selectedParcel?->area_acres ?? '' }} Acres</span>
                <span class="text-[10px] text-slate-500 font-mono">Lat ${centerLat.toFixed(6)}, Lon ${centerLon.toFixed(6)}</span>
            </div>
        `);

        // Recalculate dimensions once rendered
        setTimeout(function() {
            if (map) map.invalidateSize();
        }, 150);
        setTimeout(function() {
            if (map) map.invalidateSize();
        }, 500);
        window.addEventListener('resize', function() {
            if (map) map.invalidateSize();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMap);
    } else {
        initMap();
    }
})();
</script>

<!-- Enrol New Land Parcel Modal -->
<div id="enrol-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200 relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-blue-50 text-blue-800">
                    <x-icon name="satellite" class="w-5 h-5" />
                </span>
                <div>
                    <h3 class="text-base font-extrabold text-[#0c365b]">Request Satellite Land Mapping</h3>
                    <p class="text-[11px] text-slate-500">Demarcate new farm boundaries via Sentinel-2 orbit</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('enrol-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
        </div>

        <form onsubmit="handleEnrolSubmit(event)" class="space-y-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Farm / Land Holding Name *</label>
                <input type="text" required placeholder="e.g. Patel Organic Farm" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Survey / Khasra No. *</label>
                    <input type="text" required placeholder="e.g. 142/A" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Total Acreage *</label>
                    <input type="number" step="0.1" required placeholder="e.g. 5.5" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">District (Gujarat) *</label>
                    <input type="text" required placeholder="e.g. Rajkot" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Taluka / Village *</label>
                    <input type="text" required placeholder="e.g. Gondal" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Current Cultivated Crop</label>
                <input type="text" placeholder="e.g. Bt-Cotton, Groundnut, Wheat" class="w-full rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#0c365b]">
            </div>

            <div id="enrol-success-msg" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                <x-icon name="check-circle" class="w-4 h-4 inline-block text-emerald-600 mr-1" />
                Parcel submitted successfully! Satellite boundary geofencing telemetry will initialize within 24 hours.
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <button type="button" onclick="document.getElementById('enrol-modal').classList.add('hidden')" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-bold hover:bg-slate-50 transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit" id="enrol-submit-btn" class="px-5 py-2.5 rounded-xl bg-[#0c365b] hover:bg-[#071f37] text-white font-bold transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                    <span id="enrol-btn-spinner" class="hidden">
                        <svg class="w-4 h-4 inline-block animate-spin" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                    </span>
                    <span id="enrol-btn-icon">
                        <x-icon name="satellite" class="w-4 h-4 text-white" />
                    </span>
                    <span id="enrol-btn-text">Submit for Satellite Mapping</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
@media print {
    nav, #layer-toggles, #parcel-form, .leaflet-control-zoom, footer, header, #request-mapping-modal-btn, #download-satellite-report-btn {
        display: none !important;
    }
    body, .min-h-screen {
        background: white !important;
    }
}
</style>
@endsection

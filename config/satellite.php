<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Satellite Imagery & Geospatial Radiometry Configuration
    |--------------------------------------------------------------------------
    |
    | Connects NxtPerson to Copernicus Sentinel-2 / Mapbox / ESRI satellite
    | imagery providers for land parcel boundary visualization and radiometry.
    |
    */

    'default_provider' => env('SATELLITE_PROVIDER', 'sentinel_hub'),

    'providers' => [
        'sentinel_hub' => [
            'name' => 'Copernicus Sentinel-2 (ESA)',
            'client_id' => env('SENTINEL_HUB_CLIENT_ID'),
            'client_secret' => env('SENTINEL_HUB_CLIENT_SECRET'),
            'instance_id' => env('SENTINEL_HUB_INSTANCE_ID'),
            'base_url' => 'https://services.sentinel-hub.com',
            'resolution_meters' => 10,
        ],
        'esri' => [
            'name' => 'ESRI World Imagery (High-Resolution Aerial/Satellite)',
            'tile_url' => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            'max_zoom' => 19,
            'attribution' => 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
        ],
        'osm' => [
            'name' => 'OpenStreetMap Cadastral Base',
            'tile_url' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            'max_zoom' => 19,
            'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        ],
    ],

    'layers' => [
        'true_color' => [
            'name' => 'True-Color Natural RGB (B04, B03, B02)',
            'description' => 'Visual optical 10m spatial resolution',
        ],
        'ndvi' => [
            'name' => 'Normalized Difference Vegetation Index (NDVI)',
            'description' => '(B08 - B04) / (B08 + B04) Chlorophyll biomass density',
        ],
        'ndwi' => [
            'name' => 'Normalized Difference Water Index (NDWI)',
            'description' => '(B03 - B08) / (B03 + B08) Canopy water content and moisture stress',
        ],
    ],

    'disclaimer' => 'Multispectral radiometry (NDVI/NDWI) and real-time tile feeds require active Copernicus Sentinel Hub API credentials. Ground-verified parcel boundaries and benchmark vegetation metrics are demonstrated from verified Gujarat agronomic records.',
];

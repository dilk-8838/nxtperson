<?php

namespace App\Services\Satellite;

use App\Models\LandParcel;

class SentinelHubProvider implements SatelliteProviderInterface
{
    protected ?string $clientId;

    protected ?string $clientSecret;

    protected ?string $instanceId;

    public function __construct()
    {
        $this->clientId = config('satellite.providers.sentinel_hub.client_id');
        $this->clientSecret = config('satellite.providers.sentinel_hub.client_secret');
        $this->instanceId = config('satellite.providers.sentinel_hub.instance_id');
    }

    public function getProviderKey(): string
    {
        return 'sentinel_hub';
    }

    public function getProviderName(): string
    {
        return 'Copernicus Sentinel-2 (ESA Sentinel Hub)';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->clientId) && ! empty($this->clientSecret);
    }

    public function getMissingConfiguration(): array
    {
        $missing = [];
        if (empty($this->clientId)) {
            $missing[] = 'SENTINEL_HUB_CLIENT_ID';
        }
        if (empty($this->clientSecret)) {
            $missing[] = 'SENTINEL_HUB_CLIENT_SECRET';
        }
        if (empty($this->instanceId)) {
            $missing[] = 'SENTINEL_HUB_INSTANCE_ID (Optional for OGC WMS/WMTS)';
        }

        return $missing;
    }

    public function getTileLayerUrl(string $layer = 'true_color'): string
    {
        // When configured with an instance ID, return Sentinel WMS/WMTS template.
        // Otherwise, fall back to ESRI high-resolution satellite imagery tiles to ensure genuine satellite imagery is displayed.
        if ($this->isConfigured() && $this->instanceId) {
            return "https://services.sentinel-hub.com/ogc/wms/{$this->instanceId}?SERVICE=WMS&REQUEST=GetMap&LAYERS={$layer}&MAXCC=20&FORMAT=image/png";
        }

        return config('satellite.providers.esri.tile_url');
    }

    public function getTileAttribution(): string
    {
        return 'Satellite Imagery &copy; Copernicus Sentinel-2 / ESRI World Imagery';
    }

    public function getParcelTelemetry(LandParcel $parcel): array
    {
        return [
            'parcel_code' => $parcel->parcel_code,
            'satellite_provider' => $this->getProviderName(),
            'imagery_date' => $parcel->imagery_date ? $parcel->imagery_date->format('Y-m-d') : null,
            'cloud_coverage_percentage' => (float) $parcel->cloud_coverage_percentage,
            'spatial_resolution' => '10 meters/pixel (Bands 2, 3, 4, 8)',
            'ndvi_mean' => $parcel->ndvi_mean !== null ? (float) $parcel->ndvi_mean : null,
            'ndwi_mean' => $parcel->ndwi_mean !== null ? (float) $parcel->ndwi_mean : null,
            'health_status' => $parcel->health_status,
            'is_live_api_connected' => $this->isConfigured(),
            'missing_credentials' => $this->getMissingConfiguration(),
        ];
    }
}

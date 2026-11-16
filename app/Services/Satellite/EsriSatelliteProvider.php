<?php

namespace App\Services\Satellite;

use App\Models\LandParcel;

class EsriSatelliteProvider implements SatelliteProviderInterface
{
    public function getProviderKey(): string
    {
        return 'esri';
    }

    public function getProviderName(): string
    {
        return 'ESRI World Imagery';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function getMissingConfiguration(): array
    {
        return [];
    }

    public function getTileLayerUrl(string $layer = 'true_color'): string
    {
        return config('satellite.providers.esri.tile_url');
    }

    public function getTileAttribution(): string
    {
        return config('satellite.providers.esri.attribution');
    }

    public function getParcelTelemetry(LandParcel $parcel): array
    {
        return [
            'parcel_code' => $parcel->parcel_code,
            'satellite_provider' => $this->getProviderName(),
            'imagery_date' => $parcel->imagery_date ? $parcel->imagery_date->format('Y-m-d') : null,
            'cloud_coverage_percentage' => (float) $parcel->cloud_coverage_percentage,
            'spatial_resolution' => 'Sub-meter High-Resolution Aerial/Orbital',
            'ndvi_mean' => $parcel->ndvi_mean !== null ? (float) $parcel->ndvi_mean : null,
            'ndwi_mean' => $parcel->ndwi_mean !== null ? (float) $parcel->ndwi_mean : null,
            'health_status' => $parcel->health_status,
            'is_live_api_connected' => true,
            'missing_credentials' => [],
        ];
    }
}

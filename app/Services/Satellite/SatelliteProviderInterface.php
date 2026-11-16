<?php

namespace App\Services\Satellite;

use App\Models\LandParcel;

interface SatelliteProviderInterface
{
    public function getProviderKey(): string;

    public function getProviderName(): string;

    public function isConfigured(): bool;

    /**
     * @return array<string>
     */
    public function getMissingConfiguration(): array;

    public function getTileLayerUrl(string $layer = 'true_color'): string;

    public function getTileAttribution(): string;

    /**
     * @return array<string, mixed>
     */
    public function getParcelTelemetry(LandParcel $parcel): array;
}

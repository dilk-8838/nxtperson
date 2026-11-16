<?php

namespace App\Http\Controllers;

use App\Models\LandParcel;
use App\Services\Satellite\SatelliteProviderInterface;
use App\Services\Satellite\SentinelHubProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SatelliteMappingController extends Controller
{
    protected SatelliteProviderInterface $provider;

    public function __construct()
    {
        $this->provider = new SentinelHubProvider;
    }

    /**
     * Display the dedicated satellite-based land mapping service.
     */
    public function index(Request $request)
    {
        $parcels = LandParcel::orderBy('id', 'asc')->get();

        $selectedCode = $request->query('parcel');
        $selectedParcel = $selectedCode
            ? $parcels->firstWhere('parcel_code', $selectedCode) ?? $parcels->first()
            : $parcels->first();

        $telemetry = $selectedParcel ? $this->provider->getParcelTelemetry($selectedParcel) : null;
        $isConfigured = $this->provider->isConfigured();
        $missingConfig = $this->provider->getMissingConfiguration();
        $tileUrl = $this->provider->getTileLayerUrl();
        $tileAttribution = $this->provider->getTileAttribution();

        return view('pages.satellite-mapping', compact(
            'parcels',
            'selectedParcel',
            'telemetry',
            'isConfigured',
            'missingConfig',
            'tileUrl',
            'tileAttribution'
        ));
    }

    /**
     * API endpoint returning GeoJSON & telemetry for dynamic map parcel switching.
     */
    public function parcelData(LandParcel $parcel): JsonResponse
    {
        $telemetry = $this->provider->getParcelTelemetry($parcel);

        return response()->json([
            'parcel' => $parcel,
            'telemetry' => $telemetry,
            'boundary_geojson' => $parcel->boundary_geojson,
            'center' => [
                'latitude' => (float) $parcel->center_latitude,
                'longitude' => (float) $parcel->center_longitude,
            ],
        ]);
    }
}

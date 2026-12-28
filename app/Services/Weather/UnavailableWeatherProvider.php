<?php

namespace App\Services\Weather;

use App\Models\WeatherSnapshot;

class UnavailableWeatherProvider implements WeatherServiceInterface
{
    public function getZoneWeather(string $district = 'Rajkot'): ?WeatherSnapshot
    {
        return null;
    }

    public function getSprayAdvisory(string $district = 'Rajkot'): array
    {
        return [
            'is_available' => false,
            'district' => $district,
            'status' => 'unavailable',
            'recommendation' => 'Live weather telemetry is currently unavailable.',
            'forecast' => [],
        ];
    }
}

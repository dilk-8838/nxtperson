<?php

namespace App\Services\Distributors;

class GooglePlacesDistributorProvider
{
    public function isEnabled(): bool
    {
        return (bool) config('services.google_places.enabled', false)
            && is_string(config('services.google_places.api_key'))
            && trim((string) config('services.google_places.api_key')) !== '';
    }
}

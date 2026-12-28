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

    /**
     * Optional future Google Places integration boundary.
     * Disabled by default; performs zero external API calls until owner
     * supplies credentials, billing authorization, and attribution sign-off.
     *
     * @return array{enabled: bool, status: string, attribution: string|null, results: array<int, array<string, mixed>>}
     */
    public function searchPublicListings(string $query, ?string $region = null): array
    {
        if (! $this->isEnabled()) {
            return [
                'enabled' => false,
                'status' => 'disabled',
                'attribution' => null,
                'results' => [],
            ];
        }

        // External HTTP integration intentionally deferred until API credentials & legal review are authorized.
        return [
            'enabled' => true,
            'status' => 'not_configured',
            'attribution' => 'Powered by Google (attribution required when activated)',
            'results' => [],
        ];
    }
}

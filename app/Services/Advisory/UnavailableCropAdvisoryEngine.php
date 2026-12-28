<?php

namespace App\Services\Advisory;

class UnavailableCropAdvisoryEngine implements CropAdvisoryEngineInterface
{
    public function diagnose(string $cropSlug, string $symptomKey, ?string $photoPath = null): array
    {
        return [
            'is_available' => false,
            'title' => null,
            'description' => 'Automated AI crop diagnostics are currently unavailable in production. Your case has been queued for agronomist review.',
            'solution' => null,
            'confidence' => null,
            'is_demonstration' => false,
        ];
    }

    public function getRules(): array
    {
        return [];
    }
}

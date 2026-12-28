<?php

namespace App\Services\Grading;

use App\Models\ProduceLot;

class UnavailableProduceGradingProvider implements ProduceGradingServiceInterface
{
    public function assess(ProduceLot $lot, array $imagePaths = []): array
    {
        return [
            'is_available' => false,
            'grade' => null,
            'observed_defects' => [],
            'assessment_explanation' => 'Automated produce grading is currently unavailable. Physical warehouse QA inspection is required.',
            'confidence_score' => null,
            'manual_verification_required' => true,
            'grading_method' => 'unavailable',
            'engine_version' => 'unavailable',
            'assessment_date' => now()->toDateTimeString(),
            'is_demonstration' => false,
        ];
    }

    public function getCropStandards(string $cropSlug): array
    {
        return [];
    }
}

<?php

namespace App\Services\Pricing;

use App\Models\ProduceLot;

class UnavailableProducePricingProvider implements ProducePricingServiceInterface
{
    public function calculateIndicativePrice(ProduceLot $lot, ?string $grade = null): array
    {
        return [
            'is_available' => false,
            'indicative_price_per_kg' => null,
            'indicative_price_range' => null,
            'min_price_per_kg' => null,
            'max_price_per_kg' => null,
            'estimated_lot_valuation' => null,
            'benchmark_mandi_yard' => null,
            'benchmark_modal_price_qtl' => null,
            'grade_multiplier' => null,
            'data_source' => 'unavailable',
            'calculation_explanation' => 'Live APMC market benchmark pricing is currently unavailable.',
            'is_provisional' => true,
        ];
    }
}

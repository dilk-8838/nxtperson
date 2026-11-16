<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CropGuide extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_slug',
        'soil_en',
        'soil_hi',
        'soil_gu',
        'climate_en',
        'climate_hi',
        'climate_gu',
        'sowing_en',
        'sowing_hi',
        'sowing_gu',
        'irrigation_en',
        'irrigation_hi',
        'irrigation_gu',
        'fertilizer_en',
        'fertilizer_hi',
        'fertilizer_gu',
        'pests_en',
        'pests_hi',
        'pests_gu',
        'diseases_en',
        'diseases_hi',
        'diseases_gu',
        'harvesting_en',
        'harvesting_hi',
        'harvesting_gu',
        'storage_en',
        'storage_hi',
        'storage_gu',
    ];

    /**
     * Associated crop record.
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class, 'crop_slug', 'slug');
    }

    /**
     * Get a localized section content.
     */
    public function getLocalizedSection(string $section): ?string
    {
        $locale = app()->getLocale();
        $localizedField = "{$section}_{$locale}";
        $fallbackField = "{$section}_en";

        return $this->getAttribute($localizedField) ?: $this->getAttribute($fallbackField);
    }
}

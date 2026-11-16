<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CropVideo extends Model
{
    use HasFactory;

    protected $fillable = [
        'crop_slug',
        'title_en',
        'title_hi',
        'title_gu',
        'description_en',
        'description_hi',
        'description_gu',
        'video_url',
        'duration',
        'thumbnail_url',
        'source',
    ];

    /**
     * Associated crop record.
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class, 'crop_slug', 'slug');
    }

    /**
     * Get localized title based on active application locale.
     */
    public function getLocalizedTitleAttribute(): string
    {
        $locale = app()->getLocale();

        return match ($locale) {
            'gu' => $this->title_gu ?: $this->title_en,
            'hi' => $this->title_hi ?: $this->title_en,
            default => $this->title_en,
        };
    }

    /**
     * Get localized description based on active application locale.
     */
    public function getLocalizedDescriptionAttribute(): ?string
    {
        $locale = app()->getLocale();

        return match ($locale) {
            'gu' => $this->description_gu ?: $this->description_en,
            'hi' => $this->description_hi ?: $this->description_en,
            default => $this->description_en,
        };
    }
}

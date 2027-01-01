<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'en_name',
        'hi_name',
        'gu_name',
        'botanical_name',
        'category',
        'season',
        'icon',
        'badge',
        'optimal_temp',
        'pests',
        'mandi_price',
        'mandi_trend',
        'mandi_yard',
        'description',
        'is_active',
        'image_path',
        'price_updated_at',
    ];

    /** Units a price can be given in, as shown on the website. */
    public const PRICE_UNITS = ['Qtl' => 'quintal (100 kg)', '20 kg' => '20 kg (maund)', 'kg' => 'kilogram', 'Ton' => 'tonne'];

    protected function casts(): array
    {
        return [
            'pests' => 'array',
            'is_active' => 'boolean',
            'price_updated_at' => 'datetime',
        ];
    }

    /**
     * Get sanitized icon name.
     */
    public function getIconAttribute(?string $value): string
    {
        if (empty($value) || preg_match('/[^\x20-\x7E]/', $value)) {
            return 'crop';
        }

        return $value;
    }

    /**
     * The uploaded photo, else the photo shipped with the website, else a general field photo.
     */
    public function imageUrl(): string
    {
        $shipped = "images/crops/{$this->slug}.jpg";

        return asset($this->image_path ?: (is_file(public_path($shipped)) ? $shipped : 'images/generated/hero-agriculture.webp'));
    }

    public static function imageUrlFor(string $slug): string
    {
        return (self::where('slug', $slug)->first() ?? new self(['slug' => $slug]))->imageUrl();
    }

    /**
     * Split the stored price, for example "₹7,150 / Qtl", into an amount and a unit for the form.
     *
     * @return array{amount: ?float, unit: string}
     */
    public function priceParts(): array
    {
        return preg_match('#^₹([\d,]+(?:\.\d+)?) / (.+)$#u', (string) $this->mandi_price, $m)
            ? ['amount' => (float) str_replace(',', '', $m[1]), 'unit' => $m[2]]
            : ['amount' => null, 'unit' => 'Qtl'];
    }

    /**
     * Set the market price and work out the change from the last one. A different unit starts a new comparison.
     */
    public function setPrice(float $amount, string $unit): void
    {
        $previous = $this->priceParts();
        $change = $previous['amount'] > 0 && $previous['unit'] === $unit ? ($amount / $previous['amount'] - 1) * 100 : null;

        $this->mandi_price = '₹'.rtrim(rtrim(number_format($amount, 2), '0'), '.').' / '.$unit;
        $this->mandi_trend = $change === null ? null : sprintf('%+.1f%%', $change);
        $this->price_updated_at = now();
    }

    /**
     * Get localized crop name.
     */
    public function getLocalizedNameAttribute(): string
    {
        $locale = app()->getLocale();

        return match ($locale) {
            'gu' => $this->gu_name,
            'hi' => $this->hi_name,
            default => $this->en_name,
        };
    }
}

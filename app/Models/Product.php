<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'manufacturer_id',
        'supplier_organization_id',
        'category_slug',
        'hsn_code',
        'gst_rate_bps',
        'name',
        'brand_name',
        'slug',
        'active_ingredient',
        'package_size',
        'unit',
        'unit_price',
        'min_order_quantity',
        'stock_quantity',
        'price_guide',
        'description',
        'specifications',
        'usage_instructions',
        'safety_guidelines',
        'target_crops',
        'image_url',
        'is_featured',
        'is_active',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'target_crops' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'unit_price' => 'decimal:2',
            'gst_rate_bps' => 'integer',
            'min_order_quantity' => 'decimal:2',
            'stock_quantity' => 'decimal:2',
        ];
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function supplierOrganization(): BelongsTo
    {
        return $this->belongsTo(SupplierOrganization::class, 'supplier_organization_id');
    }

    /**
     * Resolve authoritative persisted unit price only (OD-FIN-001, F1A-REV-002).
     * Never invent a fallback price, derive a price from price_guide, or silently round
     * invalid precision (e.g. 0.005, 10.015) into a binding price.
     */
    public function getUnitPriceAttribute($val): ?string
    {
        if ($val === null || $val === '' || is_bool($val)) {
            return null;
        }

        if (is_float($val) && ! is_finite($val)) {
            return null;
        }

        if (! is_int($val) && ! is_float($val) && ! is_string($val)) {
            return null;
        }

        $raw = is_string($val) ? trim($val) : (string) $val;
        if ($raw === '' || ! preg_match('/^\d+(?:\.(\d+))?$/', $raw, $m)) {
            return null;
        }

        $fraction = $m[1] ?? '';
        if (strlen($fraction) > 2 && rtrim(substr($fraction, 2), '0') !== '') {
            return null;
        }

        [$intPart] = explode('.', $raw);
        $paiseStr = str_pad(substr($fraction, 0, 2), 2, '0', STR_PAD_RIGHT);
        $normalizedInt = ltrim($intPart, '0');
        if ($normalizedInt === '') {
            $normalizedInt = '0';
        }

        if ($normalizedInt === '0' && $paiseStr === '00') {
            return null;
        }

        return "{$normalizedInt}.{$paiseStr}";
    }

    /**
     * Determine whether this product has a valid positive authoritative unit price.
     */
    public function hasAuthoritativePrice(): bool
    {
        return $this->unit_price !== null;
    }

    /**
     * Return authoritative unit price in integer paise without floating-point math (OD-FIN-003).
     */
    public function unitPricePaise(): ?int
    {
        $price = $this->unit_price;
        if ($price === null) {
            return null;
        }

        [$intPart, $paisePart] = explode('.', $price);

        return ((int) $intPart * 100) + (int) $paisePart;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_slug', 'slug');
    }

    public function distributors(): BelongsToMany
    {
        return $this->belongsToMany(Distributor::class, 'distributor_product')
            ->withPivot('in_stock')
            ->withTimestamps();
    }

    /**
     * Smallest whole-unit quantity the supplier accepts in one order line.
     */
    public function minimumOrderUnits(): int
    {
        return max(1, (int) ceil((float) ($this->min_order_quantity ?? 1)));
    }

    public function isAvailable(): bool
    {
        return ($this->is_active ?? true) && ($this->is_available ?? true) && ($this->stock_quantity > 0);
    }

    public function ratings(): MorphMany
    {
        return $this->morphMany(Rating::class, 'target');
    }
}

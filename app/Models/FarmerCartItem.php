<?php

namespace App\Models;

use App\Services\GstService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class FarmerCartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'quantity',
        'unit_price_snapshot_paise',
        'price_snapshotted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_snapshot_paise' => 'integer',
            'price_snapshotted_at' => 'datetime',
        ];
    }

    /**
     * User owning the cart item.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Selected agricultural input product.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Calculate line item subtotal when the product has an authoritative price.
     */
    public function getSubtotalAttribute(): ?float
    {
        if (! $this->product || ! $this->product->hasAuthoritativePrice()) {
            return null;
        }

        return (float) $this->product->unit_price * $this->quantity;
    }

    /**
     * Compare snapshotted integer paise against current authoritative product price (OD-FIN-003/004).
     */
    public function priceChangeStatus(): string
    {
        if (! $this->product) {
            return 'missing_product';
        }

        $currentPaise = $this->product->unitPricePaise();
        if ($currentPaise === null) {
            return 'price_unavailable';
        }

        if ($this->unit_price_snapshot_paise === null) {
            return 'missing_snapshot';
        }

        if ($currentPaise > $this->unit_price_snapshot_paise) {
            return 'increased';
        }

        if ($currentPaise < $this->unit_price_snapshot_paise) {
            return 'decreased';
        }

        return 'unchanged';
    }

    /**
     * Whether this cart item requires explicit buyer reconfirmation prior to checkout.
     */
    public function requiresReconfirmation(): bool
    {
        return in_array($this->priceChangeStatus(), ['missing_snapshot', 'increased', 'decreased'], true);
    }

    /**
     * Compute a deterministic server-side confirmation token bound to the exact cart and live prices.
     *
     * @param  Collection<int, FarmerCartItem>  $cartItems
     */
    public static function computeCartConfirmationToken(Collection $cartItems): string
    {
        $rows = $cartItems->sortBy('id')->map(static function (self $item): array {
            return [
                'id' => (int) $item->id,
                'user_id' => (int) $item->user_id,
                'product_id' => (int) $item->product_id,
                'quantity' => (int) $item->quantity,
                'snapshot_paise' => $item->unit_price_snapshot_paise,
                'current_paise' => $item->product?->unitPricePaise(),
                'gst_rate_bps' => $item->product ? (app(GstService::class)->classify($item->product)['rate_bps'] ?? null) : null,
            ];
        })->values()->all();

        return hash('sha256', (string) json_encode($rows, JSON_THROW_ON_ERROR));
    }
}

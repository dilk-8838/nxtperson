<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProduceReservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_number',
        'produce_lot_id',
        'buyer_id',
        'quantity_kg',
        'accepted_quantity_kg',
        'rejected_quantity_kg',
        'quarantined_quantity_kg',
        'price_per_kg',
        'total_price',
        'status',
        'fulfilled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_kg' => 'decimal:2',
            'accepted_quantity_kg' => 'decimal:2',
            'rejected_quantity_kg' => 'decimal:2',
            'quarantined_quantity_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'total_price' => 'decimal:2',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(ProduceLot::class, 'produce_lot_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'requested' => 'bg-amber-100 text-amber-800 border-amber-300',
            'confirmed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'fulfilled' => 'bg-blue-100 text-blue-800 border-blue-300',
            'cancelled' => 'bg-red-100 text-red-800 border-red-300',
            default => 'bg-stone-100 text-stone-800 border-stone-300',
        };
    }

    public function ratings(): MorphMany
    {
        return $this->morphMany(Rating::class, 'transaction');
    }

    public function deliveryEvidences(): MorphMany
    {
        return $this->morphMany(DeliveryEvidence::class, 'transaction');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(ProduceReservationVerification::class, 'produce_reservation_id');
    }

    /**
     * Ratings are strictly allowed only after the reservation has been physically fulfilled.
     */
    public function isCompletedForRating(): bool
    {
        return $this->status === 'fulfilled';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduceReservationVerification extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const OUTCOME_ACCEPTED = 'accepted';

    public const OUTCOME_PARTIALLY_ACCEPTED = 'partially_accepted';

    public const OUTCOME_REJECTED = 'rejected';

    public const OUTCOME_QUARANTINED = 'quarantined';

    protected $fillable = [
        'produce_reservation_id',
        'delivery_evidence_id',
        'submitted_by',
        'verified_by',
        'idempotency_key',
        'accepted_quantity_kg',
        'rejected_quantity_kg',
        'quarantined_quantity_kg',
        'verification_outcome',
        'notes',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'accepted_quantity_kg' => 'decimal:2',
            'rejected_quantity_kg' => 'decimal:2',
            'quarantined_quantity_kg' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(ProduceReservation::class, 'produce_reservation_id');
    }

    public function deliveryEvidence(): BelongsTo
    {
        return $this->belongsTo(DeliveryEvidence::class, 'delivery_evidence_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

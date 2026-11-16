<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatingDispute extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_UNDER_INVESTIGATION = 'under_investigation';

    public const STATUS_RESOLVED_REVIEWER = 'resolved_reviewer';

    public const STATUS_RESOLVED_SELLER = 'resolved_seller';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'rating_id',
        'initiated_by',
        'reason',
        'description',
        'status',
        'counter_evidence_path',
        'resolution_notes',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function rating(): BelongsTo
    {
        return $this->belongsTo(Rating::class, 'rating_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getCounterEvidenceUrlAttribute(): ?string
    {
        if (! $this->counter_evidence_path) {
            return null;
        }

        return route('ratings.counter-evidence.show', $this->id);
    }
}

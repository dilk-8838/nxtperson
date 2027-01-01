<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnSupersessionRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending_approval';

    public const STATUS_EXECUTED = 'executed';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'request_number',
        'original_grn_id',
        'replacement_grn_id',
        'status',
        'reason',
        'requested_by',
        'requested_at',
        'reviewed_by',
        'reviewed_at',
        'decision_notes',
        'grn_supersession_id',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function originalGrn(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'original_grn_id');
    }

    public function replacementGrn(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'replacement_grn_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function supersession(): BelongsTo
    {
        return $this->belongsTo(GrnSupersession::class, 'grn_supersession_id');
    }
}

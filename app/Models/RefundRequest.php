<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXECUTED = 'executed';

    public const TIER_ORDINARY = 'ordinary';

    public const TIER_HIGH_VALUE = 'high_value';

    protected $fillable = [
        'request_number',
        'idempotency_key',
        'idempotency_payload_hash',
        'commercial_payment_id',
        'transaction_type',
        'amount_paise',
        'reason',
        'evidence_path',
        'status',
        'approval_tier',
        'initiated_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'executed_by',
        'executed_at',
        'executed_payment_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    public function commercialPayment(): BelongsTo
    {
        return $this->belongsTo(CommercialPayment::class, 'commercial_payment_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function executedPayment(): BelongsTo
    {
        return $this->belongsTo(CommercialPayment::class, 'executed_payment_id');
    }
}

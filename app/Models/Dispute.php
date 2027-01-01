<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispute extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_ESCALATED = 'escalated';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const SETTLEMENT_PENDING_NOTE = 'awaiting independent approval, not yet applied to the invoice.';

    public const SETTLEMENT_APPLIED_NOTE = 'independently approved and applied to the invoice.';

    public const SETTLEMENT_APPLIED_ALONE_NOTE = 'approved by the main admin alone and applied to the invoice.';

    public const SLA_DAYS_BY_LEVEL = [
        1 => 2, // Level 1: Operational negotiation (2 business days)
        2 => 3, // Level 2: Organization-level escalation (3 business days)
        3 => 5, // Level 3: NxtPerson mediation (5 business days)
    ];

    protected $fillable = [
        'dispute_number',
        'purchase_order_id',
        'goods_receipt_note_id',
        'raised_by',
        'current_level',
        'category',
        'status',
        'claimed_amount_paise',
        'proposed_amount_paise',
        'proposed_by',
        'proposed_side',
        'buyer_consented_by',
        'buyer_consented_at',
        'seller_consented_by',
        'seller_consented_at',
        'resolved_amount_paise',
        'sla_due_at',
        'resolution_summary',
        'financial_consequence',
        'inventory_consequence',
        'resolved_by',
        'resolved_at',
        'applied_adjustment_id',
        'applied_refund_id',
    ];

    protected function casts(): array
    {
        return [
            'current_level' => 'integer',
            'claimed_amount_paise' => 'integer',
            'proposed_amount_paise' => 'integer',
            'resolved_amount_paise' => 'integer',
            'sla_due_at' => 'datetime',
            'buyer_consented_at' => 'datetime',
            'seller_consented_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }

    public function appliedAdjustment(): BelongsTo
    {
        return $this->belongsTo(InvoiceAdjustment::class, 'applied_adjustment_id');
    }

    public function appliedRefund(): BelongsTo
    {
        return $this->belongsTo(CommercialPayment::class, 'applied_refund_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(DisputeEvidence::class, 'dispute_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DisputeResolutionLog::class, 'dispute_id')->orderBy('id');
    }
}

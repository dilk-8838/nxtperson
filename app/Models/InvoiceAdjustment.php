<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceAdjustment extends Model
{
    use HasFactory;

    public const TYPE_TYPOGRAPHICAL = 'typographical_correction';

    public const TYPE_CALCULATION = 'calculation_correction';

    public const TYPE_CREDIT_NOTE = 'credit_note';

    public const TYPE_DEBIT_NOTE = 'debit_note';

    public const TYPE_QUALITY_DEDUCTION = 'quality_deduction';

    public const TYPE_SHORTAGE_DEDUCTION = 'shortage_deduction';

    public const TYPE_WRITE_OFF = 'write_off';

    public const TYPE_PRICING_CORRECTION = 'pricing_correction';

    public const TYPE_TAX_ADJUSTMENT = 'tax_adjustment';

    public const ALL_TYPES = [
        self::TYPE_TYPOGRAPHICAL,
        self::TYPE_CALCULATION,
        self::TYPE_TAX_ADJUSTMENT,
        self::TYPE_QUALITY_DEDUCTION,
        self::TYPE_SHORTAGE_DEDUCTION,
        self::TYPE_CREDIT_NOTE,
        self::TYPE_DEBIT_NOTE,
        self::TYPE_WRITE_OFF,
        self::TYPE_PRICING_CORRECTION,
    ];

    public const BILATERAL_TYPES = [
        self::TYPE_TAX_ADJUSTMENT,
        self::TYPE_QUALITY_DEDUCTION,
        self::TYPE_SHORTAGE_DEDUCTION,
        self::TYPE_CREDIT_NOTE,
        self::TYPE_DEBIT_NOTE,
        self::TYPE_PRICING_CORRECTION,
    ];

    public const REDUCING_TYPES = [
        self::TYPE_CREDIT_NOTE,
        self::TYPE_QUALITY_DEDUCTION,
        self::TYPE_SHORTAGE_DEDUCTION,
        self::TYPE_WRITE_OFF,
    ];

    public const EFFECT_INCREASE = 'increase';

    public const EFFECT_DECREASE = 'decrease';

    /**
     * Corrections that can raise or lower an invoice, so the issuer must state which.
     */
    public const DIRECTIONAL_TYPES = [
        self::TYPE_CALCULATION,
        self::TYPE_PRICING_CORRECTION,
        self::TYPE_TAX_ADJUSTMENT,
    ];

    public const ZERO_IMPACT_TYPES = [
        self::TYPE_TYPOGRAPHICAL,
    ];

    protected $fillable = [
        'adjustment_number',
        'invoice_id',
        'goods_receipt_note_id',
        'adjustment_type',
        'amount_paise',
        'effect',
        'reason',
        'evidence_path',
        'ca_sop_approved',
        'status',
        'issued_by',
        'issuer_side',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer',
            'ca_sop_approved' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * Impact on the invoice total in paise. Corrections recorded before the effect column existed remain increases.
     */
    public function signedPaise(): int
    {
        if (in_array($this->adjustment_type, self::ZERO_IMPACT_TYPES, true)) {
            return 0;
        }

        $reduces = in_array($this->adjustment_type, self::REDUCING_TYPES, true)
            || (in_array($this->adjustment_type, self::DIRECTIONAL_TYPES, true) && $this->effect === self::EFFECT_DECREASE);

        return $reduces ? -$this->amount_paise : $this->amount_paise;
    }

    /**
     * Whether this is the credit note of a dispute that an administrator mediated.
     */
    public function isAdminMediatedSettlement(): bool
    {
        return $this->issuer_side === 'admin'
            && Dispute::where('applied_adjustment_id', $this->id)->exists();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }
}

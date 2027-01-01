<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialPayment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending_verification';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const METHOD_NEFT = 'bank_transfer_neft';

    public const METHOD_RTGS = 'rtgs';

    public const METHOD_ESCROW = 'escrow_deposit';

    public const METHOD_CHALLAN = 'apmc_challan';

    public const METHOD_UPI = 'upi_reference';

    public const METHOD_CHEQUE = 'cheque';

    public const METHOD_CASH = 'offline_cash';

    protected $fillable = [
        'payment_number',
        'transaction_type',
        'is_advance',
        'invoice_id',
        'purchase_order_id',
        'parent_payment_id',
        'payer_user_id',
        'recipient_user_id',
        'amount',
        'payment_method',
        'transaction_reference',
        'payment_date',
        'proof_document_path',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class)->latest('id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_PENDING => 'bg-amber-100 text-amber-800 border-amber-300',
            self::STATUS_REJECTED => 'bg-rose-100 text-rose-800 border-rose-300',
            default => 'bg-stone-100 text-stone-700 border-stone-200',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'Verified & Settled',
            self::STATUS_PENDING => 'Pending Verification',
            self::STATUS_REJECTED => 'Payment Rejected',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getMethodLabel(): string
    {
        return match ($this->payment_method) {
            self::METHOD_NEFT => 'Bank Transfer (NEFT)',
            self::METHOD_RTGS => 'RTGS Settlement',
            self::METHOD_ESCROW => 'Escrow Trade Deposit',
            self::METHOD_CHALLAN => 'APMC Mandi Challan / Receipt',
            self::METHOD_UPI => 'UPI Reference',
            self::METHOD_CHEQUE => 'Commercial Cheque',
            self::METHOD_CASH => 'Cash on Verified Delivery',
            default => str_replace('_', ' ', ucfirst($this->payment_method)),
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PAID = 'paid';

    public const STATUS_PARTIALLY_PAID = 'partially_paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_OVERDUE = 'overdue';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PENDING = 'payment_pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'invoice_number',
        'purchase_order_id',
        'buyer_id',
        'seller_user_id',
        'seller_type',
        'supplier_organization_id',
        'fpo_organization_id',
        'item_description',
        'quantity',
        'unit',
        'unit_price',
        'subtotal',
        'tax_rate_percent',
        'tax_amount',
        'additional_charges',
        'total_amount',
        'status',
        'payment_status',
        'issue_date',
        'due_date',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_rate_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function supplierOrganization(): BelongsTo
    {
        return $this->belongsTo(SupplierOrganization::class);
    }

    public function fpoOrganization(): BelongsTo
    {
        return $this->belongsTo(FpoOrganization::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CommercialPayment::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID || $this->payment_status === self::PAYMENT_PAID;
    }

    public function getSellerDisplayName(): string
    {
        if ($this->seller_type === 'supplier' && $this->supplierOrganization) {
            return $this->supplierOrganization->name;
        }

        if ($this->seller_type === 'fpo' && $this->fpoOrganization) {
            return $this->fpoOrganization->name;
        }

        return $this->sellerUser?->name ?? 'Verified Farmer / Producer';
    }

    public const MAX_MONETARY_PAISE = 999999999999; // 9,999,999,999.99 (DECIMAL 12,2 maximum)

    public static function parseMoneyToPaise(mixed $amount): ?int
    {
        if (! is_string($amount) && ! is_numeric($amount)) {
            return null;
        }

        $str = trim((string) $amount);

        // Strict positive monetary representation: 1-10 integer digits, optional dot with 1 or 2 fractional digits
        // Maximum 10 integer digits corresponds to DECIMAL(12,2) limit of 9,999,999,999.99
        if (! preg_match('/^(0|[1-9]\d{0,9})(\.(\d{1,2}))?$/', $str, $matches)) {
            return null;
        }

        $integerPart = $matches[1];
        $fractionalPart = $matches[3] ?? '';

        $fractionalPadded = str_pad($fractionalPart, 2, '0', STR_PAD_RIGHT);
        $paise = (int) ($integerPart.$fractionalPadded);

        if ($paise > self::MAX_MONETARY_PAISE) {
            return null;
        }

        return $paise;
    }

    public function totalAmountPaise(): int
    {
        try {
            $amountStr = (string) $this->total_amount;
            $paise = self::parseMoneyToPaise($amountStr);
        } catch (\Throwable $e) {
            throw new \UnexpectedValueException(
                "Invoice #{$this->invoice_number} has an invalid or malformed total amount.",
                previous: $e
            );
        }

        if ($paise === null) {
            throw new \UnexpectedValueException(
                "Invoice #{$this->invoice_number} has an invalid or malformed total amount."
            );
        }

        return $paise;
    }

    public function totalVerifiedPaidPaise(): int
    {
        $verifiedPayments = $this->payments()
            ->where('status', CommercialPayment::STATUS_VERIFIED)
            ->get(['id', 'payment_number', 'amount']);

        $paidPaise = 0;
        foreach ($verifiedPayments as $payment) {
            try {
                $amountStr = (string) $payment->amount;
                $amountPaise = self::parseMoneyToPaise($amountStr);
            } catch (\Throwable $e) {
                throw new \UnexpectedValueException(
                    "Verified payment #{$payment->payment_number} on Invoice #{$this->invoice_number} has an invalid or malformed payment amount.",
                    previous: $e
                );
            }

            if ($amountPaise === null) {
                throw new \UnexpectedValueException(
                    "Verified payment #{$payment->payment_number} on Invoice #{$this->invoice_number} has an invalid or malformed payment amount."
                );
            }

            if ($amountPaise > 0) {
                if ($paidPaise > PHP_INT_MAX - $amountPaise) {
                    throw new \OverflowException('Total verified payments exceed integer representation limit.');
                }
                $paidPaise += $amountPaise;
            }
        }

        return $paidPaise;
    }

    public function balanceDuePaise(): int
    {
        return max(0, $this->totalAmountPaise() - $this->totalVerifiedPaidPaise());
    }

    public function totalVerifiedPaid(): float
    {
        return round($this->totalVerifiedPaidPaise() / 100, 2);
    }

    public function balanceDue(): float
    {
        return round($this->balanceDuePaise() / 100, 2);
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_PARTIALLY_PAID => 'bg-amber-100 text-amber-800 border-amber-300',
            self::STATUS_ISSUED => 'bg-blue-100 text-blue-800 border-blue-300',
            self::STATUS_CANCELLED => 'bg-stone-100 text-stone-600 border-stone-300',
            self::STATUS_OVERDUE => 'bg-rose-100 text-rose-800 border-rose-300',
            default => 'bg-stone-100 text-stone-700 border-stone-200',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ISSUED => 'Issued & Awaiting Payment',
            self::STATUS_PAID => 'Fully Paid',
            self::STATUS_PARTIALLY_PAID => 'Partially Paid',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_OVERDUE => 'Payment Overdue',
            default => ucfirst($this->status),
        };
    }
}

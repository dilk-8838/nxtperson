<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PurchaseOrder extends Model
{
    use HasFactory;

    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY_FOR_DISPATCH = 'ready_for_dispatch';

    public const STATUS_DISPATCHED = 'dispatched';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PENDING = 'payment_pending';

    public const PAYMENT_ESCROW_HELD = 'escrow_held';

    public const PAYMENT_PAID_OFFLINE = 'paid_offline';

    public const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'po_number',
        'quotation_id',
        'rfq_id',
        'produce_reservation_id',
        'buyer_id',
        'buyer_organization_id',
        'seller_user_id',
        'seller_type',
        'supplier_organization_id',
        'fpo_organization_id',
        'warehouse_id',
        'dispatch_warehouse_id',
        'quality_spec_id',
        'quality_spec_snapshot',
        'conversion_rules_snapshot',
        'item_type',
        'produce_lot_id',
        'product_id',
        'fpo_collective_listing_id',
        'item_description',
        'quantity',
        'dispatched_quantity',
        'unit',
        'unit_price',
        'subtotal',
        'additional_charges',
        'tax_amount',
        'hsn_code',
        'gst_rate_bps',
        'gst_supply_type',
        'total_amount',
        'delivery_address',
        'delivery_district',
        'estimated_delivery_date',
        'actual_delivery_date',
        'seller_accepted_at',
        'seller_rejected_at',
        'seller_rejection_reason',
        'expires_at',
        'reminder_sent_at',
        'status',
        'payment_status',
        'payment_terms',
        'advance_percentage',
        'cancellation_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'dispatched_quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'gst_rate_bps' => 'integer',
            'total_amount' => 'decimal:2',
            'advance_percentage' => 'decimal:2',
            'quality_spec_snapshot' => 'array',
            'conversion_rules_snapshot' => 'array',
            'estimated_delivery_date' => 'date',
            'actual_delivery_date' => 'date',
            'seller_accepted_at' => 'datetime',
            'seller_rejected_at' => 'datetime',
            'expires_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function buyerOrganization(): BelongsTo
    {
        return $this->belongsTo(BuyerOrganization::class, 'buyer_organization_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function qualitySpec(): BelongsTo
    {
        return $this->belongsTo(CommodityQualitySpec::class, 'quality_spec_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseOrderReturn::class, 'purchase_order_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'purchase_order_id');
    }

    public function goodsReceiptNotes(): HasMany
    {
        return $this->hasMany(GoodsReceiptNote::class, 'purchase_order_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function sellerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class, 'rfq_id');
    }

    public function produceReservation(): BelongsTo
    {
        return $this->belongsTo(ProduceReservation::class, 'produce_reservation_id');
    }

    public function supplierOrganization(): BelongsTo
    {
        return $this->belongsTo(SupplierOrganization::class, 'supplier_organization_id');
    }

    public function fpoOrganization(): BelongsTo
    {
        return $this->belongsTo(FpoOrganization::class, 'fpo_organization_id');
    }

    public function dispatchWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'dispatch_warehouse_id');
    }

    public function produceLot(): BelongsTo
    {
        return $this->belongsTo(ProduceLot::class, 'produce_lot_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function collectiveListing(): BelongsTo
    {
        return $this->belongsTo(FpoCollectiveListing::class, 'fpo_collective_listing_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(PurchaseOrderStatusLog::class, 'purchase_order_id')->orderBy('created_at', 'asc');
    }

    public function getSellerDisplayName(): string
    {
        if ($this->seller_type === 'supplier' && $this->supplierOrganization) {
            return $this->supplierOrganization->name;
        }

        if ($this->seller_type === 'fpo' && $this->fpoOrganization) {
            return $this->fpoOrganization->name;
        }

        return $this->sellerUser?->name ?? 'Direct Producer';
    }

    public function getOrderNumberAttribute(): string
    {
        return $this->po_number;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING_CONFIRMATION, self::STATUS_CONFIRMED]);
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_CONFIRMATION => 'bg-amber-100 text-amber-800 border-amber-300 font-bold',
            self::STATUS_CONFIRMED => 'bg-blue-100 text-blue-800 border-blue-300 font-bold',
            self::STATUS_PROCESSING => 'bg-indigo-100 text-indigo-800 border-indigo-300 font-bold',
            self::STATUS_READY_FOR_DISPATCH => 'bg-teal-100 text-teal-800 border-teal-300 font-bold',
            self::STATUS_DISPATCHED => 'bg-cyan-100 text-cyan-800 border-cyan-300 font-bold',
            self::STATUS_DELIVERED => 'bg-emerald-100 text-emerald-800 border-emerald-300 font-bold',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-800 border-red-300',
            self::STATUS_REJECTED => 'bg-rose-100 text-rose-800 border-rose-300',
            self::STATUS_EXPIRED => 'bg-stone-200 text-stone-700 border-stone-300',
            default => 'bg-slate-100 text-slate-800 border-slate-300',
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_CONFIRMATION => 'Pending Confirmation',
            self::STATUS_CONFIRMED => 'Order Confirmed',
            self::STATUS_PROCESSING => 'Processing & Packaging',
            self::STATUS_READY_FOR_DISPATCH => 'Ready for Dispatch',
            self::STATUS_DISPATCHED => 'In Transit / Dispatched',
            self::STATUS_DELIVERED => 'Delivered & Completed',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_REJECTED => 'Rejected by Seller',
            self::STATUS_EXPIRED => 'Expired (SLA Timeout)',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getPaymentStatusBadgeClass(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_UNPAID => 'bg-red-50 text-red-700 border-red-200',
            self::PAYMENT_PENDING => 'bg-amber-50 text-amber-700 border-amber-200',
            self::PAYMENT_ESCROW_HELD => 'bg-blue-50 text-blue-700 border-blue-200 font-semibold',
            self::PAYMENT_PAID_OFFLINE => 'bg-emerald-100 text-emerald-800 border-emerald-300 font-bold',
            self::PAYMENT_REFUNDED => 'bg-purple-50 text-purple-700 border-purple-200',
            default => 'bg-slate-50 text-slate-700 border-slate-200',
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

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function latestInvoice(): ?Invoice
    {
        return $this->invoices()->latest('id')->first();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CommercialPayment::class);
    }

    /**
     * Checks if order qualifies as a completed/eligible transaction for ratings.
     * Ratings are strictly restricted to physically delivered transactions.
     */
    public function isCompletedForRating(): bool
    {
        return $this->status === self::STATUS_DELIVERED;
    }
}

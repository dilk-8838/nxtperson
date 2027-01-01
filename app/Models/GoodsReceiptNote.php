<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GoodsReceiptNote extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINALIZED = 'finalized';

    public const STATUS_SUPERSEDED = 'superseded';

    public const COMMERCIAL_PENDING = 'pending';

    public const COMMERCIAL_ACCEPTED = 'accepted';

    public const COMMERCIAL_DISPUTED = 'disputed';

    protected $attributes = [
        'is_initial' => true,
        'status' => self::STATUS_DRAFT,
        'commercial_status' => self::COMMERCIAL_PENDING,
    ];

    protected $fillable = [
        'grn_number',
        'purchase_order_id',
        'shipment_id',
        'warehouse_id',
        'is_initial',
        'status',
        'commercial_status',
        'grn_hash',
        'finalized_at',
        'finalized_by',
        'commercial_accepted_at',
        'commercial_accepted_by',
        'commercial_dispute_reason',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_initial' => 'boolean',
            'finalized_at' => 'datetime',
            'commercial_accepted_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(GrnLineItem::class, 'goods_receipt_note_id');
    }

    public function receiptEvents(): HasMany
    {
        return $this->hasMany(GrnReceiptEvent::class, 'goods_receipt_note_id');
    }

    public function weightments(): HasMany
    {
        return $this->hasMany(WarehouseWeightment::class, 'goods_receipt_note_id');
    }

    public function samples(): HasMany
    {
        return $this->hasMany(WarehouseSample::class, 'goods_receipt_note_id');
    }

    public function qualityTests(): HasMany
    {
        return $this->hasMany(WarehouseQualityTest::class, 'goods_receipt_note_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(GrnApproval::class, 'goods_receipt_note_id');
    }

    public function supersededBy(): HasOne
    {
        return $this->hasOne(GrnSupersession::class, 'original_grn_id');
    }

    public function supersedes(): HasOne
    {
        return $this->hasOne(GrnSupersession::class, 'replacement_grn_id');
    }

    public function supersessionRequests(): HasMany
    {
        return $this->hasMany(GrnSupersessionRequest::class, 'original_grn_id')->orderByDesc('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseOrderReturn::class, 'goods_receipt_note_id');
    }

    public function isFinalized(): bool
    {
        return $this->status === self::STATUS_FINALIZED;
    }

    public function isSuperseded(): bool
    {
        return $this->status === self::STATUS_SUPERSEDED;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DISPATCH_AUTHORIZED = 'dispatch_authorized';

    public const STATUS_DISPATCHED = 'dispatched';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_ARRIVED_AT_GATE = 'arrived_at_gate';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = [
        'status' => self::STATUS_DISPATCHED,
    ];

    protected $fillable = [
        'shipment_number',
        'idempotency_key',
        'idempotency_payload_hash',
        'purchase_order_id',
        'warehouse_id',
        'logistics_organization_id',
        'transporter_name',
        'vehicle_number',
        'driver_name',
        'driver_phone',
        'eway_bill_number',
        'lr_number',
        'scheduled_receipt_at',
        'dispatched_at',
        'arrived_at',
        'delivered_at',
        'status',
        'dispatch_authorized_by',
        'delivery_evidence_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_receipt_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'arrived_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function logisticsOrganization(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrganization::class, 'logistics_organization_id');
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatch_authorized_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id');
    }

    public function goodsReceiptNote(): HasOne
    {
        return $this->hasOne(GoodsReceiptNote::class, 'shipment_id');
    }
}

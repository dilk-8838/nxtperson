<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderReturn extends Model
{
    use HasFactory;

    public const STATUS_AUTHORIZED = 'authorized';

    public const STATUS_PHYSICALLY_RECEIVED = 'physically_received';

    public const STATUS_INSPECTED = 'inspected';

    public const STATUS_RELEASED_TO_STORAGE = 'released_to_storage';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'return_number',
        'idempotency_key',
        'receipt_idempotency_key',
        'release_idempotency_key',
        'purchase_order_id',
        'shipment_id',
        'goods_receipt_note_id',
        'grn_line_item_id',
        'produce_lot_id',
        'warehouse_id',
        'quarantine_compartment_id',
        'storage_compartment_id',
        'item_description',
        'assigned_grade',
        'unit',
        'custody_owner_type',
        'custody_owner_id',
        'returned_quantity',
        'accepted_quantity',
        'rejected_quantity',
        'status',
        'return_reason',
        'inspection_notes',
        'posted_to_ledger',
        'requested_by',
        'authorized_by',
        'received_by',
        'inspected_by',
        'released_by',
        'authorized_at',
        'received_at',
        'inspected_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'returned_quantity' => 'decimal:2',
            'accepted_quantity' => 'decimal:2',
            'rejected_quantity' => 'decimal:2',
            'posted_to_ledger' => 'boolean',
            'authorized_at' => 'datetime',
            'received_at' => 'datetime',
            'inspected_at' => 'datetime',
            'released_at' => 'datetime',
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

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }

    public function grnLineItem(): BelongsTo
    {
        return $this->belongsTo(GrnLineItem::class, 'grn_line_item_id');
    }

    public function produceLot(): BelongsTo
    {
        return $this->belongsTo(ProduceLot::class, 'produce_lot_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function quarantineCompartment(): BelongsTo
    {
        return $this->belongsTo(WarehouseCompartment::class, 'quarantine_compartment_id');
    }

    public function storageCompartment(): BelongsTo
    {
        return $this->belongsTo(WarehouseCompartment::class, 'storage_compartment_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnReceiptEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'idempotency_key',
        'goods_receipt_note_id',
        'shipment_item_id',
        'received_quantity',
        'accepted_quantity',
        'rejected_quantity',
        'quarantined_quantity',
        'recorded_by',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'received_quantity' => 'decimal:2',
            'accepted_quantity' => 'decimal:2',
            'rejected_quantity' => 'decimal:2',
            'quarantined_quantity' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }

    public function shipmentItem(): BelongsTo
    {
        return $this->belongsTo(ShipmentItem::class, 'shipment_item_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

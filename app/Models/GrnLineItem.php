<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnLineItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'goods_receipt_note_id',
        'shipment_item_id',
        'purchase_order_item_id',
        'produce_lot_id',
        'item_description',
        'received_quantity',
        'accepted_quantity',
        'rejected_quantity',
        'quarantined_quantity',
        'unit',
        'assigned_grade',
        'deduction_amount_paise',
        'posted_to_ledger',
    ];

    protected function casts(): array
    {
        return [
            'received_quantity' => 'decimal:4',
            'accepted_quantity' => 'decimal:4',
            'rejected_quantity' => 'decimal:4',
            'quarantined_quantity' => 'decimal:4',
            'deduction_amount_paise' => 'integer',
            'posted_to_ledger' => 'boolean',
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

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function produceLot(): BelongsTo
    {
        return $this->belongsTo(ProduceLot::class, 'produce_lot_id');
    }
}

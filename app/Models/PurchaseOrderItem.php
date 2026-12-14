<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'item_type',
        'produce_lot_id',
        'product_id',
        'fpo_collective_listing_id',
        'item_description',
        'ordered_quantity',
        'dispatched_quantity',
        'accepted_quantity',
        'unit',
        'canonical_weight_kg',
        'declared_net_weight_per_unit_kg',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'ordered_quantity' => 'decimal:2',
            'dispatched_quantity' => 'decimal:2',
            'accepted_quantity' => 'decimal:2',
            'canonical_weight_kg' => 'decimal:4',
            'declared_net_weight_per_unit_kg' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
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

    public function remainingDispatchableQuantity(): float
    {
        return max(0.0, round((float) $this->ordered_quantity - (float) $this->dispatched_quantity, 2));
    }
}

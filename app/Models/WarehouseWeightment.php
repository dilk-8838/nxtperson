<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseWeightment extends Model
{
    use HasFactory;

    protected $fillable = [
        'goods_receipt_note_id',
        'weighbridge_id',
        'certificate_number',
        'gross_weight_kg',
        'tare_weight_kg',
        'net_weight_kg',
        'recorded_by',
        'recorded_at',
        'evidence_path',
    ];

    protected function casts(): array
    {
        return [
            'gross_weight_kg' => 'decimal:4',
            'tare_weight_kg' => 'decimal:4',
            'net_weight_kg' => 'decimal:4',
            'recorded_at' => 'datetime',
        ];
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }
}

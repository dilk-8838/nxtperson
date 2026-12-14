<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseQualityTest extends Model
{
    use HasFactory;

    protected $fillable = [
        'goods_receipt_note_id',
        'warehouse_sample_id',
        'moisture_percent',
        'foreign_matter_percent',
        'damaged_percent',
        'assigned_grade',
        'outcome',
        'tested_by',
        'tested_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'moisture_percent' => 'decimal:2',
            'foreign_matter_percent' => 'decimal:2',
            'damaged_percent' => 'decimal:2',
            'tested_at' => 'datetime',
        ];
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }

    public function sample(): BelongsTo
    {
        return $this->belongsTo(WarehouseSample::class, 'warehouse_sample_id');
    }
}

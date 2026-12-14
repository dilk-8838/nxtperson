<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseSample extends Model
{
    use HasFactory;

    protected $fillable = [
        'goods_receipt_note_id',
        'sample_code',
        'seal_number',
        'sampled_by',
        'sampled_at',
    ];

    protected function casts(): array
    {
        return [
            'sampled_at' => 'datetime',
        ];
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }
}

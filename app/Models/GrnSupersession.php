<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnSupersession extends Model
{
    use HasFactory;

    protected $fillable = [
        'supersession_number',
        'original_grn_id',
        'replacement_grn_id',
        'reason',
        'authorized_by',
        'secondary_authorized_by',
        'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
        ];
    }

    public function originalGrn(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'original_grn_id');
    }

    public function replacementGrn(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'replacement_grn_id');
    }
}

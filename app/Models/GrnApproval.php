<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrnApproval extends Model
{
    use HasFactory;

    public const TYPE_PHYSICAL_FINALIZATION = 'physical_finalization';

    public const TYPE_COMMERCIAL_ACCEPTANCE = 'commercial_acceptance';

    public const TYPE_REVISION_DUAL_AUTH = 'revision_dual_auth';

    protected $fillable = [
        'goods_receipt_note_id',
        'approval_type',
        'approved_by',
        'role_at_approval',
        'remarks',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function goodsReceiptNote(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'goods_receipt_note_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierEnquiry extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESPONDED = 'responded';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'enquiry_number',
        'supplier_organization_id',
        'buyer_id',
        'product_id',
        'subject',
        'message',
        'target_quantity',
        'target_unit',
        'status',
        'supplier_response',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'target_quantity' => 'decimal:2',
            'responded_at' => 'datetime',
        ];
    }

    public function supplierOrganization(): BelongsTo
    {
        return $this->belongsTo(SupplierOrganization::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

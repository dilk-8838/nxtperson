<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerProfile extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    /** Nobody is approved until an administrator says so. */
    protected $attributes = ['verification_status' => 'pending'];

    protected $fillable = [
        'user_id',
        'company_name',
        'buyer_type',
        'gst_number',
        'pan_number',
        'trade_license',
        'procurement_interests',
        'annual_procurement_budget',
        'operating_address',
        'district',
        'state',
        'pincode',
        'verification_status',
        'document_path',
        'verified_at',
        'verified_by',
        'rejection_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'procurement_interests' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * User account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Verifying administrator.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

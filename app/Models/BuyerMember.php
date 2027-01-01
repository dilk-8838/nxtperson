<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerMember extends Model
{
    use HasFactory;

    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_PROCUREMENT_OFFICER = 'procurement_officer';

    public const ROLE_FINANCE_APPROVER = 'finance_approver';

    public const ROLE_STAFF = 'staff';

    public const ALLOWED_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_PROCUREMENT_OFFICER,
        self::ROLE_FINANCE_APPROVER,
        self::ROLE_STAFF,
    ];

    public const ADMIN_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
    ];

    public const PROCUREMENT_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_PROCUREMENT_OFFICER,
    ];

    public const FINANCE_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_FINANCE_APPROVER,
    ];

    /** Everyone who may submit a payment for the organization. */
    public const PAYMENT_ROLES = [...self::PROCUREMENT_ROLES, self::ROLE_FINANCE_APPROVER];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'buyer_organization_id',
        'user_id',
        'role_in_org',
        'status',
        'is_primary_contact',
        'deactivated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function buyerOrganization(): BelongsTo
    {
        return $this->belongsTo(BuyerOrganization::class, 'buyer_organization_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isAdminRole(): bool
    {
        return in_array($this->role_in_org, self::ADMIN_ROLES, true);
    }
}

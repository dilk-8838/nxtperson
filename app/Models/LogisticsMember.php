<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsMember extends Model
{
    use HasFactory;

    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_LOGISTICS_COORDINATOR = 'logistics_coordinator';

    public const ROLE_DISPATCHER = 'dispatcher';

    public const ROLE_STAFF = 'staff';

    public const ALLOWED_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_LOGISTICS_COORDINATOR,
        self::ROLE_DISPATCHER,
        self::ROLE_STAFF,
    ];

    public const ADMIN_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'logistics_organization_id',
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

    public function logisticsOrganization(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrganization::class, 'logistics_organization_id');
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

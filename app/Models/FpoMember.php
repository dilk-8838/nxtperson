<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FpoMember extends Model
{
    use HasFactory;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_BOARD_DIRECTOR = 'board_director';

    public const ROLE_CEO = 'ceo';

    public const ROLE_STAFF = 'staff';

    public const ADMIN_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_BOARD_DIRECTOR,
        self::ROLE_CEO,
    ];

    public const ALLOWED_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_BOARD_DIRECTOR,
        self::ROLE_CEO,
        self::ROLE_STAFF,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_SUSPENDED = 'suspended';

    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_SUSPENDED,
    ];

    protected $fillable = [
        'fpo_organization_id',
        'user_id',
        'role_in_fpo',
        'status',
        'is_primary',
        'deactivated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isAdminRole(): bool
    {
        return in_array($this->role_in_fpo, self::ADMIN_ROLES, true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * FPO organization.
     */
    public function fpoOrganization(): BelongsTo
    {
        return $this->belongsTo(FpoOrganization::class, 'fpo_organization_id');
    }

    /**
     * Authorized user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

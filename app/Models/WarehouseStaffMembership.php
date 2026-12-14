<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStaffMembership extends Model
{
    use HasFactory;

    public const ROLE_WAREHOUSE_MANAGER = 'warehouse_manager';

    public const ROLE_WEIGHBRIDGE_CLERK = 'weighbridge_clerk';

    public const ROLE_QUALITY_ANALYST = 'quality_analyst';

    public const ROLE_RECEIVING_CLERK = 'receiving_clerk';

    public const ROLE_INVENTORY_CONTROLLER = 'inventory_controller';

    public const ALLOWED_ROLES = [
        self::ROLE_WAREHOUSE_MANAGER,
        self::ROLE_WEIGHBRIDGE_CLERK,
        self::ROLE_QUALITY_ANALYST,
        self::ROLE_RECEIVING_CLERK,
        self::ROLE_INVENTORY_CONTROLLER,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'warehouse_id',
        'user_id',
        'role_in_facility',
        'status',
        'deactivated_at',
    ];

    protected function casts(): array
    {
        return [
            'deactivated_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}

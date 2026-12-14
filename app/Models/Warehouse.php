<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_DEACTIVATED = 'deactivated';

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    protected $fillable = [
        'code',
        'name',
        'owner_buyer_org_id',
        'owner_logistics_org_id',
        'operator_buyer_org_id',
        'operator_logistics_org_id',
        'address',
        'district',
        'state',
        'pincode',
        'total_capacity_kg',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_capacity_kg' => 'decimal:4',
        ];
    }

    public function ownerBuyerOrganization(): BelongsTo
    {
        return $this->belongsTo(BuyerOrganization::class, 'owner_buyer_org_id');
    }

    public function ownerLogisticsOrganization(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrganization::class, 'owner_logistics_org_id');
    }

    public function operatorBuyerOrganization(): BelongsTo
    {
        return $this->belongsTo(BuyerOrganization::class, 'operator_buyer_org_id');
    }

    public function operatorLogisticsOrganization(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrganization::class, 'operator_logistics_org_id');
    }

    public function compartments(): HasMany
    {
        return $this->hasMany(WarehouseCompartment::class, 'warehouse_id');
    }

    public function staffMemberships(): HasMany
    {
        return $this->hasMany(WarehouseStaffMembership::class, 'warehouse_id');
    }

    public function staffUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'warehouse_staff_memberships', 'warehouse_id', 'user_id')
            ->withPivot(['role_in_facility', 'status'])
            ->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isOperatorActive(): bool
    {
        if ($this->operator_buyer_org_id !== null) {
            return $this->operatorBuyerOrganization?->isActive() ?? false;
        }

        if ($this->operator_logistics_org_id !== null) {
            return $this->operatorLogisticsOrganization?->isActive() ?? false;
        }

        return false;
    }

    public function isOwnerActive(): bool
    {
        if ($this->owner_buyer_org_id !== null) {
            return $this->ownerBuyerOrganization?->isActive() ?? false;
        }

        if ($this->owner_logistics_org_id !== null) {
            return $this->ownerLogisticsOrganization?->isActive() ?? false;
        }

        return false;
    }

    public function hasActiveStaffMember(User $user, ?array $roles = null): bool
    {
        if (! $this->isActive() || ! $this->isOperatorActive()) {
            return false;
        }

        $query = $this->staffMemberships()
            ->where('user_id', $user->id)
            ->where('status', WarehouseStaffMembership::STATUS_ACTIVE);

        if ($roles !== null) {
            $query->whereIn('role_in_facility', $roles);
        }

        return $query->exists();
    }
}

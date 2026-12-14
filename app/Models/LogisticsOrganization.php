<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogisticsOrganization extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_DEACTIVATED = 'deactivated';

    public const VERIFICATION_PENDING = 'pending';

    public const VERIFICATION_VERIFIED = 'verified';

    public const VERIFICATION_REJECTED = 'rejected';

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
        'verification_status' => self::VERIFICATION_PENDING,
    ];

    protected $fillable = [
        'name',
        'slug',
        'registration_number',
        'gst_number',
        'service_types',
        'contact_email',
        'contact_phone',
        'operating_address',
        'district',
        'state',
        'pincode',
        'document_path',
        'status',
        'verification_status',
        'verified_at',
        'verified_by',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'service_types' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(LogisticsMember::class, 'logistics_organization_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'logistics_members', 'logistics_organization_id', 'user_id')
            ->withPivot(['role_in_org', 'status', 'is_primary_contact', 'deactivated_at'])
            ->withTimestamps();
    }

    public function activeUsers(): BelongsToMany
    {
        return $this->users()->wherePivot('status', LogisticsMember::STATUS_ACTIVE);
    }

    public function ownedWarehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'owner_logistics_org_id');
    }

    public function operatedWarehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'operator_logistics_org_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    public function hasActiveMember(User $user, ?array $roles = null): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $query = $this->members()
            ->where('user_id', $user->id)
            ->where('status', LogisticsMember::STATUS_ACTIVE);

        if ($roles !== null) {
            $query->whereIn('role_in_org', $roles);
        }

        return $query->exists();
    }
}

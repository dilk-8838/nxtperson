<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Distributor extends Model
{
    use HasFactory;

    public const SOURCE_INTERNAL = 'internal';

    public const SOURCE_GOOGLE_PLACES = 'google_places';

    public const STATUS_PUBLIC = 'public';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name',
        'business_name',
        'license_number',
        'district',
        'state',
        'taluka',
        'city',
        'address',
        'pincode',
        'phone',
        'whatsapp',
        'authorized_categories',
        'featured_brands',
        'is_verified',
        'source_type',
        'verification_status',
        'contract_reference',
        'contract_valid_from',
        'contract_valid_until',
        'verified_at',
        'verified_by',
        'suspended_at',
        'internal_notes',
        'google_place_id',
        'contact_public',
        'is_active',
    ];

    /**
     * Private verification and contract details excluded from serialized public output.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'contract_reference',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'authorized_categories' => 'array',
            'featured_brands' => 'array',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'contact_public' => 'boolean',
            'contract_valid_from' => 'date',
            'contract_valid_until' => 'date',
            'verified_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'distributor_product')
            ->withPivot('in_stock')
            ->withTimestamps();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(DistributorVerificationLog::class)->orderByDesc('id');
    }

    public function hasActiveContract(?Carbon $asOf = null): bool
    {
        $today = ($asOf ?? now())->toDateString();

        if (! $this->contract_reference || ! $this->contract_valid_until) {
            return false;
        }

        if ($this->contract_valid_from && $this->contract_valid_from->toDateString() > $today) {
            return false;
        }

        return $this->contract_valid_until->toDateString() >= $today;
    }

    /**
     * Strictly enforce all four NxtPerson Verified requirements.
     * Public/Google-sourced listings NEVER qualify automatically.
     */
    public function isNxtPersonVerified(?Carbon $asOf = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (($this->source_type ?? self::SOURCE_INTERNAL) !== self::SOURCE_INTERNAL) {
            return false;
        }

        if ($this->suspended_at !== null || $this->verification_status !== self::STATUS_VERIFIED) {
            return false;
        }

        return $this->hasActiveContract($asOf);
    }

    public function scopeNxtPersonVerified(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where('source_type', self::SOURCE_INTERNAL)
            ->where('verification_status', self::STATUS_VERIFIED)
            ->whereNull('suspended_at')
            ->whereNotNull('contract_reference')
            ->whereNotNull('contract_valid_until')
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('contract_valid_from')
                    ->orWhereDate('contract_valid_from', '<=', $today);
            })
            ->whereDate('contract_valid_until', '>=', $today);
    }

    public function getDirectionsUrlAttribute(): string
    {
        $query = trim(implode(', ', array_filter([
            $this->business_name,
            $this->address,
            $this->city ?: $this->taluka,
            $this->district,
            $this->state,
            $this->pincode,
        ])));

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }
}

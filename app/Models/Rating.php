<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Rating extends Model
{
    use HasFactory;

    public const STATUS_PENDING_MODERATION = 'pending_moderation';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'reviewer_id',
        'target_type',
        'target_id',
        'transaction_type',
        'transaction_id',
        'overall_rating',
        'review_text',
        'status',
        'is_verified',
        'predefined_reasons',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_rating' => 'integer',
            'is_verified' => 'boolean',
            'predefined_reasons' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    public function transaction(): MorphTo
    {
        return $this->morphTo();
    }

    public function scores(): HasMany
    {
        return $this->hasMany(RatingScore::class, 'rating_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(RatingEvidence::class, 'rating_id');
    }

    public function response(): HasOne
    {
        return $this->hasOne(RatingResponse::class, 'rating_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(RatingDispute::class, 'rating_id')->orderBy('created_at', 'desc');
    }

    public function activeDispute(): HasOne
    {
        return $this->hasOne(RatingDispute::class, 'rating_id')
            ->whereIn('status', ['open', 'under_investigation'])
            ->latestOfMany();
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(RatingModerationLog::class, 'rating_id')->orderBy('created_at', 'desc');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(RatingReport::class, 'rating_id')->orderBy('created_at', 'desc');
    }

    public function isNegative(): bool
    {
        return $this->overall_rating <= 2;
    }

    public function requiresEvidence(): bool
    {
        return $this->isNegative();
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isDisputed(): bool
    {
        return $this->status === self::STATUS_DISPUTED;
    }

    /**
     * Determine if a user is the rated entity (or authorized representative).
     */
    public function isRatedParty(User $user): bool
    {
        if ($this->target_type === User::class || $this->target_type === 'App\Models\User') {
            return (int) $this->target_id === (int) $user->id;
        }

        if ($this->target_type === ProduceLot::class || $this->target_type === 'App\Models\ProduceLot') {
            $lot = $this->target ?? ProduceLot::find($this->target_id);

            return $lot && (int) $lot->farmer_id === (int) $user->id;
        }

        if ($this->target_type === SupplierOrganization::class || $this->target_type === 'App\Models\SupplierOrganization') {
            return $user->supplierOrganizations()->where('supplier_organizations.id', $this->target_id)->exists();
        }

        if ($this->target_type === Product::class || $this->target_type === 'App\Models\Product') {
            $product = $this->target ?? Product::find($this->target_id);
            if (! $product) {
                return false;
            }

            if ($product->supplier_organization_id) {
                return $user->supplierOrganizations()->where('supplier_organizations.id', $product->supplier_organization_id)->exists();
            }

            return false;
        }

        return false;
    }

    public function canBeRespondedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->isRatedParty($user) && ! $this->response;
    }

    public function canBeDisputedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (! $this->isRatedParty($user)) {
            return false;
        }

        return ! $this->disputes()->whereIn('status', ['open', 'under_investigation'])->exists();
    }

    public function getTargetDisplayName(): string
    {
        if ($this->target_type === User::class || $this->target_type === 'App\Models\User') {
            return $this->target?->name ?? 'User #'.$this->target_id;
        }

        if ($this->target_type === ProduceLot::class || $this->target_type === 'App\Models\ProduceLot') {
            return 'Produce Lot #'.($this->target?->lot_number ?? $this->target_id);
        }

        if ($this->target_type === SupplierOrganization::class || $this->target_type === 'App\Models\SupplierOrganization') {
            return $this->target?->name ?? 'Supplier Organization #'.$this->target_id;
        }

        if ($this->target_type === Product::class || $this->target_type === 'App\Models\Product') {
            return $this->target?->name ?? 'Product #'.$this->target_id;
        }

        return 'Target #'.$this->target_id;
    }

    public function getTargetEntityCategory(): string
    {
        if ($this->target_type === User::class || $this->target_type === 'App\Models\User') {
            return $this->target?->role === 'buyer' ? 'buyer' : 'farmer';
        }

        if ($this->target_type === ProduceLot::class || $this->target_type === 'App\Models\ProduceLot') {
            return 'produce_lot';
        }

        if ($this->target_type === SupplierOrganization::class || $this->target_type === 'App\Models\SupplierOrganization') {
            return 'supplier';
        }

        if ($this->target_type === Product::class || $this->target_type === 'App\Models\Product') {
            return 'product';
        }

        return 'general';
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::STATUS_PENDING_MODERATION => 'bg-amber-100 text-amber-800 border-amber-300',
            self::STATUS_DISPUTED => 'bg-rose-100 text-rose-800 border-rose-300',
            self::STATUS_UNDER_REVIEW => 'bg-indigo-100 text-indigo-800 border-indigo-300',
            self::STATUS_REJECTED => 'bg-slate-200 text-slate-700 border-slate-300',
            self::STATUS_RESOLVED => 'bg-cyan-100 text-cyan-800 border-cyan-300',
            default => 'bg-stone-100 text-stone-700 border-stone-300',
        };
    }
}

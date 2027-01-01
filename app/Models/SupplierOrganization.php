<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SupplierOrganization extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'gst_number',
        'license_number',
        'authorized_representative_name',
        'contact_email',
        'contact_phone',
        'operating_address',
        'district',
        'state',
        'pincode',
        'document_path',
        'verification_status',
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
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Authorized team members pivot records.
     */
    public function supplierMembers(): HasMany
    {
        return $this->hasMany(SupplierMember::class, 'supplier_organization_id');
    }

    /**
     * Users associated with this supplier business.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'supplier_members')
            ->withPivot(['role_in_org', 'status', 'is_primary_contact', 'deactivated_at'])
            ->withTimestamps();
    }

    public function primaryContact(): ?User
    {
        return $this->users()->wherePivot('status', SupplierMember::STATUS_ACTIVE)->wherePivot('is_primary_contact', true)->first()
            ?? $this->users()->wherePivot('status', SupplierMember::STATUS_ACTIVE)->first();
    }

    /**
     * Resolve the single eligible active primary representative for checkout (OD-FIN-002).
     * Never silently falls back to an arbitrary or non-primary member.
     *
     * @return array{ok: bool, user: ?User, reason: ?string}
     */
    public function resolveCheckoutRepresentative(): array
    {
        if (! $this->isApproved()) {
            return ['ok' => false, 'user' => null, 'reason' => 'org_not_approved'];
        }

        $candidates = $this->supplierMembers()
            ->with('user')
            ->where('status', SupplierMember::STATUS_ACTIVE)
            ->whereNull('deactivated_at')
            ->where('is_primary_contact', true)
            ->get();

        if ($candidates->isEmpty()) {
            return ['ok' => false, 'user' => null, 'reason' => 'missing_primary_rep'];
        }

        if ($candidates->count() > 1) {
            return ['ok' => false, 'user' => null, 'reason' => 'ambiguous_primary_rep'];
        }

        $member = $candidates->first();
        $repUser = $member?->user;

        if (! $repUser || $repUser->isSuspended() || ($repUser->status ?? null) !== 'active' || ! $repUser->isSupplier()) {
            return ['ok' => false, 'user' => null, 'reason' => 'ineligible_primary_rep'];
        }

        return ['ok' => true, 'user' => $repUser, 'reason' => null];
    }

    /**
     * Admin who verified or reviewed this supplier.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Check if supplier is approved for full marketplace capability.
     */
    public function isApproved(): bool
    {
        return $this->verification_status === self::STATUS_APPROVED;
    }

    /**
     * Check if supplier verification is pending.
     */
    public function isPending(): bool
    {
        return $this->verification_status === self::STATUS_PENDING;
    }

    /**
     * Check if user is an authorized member of this supplier business.
     */
    public function hasMember(User $user): bool
    {
        if ($this->verification_status === self::STATUS_SUSPENDED) {
            return false;
        }

        return $this->supplierMembers()
            ->where('user_id', $user->id)
            ->where('status', SupplierMember::STATUS_ACTIVE)
            ->exists();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'supplier_organization_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'supplier_organization_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_organization_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'supplier_organization_id');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(SupplierEnquiry::class, 'supplier_organization_id');
    }

    public function rfqInvitations(): HasMany
    {
        return $this->hasMany(RfqInvitation::class, 'supplier_organization_id');
    }

    public function ratings(): MorphMany
    {
        return $this->morphMany(Rating::class, 'target');
    }
}

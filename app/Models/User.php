<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ADMIN_MAIN = 'main';

    public const ADMIN_TECHNICAL = 'technical';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'status',
        'rejection_reason',
        'district',
        'state',
        'pincode',
        'otp_code',
        'otp_expires_at',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Check if user is a farmer.
     */
    public function isFarmer(): bool
    {
        return $this->role === 'farmer';
    }

    /**
     * Check if user is a supplier (or distributor).
     */
    public function isSupplier(): bool
    {
        return in_array($this->role, ['supplier', 'distributor']);
    }

    /**
     * Check if user is a distributor (backward compatibility).
     */
    public function isDistributor(): bool
    {
        return in_array($this->role, ['distributor', 'supplier']);
    }

    /**
     * Check if user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * The one administrator who runs the website and adds or removes the others.
     */
    public function isMainAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_level === self::ADMIN_MAIN;
    }

    /**
     * An administrator who repairs the website: sees everything, but decides nothing about money.
     */
    public function isTechnicalAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_level === self::ADMIN_TECHNICAL;
    }

    /**
     * Whether the main admin may give the second approval too. Ends by itself once an ordinary admin is active;
     * a technical admin does not count, because they cannot approve money.
     */
    public function actsAsOnlyAdmin(): bool
    {
        return $this->isMainAdmin() && $this->isActive()
            && ! self::where('role', 'admin')->where('status', 'active')->whereNull('admin_level')->exists();
    }

    /**
     * An administrator who has not chosen a password yet.
     */
    public function isAwaitingSetup(): bool
    {
        return $this->isAdmin() && $this->status === 'pending';
    }

    /**
     * @return array<string, list<string>>
     */
    public static function adminRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'digits_between:10,15', 'unique:users,phone'],
        ];
    }

    /**
     * Why this buyer or farmer may not trade yet, or null when they may. No profile counts as not approved.
     */
    public function approvalNotice(): ?string
    {
        $profile = match (true) {
            $this->isFarmer() => $this->farmerProfile,
            $this->isBuyer() => $this->buyerProfile,
            default => false,
        };

        return match ($profile === false ? 'verified' : ($profile?->verification_status ?? 'pending')) {
            'verified' => null,
            'rejected' => 'Your account was not approved, so you cannot trade yet. See the reason below and upload a new document.',
            'suspended' => 'Your account is suspended from trading. Please contact support.',
            default => 'Your account is waiting for administrator approval. You can browse now; buying and selling open once it is approved.',
        };
    }

    public function isBuyer(): bool
    {
        return $this->role === 'buyer';
    }

    /**
     * Check if user is an FPO / Cooperative representative.
     */
    public function isFpo(): bool
    {
        return in_array($this->role, ['fpo', 'cooperative']);
    }

    /**
     * Check role matches.
     */
    public function hasRole(string $role): bool
    {
        if ($role === 'supplier' || $role === 'distributor') {
            return $this->isSupplier();
        }
        if ($role === 'fpo' || $role === 'cooperative') {
            return $this->isFpo();
        }

        return $this->role === $role;
    }

    /**
     * Account status checks.
     */
    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }

    public function isSuspended(): bool
    {
        return ($this->status ?? 'active') === 'suspended';
    }

    public function isPending(): bool
    {
        return ($this->status ?? 'active') === 'pending';
    }

    /**
     * Farmer profile details.
     */
    public function farmerProfile()
    {
        return $this->hasOne(FarmerProfile::class, 'user_id');
    }

    /**
     * Buyer profile details.
     */
    public function buyerProfile()
    {
        return $this->hasOne(BuyerProfile::class, 'user_id');
    }

    /**
     * Supplier organizations managed by this user.
     */
    public function supplierOrganizations()
    {
        return $this->belongsToMany(SupplierOrganization::class, 'supplier_members')
            ->withPivot(['role_in_org', 'is_primary_contact', 'status', 'deactivated_at'])
            ->wherePivot('status', SupplierMember::STATUS_ACTIVE)
            ->withTimestamps();
    }

    /**
     * Active member of a supplier that is not suspended, optionally in one of the given roles.
     */
    public function isActiveInSupplier(?int $organizationId, ?array $roles = null): bool
    {
        if ($organizationId === null) {
            return false;
        }

        $query = $this->supplierOrganizations()
            ->where('supplier_organizations.id', $organizationId)
            ->where('supplier_organizations.verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED);

        return ($roles === null ? $query : $query->wherePivotIn('role_in_org', $roles))->exists();
    }

    public function supplierMemberships()
    {
        return $this->hasMany(SupplierMember::class, 'user_id');
    }

    public function primarySupplierOrganization(): ?SupplierOrganization
    {
        return $this->supplierOrganizations()
            ->where('supplier_organizations.verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED)
            ->first();
    }

    /**
     * FPO organizations managed by this user.
     */
    public function fpoOrganizations()
    {
        return $this->belongsToMany(FpoOrganization::class, 'fpo_members')
            ->withPivot(['role_in_fpo', 'is_primary', 'status', 'deactivated_at'])
            ->wherePivot('status', FpoMember::STATUS_ACTIVE)
            ->withTimestamps();
    }

    /**
     * Active member of an FPO that is not suspended, optionally in one of the given roles.
     */
    public function isActiveInFpo(?int $organizationId, ?array $roles = null): bool
    {
        if ($organizationId === null) {
            return false;
        }

        $query = $this->fpoOrganizations()
            ->where('fpo_organizations.id', $organizationId)
            ->where('fpo_organizations.verification_status', '!=', FpoOrganization::STATUS_SUSPENDED);

        return ($roles === null ? $query : $query->wherePivotIn('role_in_fpo', $roles))->exists();
    }

    public function fpoMemberships()
    {
        return $this->hasMany(FpoMember::class, 'user_id');
    }

    public function primaryFpoOrganization(): ?FpoOrganization
    {
        return $this->fpoOrganizations()
            ->where('fpo_organizations.verification_status', '!=', FpoOrganization::STATUS_SUSPENDED)
            ->first();
    }

    /**
     * Farmer memberships linking this farmer to FPOs.
     */
    public function fpoAffiliations()
    {
        return $this->hasMany(FpoFarmerMembership::class, 'farmer_user_id');
    }

    public function associatedFpos()
    {
        return $this->belongsToMany(FpoOrganization::class, 'fpo_farmer_memberships', 'farmer_user_id', 'fpo_organization_id')
            ->withPivot(['member_code', 'share_units', 'status', 'joined_at', 'notes'])
            ->wherePivot('status', 'active')
            ->withTimestamps();
    }

    /**
     * Farmer produce lots.
     */
    public function produceLots()
    {
        return $this->hasMany(ProduceLot::class, 'farmer_id');
    }

    public function buyerRfqs()
    {
        return $this->hasMany(Rfq::class, 'buyer_id');
    }

    public function rfqInvitations()
    {
        return $this->hasMany(RfqInvitation::class, 'recipient_user_id');
    }

    public function buyerMemberships(): HasMany
    {
        return $this->hasMany(BuyerMember::class, 'user_id');
    }

    public function buyerOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(BuyerOrganization::class, 'buyer_members', 'user_id', 'buyer_organization_id')
            ->withPivot(['role_in_org', 'status', 'is_primary_contact'])
            ->wherePivot('status', BuyerMember::STATUS_ACTIVE)
            ->withTimestamps();
    }

    public function logisticsMemberships(): HasMany
    {
        return $this->hasMany(LogisticsMember::class, 'user_id');
    }

    public function logisticsOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(LogisticsOrganization::class, 'logistics_members', 'user_id', 'logistics_organization_id')
            ->withPivot(['role_in_org', 'status', 'is_primary_contact'])
            ->wherePivot('status', LogisticsMember::STATUS_ACTIVE)
            ->withTimestamps();
    }

    public function warehouseStaffMemberships(): HasMany
    {
        return $this->hasMany(WarehouseStaffMembership::class, 'user_id');
    }

    /**
     * Active warehouses run by a company this user buys for.
     */
    public function procurementWarehouses(): Builder
    {
        return Warehouse::query()->where('status', 'active')->whereIn(
            'operator_buyer_org_id',
            $this->buyerOrganizations()->where('buyer_organizations.status', 'active')->wherePivotIn('role_in_org', BuyerMember::PROCUREMENT_ROLES)->pluck('buyer_organizations.id')
        );
    }

    public function associatedWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_staff_memberships', 'user_id', 'warehouse_id')
            ->withPivot(['role_in_facility', 'status'])
            ->wherePivot('status', WarehouseStaffMembership::STATUS_ACTIVE)
            ->where('warehouses.status', 'active')
            ->withTimestamps();
    }

    private ?string $cachedOperationalContext = null;

    /**
     * Resolve the user's primary operational context using base role and active memberships.
     */
    public function operationalContext(): string
    {
        if ($this->cachedOperationalContext !== null) {
            return $this->cachedOperationalContext;
        }

        if ($this->role === 'admin') {
            return $this->cachedOperationalContext = 'admin';
        }

        if (in_array($this->role, ['fpo', 'cooperative'], true)) {
            return $this->cachedOperationalContext = 'fpo';
        }

        if ($this->role === 'distributor') {
            return $this->cachedOperationalContext = 'distributor';
        }

        if ($this->role === 'supplier') {
            return $this->cachedOperationalContext = 'supplier';
        }

        if ($this->role === 'buyer') {
            $hasActiveBuyer = $this->buyerMemberships()
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->exists();
            $hasActiveBuyerCommercial = $this->buyerMemberships()
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->whereIn('role_in_org', [
                    BuyerMember::ROLE_OWNER,
                    BuyerMember::ROLE_ADMIN,
                    BuyerMember::ROLE_MANAGER,
                    BuyerMember::ROLE_PROCUREMENT_OFFICER,
                ])
                ->exists();
            $hasActiveLogistics = $this->logisticsMemberships()
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->exists();
            $hasActiveWarehouse = $this->warehouseStaffMemberships()
                ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
                ->exists();

            if ($hasActiveBuyerCommercial) {
                return $this->cachedOperationalContext = 'buyer';
            }

            if ($hasActiveWarehouse && ! $hasActiveBuyer && ! $hasActiveLogistics) {
                return $this->cachedOperationalContext = 'warehouse';
            }

            if ($hasActiveLogistics && ! $hasActiveBuyer) {
                return $this->cachedOperationalContext = 'logistics';
            }

            if ($hasActiveBuyer) {
                $isFinanceOnly = $this->buyerMemberships()
                    ->where('status', BuyerMember::STATUS_ACTIVE)
                    ->where('role_in_org', BuyerMember::ROLE_FINANCE_APPROVER)
                    ->exists();
                if ($isFinanceOnly) {
                    return $this->cachedOperationalContext = 'finance';
                }
            }

            return $this->cachedOperationalContext = 'buyer';
        }

        return $this->cachedOperationalContext = 'farmer';
    }

    /**
     * Resolve the user's primary authorized dashboard URL using existing role and active memberships.
     */
    public function authorizedDashboardUrl(): string
    {
        return match ($this->operationalContext()) {
            'admin' => route('admin.index'),
            'fpo' => route('fpo.dashboard'),
            'supplier' => route('supplier.dashboard'),
            'distributor' => route('distributor.dashboard'),
            'warehouse' => ($warehouseId = $this->warehouseStaffMemberships()->where('status', WarehouseStaffMembership::STATUS_ACTIVE)->value('warehouse_id'))
                ? route('enterprise.warehouses.show', $warehouseId)
                : route('enterprise.index'),
            'logistics' => route('logistics.dashboard'),
            'finance' => route('enterprise.index'),
            'buyer' => route('buyer.dashboard'),
            default => route('farmer.dashboard'),
        };
    }

    /**
     * Human-readable operational role label derived from authorized context.
     */
    public function operationalRoleLabel(): string
    {
        return match ($this->operationalContext()) {
            'admin' => 'Administrator',
            'fpo' => 'FPO',
            'supplier' => 'Supplier',
            'distributor' => 'Distributor',
            'logistics' => 'Logistics',
            'warehouse' => 'Warehouse Manager',
            'finance' => 'Finance Approver',
            'buyer' => 'Buyer / Exporter',
            default => 'Farmer',
        };
    }

    /**
     * Human-readable dashboard or workspace name derived from authorized context.
     */
    public function operationalDashboardName(): string
    {
        return match ($this->operationalContext()) {
            'admin' => 'Admin Dashboard',
            'fpo' => 'FPO Dashboard',
            'supplier' => 'Supplier Operations Centre',
            'distributor' => 'Distributor Operations Centre',
            'logistics' => 'Logistics Operations Centre',
            'warehouse' => 'Authorized Warehouse Workspace',
            'finance' => 'Finance Workspace',
            'buyer' => 'Buyer Operations Centre',
            default => 'Farmer Dashboard',
        };
    }

    /**
     * Consistent Tailwind badge classes for the resolved operational role.
     */
    public function operationalBadgeClasses(): string
    {
        return match ($this->operationalContext()) {
            'admin' => 'bg-purple-100 text-purple-800',
            'fpo' => 'bg-teal-100 text-teal-800',
            'supplier', 'distributor' => 'bg-amber-100 text-amber-800',
            'logistics' => 'bg-sky-100 text-sky-800',
            'warehouse' => 'bg-indigo-100 text-indigo-800',
            'finance' => 'bg-emerald-100 text-emerald-800',
            'buyer' => 'bg-blue-100 text-blue-800',
            default => 'bg-emerald-100 text-emerald-800',
        };
    }

    /**
     * Active organization or facility name for contextual headers.
     */
    public function operationalOrganizationName(): ?string
    {
        return match ($this->operationalContext()) {
            'fpo' => $this->primaryFpoOrganization()?->name,
            'supplier', 'distributor' => $this->primarySupplierOrganization()?->name,
            'warehouse' => $this->associatedWarehouses()->wherePivot('status', WarehouseStaffMembership::STATUS_ACTIVE)->value('warehouses.name'),
            'logistics' => $this->logisticsOrganizations()->wherePivot('status', LogisticsMember::STATUS_ACTIVE)->value('logistics_organizations.name'),
            'finance', 'buyer' => $this->buyerOrganizations()->wherePivot('status', BuyerMember::STATUS_ACTIVE)->value('buyer_organizations.name'),
            default => null,
        };
    }
}

<?php

namespace App\Http\Controllers\Concerns;

use App\Models\BuyerOrganization;
use App\Models\FpoOrganization;
use App\Models\SupplierOrganization;
use App\Models\User;

trait ChecksScopedStaff
{
    protected function isAssignedOfficerOrOrgAdmin(User $user, ?int $assignedOfficerId, ?string $orgType, ?int $orgId): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($assignedOfficerId !== null && (int) $assignedOfficerId === (int) $user->id) {
            return true;
        }

        if ($orgId === null || $orgType === null) {
            return false;
        }

        return match ($orgType) {
            'fpo', 'fpo_organization' => $user->fpoOrganizations()
                ->where('fpo_organizations.id', $orgId)
                ->where('fpo_organizations.verification_status', '!=', FpoOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                ->exists(),
            'buyer', 'buyer_organization' => $user->buyerOrganizations()
                ->where('buyer_organizations.id', $orgId)
                ->where('buyer_organizations.status', BuyerOrganization::STATUS_ACTIVE)
                ->wherePivotIn('role_in_org', ['owner', 'admin'])
                ->exists(),
            'supplier', 'supplier_organization' => $user->supplierOrganizations()
                ->where('supplier_organizations.id', $orgId)
                ->where('supplier_organizations.verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_org', ['owner', 'admin'])
                ->exists(),
            default => false,
        };
    }
}

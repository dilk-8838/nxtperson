<?php

namespace App\Http\Controllers\Concerns;

use App\Models\BuyerOrganization;
use App\Models\User;

trait ChecksScopedStaff
{
    protected function isAssignedOfficerOrOrgAdmin(User $user, ?int $assignedOfficerId, ?string $orgType, ?int $orgId): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($assignedOfficerId !== null && $assignedOfficerId === (int) $user->id) {
            return true;
        }

        if ($orgId === null || $orgType === null) {
            return false;
        }

        return match ($orgType) {
            'fpo', 'fpo_organization' => $user->isActiveInFpo($orgId, ['admin', 'ceo', 'board_director']),
            'buyer', 'buyer_organization' => $user->buyerOrganizations()
                ->where('buyer_organizations.id', $orgId)
                ->where('buyer_organizations.status', BuyerOrganization::STATUS_ACTIVE)
                ->wherePivotIn('role_in_org', ['owner', 'admin'])
                ->exists(),
            'supplier', 'supplier_organization' => $user->isActiveInSupplier($orgId, ['owner', 'admin']),
            default => false,
        };
    }
}

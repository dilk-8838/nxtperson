<?php

namespace App\Http\Controllers\Concerns;

use App\Models\FpoOrganization;

trait ResolvesFpoGateContext
{
    /**
     * Resolve the signed-in FPO operator and their organization. Gate operations have no demo fallback.
     */
    protected function getFpoContext(): array
    {
        $user = $this->getActiveUser();

        if ($user->isAdmin()) {
            return [$user, FpoOrganization::first()];
        }

        abort_unless($user->isFpo(), 403, 'Unauthorized access to FPO Gate Operations.');

        $org = $user->primaryFpoOrganization();
        abort_unless($org, 403, 'You are not assigned to an active FPO organization.');

        return [$user, $org];
    }
}

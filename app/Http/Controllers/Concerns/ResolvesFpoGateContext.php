<?php

namespace App\Http\Controllers\Concerns;

use App\Models\FpoOrganization;
use Illuminate\Support\Facades\Auth;

trait ResolvesFpoGateContext
{
    /**
     * Resolve the signed-in FPO operator and their organization. Gate operations have no demo fallback.
     */
    protected function getFpoContext(): array
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        if ($user->isAdmin()) {
            return [$user, FpoOrganization::first()];
        }

        if (! $user->isFpo()) {
            abort(403, 'Unauthorized access to FPO Gate Operations.');
        }

        $org = $user->primaryFpoOrganization();
        if (! $org) {
            abort(403, 'You are not assigned to an active FPO organization.');
        }

        return [$user, $org];
    }
}

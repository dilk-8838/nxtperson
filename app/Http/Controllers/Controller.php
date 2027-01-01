<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * The signed-in user, or 401. Controllers with a demo fallback override this.
     */
    protected function getActiveUser(): User
    {
        return Auth::user() ?? abort(401, 'Authentication required.');
    }
}

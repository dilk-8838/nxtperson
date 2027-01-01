<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountApproved
{
    /**
     * Buyers and farmers may look around while they wait, but not buy, sell or commit to anything.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $notice = $request->user()?->approvalNotice();
        if ($notice === null) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, $notice);

        return redirect()->route('profile.show')->withErrors(['account' => $notice]);
    }
}

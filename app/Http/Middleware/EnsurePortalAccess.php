<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Artist app: the signed-in user must have an artist profile. */
class EnsurePortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->active || ! $user->canUsePortal()) {
            abort(403, 'Your login is not linked to an artist profile.');
        }

        return $next($request);
    }
}

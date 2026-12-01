<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Studio back office: admins and front desk only. Artists are sent to their own app. */
class EnsureCrmAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->active) {
            abort(403, 'Your account is inactive.');
        }
        if (! $user->canUseCrm()) {
            return $user->canUsePortal() ? redirect()->route('portal.diary') : abort(403, 'You do not have access to the studio CRM.');
        }

        return $next($request);
    }
}

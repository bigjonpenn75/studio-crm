<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role?->value;

        if (! $role || ! in_array($role, $roles, true)) {
            abort(403, 'You do not have permission to view this page.');
        }

        return $next($request);
    }
}

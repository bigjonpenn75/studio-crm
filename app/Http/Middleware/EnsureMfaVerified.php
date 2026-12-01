<?php

namespace App\Http\Middleware;

use App\Services\Mfa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    public function __construct(private Mfa $mfa) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $this->mfa->isVerified($request)) {
            return redirect()->route('mfa.show');
        }

        return $next($request);
    }
}

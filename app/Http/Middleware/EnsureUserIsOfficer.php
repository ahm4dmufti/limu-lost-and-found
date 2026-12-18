<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registered as the `officer` route middleware alias: 403 for anyone who is not an officer.
 */
class EnsureUserIsOfficer
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isOfficer()) {
            abort(403, 'Only officers can access this resource.');
        }

        return $next($request);
    }
}

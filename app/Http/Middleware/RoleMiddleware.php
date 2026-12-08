<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Page-level access by role.
 * Usage in routes:  ->middleware('role:hq_admin')  or  ->middleware('role:hq_admin,store_manager')
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'Your role does not have access to this page.');
        }

        return $next($request);
    }
}

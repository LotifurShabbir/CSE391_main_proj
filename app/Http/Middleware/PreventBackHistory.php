<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops the browser from keeping signed-in pages in its cache, so pressing Back
 * after logging out asks the server again (and lands on /login) instead of
 * showing a stale copy of the dashboard.
 *
 * Uses $response->headers->set(), which every Symfony response supports
 * (views, redirects, file downloads and streamed responses alike).
 */
class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Fri, 01 Jan 1990 00:00:00 GMT');

        return $response;
    }
}

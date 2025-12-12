<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ForceJson
{
    /**
     * Force API requests to accept JSON so unauthenticated responses return JSON instead of redirect HTML.
     */
    public function handle(Request $request, Closure $next)
    {
        // If the request does not already want JSON, set headers so Laravel treats it as an API/ajax request
        if (! $request->expectsJson()) {
            $request->headers->set('Accept', 'application/json');
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        }

        return $next($request);
    }
}

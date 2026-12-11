<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage on a route group: ->middleware('role:manager') or 'role:manager,administrator'.
 * A signed-in user with another role gets the friendly 403 page.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'This page is not available for your role.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates /api/v1/admin/* — must run after "auth:sanctum", which already
 * produces the 401 for guests. This only decides the 403 case.
 * See docs/PROJECT_ARCHITECTURE.md §5.5.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $next($request);
    }
}

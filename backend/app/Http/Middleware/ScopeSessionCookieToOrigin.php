<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The admin panel and the public frontend are two separate SPAs hitting
 * this one Laravel backend from two different origins (different ports
 * in local dev, different subdomains in production). Browsers scope
 * cookies by (domain, path) only — never by port — so without this, both
 * apps receive and send the exact same session cookie, making a login or
 * logout on either surface affect both ("single identity, two surfaces",
 * docs/PROJECT_ARCHITECTURE.md §5.6's original intentional design).
 *
 * This middleware gives each origin its own session cookie *name* (and,
 * via VerifyCsrfToken, its own CSRF cookie name too), so the two apps
 * never resolve to the same PHP session — fully independent admin vs.
 * public auth, per an explicit 2026-10-03 decision reversing §5.6.
 *
 * Must run before Sanctum's EnsureFrontendRequestsAreStateful/
 * StartSession resolve the session, so it's prepended to both the "web"
 * and "api" middleware groups in bootstrap/app.php.
 */
class ScopeSessionCookieToOrigin
{
    public function handle(Request $request, Closure $next)
    {
        if (static::isAdminOrigin($request)) {
            config(['session.cookie' => config('session.cookie').'-admin']);
        }

        return $next($request);
    }

    /**
     * Origin takes priority (Sanctum's own stateful check already requires
     * it for session-cookie auth to activate at all — see
     * EnsureFrontendRequestsAreStateful::fromFrontend()); Referer is a
     * fallback for the rare case a client only sends that.
     */
    public static function isAdminOrigin(Request $request): bool
    {
        // config(), not env(): env() is null outside config files once
        // `php artisan config:cache` has run (production).
        $adminUrl = (string) config('app.admin_url');

        if ($adminUrl === '') {
            return false;
        }

        $origin = $request->headers->get('origin') ?: $request->headers->get('referer');

        return $origin && str_starts_with(rtrim($origin, '/'), $adminUrl);
    }
}

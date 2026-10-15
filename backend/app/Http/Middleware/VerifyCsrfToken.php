<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Same XSRF-TOKEN mechanism Laravel/Sanctum ship, just a different cookie
 * *name* for admin-origin requests — see ScopeSessionCookieToOrigin's own
 * comment for why both cookies need origin-scoped names. The header name
 * the client sends back ("X-XSRF-TOKEN") is unchanged and never read from
 * a cookie server-side (see PreventRequestForgery::getTokenFromRequest())
 * — only which cookie the *client* reads the token from before sending it
 * differs, so only the outgoing cookie's name needs to change here.
 */
class VerifyCsrfToken extends PreventRequestForgery
{
    public const ADMIN_COOKIE_NAME = 'XSRF-TOKEN-ADMIN';

    /**
     * @param  Request  $request
     * @param  array  $config
     */
    protected function newCookie($request, $config)
    {
        $cookie = parent::newCookie($request, $config);

        if (! ScopeSessionCookieToOrigin::isAdminOrigin($request)) {
            return $cookie;
        }

        return new Cookie(
            self::ADMIN_COOKIE_NAME,
            $cookie->getValue(),
            $cookie->getExpiresTime(),
            $cookie->getPath(),
            $cookie->getDomain(),
            $cookie->isSecure(),
            $cookie->isHttpOnly(),
            $cookie->isRaw(),
            $cookie->getSameSite(),
        );
    }
}

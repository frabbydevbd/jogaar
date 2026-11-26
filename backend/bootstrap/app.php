<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\ScopeSessionCookieToOrigin;
use App\Http\Middleware\VerifyCsrfToken;
use App\Services\ErrorAlertService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Enables Sanctum SPA cookie auth for the stateful domains listed
        // in config/sanctum.php — see docs/PROJECT_ARCHITECTURE.md §5.
        $middleware->statefulApi();

        // Admin panel and public frontend get fully independent sessions —
        // see ScopeSessionCookieToOrigin's own comment. Must run before
        // Sanctum's stateful wrapper / StartSession resolve the session in
        // either group, so it's prepended, not appended, to both.
        $middleware->prependToGroup('web', ScopeSessionCookieToOrigin::class);
        $middleware->prependToGroup('api', ScopeSessionCookieToOrigin::class);
        $middleware->replaceInGroup('web', PreventRequestForgery::class, VerifyCsrfToken::class);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // E-mail ERROR_ALERT_EMAIL about unhandled errors (throttled; off
        // when unset). Runs in addition to the normal log entry.
        $exceptions->report(function (Throwable $e) {
            app(ErrorAlertService::class)->report($e);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Keep every API error on the documented {success,message,errors}
        // envelope — see docs/API_DOCUMENTATION.md §1.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'errors' => (object) [],
                ], 401);
            }
        });

        // Laravel converts Illuminate\Auth\Access\AuthorizationException into
        // this Symfony exception before any renderable callback runs (see
        // Handler::prepareException()), so this is the type to intercept.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'This action is unauthorized.',
                    'errors' => (object) [],
                ], 403);
            }
        });

        // Phase 5.7 — brute-force throttling on /auth/login and
        // /auth/register (docs/API_DOCUMENTATION.md §11) needs the same
        // envelope as every other API error. Retry-After/X-RateLimit-* are
        // carried over so a client can tell how long to wait.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Too many attempts. Please try again later.',
                    'errors' => (object) [],
                ], 429, $e->getHeaders());
            }
        });
    })->create();

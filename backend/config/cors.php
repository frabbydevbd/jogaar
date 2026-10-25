<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Explicit origins only — required because supports_credentials is true
    // (a wildcard origin is rejected by browsers when credentials are sent).
    // See docs/PROJECT_ARCHITECTURE.md §5 and docs/DEPLOYMENT.md §3.
    //
    // Both the "localhost" and "127.0.0.1" forms of the dev frontend/admin
    // are listed — a browser treats them as different origins even though
    // they're the same machine, and the dev server is reachable at either
    // one. Without both, any client-side request (filters, pagination,
    // signals, locale switch) silently fails CORS while SSR-rendered pages
    // still work fine (server-to-server fetches aren't subject to it) —
    // found via a real "the filter doesn't work" report that was actually
    // this, not an application bug.
    'allowed_origins' => array_unique(array_filter([
        env('FRONTEND_URL', 'http://localhost:3000'),
        env('ADMIN_URL', 'http://localhost:5173'),
        env('APP_ENV') !== 'production' ? 'http://127.0.0.1:3000' : null,
        env('APP_ENV') !== 'production' ? 'http://127.0.0.1:5173' : null,
    ])),

    // Outside production, any localhost/127.0.0.1 port is allowed too: a
    // second `nuxt dev` (or Vite) silently moves to the next free port
    // (3001, 5174, ...), and the symptom is the same confusing "SSR shows
    // data, then the client fetch says Something went wrong" as above.
    'allowed_origins_patterns' => env('APP_ENV') !== 'production'
        ? ['#^http://(localhost|127\.0\.0\.1)(:\d+)?$#']
        : [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];

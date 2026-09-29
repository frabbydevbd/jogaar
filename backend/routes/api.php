<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Versioned per docs/API_DOCUMENTATION.md. Public and admin surfaces are
| kept in separate files but share the same "v1" prefix and the same
| Sanctum SPA cookie auth (docs/PROJECT_ARCHITECTURE.md §5).
|
*/

Route::get('/v1/health', fn () => response()->json([
    'success' => true,
    'message' => 'OK',
    'data' => ['status' => 'ok'],
]));

Route::prefix('v1')->group(base_path('routes/api_v1.php'));

Route::prefix('v1/admin')
    ->middleware(['auth:sanctum', 'admin'])
    ->group(base_path('routes/api_v1_admin.php'));

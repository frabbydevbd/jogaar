<?php

use App\Http\Controllers\Api\V1\Admin\AnalyticsController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\CmsPageController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\Admin\IndustryController;
use App\Http\Controllers\Api\V1\Admin\LocationController;
use App\Http\Controllers\Api\V1\Admin\ProblemChallengeController;
use App\Http\Controllers\Api\V1\Admin\ProblemCommentController;
use App\Http\Controllers\Api\V1\Admin\ProblemController;
use App\Http\Controllers\Api\V1\Admin\ProblemEvidenceController;
use App\Http\Controllers\Api\V1\Admin\ProblemReportController;
use App\Http\Controllers\Api\V1\Admin\ProblemSuggestionController;
use App\Http\Controllers\Api\V1\Admin\SiteSettingController;
use App\Http\Controllers\Api\V1\Admin\SolutionController;
use App\Http\Controllers\Api\V1\Admin\SolutionFeedbackController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Admin\WeeklyChallengeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API (/api/v1/admin/*)
|--------------------------------------------------------------------------
|
| Loaded with the "v1/admin" prefix by routes/api.php, which already
| applies "auth:sanctum" + "admin" (EnsureUserIsAdmin) to this whole file —
| see docs/PROJECT_ARCHITECTURE.md §5.5 and docs/ADMIN_MODULES.md.
*/

Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/analytics', [AnalyticsController::class, 'index']);

Route::get('/site-settings', [SiteSettingController::class, 'index']);
Route::put('/site-settings', [SiteSettingController::class, 'update']);

Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{user}', [UserController::class, 'show']);
Route::put('/users/{user}/status', [UserController::class, 'updateStatus']);
Route::put('/users/{user}/role', [UserController::class, 'updateRole']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/categories', [CategoryController::class, 'store']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::put('/categories/{category}', [CategoryController::class, 'update']);
Route::put('/categories/{category}/status', [CategoryController::class, 'updateStatus']);

Route::get('/industries', [IndustryController::class, 'index']);
Route::post('/industries', [IndustryController::class, 'store']);
Route::get('/industries/{industry}', [IndustryController::class, 'show']);
Route::put('/industries/{industry}', [IndustryController::class, 'update']);
Route::put('/industries/{industry}/status', [IndustryController::class, 'updateStatus']);

Route::get('/locations', [LocationController::class, 'index']);
Route::post('/locations', [LocationController::class, 'store']);
Route::get('/locations/{location}', [LocationController::class, 'show']);
Route::put('/locations/{location}', [LocationController::class, 'update']);
Route::put('/locations/{location}/status', [LocationController::class, 'updateStatus']);

Route::get('/problems', [ProblemController::class, 'index']);
Route::get('/problems/{id}', [ProblemController::class, 'show']);
Route::put('/problems/{id}', [ProblemController::class, 'update']);
Route::put('/problems/{id}/status', [ProblemController::class, 'updateStatus']);
Route::put('/problems/{id}/featured', [ProblemController::class, 'updateFeatured']);
Route::post('/problems/{id}/merge', [ProblemController::class, 'merge']);

// A submitter's "Others" category/location — approve creates a real
// Category/Location and assigns it; dismiss just discards the text.
Route::post('/problems/{id}/suggestions/category/approve', [ProblemSuggestionController::class, 'approveCategory']);
Route::post('/problems/{id}/suggestions/location/approve', [ProblemSuggestionController::class, 'approveLocation']);
Route::delete('/problems/{id}/suggestions/{kind}', [ProblemSuggestionController::class, 'dismiss'])->whereIn('kind', ['category', 'location']);

Route::get('/problems/{problemId}/evidence', [ProblemEvidenceController::class, 'index']);
Route::post('/problems/{problemId}/evidence', [ProblemEvidenceController::class, 'store']);
Route::put('/problems/{problemId}/evidence/{evidence}', [ProblemEvidenceController::class, 'update']);
Route::put('/problems/{problemId}/evidence/{evidence}/status', [ProblemEvidenceController::class, 'updateStatus']);

// Visibility-only panel — same read-plus-hide/unhide shape as evidence
// above. See docs/COMMENT_DOMAIN_DESIGN.md §11.
Route::get('/problems/{id}/comments', [ProblemCommentController::class, 'index']);
Route::put('/problems/{id}/comments/{comment}/status', [ProblemCommentController::class, 'updateStatus']);

Route::get('/problem-reports', [ProblemReportController::class, 'index']);
Route::get('/problem-reports/{id}', [ProblemReportController::class, 'show']);
Route::put('/problem-reports/{report}/status', [ProblemReportController::class, 'updateStatus']);

// Three separate, single-purpose actions — no generic status endpoint, per
// docs/SOLUTION_DOMAIN_DESIGN.md's Phase 5.2 instructions (a deliberate
// divergence from /problems/{id}/status).
Route::get('/solutions', [SolutionController::class, 'index']);
Route::get('/solutions/{id}', [SolutionController::class, 'show']);
Route::post('/solutions/{id}/publish', [SolutionController::class, 'publish']);
Route::post('/solutions/{id}/reject', [SolutionController::class, 'reject']);
Route::post('/solutions/{id}/archive', [SolutionController::class, 'archive']);

// Hide/unhide only — mirrors /problems/{problemId}/evidence/{evidence}/status.
// See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §11/§16.
Route::put('/solutions/{id}/feedback/{feedbackId}/status', [SolutionFeedbackController::class, 'updateStatus']);

// CMS — mirrors CategoryController's exact CRUD shape (no delete, status
// toggle only). See docs/DATABASE_DESIGN.md §10.
Route::get('/cms/pages', [CmsPageController::class, 'index']);
Route::post('/cms/pages', [CmsPageController::class, 'store']);
Route::get('/cms/pages/{id}', [CmsPageController::class, 'show']);
Route::put('/cms/pages/{id}', [CmsPageController::class, 'update']);
Route::put('/cms/pages/{id}/status', [CmsPageController::class, 'updateStatus']);

Route::get('/cms/faqs', [FaqController::class, 'index']);
Route::post('/cms/faqs', [FaqController::class, 'store']);
Route::get('/cms/faqs/{id}', [FaqController::class, 'show']);
Route::put('/cms/faqs/{id}', [FaqController::class, 'update']);
Route::put('/cms/faqs/{id}/status', [FaqController::class, 'updateStatus']);

// "Can You Solve This?" curation — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
Route::get('/problem-challenges', [ProblemChallengeController::class, 'index']);
Route::post('/problem-challenges', [ProblemChallengeController::class, 'store']);
Route::get('/problem-challenges/{id}', [ProblemChallengeController::class, 'show']);
Route::put('/problem-challenges/{id}', [ProblemChallengeController::class, 'update']);
Route::put('/problem-challenges/{id}/status', [ProblemChallengeController::class, 'updateStatus']);

// Weekly Challenge curation — mirrors the Admin\FaqController shape. See
// docs/WEEKLY_CHALLENGE_DESIGN.md §4.
Route::get('/weekly-challenges', [WeeklyChallengeController::class, 'index']);
Route::post('/weekly-challenges', [WeeklyChallengeController::class, 'store']);
Route::get('/weekly-challenges/{id}', [WeeklyChallengeController::class, 'show']);
Route::put('/weekly-challenges/{id}', [WeeklyChallengeController::class, 'update']);
Route::put('/weekly-challenges/{id}/status', [WeeklyChallengeController::class, 'updateStatus']);

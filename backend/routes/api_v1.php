<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuilderController;
use App\Http\Controllers\Api\V1\CanYouSolveThisController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CmsPageController;
use App\Http\Controllers\Api\V1\EmailPreferenceController;
use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\IndustryController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MyNotificationController;
use App\Http\Controllers\Api\V1\MyProblemController;
use App\Http\Controllers\Api\V1\MySolutionController;
use App\Http\Controllers\Api\V1\ProblemBuilderController;
use App\Http\Controllers\Api\V1\ProblemCommentController;
use App\Http\Controllers\Api\V1\ProblemController;
use App\Http\Controllers\Api\V1\ProblemPulseController;
use App\Http\Controllers\Api\V1\ProblemValidationController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\SiteSettingController;
use App\Http\Controllers\Api\V1\SocialCardController;
use App\Http\Controllers\Api\V1\SolutionController;
use App\Http\Controllers\Api\V1\SolutionFeedbackController;
use App\Http\Controllers\Api\V1\SolutionSignalController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\WeeklyChallengeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API (/api/v1/*)
|--------------------------------------------------------------------------
|
| Loaded with the "v1" prefix by routes/api.php. Module routes are added
| here as each module is implemented — see docs/API_DOCUMENTATION.md for
| the full endpoint list (Tags, Builders, Solutions, Search, Notifications, CMS).
*/

// Brute-force protection — see docs/API_DOCUMENTATION.md §11.
Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
// "Sign in with Google" — verifies a Google ID token, see AuthenticationService::loginWithGoogle().
Route::post('/auth/google', [AuthController::class, 'google'])->middleware('throttle:6,1');

// Phone + OTP sign-in — 404 until an SMS provider is configured (PhoneAuthService).
Route::post('/auth/phone/code', [AuthController::class, 'phoneCode'])->middleware('throttle:6,1');
Route::post('/auth/phone/verify', [AuthController::class, 'phoneVerify'])->middleware('throttle:10,1');

// One-click unsubscribe from notification e-mails — signed link, no login.
Route::get('/email/unsubscribe/{user}', [EmailPreferenceController::class, 'unsubscribe'])->middleware('signed')->name('email.unsubscribe');
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1');

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/industries', [IndustryController::class, 'index']);
Route::get('/industries/{slug}', [IndustryController::class, 'show']);

Route::get('/locations', [LocationController::class, 'index']);
Route::get('/locations/{slug}', [LocationController::class, 'show']);

// Published only — see ProblemService::listPublic()/findPublishedBySlug().
Route::get('/problems', [ProblemController::class, 'index']);
Route::get('/problems/{slug}', [ProblemController::class, 'show']);

// Aggregate counts only — viewing does not require auth, see
// docs/PROBLEM_VALIDATION_DESIGN.md §8. Mutating actions are below, in the
// auth:sanctum group.
Route::get('/problems/{id}/validation-summary', [ProblemValidationController::class, 'summary']);

// Public read, no auth required — identity is public for every viewer, see
// docs/COMMENT_DOMAIN_DESIGN.md §8. Mutating actions are below, in the
// auth:sanctum group.
Route::get('/problems/{id}/comments', [ProblemCommentController::class, 'index']);

// Published only, newest-first, no search/filters — the homepage's
// "Recent Solutions" need. See SolutionService::listPublic()'s doc-comment
// and docs/SOLUTION_DOMAIN_DESIGN.md's updated status note.
Route::get('/solutions', [SolutionController::class, 'index']);

// Published only — see SolutionService::findPublishedBySlug(). See
// docs/SOLUTION_DOMAIN_DESIGN.md §15.
Route::get('/solutions/{slug}', [SolutionController::class, 'show']);

// Minimal, no-new-table builder directory — see
// docs/BUILDER_DOMAIN_DESIGN.md §3/§7. A "builder" is any User with >=1
// problem_builders row; {id, name} + a plain commitment count is the
// ceiling of what's ever shown, same privacy posture as the existing
// per-problem builder attribution.
Route::get('/builders', [BuilderController::class, 'index']);
Route::get('/builders/{id}', [BuilderController::class, 'show']);

// Public CMS — published/active only. See docs/DATABASE_DESIGN.md §10.
Route::get('/pages', [CmsPageController::class, 'index']);
Route::get('/pages/{slug}', [CmsPageController::class, 'show']);
Route::get('/faqs', [FaqController::class, 'index']);

// Global search across published Problems and active Categories/
// Industries/Locations — see docs/API_DOCUMENTATION.md §7. Solutions are
// deliberately not included (see docs/SOLUTION_DOMAIN_DESIGN.md).
Route::get('/search', [SearchController::class, 'search']);

// Slug + updated_at of every public record — consumed by the Nuxt
// /sitemap.xml route, see SitemapService and docs/FRONTEND_ROUTES.md §5.
Route::get('/sitemap', [SitemapController::class, 'index']);

// SEO defaults + GA4/GTM/Meta Pixel IDs rendered into every page's <head>
// — see docs/SEO_AND_TRACKING_DESIGN.md. Admin-managed, nothing secret.
Route::get('/site-settings', [SiteSettingController::class, 'index']);

// Public "what's happening right now" snapshot — observational, not a
// ranking system. See docs/PROBLEM_PULSE_DESIGN.md.
Route::get('/problem-pulse', [ProblemPulseController::class, 'index']);

// A single curated challenge snapshot, not a list — see
// docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
Route::get('/can-you-solve-this', [CanYouSolveThisController::class, 'show']);

// A single current-week challenge snapshot, not a list — see
// docs/WEEKLY_CHALLENGE_DESIGN.md. Deliberately distinct from
// /can-you-solve-this above: explicit week_start/week_end cadence with
// overlap prevention, not an optional ad-hoc schedule.
Route::get('/weekly-challenge', [WeeklyChallengeController::class, 'show']);

// Branded, cached 1200×630 PNG social cards — see
// docs/SOCIAL_CARDS_DESIGN.md. `?download=1` on any of these sends
// Content-Disposition: attachment instead of inline.
Route::get('/social-cards/problem/{slug}', [SocialCardController::class, 'problem']);
Route::get('/social-cards/can-you-solve-this', [SocialCardController::class, 'canYouSolveThis']);
Route::get('/social-cards/weekly-challenge', [SocialCardController::class, 'weeklyChallenge']);
Route::get('/social-cards/problem-pulse', [SocialCardController::class, 'problemPulse']);
Route::get('/social-cards/solution/{slug}', [SocialCardController::class, 'solution']);
// Client-side-only events (share-button clicks, image downloads) — the
// only two analytics events this project records from outside an
// existing lifecycle Service, since neither corresponds to a real
// backend action. Optional auth: recorded with a null user_id for a
// guest, same as problem_view/solution_view.
Route::post('/social-cards/track', [SocialCardController::class, 'track'])->middleware('throttle:social-card-track');

// Write endpoints below carry a named limiter (throttle:submissions /
// comments / reactions) — defined in AppServiceProvider, see
// docs/API_DOCUMENTATION.md §11. Owner edits/deletes of their own drafts
// and notification read-marking are not throttled.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    Route::put('/user/notification-preferences', [UserController::class, 'updateNotificationPreferences']);
    Route::post('/user/phone/code', [UserController::class, 'phoneCode'])->middleware('throttle:6,1');
    Route::post('/user/phone/verify', [UserController::class, 'phoneVerify'])->middleware('throttle:10,1');
    Route::put('/user/password', [UserController::class, 'updatePassword']);

    Route::post('/problems', [ProblemController::class, 'store'])->middleware('throttle:submissions');
    Route::post('/problems/{id}/report', [ProblemController::class, 'report'])->middleware('throttle:submissions');

    Route::post('/problems/{id}/validations', [ProblemValidationController::class, 'store'])->middleware('throttle:reactions');
    Route::put('/problems/{id}/validations/{signalType}', [ProblemValidationController::class, 'update'])->middleware('throttle:reactions');
    Route::delete('/problems/{id}/validations/{signalType}', [ProblemValidationController::class, 'destroy'])->middleware('throttle:reactions');

    Route::post('/problems/{id}/builders', [ProblemBuilderController::class, 'store'])->middleware('throttle:reactions');
    Route::delete('/problems/{id}/builders', [ProblemBuilderController::class, 'destroy'])->middleware('throttle:reactions');

    // Self-commenting allowed — see docs/COMMENT_DOMAIN_DESIGN.md §3.
    Route::post('/problems/{id}/comments', [ProblemCommentController::class, 'store'])->middleware('throttle:comments');
    Route::put('/problems/{id}/comments/{commentId}', [ProblemCommentController::class, 'update'])->middleware('throttle:comments');
    Route::delete('/problems/{id}/comments/{commentId}', [ProblemCommentController::class, 'destroy'])->middleware('throttle:comments');

    // Create only — published-Problem gate lives in SolutionController::store().
    // See docs/SOLUTION_DOMAIN_DESIGN.md §17. No builder-commitment prerequisite.
    Route::post('/problems/{id}/solutions', [SolutionController::class, 'store'])->middleware('throttle:submissions');

    // The caller's own problems, any status — see
    // docs/PROBLEM_DOMAIN_DESIGN.md §21 and MyProblemController.
    Route::get('/my/problems', [MyProblemController::class, 'index']);
    Route::get('/my/problems/{id}', [MyProblemController::class, 'show']);
    Route::put('/my/problems/{id}', [MyProblemController::class, 'update']);
    Route::delete('/my/problems/{id}', [MyProblemController::class, 'destroy']);
    Route::post('/my/problems/{id}/submit', [MyProblemController::class, 'submit'])->middleware('throttle:submissions');
    Route::post('/my/problems/{id}/evidence', [MyProblemController::class, 'storeEvidence'])->middleware('throttle:submissions');

    // The caller's own solutions, any status — mirrors MyProblemController.
    // See docs/SOLUTION_DOMAIN_DESIGN.md §17.
    Route::get('/my/solutions', [MySolutionController::class, 'index']);
    Route::get('/my/solutions/{id}', [MySolutionController::class, 'show']);
    Route::put('/my/solutions/{id}', [MySolutionController::class, 'update']);
    Route::delete('/my/solutions/{id}', [MySolutionController::class, 'destroy']);
    Route::post('/my/solutions/{id}/submit', [MySolutionController::class, 'submit'])->middleware('throttle:submissions');

    // The caller's own notifications — see docs/NOTIFICATIONS_DESIGN.md.
    // `unread-count` before `{id}/read` so "unread-count" is never matched
    // as an `{id}` segment.
    Route::get('/my/notifications', [MyNotificationController::class, 'index']);
    Route::get('/my/notifications/unread-count', [MyNotificationController::class, 'unreadCount']);
    Route::post('/my/notifications/read-all', [MyNotificationController::class, 'markAllRead']);
    Route::post('/my/notifications/{id}/read', [MyNotificationController::class, 'markRead']);

    // Structured Solution signals — see
    // docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§17.
    Route::post('/solutions/{id}/signals', [SolutionSignalController::class, 'store'])->middleware('throttle:reactions');
    Route::put('/solutions/{id}/signals/{signalType}', [SolutionSignalController::class, 'update'])->middleware('throttle:reactions');
    Route::delete('/solutions/{id}/signals/{signalType}', [SolutionSignalController::class, 'destroy'])->middleware('throttle:reactions');

    // Qualitative Solution feedback — one record per (solution, user), no
    // {feedbackId} needed here. See
    // docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§17.
    Route::post('/solutions/{id}/feedback', [SolutionFeedbackController::class, 'store'])->middleware('throttle:reactions');
    Route::put('/solutions/{id}/feedback', [SolutionFeedbackController::class, 'update'])->middleware('throttle:reactions');
    Route::delete('/solutions/{id}/feedback', [SolutionFeedbackController::class, 'destroy'])->middleware('throttle:reactions');
});

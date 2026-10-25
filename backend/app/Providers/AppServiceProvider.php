<?php

namespace App\Providers;

use App\Models\User;
use App\Services\CmsHtmlSanitizer;
use App\Services\Search\MysqlSearchService;
use App\Services\Search\SearchServiceInterface;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // SearchServiceInterface has exactly one implementation today, with
        // no need for per-request dynamic selection. A plain container
        // binding is the simplest way to satisfy the same "swap it in one place" goal
        // for a single-implementation interface. See docs/API_DOCUMENTATION.md
        // §7 and the Phase 5.11 final report for the full discussion.
        $this->app->bind(SearchServiceInterface::class, MysqlSearchService::class);

        // Stateless, and its config is built once in the constructor.
        $this->app->singleton(CmsHtmlSanitizer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The reset link must point at the Nuxt frontend (there's no
        // server-rendered reset form here, only an API) — FRONTEND_URL via
        // config('app.frontend_url'), never env() here: env() returns null
        // outside config files once config is cached in production.
        // See docs/API_DOCUMENTATION.md §2.
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $frontendUrl = config('app.frontend_url');

            return "{$frontendUrl}/reset-password?".http_build_query([
                'token' => $token,
                'email' => $user->email,
            ]);
        });

        $this->configureRateLimiting();
    }

    /**
     * Named limiters for the public write endpoints — see
     * docs/API_DOCUMENTATION.md §11. Keyed per user (every route using
     * these is behind auth:sanctum except social-card-track, which falls
     * back to IP for guests). Each limiter pairs a per-minute burst cap with
     * a per-hour ceiling; the two need distinct `by()` keys or they'd share
     * one counter.
     */
    protected function configureRateLimiting(): void
    {
        $key = fn (Request $request): string => $request->user()
            ? 'user:'.$request->user()->getAuthIdentifier()
            : 'ip:'.$request->ip();

        // Comment create/edit/delete.
        RateLimiter::for('comments', fn (Request $request) => [
            Limit::perMinute(10)->by('minute:'.$key($request)),
            Limit::perHour(60)->by('hour:'.$key($request)),
        ]);

        // New Problems/Solutions, submit-for-review, evidence uploads,
        // reports — each creates moderation work for an admin.
        RateLimiter::for('submissions', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$key($request)),
            Limit::perHour(30)->by('hour:'.$key($request)),
        ]);

        // Toggle-style actions: Problem validations, builder commitments,
        // Solution signals and feedback. Looser per-minute cap since a real
        // user clicks several of these in a row on one page.
        RateLimiter::for('reactions', fn (Request $request) => [
            Limit::perMinute(30)->by('minute:'.$key($request)),
            Limit::perHour(300)->by('hour:'.$key($request)),
        ]);

        // The only unauthenticated write outside /auth/* — guests included.
        RateLimiter::for('social-card-track', fn (Request $request) => [
            Limit::perMinute(30)->by('minute:'.$key($request)),
        ]);
    }
}

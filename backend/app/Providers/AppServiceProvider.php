<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Search\MysqlSearchService;
use App\Services\Search\SearchServiceInterface;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // SearchServiceInterface has exactly one implementation today, with
        // no need for per-request dynamic selection (unlike AiProviderInterface,
        // which is resolved via a config-driven driver map inside
        // AiProcessingService because multiple driver rows can be configured
        // simultaneously — see config/ai.php). A plain container binding is
        // the simplest way to satisfy the same "swap it in one place" goal
        // for a single-implementation interface. See docs/API_DOCUMENTATION.md
        // §7 and the Phase 5.11 final report for the full discussion.
        $this->app->bind(SearchServiceInterface::class, MysqlSearchService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The reset link must point at the Nuxt frontend (there's no
        // server-rendered reset form here, only an API) — reuses the
        // existing FRONTEND_URL env var (already used by config/cors.php),
        // not a new one. See docs/API_DOCUMENTATION.md §2.
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');

            return "{$frontendUrl}/reset-password?".http_build_query([
                'token' => $token,
                'email' => $user->email,
            ]);
        });
    }
}

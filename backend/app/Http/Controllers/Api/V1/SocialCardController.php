<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\Solution;
use App\Services\AnalyticsService;
use App\Services\SocialCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public, branded 1200×630 PNG social cards — see
 * docs/SOCIAL_CARDS_DESIGN.md. Every route here only ever serves a card
 * for a published/currently-active public entity; a missing or
 * non-public entity is a `404`, exactly like every other public
 * Problem/Solution endpoint — never a different error that would confirm
 * some other state exists.
 */
class SocialCardController extends Controller
{
    public function __construct(
        protected SocialCardService $socialCardService,
    ) {}

    public function problem(Request $request, string $slug): Response
    {
        $problem = Problem::query()->where('slug', $slug)->first();
        $path = $problem ? $this->socialCardService->problemCardPath($problem) : null;

        return $this->serve($path, $request, 'problem');
    }

    public function canYouSolveThis(Request $request): Response
    {
        $path = $this->socialCardService->canYouSolveThisCardPath();

        return $this->serve($path, $request, 'can_you_solve_this');
    }

    public function weeklyChallenge(Request $request): Response
    {
        $path = $this->socialCardService->weeklyChallengeCardPath();

        return $this->serve($path, $request, 'weekly_challenge');
    }

    public function problemPulse(Request $request): Response
    {
        $path = $this->socialCardService->problemPulseCardPath();

        return $this->serve($path, $request, 'problem_pulse');
    }

    public function solution(Request $request, string $slug): Response
    {
        $solution = Solution::query()->where('slug', $slug)->first();
        $path = $solution ? $this->socialCardService->solutionCardPath($solution) : null;

        return $this->serve($path, $request, 'solution');
    }

    /**
     * `?download=1` sends `Content-Disposition: attachment` for the
     * explicit "Download Image" action (Step 8) — same file, same cache
     * entry, just a different response header; never a second generated
     * copy.
     */
    protected function serve(?string $path, Request $request, string $cardType): Response
    {
        if (! $path) {
            abort(404, 'No card available.');
        }

        $filename = "jogaar-{$cardType}.png";
        $download = $request->boolean('download');

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            // Social-platform crawlers (and browsers) may cache this for a
            // while — the URL itself stays stable; its *content* changes
            // only when the underlying cache key changes (see
            // SocialCardService::cacheKey()'s own hourly bucket + the
            // entity's own updated_at).
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * `social_share_clicked`/`social_card_downloaded` — the only two
     * client-side-only events this project tracks (everything else is
     * recorded from inside an existing Service, triggered by a real
     * backend action). See docs/SOCIAL_CARDS_DESIGN.md §9/§10.
     */
    public function track(Request $request, AnalyticsService $analyticsService): JsonResponse
    {
        $data = $request->validate([
            'event' => ['required', Rule::in(['share_clicked', 'card_downloaded'])],
            'card_type' => ['required', Rule::in(SocialCardService::TYPES)],
            'entity_type' => ['nullable', 'string', 'max:50'],
            'entity_id' => ['nullable', 'integer'],
            'platform' => ['nullable', 'string', Rule::in(['facebook', 'linkedin', 'x', 'whatsapp', 'messenger', 'copy_link', 'native'])],
        ]);

        $eventName = $data['event'] === 'share_clicked'
            ? AnalyticsEvent::SOCIAL_SHARE_CLICKED
            : AnalyticsEvent::SOCIAL_CARD_DOWNLOADED;

        $metadata = array_filter([
            'card_type' => $data['card_type'],
            'platform' => $data['platform'] ?? null,
        ], fn ($value) => $value !== null);

        $analyticsService->record(
            $eventName, $request->user(), $data['entity_type'] ?? null, $data['entity_id'] ?? null, $metadata ?: null,
        );

        return ApiResponse::success(null, 'OK');
    }
}

<?php

namespace Tests\Feature\SocialCard;

use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemChallenge;
use App\Models\Solution;
use App\Models\WeeklyChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Shareable Social Cards — see docs/SOCIAL_CARDS_DESIGN.md. Covers
 * public/published-only gating, image response shape, caching, and the
 * new client-side analytics events.
 */
class SocialCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    // --- Problem card ---

    public function test_published_problem_returns_a_png_card(): void
    {
        $problem = Problem::factory()->published()->create();

        $response = $this->get("/api/v1/social-cards/problem/{$problem->slug}");

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        // BinaryFileResponse streams the file directly rather than
        // buffering it into getContent() — read the underlying file
        // instead, same as the cache/invalidation tests below.
        $this->assertStringStartsWith("\x89PNG", file_get_contents($response->getFile()->getPathname()));
    }

    public function test_draft_problem_card_is_404(): void
    {
        $problem = Problem::factory()->create(['status' => Problem::STATUS_DRAFT]);

        $this->get("/api/v1/social-cards/problem/{$problem->slug}")->assertStatus(404);
    }

    public function test_archived_problem_card_is_404(): void
    {
        $problem = Problem::factory()->published()->create();
        $problem->update(['status' => Problem::STATUS_ARCHIVED]);

        $this->get("/api/v1/social-cards/problem/{$problem->slug}")->assertStatus(404);
    }

    public function test_nonexistent_problem_slug_is_404(): void
    {
        $this->get('/api/v1/social-cards/problem/does-not-exist')->assertStatus(404);
    }

    public function test_download_param_sets_attachment_disposition(): void
    {
        $problem = Problem::factory()->published()->create();

        $response = $this->get("/api/v1/social-cards/problem/{$problem->slug}?download=1");

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_without_download_param_disposition_is_inline(): void
    {
        $problem = Problem::factory()->published()->create();

        $response = $this->get("/api/v1/social-cards/problem/{$problem->slug}");

        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_the_same_card_is_served_from_cache_on_a_second_request(): void
    {
        $problem = Problem::factory()->published()->create();

        $first = $this->get("/api/v1/social-cards/problem/{$problem->slug}");
        $first->assertOk();

        // Exactly one file was written to the public disk for this
        // problem — a second request must not generate (and store)
        // another, different file.
        $filesAfterFirst = collect(Storage::disk('public')->files('social-cards'))->count();

        $second = $this->get("/api/v1/social-cards/problem/{$problem->slug}");
        $second->assertOk();

        $filesAfterSecond = collect(Storage::disk('public')->files('social-cards'))->count();

        $this->assertSame($filesAfterFirst, $filesAfterSecond);
        $this->assertSame($first->getFile()->getPathname(), $second->getFile()->getPathname());
    }

    public function test_editing_the_problem_title_changes_the_cached_card(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'Original title']);
        $first = $this->get("/api/v1/social-cards/problem/{$problem->slug}");

        $problem->touch();
        $problem->update(['title' => 'A brand new title']);

        $second = $this->get("/api/v1/social-cards/problem/{$problem->slug}");

        // A real content change (new updated_at) must not keep serving
        // the stale cached bytes.
        $firstBytes = file_get_contents($first->getFile()->getPathname());
        $secondBytes = file_get_contents($second->getFile()->getPathname());
        $this->assertNotSame($firstBytes, $secondBytes);
    }

    // --- Solution card ---

    public function test_published_solution_returns_a_png_card(): void
    {
        $solution = Solution::factory()->published()->create();

        $response = $this->get("/api/v1/social-cards/solution/{$solution->slug}");

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
    }

    public function test_draft_solution_card_is_404(): void
    {
        $solution = Solution::factory()->create(['status' => Solution::STATUS_DRAFT]);

        $this->get("/api/v1/social-cards/solution/{$solution->slug}")->assertStatus(404);
    }

    // --- Can You Solve This card ---

    public function test_can_you_solve_this_card_is_404_when_no_active_challenge(): void
    {
        $this->get('/api/v1/social-cards/can-you-solve-this')->assertStatus(404);
    }

    public function test_can_you_solve_this_card_is_served_when_a_challenge_is_active(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();

        $response = $this->get('/api/v1/social-cards/can-you-solve-this');

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
    }

    // --- Weekly Challenge card ---

    public function test_weekly_challenge_card_is_404_when_no_current_challenge(): void
    {
        $this->get('/api/v1/social-cards/weekly-challenge')->assertStatus(404);
    }

    public function test_weekly_challenge_card_is_served_when_a_challenge_is_current(): void
    {
        $problem = Problem::factory()->published()->create();
        WeeklyChallenge::factory()->for($problem)->create([
            'status' => WeeklyChallenge::STATUS_ACTIVE,
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);

        $this->get('/api/v1/social-cards/weekly-challenge')->assertOk();
    }

    // --- Problem Pulse card ---

    public function test_problem_pulse_card_is_always_available(): void
    {
        $this->get('/api/v1/social-cards/problem-pulse')->assertOk();
    }

    // --- Analytics tracking ---

    public function test_share_clicked_event_is_recorded(): void
    {
        $problem = Problem::factory()->published()->create();

        $this->postJson('/api/v1/social-cards/track', [
            'event' => 'share_clicked',
            'card_type' => 'problem',
            'entity_type' => 'problem',
            'entity_id' => $problem->id,
            'platform' => 'whatsapp',
        ])->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::SOCIAL_SHARE_CLICKED,
            'entity_id' => $problem->id,
        ]);
    }

    public function test_card_downloaded_event_is_recorded_for_a_guest(): void
    {
        $this->postJson('/api/v1/social-cards/track', [
            'event' => 'card_downloaded',
            'card_type' => 'problem_pulse',
        ])->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::SOCIAL_CARD_DOWNLOADED,
            'user_id' => null,
        ]);
    }

    public function test_an_invalid_card_type_is_rejected(): void
    {
        $this->postJson('/api/v1/social-cards/track', [
            'event' => 'share_clicked',
            'card_type' => 'not_a_real_type',
        ])->assertStatus(422)->assertJsonValidationErrors('card_type');
    }

    public function test_an_invalid_platform_is_rejected(): void
    {
        $this->postJson('/api/v1/social-cards/track', [
            'event' => 'share_clicked',
            'card_type' => 'problem',
            'platform' => 'myspace',
        ])->assertStatus(422)->assertJsonValidationErrors('platform');
    }

    public function test_an_invalid_event_name_is_rejected(): void
    {
        $this->postJson('/api/v1/social-cards/track', [
            'event' => 'something_else',
            'card_type' => 'problem',
        ])->assertStatus(422)->assertJsonValidationErrors('event');
    }
}

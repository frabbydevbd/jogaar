<?php

namespace Tests\Feature\RateLimit;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Named limiters on the public write endpoints — see
 * docs/API_DOCUMENTATION.md §11 and AppServiceProvider::configureRateLimiting().
 * Every attempt counts toward the limit, including ones that fail
 * validation, so most of these drive the counter with cheap 422s.
 */
class WriteThrottleTest extends TestCase
{
    use RefreshDatabase;

    // --- comments: 10/min, 60/hour ---

    public function test_commenting_is_rate_limited_after_ten_per_minute(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => "Comment {$i}"])
                ->assertStatus(201);
        }

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'One too many']);

        $response->assertStatus(429)
            ->assertJson(['success' => false, 'message' => 'Too many attempts. Please try again later.'])
            ->assertHeader('Retry-After');
        $this->assertDatabaseMissing('problem_comments', ['body' => 'One too many']);
    }

    public function test_commenting_has_an_hourly_ceiling_beyond_the_per_minute_window(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($minute = 0; $minute < 6; $minute++) {
            for ($i = 0; $i < 10; $i++) {
                $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [])->assertStatus(422);
            }
            $this->travel(61)->seconds();
        }

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [])->assertStatus(429);
    }

    public function test_comment_limit_is_per_user(): void
    {
        $spammer = User::factory()->create();
        $other = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($i = 0; $i < 11; $i++) {
            $this->actingAs($spammer)->postJson("/api/v1/problems/{$problem->id}/comments", []);
        }

        $this->actingAs($other)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'Unaffected'])
            ->assertStatus(201);
    }

    // --- submissions: 5/min, 30/hour ---

    public function test_problem_submission_is_rate_limited_after_five_per_minute(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->postJson('/api/v1/problems', [])->assertStatus(422);
        }

        $this->actingAs($user)->postJson('/api/v1/problems', [])->assertStatus(429);
    }

    public function test_submission_limit_is_shared_across_problem_and_solution_creation(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->postJson('/api/v1/problems', [])->assertStatus(422);
        }

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", [])->assertStatus(429);
    }

    // --- reactions: 30/min, 300/hour ---

    public function test_validations_are_rate_limited_after_thirty_per_minute(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [])->assertStatus(422);
        }

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [])->assertStatus(429);
    }

    public function test_signals_and_feedback_share_the_reactions_limit(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->published()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [])->assertStatus(422);
        }

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", [])->assertStatus(429);
    }

    public function test_limit_resets_after_the_window(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        for ($i = 0; $i < 31; $i++) {
            $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", []);
        }

        $this->travel(61)->seconds();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [])->assertStatus(422);
    }

    // --- social-card-track: 30/min per IP for guests ---

    public function test_guest_social_card_tracking_is_rate_limited_by_ip(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/v1/social-cards/track', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/social-cards/track', [])->assertStatus(429);
    }
}

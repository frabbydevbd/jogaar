<?php

namespace Tests\Feature\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * GET /api/v1/admin/analytics — see docs/ANALYTICS_DESIGN.md. No
 * `analytics_daily_stats` table; every number here is a live query over
 * `analytics_events` within the requested date range, same "dynamic
 * aggregation" posture as Admin\DashboardController's own `/dashboard`.
 */
class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function event(string $name, ?User $user, Carbon $occurredAt): void
    {
        AnalyticsEvent::factory()->create([
            'event_name' => $name,
            'user_id' => $user?->id,
            'occurred_at' => $occurredAt,
        ]);
    }

    public function test_guest_cannot_access_admin_analytics(): void
    {
        $this->getJson('/api/v1/admin/analytics')->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_analytics(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/analytics')->assertStatus(403);
    }

    public function test_no_public_analytics_endpoint_exists(): void
    {
        $this->getJson('/api/v1/analytics')->assertStatus(404);
    }

    public function test_admin_can_access_analytics(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/api/v1/admin/analytics')->assertOk();
    }

    public function test_default_range_is_30_days(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics');

        $response->assertOk()->assertJsonPath('data.days', 30);
    }

    public function test_an_unsupported_days_value_falls_back_to_the_default(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics?days=14');

        $response->assertOk()->assertJsonPath('data.days', 30);
    }

    public function test_7_30_and_90_day_ranges_are_all_supported(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([7, 30, 90] as $days) {
            $this->actingAs($admin)->getJson("/api/v1/admin/analytics?days={$days}")
                ->assertOk()->assertJsonPath('data.days', $days);
        }
    }

    public function test_date_filter_excludes_events_outside_the_range(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->event(AnalyticsEvent::PROBLEM_CREATED, $user, now()->subDays(3));
        $this->event(AnalyticsEvent::PROBLEM_CREATED, $user, now()->subDays(20));

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics?days=7');

        $response->assertOk()->assertJsonPath('data.new_problems', 1);
    }

    public function test_aggregate_counts_are_correct_across_several_event_types(): void
    {
        $admin = User::factory()->admin()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->event(AnalyticsEvent::PROBLEM_CREATED, $userA, now());
        $this->event(AnalyticsEvent::PROBLEM_CREATED, $userB, now());
        $this->event(AnalyticsEvent::PROBLEM_PUBLISHED, $userA, now());
        $this->event(AnalyticsEvent::SOLUTION_CREATED, $userA, now());
        $this->event(AnalyticsEvent::PROBLEM_VALIDATION_CREATED, $userA, now());
        $this->event(AnalyticsEvent::PROBLEM_VALIDATION_RETRACTED, $userA, now());
        $this->event(AnalyticsEvent::COMMENT_CREATED, $userA, now());
        $this->event(AnalyticsEvent::PROBLEM_VIEW, null, now());

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics?days=30');

        $response->assertOk();
        $this->assertSame(2, $response->json('data.new_problems'));
        $this->assertSame(1, $response->json('data.published_problems'));
        $this->assertSame(1, $response->json('data.new_solutions'));
        $this->assertSame(1, $response->json('data.validations.created'));
        $this->assertSame(1, $response->json('data.validations.retracted'));
        $this->assertSame(1, $response->json('data.comments.created'));
        $this->assertSame(1, $response->json('data.problem_views'));
    }

    public function test_active_users_counts_distinct_users_not_raw_events(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        // Same user, three different events — must still count as 1.
        $this->event(AnalyticsEvent::PROBLEM_CREATED, $user, now());
        $this->event(AnalyticsEvent::PROBLEM_VALIDATION_CREATED, $user, now());
        $this->event(AnalyticsEvent::COMMENT_CREATED, $user, now());

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics');

        $response->assertOk()->assertJsonPath('data.active_users', 1);
    }

    public function test_guest_view_events_do_not_count_toward_active_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->event(AnalyticsEvent::PROBLEM_VIEW, null, now());

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics');

        $response->assertOk()->assertJsonPath('data.active_users', 0);
    }

    public function test_total_users_is_an_all_time_snapshot_not_range_scoped(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create(['created_at' => now()->subDays(100)]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics?days=7');

        // admin + the 3 old users, even though the range is only 7 days.
        $response->assertOk()->assertJsonPath('data.total_users', 4);
    }

    public function test_response_never_exposes_raw_per_event_rows_or_search_terms(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        AnalyticsEvent::factory()->create([
            'event_name' => AnalyticsEvent::PROBLEM_SEARCH,
            'user_id' => $user->id,
            'metadata' => ['query' => 'something private'],
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/analytics');

        $body = $response->json();
        $this->assertStringNotContainsString('something private', json_encode($body));
        $this->assertArrayNotHasKey('events', $body['data']);
        $this->assertArrayNotHasKey('rows', $body['data']);
    }
}

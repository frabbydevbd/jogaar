<?php

namespace Tests\Feature\Notification;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\ProblemStatusChanged;
use App\Notifications\SolutionStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Notifications Foundation + First Trigger phase — see
 * docs/NOTIFICATIONS_DESIGN.md. Covers notification creation on the
 * approved Problem/Solution status transitions, the `/my/notifications*`
 * API, and strict per-user ownership scoping.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    // --- Problem status transitions ---

    public function test_notification_created_when_problem_is_submitted_for_review(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);

        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit")->assertOk();

        $this->assertCount(1, $user->fresh()->notifications);
        $this->assertSame(ProblemStatusChanged::class, $user->fresh()->notifications->first()->type);
        $this->assertSame('pending_review', $user->fresh()->notifications->first()->data['status']);
    }

    public function test_notification_created_when_problem_is_published(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'published'])->assertOk();

        $notifications = $owner->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame('published', $notifications->first()->data['status']);
        $this->assertSame($problem->id, $notifications->first()->data['problem_id']);
    }

    public function test_notification_created_when_problem_is_rejected(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)
            ->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'rejected', 'reason' => 'Not specific enough.'])
            ->assertOk();

        $notifications = $owner->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame('rejected', $notifications->first()->data['status']);
    }

    public function test_notification_created_when_published_problem_is_archived(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'archived'])->assertOk();

        $notifications = $owner->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame('archived', $notifications->first()->data['status']);
    }

    public function test_no_notification_created_for_an_invalid_status_transition(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        // draft -> published is never an allowed transition (see
        // ProblemService::ALLOWED_TRANSITIONS) — the request must be
        // rejected before anything is persisted or notified.
        $problem = Problem::factory()->for($owner)->create(['status' => Problem::STATUS_DRAFT]);

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'published'])->assertStatus(422);

        $this->assertCount(0, $owner->fresh()->notifications);
    }

    public function test_admin_edits_to_unrelated_fields_do_not_create_a_notification(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true])->assertOk();

        $this->assertCount(0, $owner->fresh()->notifications);
    }

    // --- Solution status transitions ---

    public function test_notification_created_when_solution_is_submitted_for_review(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->for($user)->create(['status' => Solution::STATUS_DRAFT]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")->assertOk();

        $notifications = $user->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame(SolutionStatusChanged::class, $notifications->first()->type);
        $this->assertSame('pending_review', $notifications->first()->data['status']);
    }

    public function test_notification_created_when_solution_is_published(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertOk();

        $notifications = $owner->fresh()->notifications;
        $this->assertCount(1, $notifications);
        $this->assertSame('published', $notifications->first()->data['status']);
        $this->assertSame($solution->id, $notifications->first()->data['solution_id']);
    }

    public function test_notification_created_when_solution_is_rejected(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/reject")->assertOk();

        $this->assertSame('rejected', $owner->fresh()->notifications->first()->data['status']);
    }

    public function test_notification_created_when_published_solution_is_archived(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->for($owner)->published()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/archive")->assertOk();

        $this->assertSame('archived', $owner->fresh()->notifications->first()->data['status']);
    }

    // --- API: list/unread-count/mark-read/mark-all-read ---

    public function test_user_can_list_own_notifications(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");

        $response = $this->actingAs($user)->getJson('/api/v1/my/notifications');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('problem_status_changed', $response->json('data.0.type'));
        $this->assertSame('pending_review', $response->json('data.0.status'));
        // Not yet published — no public slug exists yet (ProblemService::
        // ensureSlug() only runs on publish), so the link falls back to
        // the owner's own account page rather than a dead `/problems/`.
        $this->assertSame("/account/problems/{$problem->id}", $response->json('data.0.link'));
    }

    public function test_published_notification_links_to_the_public_problem_page(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        // A title must already exist (set by AI/admin structuring before
        // review in the real flow) — ProblemService::ensureSlug() only
        // generates a slug once a title exists, see its own guard clause.
        $problem = Problem::factory()->for($owner)->pendingReview()->create(['title' => 'A real problem title']);

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'published'])->assertOk();

        $response = $this->actingAs($owner)->getJson('/api/v1/my/notifications');

        $slug = $problem->fresh()->slug;
        $this->assertSame("/problems/{$slug}", $response->json('data.0.link'));
    }

    public function test_guest_cannot_access_notification_endpoints(): void
    {
        $this->getJson('/api/v1/my/notifications')->assertStatus(401);
        $this->getJson('/api/v1/my/notifications/unread-count')->assertStatus(401);
        $this->postJson('/api/v1/my/notifications/read-all')->assertStatus(401);
    }

    public function test_user_cannot_access_another_users_notifications(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($owner)->postJson("/api/v1/my/problems/{$problem->id}/submit");

        $ownerNotificationId = $owner->fresh()->notifications->first()->id;

        // The intruder's own list must never contain it...
        $list = $this->actingAs($intruder)->getJson('/api/v1/my/notifications');
        $this->assertCount(0, $list->json('data'));

        // ...and directly guessing the owner's notification id must 404,
        // not leak it and not mark it read.
        $this->actingAs($intruder)
            ->postJson("/api/v1/my/notifications/{$ownerNotificationId}/read")
            ->assertStatus(404);

        $this->assertNull($owner->fresh()->notifications->first()->read_at);
    }

    public function test_unread_count_is_correct(): void
    {
        $user = User::factory()->create();
        $problemA = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $problemB = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problemA->id}/submit");
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problemB->id}/submit");

        $response = $this->actingAs($user)->getJson('/api/v1/my/notifications/unread-count');

        $response->assertOk();
        $this->assertSame(2, $response->json('data.unread_count'));
    }

    public function test_mark_read_works_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");
        $notificationId = $user->fresh()->notifications->first()->id;

        $this->actingAs($user)->postJson("/api/v1/my/notifications/{$notificationId}/read")->assertOk();
        $this->assertNotNull($user->fresh()->notifications->first()->read_at);

        // Calling it again on an already-read notification must not error.
        $this->actingAs($user)->postJson("/api/v1/my/notifications/{$notificationId}/read")->assertOk();

        $unread = $this->actingAs($user)->getJson('/api/v1/my/notifications/unread-count');
        $this->assertSame(0, $unread->json('data.unread_count'));
    }

    public function test_mark_all_read_only_affects_the_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $otherProblem = Problem::factory()->for($otherUser)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");
        $this->actingAs($otherUser)->postJson("/api/v1/my/problems/{$otherProblem->id}/submit");

        $this->actingAs($user)->postJson('/api/v1/my/notifications/read-all')->assertOk();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $otherUser->fresh()->unreadNotifications()->count());
    }

    public function test_notification_list_is_paginated(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 3) as $_) {
            $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
            $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");
        }

        $response = $this->actingAs($user)->getJson('/api/v1/my/notifications?per_page=2');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
        $this->assertSame(3, $response->json('meta.total'));
    }

    public function test_notification_data_does_not_leak_private_user_information(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);
        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");

        $response = $this->actingAs($user)->getJson('/api/v1/my/notifications');

        $item = $response->json('data.0');
        $this->assertArrayNotHasKey('notifiable_id', $item);
        $this->assertArrayNotHasKey('notifiable_type', $item);
        $this->assertArrayNotHasKey('user', $item);
    }
}

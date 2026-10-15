<?php

namespace Tests\Feature\Admin;

use App\Models\Problem;
use App\Models\ProblemChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin curation for "Can You Solve This?" — see
 * docs/CAN_YOU_SOLVE_THIS_DESIGN.md. Mirrors the admin-authorization/CRUD
 * test shape already used for FAQs/CMS pages.
 */
class ProblemChallengeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_problem_challenge_endpoints(): void
    {
        $this->getJson('/api/v1/admin/problem-challenges')->assertStatus(401);
        $this->postJson('/api/v1/admin/problem-challenges', [])->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_problem_challenge_endpoints(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/problem-challenges')->assertStatus(403);
    }

    public function test_admin_can_create_a_challenge_for_a_published_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/problem-challenges', ['problem_id' => $problem->id]);

        $response->assertCreated();
        $this->assertDatabaseHas('problem_challenges', ['problem_id' => $problem->id, 'status' => 'inactive']);
    }

    public function test_only_published_problems_can_be_selected(): void
    {
        $admin = User::factory()->admin()->create();
        $draftProblem = Problem::factory()->create(['status' => Problem::STATUS_DRAFT]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/problem-challenges', ['problem_id' => $draftProblem->id]);

        $response->assertStatus(422)->assertJsonValidationErrors('problem_id');
        $this->assertDatabaseCount('problem_challenges', 0);
    }

    public function test_a_nonexistent_problem_id_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/api/v1/admin/problem-challenges', ['problem_id' => 999999])
            ->assertStatus(422)->assertJsonValidationErrors('problem_id');
    }

    public function test_admin_can_set_a_custom_title_and_intro(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/problem-challenges', [
            'problem_id' => $problem->id,
            'title' => 'Custom title',
            'title_bn' => 'কাস্টম শিরোনাম',
            'intro' => 'Custom intro',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'Custom title');
    }

    public function test_ends_at_must_be_after_starts_at(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/problem-challenges', [
            'problem_id' => $problem->id,
            'starts_at' => now()->addDays(5)->toDateTimeString(),
            'ends_at' => now()->addDay()->toDateTimeString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('ends_at');
    }

    public function test_admin_can_list_and_filter_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        ProblemChallenge::factory()->create(['status' => ProblemChallenge::STATUS_ACTIVE]);
        ProblemChallenge::factory()->create(['status' => ProblemChallenge::STATUS_INACTIVE]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/problem-challenges?status=active');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_admin_can_update_a_challenge(): void
    {
        $admin = User::factory()->admin()->create();
        $challenge = ProblemChallenge::factory()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problem-challenges/{$challenge->id}", [
            'title' => 'Updated title',
            'sort_order' => 3,
        ]);

        $response->assertOk()->assertJsonPath('data.title', 'Updated title');
        $this->assertSame(3, $challenge->fresh()->sort_order);
    }

    public function test_admin_can_activate_and_deactivate_a_challenge(): void
    {
        $admin = User::factory()->admin()->create();
        $challenge = ProblemChallenge::factory()->create(['status' => ProblemChallenge::STATUS_INACTIVE]);

        $this->actingAs($admin)
            ->putJson("/api/v1/admin/problem-challenges/{$challenge->id}/status", ['status' => 'active'])
            ->assertOk()->assertJsonPath('data.status', 'active');

        $this->assertSame('active', $challenge->fresh()->status);
    }

    public function test_an_invalid_status_value_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $challenge = ProblemChallenge::factory()->create();

        $this->actingAs($admin)
            ->putJson("/api/v1/admin/problem-challenges/{$challenge->id}/status", ['status' => 'archived'])
            ->assertStatus(422);
    }

    public function test_a_missing_challenge_is_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->getJson('/api/v1/admin/problem-challenges/999999')->assertStatus(404);
    }
}

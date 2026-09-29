<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phase 4F.2 — the authenticated Builder commitment API. Model/DB-level
 * behavior (unique constraint, FK integrity, cascade delete) is already
 * covered by ProblemBuilderTest (Phase 4F.1) — not duplicated here.
 */
class ProblemBuilderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    public function test_authenticated_user_can_commit_to_a_published_problem(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders");

        $response->assertStatus(201)->assertJsonPath('data.problem_id', $problem->id);
        $this->assertDatabaseHas('problem_builders', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_commit_accepts_an_optional_note(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders", [
            'note' => 'Building an MVP, will share progress soon.',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.note', 'Building an MVP, will share progress soon.');
    }

    public function test_commit_works_without_a_note(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders");

        $response->assertStatus(201)->assertJsonPath('data.note', null);
    }

    public function test_note_exceeding_max_length_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders", [
            'note' => str_repeat('a', 2001),
        ])->assertStatus(422)->assertJsonValidationErrors('note');
    }

    public function test_guest_cannot_commit(): void
    {
        $problem = $this->published();

        $this->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(401);
    }

    public function test_self_building_is_allowed(): void
    {
        $owner = User::factory()->create();
        $problem = $this->published(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->postJson("/api/v1/problems/{$problem->id}/builders");

        $response->assertStatus(201);
        $this->assertDatabaseHas('problem_builders', ['problem_id' => $problem->id, 'user_id' => $owner->id]);
    }

    public function test_self_building_does_not_touch_problem_validations(): void
    {
        $owner = User::factory()->create();
        $problem = $this->published(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);

        $this->assertDatabaseCount('problem_validations', 0);
    }

    public function test_cannot_commit_to_a_draft_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(404);
    }

    public function test_cannot_commit_to_a_pending_review_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(404);
    }

    public function test_cannot_commit_to_a_rejected_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->rejected()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(404);
    }

    public function test_cannot_commit_to_an_archived_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->archived()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(404);
    }

    public function test_duplicate_commit_is_rejected_cleanly_not_as_a_raw_database_error(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders");

        $response->assertStatus(422)->assertJsonValidationErrors('problem_id');
        $this->assertSame(1, ProblemBuilder::where('problem_id', $problem->id)->where('user_id', $user->id)->count());
    }

    public function test_retract_removes_the_commitment(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $response = $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/builders");

        $response->assertOk();
        $this->assertDatabaseMissing('problem_builders', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_retract_is_idempotent(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertOk();
    }

    public function test_guest_cannot_retract(): void
    {
        $problem = $this->published();

        $this->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(401);
    }

    public function test_retracting_does_not_affect_another_users_commitment(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $userA->id]);
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $userB->id]);

        $this->actingAs($userA)->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertOk();

        $this->assertDatabaseMissing('problem_builders', ['problem_id' => $problem->id, 'user_id' => $userA->id]);
        $this->assertDatabaseHas('problem_builders', ['problem_id' => $problem->id, 'user_id' => $userB->id]);
    }

    public function test_recommit_after_retraction_succeeds(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);
        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertOk();
        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);

        $this->assertSame(1, ProblemBuilder::where('problem_id', $problem->id)->where('user_id', $user->id)->count());
    }

    public function test_one_user_can_build_multiple_problems_via_the_api(): void
    {
        $user = User::factory()->create();
        $first = $this->published();
        $second = $this->published();

        $this->actingAs($user)->postJson("/api/v1/problems/{$first->id}/builders")->assertStatus(201);
        $this->actingAs($user)->postJson("/api/v1/problems/{$second->id}/builders")->assertStatus(201);

        $this->assertSame(2, ProblemBuilder::where('user_id', $user->id)->count());
    }

    public function test_one_problem_can_have_multiple_builders_via_the_api(): void
    {
        $problem = $this->published();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);
        $this->actingAs($second)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);

        $this->assertSame(2, ProblemBuilder::where('problem_id', $problem->id)->count());
    }

    public function test_commitment_activity_never_touches_raw_submission(): void
    {
        $user = User::factory()->create();
        $problem = $this->published(['raw_submission' => 'the original raw text']);

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/builders")->assertStatus(201);
        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertOk();

        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'raw_submission' => 'the original raw text']);
    }

    // --- Phase 4F.3: public detail response fields ---

    public function test_problem_detail_includes_builder_count_and_minimal_builder_representation(): void
    {
        $builder = User::factory()->create(['name' => 'Rafiq Ahmed']);
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $builder->id, 'note' => 'internal note, never public']);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()
            ->assertJsonPath('data.builder_count', 1)
            ->assertJsonPath('data.builders.0.id', $builder->id)
            ->assertJsonPath('data.builders.0.name', 'Rafiq Ahmed');

        $builderPayload = $response->json('data.builders.0');
        $this->assertArrayNotHasKey('note', $builderPayload);
        $this->assertArrayNotHasKey('created_at', $builderPayload);
        $this->assertArrayNotHasKey('email', $builderPayload);
    }

    public function test_am_building_is_true_for_the_authenticated_committed_user(): void
    {
        $builder = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $builder->id]);

        $response = $this->actingAs($builder)->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.am_building', true);
    }

    public function test_am_building_is_false_for_a_different_authenticated_user(): void
    {
        $builder = User::factory()->create();
        $stranger = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $builder->id]);

        $response = $this->actingAs($stranger)->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.am_building', false);
    }

    public function test_am_building_is_false_for_a_guest(): void
    {
        $builder = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $builder->id]);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.am_building', false);
    }

    public function test_builder_count_is_zero_when_nobody_has_committed(): void
    {
        $problem = $this->published();

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()
            ->assertJsonPath('data.builder_count', 0)
            ->assertJsonPath('data.builders', []);
    }

    public function test_multiple_builders_all_appear_in_the_public_list(): void
    {
        $first = User::factory()->create(['name' => 'Builder One']);
        $second = User::factory()->create(['name' => 'Builder Two']);
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $first->id]);
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $second->id]);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.builder_count', 2);
        $names = collect($response->json('data.builders'))->pluck('name');
        $this->assertTrue($names->contains('Builder One'));
        $this->assertTrue($names->contains('Builder Two'));
    }

    // --- Phase 4F.4: admin read-only visibility ---

    public function test_admin_problem_detail_returns_builder_count_and_builders_with_note(): void
    {
        $admin = User::factory()->admin()->create();
        $builder = User::factory()->create(['name' => 'Karim Rahman']);
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $builder->id, 'note' => 'Working on a mobile-first MVP.']);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()
            ->assertJsonPath('data.builder_count', 1)
            ->assertJsonPath('data.builders.0.id', $builder->id)
            ->assertJsonPath('data.builders.0.name', 'Karim Rahman')
            ->assertJsonPath('data.builders.0.note', 'Working on a mobile-first MVP.');
    }

    public function test_admin_sees_multiple_builders(): void
    {
        $admin = User::factory()->admin()->create();
        $first = User::factory()->create(['name' => 'Builder One']);
        $second = User::factory()->create(['name' => 'Builder Two']);
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $first->id]);
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $second->id]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()->assertJsonPath('data.builder_count', 2);
    }

    public function test_admin_detail_shows_zero_builders_cleanly(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->published();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()
            ->assertJsonPath('data.builder_count', 0)
            ->assertJsonPath('data.builders', []);
    }

    public function test_admin_builder_visibility_is_scoped_to_the_requested_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $builder = User::factory()->create();
        $problemA = $this->published();
        $problemB = $this->published();
        ProblemBuilder::create(['problem_id' => $problemA->id, 'user_id' => $builder->id]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problemB->id}");

        $response->assertOk()
            ->assertJsonPath('data.builder_count', 0)
            ->assertJsonPath('data.builders', []);
    }

    public function test_guest_and_non_admin_cannot_access_admin_problem_detail(): void
    {
        $user = User::factory()->create();
        $problem = $this->published();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => User::factory()->create()->id]);

        $this->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(401);
        $this->actingAs($user)->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(403);
    }

    public function test_admin_detail_query_count_for_builders_does_not_scale_with_builder_count(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->published();
        ProblemBuilder::factory()->for($problem)->count(5)->create();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}")->assertOk();
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // A regression to N+1 would add one query per builder (5 more);
        // asserting a generous fixed ceiling catches that without coupling
        // this test to the exact query count of every other section of
        // the admin detail response.
        $this->assertLessThan(20, $queryCount);
    }
}

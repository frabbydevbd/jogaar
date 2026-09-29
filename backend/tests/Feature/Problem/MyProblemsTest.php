<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyProblemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_only_their_own_problems_regardless_of_status(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Problem::factory()->for($user)->create();
        Problem::factory()->for($user)->pendingReview()->create();
        Problem::factory()->for($user)->rejected()->create();
        Problem::factory()->for($other)->create();

        $response = $this->actingAs($user)->getJson('/api/v1/my/problems');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_user_cannot_view_another_users_problem(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create();

        $this->actingAs($intruder)->getJson("/api/v1/my/problems/{$problem->id}")->assertStatus(404);
    }

    public function test_owner_own_view_includes_raw_submission_but_never_admin_notes(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create([
            'raw_submission' => 'this is exactly what I typed',
            'admin_notes' => 'internal moderator note',
        ]);

        $response = $this->actingAs($user)->getJson("/api/v1/my/problems/{$problem->id}");

        $response->assertOk()->assertJsonPath('data.raw_submission', 'this is exactly what I typed');
        $this->assertArrayNotHasKey('admin_notes', $response->json('data'));
    }

    public function test_owner_can_edit_structured_fields_while_draft_or_pending(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $response = $this->actingAs($user)->putJson("/api/v1/my/problems/{$problem->id}", [
            'title' => 'A better title',
            'description' => 'A fuller description.',
        ]);

        $response->assertOk()->assertJsonPath('data.title', 'A better title');
    }

    public function test_owner_cannot_edit_a_published_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->published()->create();

        $this->actingAs($user)->putJson("/api/v1/my/problems/{$problem->id}", ['title' => 'Nope'])
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_owner_can_delete_only_a_draft_problem(): void
    {
        $user = User::factory()->create();
        $draft = Problem::factory()->for($user)->create();
        $pending = Problem::factory()->for($user)->pendingReview()->create();

        $this->actingAs($user)->deleteJson("/api/v1/my/problems/{$draft->id}")->assertOk();
        $this->assertSoftDeleted('problems', ['id' => $draft->id]);

        $this->actingAs($user)->deleteJson("/api/v1/my/problems/{$pending->id}")
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_owner_can_attach_evidence_to_their_own_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $response = $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/evidence", [
            'type' => 'experience',
            'description' => 'It happened again yesterday.',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.type', 'experience');
        $this->assertDatabaseHas('problem_evidence', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_cannot_attach_evidence_to_another_users_problem(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create();

        $this->actingAs($intruder)->postJson("/api/v1/my/problems/{$problem->id}/evidence", [
            'type' => 'experience',
            'description' => 'Not mine to add to.',
        ])->assertStatus(404);
    }
}

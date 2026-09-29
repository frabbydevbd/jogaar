<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemEvidence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_evidence_requires_a_valid_type(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/evidence", ['type' => 'not-a-real-type'])
            ->assertStatus(422)->assertJsonValidationErrors('type');
    }

    public function test_link_evidence_requires_a_url(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/evidence", ['type' => 'link'])
            ->assertStatus(422)->assertJsonValidationErrors('url');
    }

    public function test_admin_can_list_and_add_evidence_for_any_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create();
        ProblemEvidence::factory()->for($problem)->create();

        $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}/evidence")
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/evidence", [
            'type' => 'experience',
            'description' => 'Admin-added supporting note.',
        ])->assertStatus(201);
    }

    public function test_admin_can_hide_evidence(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create();
        $evidence = ProblemEvidence::factory()->for($problem)->create();

        $response = $this->actingAs($admin)->putJson(
            "/api/v1/admin/problems/{$problem->id}/evidence/{$evidence->id}/status",
            ['status' => 'hidden'],
        );

        $response->assertOk()->assertJsonPath('data.status', 'hidden');
    }

    public function test_hidden_evidence_is_excluded_from_the_public_problem_detail(): void
    {
        $problem = Problem::factory()->published()->create();
        $visible = ProblemEvidence::factory()->for($problem)->create();
        $hidden = ProblemEvidence::factory()->for($problem)->hidden()->create();

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $ids = collect($response->json('data.evidence'))->pluck('id');
        $this->assertTrue($ids->contains($visible->id));
        $this->assertFalse($ids->contains($hidden->id));
    }

    public function test_non_admin_cannot_manage_evidence_for_another_users_problem(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create();

        $this->actingAs($stranger)->getJson("/api/v1/admin/problems/{$problem->id}/evidence")->assertStatus(403);
    }
}

<?php

namespace Tests\Feature\Problem;

use App\Models\AiProvider;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_submit_a_problem(): void
    {
        $this->postJson('/api/v1/problems', ['raw_submission' => 'My shop keeps running out of stock unexpectedly.'])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_submit_a_problem(): void
    {
        AiProvider::factory()->create();
        $user = User::factory()->create();

        $raw = 'Amar dokane proti mashe stock kokhon shesh hobe bujhte partechi na.';

        $response = $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => $raw]);

        $response->assertStatus(201)->assertJson(['success' => true]);
        $this->assertSame($raw, $response->json('data.raw_submission'));
        $this->assertSame(Problem::STATUS_DRAFT, $response->json('data.status'));

        $this->assertDatabaseHas('problems', [
            'user_id' => $user->id,
            'raw_submission' => $raw,
            'status' => Problem::STATUS_DRAFT,
        ]);
    }

    public function test_raw_submission_is_never_mutated_by_ai_processing(): void
    {
        AiProvider::factory()->create();
        $user = User::factory()->create();
        $raw = 'onek somoy customer ashe kintu product thake na eta niye ami chinta korchi.';

        $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => $raw]);

        $problem = Problem::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($raw, $problem->raw_submission);
        // AI is expected to have suggested a *different* structured title.
        $this->assertNotSame($raw, $problem->title);
    }

    public function test_ai_job_is_created_and_linked_to_the_problem(): void
    {
        AiProvider::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'raw_submission' => 'Kono valo delivery service pai na amar এলাকায়.',
        ]);

        $problem = Problem::where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('ai_jobs', [
            'problem_id' => $problem->id,
            'request_type' => 'structuring',
            'status' => 'completed',
        ]);
    }

    public function test_raw_submission_is_required_and_has_a_minimum_length(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [])
            ->assertStatus(422)->assertJsonValidationErrors('raw_submission');

        $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('raw_submission');
    }
}

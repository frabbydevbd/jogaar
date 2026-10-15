<?php

namespace Tests\Feature\Problem;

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

    public function test_submission_leaves_structured_fields_empty_for_owner_or_admin_to_fill(): void
    {
        $user = User::factory()->create();
        $raw = 'onek somoy customer ashe kintu product thake na eta niye ami chinta korchi.';

        $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => $raw]);

        $problem = Problem::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($raw, $problem->raw_submission);
        $this->assertNull($problem->title);
        $this->assertNull($problem->description);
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

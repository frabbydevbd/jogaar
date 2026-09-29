<?php

namespace Tests\Feature\Ai;

use App\Models\AiProvider;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_retrieve_latest_ai_suggestions(): void
    {
        AiProvider::factory()->create();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'raw_submission' => 'Delivery riders never arrive on time in our area.',
        ]);
        $problem = Problem::where('user_id', $user->id)->firstOrFail();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions");

        $response->assertOk();
        $this->assertSame('structuring', $response->json('data.0.request_type'));
        $this->assertNotNull($response->json('data.0.output_payload.suggestions.title'));
    }

    public function test_admin_can_trigger_a_fresh_ai_run(): void
    {
        AiProvider::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create(['raw_submission' => 'Rickshaw fares vary wildly with no clear reason.']);

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions");

        $response->assertStatus(201)->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseCount('ai_jobs', 1);
    }

    public function test_admin_can_accept_a_suggested_field(): void
    {
        AiProvider::factory()->create();
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'raw_submission' => 'Amar business e proti shomoy staff turnover onek beshi.',
        ]);
        $problem = Problem::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($problem->title);

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions/title/accept");

        $response->assertOk();
        $problem->refresh();
        $this->assertNotNull($problem->title);
        $this->assertNotNull($problem->slug);
        // Accepting a suggestion never touches raw_submission.
        $this->assertSame('Amar business e proti shomoy staff turnover onek beshi.', $problem->raw_submission);
    }

    public function test_accepting_an_invalid_field_is_rejected(): void
    {
        AiProvider::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create();
        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions");

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions/raw_submission/accept");

        $response->assertStatus(422)->assertJsonValidationErrors('field');
    }

    public function test_non_admin_cannot_accept_a_suggestion(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions/title/accept")
            ->assertStatus(403);
    }

    public function test_guest_cannot_accept_a_suggestion(): void
    {
        $problem = Problem::factory()->create();

        $this->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions/title/accept")
            ->assertStatus(401);
    }

    public function test_accept_fails_gracefully_when_no_suggestion_exists_yet(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/ai-suggestions/title/accept");

        $response->assertStatus(422)->assertJsonValidationErrors('field');
    }
}

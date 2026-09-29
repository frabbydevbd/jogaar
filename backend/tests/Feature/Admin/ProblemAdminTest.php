<?php

namespace Tests\Feature\Admin;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_problem_endpoints(): void
    {
        $problem = Problem::factory()->create();

        $this->getJson('/api/v1/admin/problems')->assertStatus(401);
        $this->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_problem_endpoints(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/problems')->assertStatus(403);
        $this->actingAs($user)->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(403);
    }

    public function test_admin_sees_problems_of_every_status(): void
    {
        $admin = User::factory()->admin()->create();

        Problem::factory()->create();
        Problem::factory()->pendingReview()->create();
        Problem::factory()->published()->create();
        Problem::factory()->rejected()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/problems');

        $response->assertOk();
        $this->assertCount(4, $response->json('data'));
    }

    public function test_admin_can_filter_by_status(): void
    {
        $admin = User::factory()->admin()->create();

        Problem::factory()->create();
        Problem::factory()->pendingReview()->count(2)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/problems?status=pending_review');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_admin_detail_includes_raw_submission_and_admin_notes(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create([
            'raw_submission' => 'the exact raw text',
            'admin_notes' => 'flagged for follow-up',
        ]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()
            ->assertJsonPath('data.raw_submission', 'the exact raw text')
            ->assertJsonPath('data.admin_notes', 'flagged for follow-up');
    }

    public function test_admin_can_edit_structured_fields_regardless_of_status(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}", [
            'title' => 'Admin-corrected title',
            'category_id' => null,
        ]);

        $response->assertOk()->assertJsonPath('data.title', 'Admin-corrected title');
    }

    public function test_admin_edit_never_touches_raw_submission(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create(['raw_submission' => 'original raw text']);

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}", ['title' => 'New title']);

        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'raw_submission' => 'original raw text']);
    }

    public function test_invalid_category_reference_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}", ['category_id' => 999999])
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }
}

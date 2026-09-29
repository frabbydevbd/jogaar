<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_report_a_problem(): void
    {
        $problem = Problem::factory()->published()->create();

        $this->postJson("/api/v1/problems/{$problem->id}/report", ['reason' => 'spam'])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_report_a_published_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/report", [
            'reason' => 'misleading',
            'note' => 'This looks copy-pasted from another listing.',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('problem_reports', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_cannot_report_a_non_published_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/report", ['reason' => 'spam'])
            ->assertStatus(404);
    }

    public function test_duplicate_report_from_the_same_user_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/report", ['reason' => 'spam'])->assertStatus(201);

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/report", ['reason' => 'duplicate'])
            ->assertStatus(422)->assertJsonValidationErrors('problem_id');
    }

    public function test_invalid_reason_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/report", ['reason' => 'not-a-real-reason'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
    }

    public function test_only_admin_can_see_the_reports_queue(): void
    {
        $user = User::factory()->create();
        ProblemReport::factory()->create();

        $this->getJson('/api/v1/admin/problem-reports')->assertStatus(401);
        $this->actingAs($user)->getJson('/api/v1/admin/problem-reports')->assertStatus(403);
    }

    public function test_admin_can_resolve_a_report(): void
    {
        $admin = User::factory()->admin()->create();
        $report = ProblemReport::factory()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problem-reports/{$report->id}/status", [
            'status' => 'dismissed',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'dismissed');
        $this->assertDatabaseHas('problem_reports', [
            'id' => $report->id,
            'status' => 'dismissed',
            'resolved_by' => $admin->id,
        ]);
    }
}

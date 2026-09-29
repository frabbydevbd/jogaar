<?php

namespace Tests\Feature\Solution;

use App\Models\Solution;
use App\Models\SolutionFeedback;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 5.5 — database/model foundation only. See
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§16. No service/API/
 * moderation behavior is tested here — that's a later phase.
 */
class SolutionFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_solution_feedback_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('solution_feedback'));
    }

    public function test_a_valid_feedback_record_can_be_created(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        $feedback = SolutionFeedback::create([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'feedback_text' => 'Great idea, but barcode scanning is missing.',
        ]);

        $this->assertDatabaseHas('solution_feedback', [
            'id' => $feedback->id,
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'feedback_text' => 'Great idea, but barcode scanning is missing.',
        ]);
    }

    public function test_feedback_belongs_to_a_solution(): void
    {
        $solution = Solution::factory()->published()->create();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $this->assertTrue($feedback->solution->is($solution));
    }

    public function test_feedback_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $feedback = SolutionFeedback::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($feedback->user->is($user));
    }

    public function test_feedback_text_is_required_at_the_database_level(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('solution_feedback')->insert([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_status_defaults_to_visible(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        DB::table('solution_feedback')->insert([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'feedback_text' => 'Default status check.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $feedback = SolutionFeedback::where('solution_id', $solution->id)->first();

        $this->assertSame(SolutionFeedback::STATUS_VISIBLE, $feedback->status);
    }

    public function test_visible_status_works(): void
    {
        $feedback = SolutionFeedback::factory()->create();

        $this->assertSame(SolutionFeedback::STATUS_VISIBLE, $feedback->status);
    }

    public function test_hidden_status_works(): void
    {
        $feedback = SolutionFeedback::factory()->hidden()->create();

        $this->assertSame(SolutionFeedback::STATUS_HIDDEN, $feedback->status);
    }

    public function test_duplicate_feedback_for_the_same_solution_and_user_is_rejected(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        SolutionFeedback::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'feedback_text' => 'First.']);

        $this->expectException(QueryException::class);

        SolutionFeedback::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'feedback_text' => 'Second.']);
    }

    public function test_different_users_can_each_leave_feedback_on_the_same_solution(): void
    {
        $solution = Solution::factory()->published()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        SolutionFeedback::create(['solution_id' => $solution->id, 'user_id' => $first->id, 'feedback_text' => 'From first.']);
        SolutionFeedback::create(['solution_id' => $solution->id, 'user_id' => $second->id, 'feedback_text' => 'From second.']);

        $this->assertSame(2, SolutionFeedback::where('solution_id', $solution->id)->count());
    }

    public function test_feedback_is_editable_in_place(): void
    {
        $feedback = SolutionFeedback::factory()->create(['feedback_text' => 'Original text.']);

        $feedback->update(['feedback_text' => 'Revised text.']);

        $this->assertSame(1, SolutionFeedback::count());
        $this->assertDatabaseHas('solution_feedback', ['id' => $feedback->id, 'feedback_text' => 'Revised text.']);
    }

    public function test_deleting_a_solution_cascades_to_its_feedback(): void
    {
        $solution = Solution::factory()->published()->create();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $solution->forceDelete();

        $this->assertDatabaseMissing('solution_feedback', ['id' => $feedback->id]);
    }

    public function test_foreign_key_integrity_is_enforced_for_solution_id(): void
    {
        $this->expectException(QueryException::class);

        SolutionFeedback::factory()->create(['solution_id' => 999999]);
    }

    public function test_foreign_key_integrity_is_enforced_for_user_id(): void
    {
        $this->expectException(QueryException::class);

        SolutionFeedback::factory()->create(['user_id' => 999999]);
    }

    public function test_the_factory_creates_a_valid_feedback_record(): void
    {
        $feedback = SolutionFeedback::factory()->create();

        $this->assertDatabaseHas('solution_feedback', ['id' => $feedback->id, 'status' => SolutionFeedback::STATUS_VISIBLE]);
    }

    public function test_the_hidden_factory_state_sets_hidden_status(): void
    {
        $feedback = SolutionFeedback::factory()->hidden()->create();

        $this->assertSame(SolutionFeedback::STATUS_HIDDEN, $feedback->status);
    }

    public function test_solution_has_many_feedback(): void
    {
        $solution = Solution::factory()->published()->create();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $this->assertTrue($solution->feedback()->get()->contains($feedback));
    }

    public function test_no_deleted_at_column_exists(): void
    {
        $this->assertFalse(Schema::hasColumn('solution_feedback', 'deleted_at'));
    }
}

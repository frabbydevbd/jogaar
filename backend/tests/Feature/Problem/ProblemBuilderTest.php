<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4F.1 — database/model foundation only. See
 * docs/BUILDER_DOMAIN_DESIGN.md. No service/API/authorization behavior is
 * tested here — that's Phase 4F.2.
 */
class ProblemBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_problem_can_have_a_builder(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();

        $commitment = ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $this->assertDatabaseHas('problem_builders', ['problem_id' => $problem->id, 'user_id' => $user->id]);
        $this->assertTrue($problem->builders->contains($commitment));
    }

    public function test_a_user_can_build_multiple_problems(): void
    {
        $user = User::factory()->create();
        $first = Problem::factory()->create();
        $second = Problem::factory()->create();

        ProblemBuilder::create(['problem_id' => $first->id, 'user_id' => $user->id]);
        ProblemBuilder::create(['problem_id' => $second->id, 'user_id' => $user->id]);

        $this->assertSame(2, ProblemBuilder::where('user_id', $user->id)->count());
    }

    public function test_a_problem_can_have_multiple_builders(): void
    {
        $problem = Problem::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $first->id]);
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $second->id]);

        $this->assertCount(2, $problem->builders()->get());
    }

    public function test_duplicate_problem_and_user_pair_is_rejected(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();

        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $this->expectException(QueryException::class);

        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_foreign_key_integrity_is_enforced(): void
    {
        $this->expectException(QueryException::class);

        ProblemBuilder::create(['problem_id' => 999999, 'user_id' => 999999]);
    }

    public function test_deleting_a_problem_cascades_to_its_builder_commitments(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();
        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $problem->forceDelete();

        $this->assertDatabaseMissing('problem_builders', ['user_id' => $user->id]);
    }

    public function test_hard_deletion_removes_the_commitment(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();
        $commitment = ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $commitment->delete();

        $this->assertDatabaseMissing('problem_builders', ['id' => $commitment->id]);
        $this->assertSame(0, ProblemBuilder::count());
    }

    public function test_note_is_optional_and_can_be_stored(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();

        $commitment = ProblemBuilder::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'note' => 'Building an MVP, will share progress soon.',
        ]);

        $this->assertDatabaseHas('problem_builders', [
            'id' => $commitment->id,
            'note' => 'Building an MVP, will share progress soon.',
        ]);
    }

    public function test_problem_relation_and_user_relation_resolve_correctly(): void
    {
        $problem = Problem::factory()->create();
        $user = User::factory()->create();
        $commitment = ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $this->assertTrue($commitment->problem->is($problem));
        $this->assertTrue($commitment->user->is($user));
    }
}

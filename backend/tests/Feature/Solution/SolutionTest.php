<?php

namespace Tests\Feature\Solution;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 5.1 — database/model foundation only. See
 * docs/SOLUTION_DOMAIN_DESIGN.md. No service/API/authorization behavior is
 * tested here — that's a later phase.
 */
class SolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_solutions_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('solutions'));
    }

    public function test_a_solution_can_be_created_with_valid_data(): void
    {
        $problem = Problem::factory()->published()->create();
        $user = User::factory()->create();

        $solution = Solution::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'title' => 'A WhatsApp bot for order management',
            'title_bn' => 'অর্ডার ব্যবস্থাপনার জন্য একটি হোয়াটসঅ্যাপ বট',
            'slug' => 'a-whatsapp-bot-for-order-management',
            'description' => 'A bot that lets shop owners manage orders directly in WhatsApp.',
            'description_bn' => 'একটি বট যা দোকান মালিকদের হোয়াটসঅ্যাপে সরাসরি অর্ডার পরিচালনা করতে দেয়।',
        ]);

        $this->assertDatabaseHas('solutions', [
            'id' => $solution->id,
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'title' => 'A WhatsApp bot for order management',
            'status' => Solution::STATUS_DRAFT,
        ]);
    }

    public function test_a_solution_belongs_to_a_problem(): void
    {
        $problem = Problem::factory()->published()->create();
        $solution = Solution::factory()->create(['problem_id' => $problem->id]);

        $this->assertTrue($solution->problem->is($problem));
    }

    public function test_a_solution_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($solution->user->is($user));
    }

    public function test_a_problem_has_many_solutions(): void
    {
        $problem = Problem::factory()->published()->create();
        $first = Solution::factory()->create(['problem_id' => $problem->id]);
        $second = Solution::factory()->create(['problem_id' => $problem->id]);

        $this->assertCount(2, $problem->solutions()->get());
        $this->assertTrue($problem->solutions->contains($first));
        $this->assertTrue($problem->solutions->contains($second));
    }

    public function test_a_user_can_submit_multiple_solutions_to_the_same_problem(): void
    {
        $problem = Problem::factory()->published()->create();
        $user = User::factory()->create();

        Solution::factory()->create(['problem_id' => $problem->id, 'user_id' => $user->id]);
        Solution::factory()->create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        $this->assertSame(2, Solution::where('problem_id', $problem->id)->where('user_id', $user->id)->count());
    }

    public function test_slug_is_unique(): void
    {
        Solution::factory()->create(['slug' => 'same-slug']);

        $this->expectException(QueryException::class);

        Solution::factory()->create(['slug' => 'same-slug']);
    }

    public function test_required_fields_are_enforced_at_the_database_level(): void
    {
        $problem = Problem::factory()->published()->create();
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('solutions')->insert([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'status' => Solution::STATUS_DRAFT,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_website_url_is_nullable(): void
    {
        $solution = Solution::factory()->create(['website_url' => null]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'website_url' => null]);
    }

    public function test_website_url_can_be_stored(): void
    {
        $solution = Solution::factory()->create(['website_url' => 'https://example.com']);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'website_url' => 'https://example.com']);
    }

    public function test_demo_url_is_nullable(): void
    {
        $solution = Solution::factory()->create(['demo_url' => null]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'demo_url' => null]);
    }

    public function test_demo_url_can_be_stored(): void
    {
        $solution = Solution::factory()->create(['demo_url' => 'https://demo.example.com']);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'demo_url' => 'https://demo.example.com']);
    }

    public function test_status_defaults_to_draft(): void
    {
        $problem = Problem::factory()->published()->create();
        $user = User::factory()->create();

        DB::table('solutions')->insert([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'title' => 'Default status check',
            'title_bn' => 'ডিফল্ট স্ট্যাটাস চেক',
            'slug' => 'default-status-check',
            'description' => 'Description.',
            'description_bn' => 'বিবরণ।',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $solution = Solution::where('slug', 'default-status-check')->first();

        $this->assertSame(Solution::STATUS_DRAFT, $solution->status);
    }

    public function test_published_at_can_be_stored(): void
    {
        $solution = Solution::factory()->published()->create();

        $this->assertNotNull($solution->published_at);
        $this->assertTrue($solution->published_at->isToday());
    }

    public function test_deleting_a_problem_cascades_to_its_solutions(): void
    {
        $problem = Problem::factory()->published()->create();
        $solution = Solution::factory()->create(['problem_id' => $problem->id]);

        $problem->forceDelete();

        $this->assertDatabaseMissing('solutions', ['id' => $solution->id]);
    }

    public function test_foreign_key_integrity_is_enforced_for_problem_id(): void
    {
        $this->expectException(QueryException::class);

        Solution::factory()->create(['problem_id' => 999999]);
    }

    public function test_foreign_key_integrity_is_enforced_for_user_id(): void
    {
        $this->expectException(QueryException::class);

        Solution::factory()->create(['user_id' => 999999]);
    }

    public function test_deleting_a_solution_is_a_soft_delete(): void
    {
        $solution = Solution::factory()->create();

        $solution->delete();

        $this->assertSoftDeleted('solutions', ['id' => $solution->id]);
    }

    public function test_the_factory_creates_valid_solution_records(): void
    {
        $solution = Solution::factory()->create();

        $this->assertDatabaseHas('solutions', ['id' => $solution->id]);
        $this->assertSame(Solution::STATUS_DRAFT, $solution->status);
        $this->assertNull($solution->published_at);
    }

    public function test_the_factory_can_create_a_published_solution_with_published_at(): void
    {
        $solution = Solution::factory()->published()->create();

        $this->assertSame(Solution::STATUS_PUBLISHED, $solution->status);
        $this->assertNotNull($solution->published_at);
    }

    public function test_no_foreign_key_coupling_exists_between_solutions_and_problem_builders(): void
    {
        $problem = Problem::factory()->published()->create();
        $user = User::factory()->create();

        ProblemBuilder::create(['problem_id' => $problem->id, 'user_id' => $user->id]);
        $solution = Solution::factory()->create(['problem_id' => $problem->id, 'user_id' => $user->id]);

        // Retracting the builder commitment must not affect the solution —
        // §6/§8 of docs/SOLUTION_DOMAIN_DESIGN.md.
        ProblemBuilder::where('problem_id', $problem->id)->where('user_id', $user->id)->delete();

        $this->assertDatabaseHas('solutions', ['id' => $solution->id]);
        $this->assertFalse(method_exists($solution, 'problemBuilder'));
        $this->assertFalse(Schema::hasColumn('solutions', 'builder_id'));
        $this->assertFalse(Schema::hasColumn('solutions', 'problem_builder_id'));
    }
}

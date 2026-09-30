<?php

namespace Tests\Feature\Builder;

use App\Models\Category;
use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.16 — see docs/BUILDER_DOMAIN_DESIGN.md §3/§7 and the Phase 5.16
 * status note. Minimal, no-new-table directory: a "builder" is any User
 * with >=1 problem_builders row; {id, name} is the ceiling of what's ever
 * shown publicly.
 */
class BuilderDirectoryTest extends TestCase
{
    use RefreshDatabase;

    // --- List ---

    public function test_list_only_includes_users_with_at_least_one_commitment(): void
    {
        $builder = User::factory()->create();
        ProblemBuilder::factory()->for($builder)->create();
        $nonBuilder = User::factory()->create();

        $response = $this->getJson('/api/v1/builders');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($builder->id));
        $this->assertFalse($ids->contains($nonBuilder->id));
    }

    public function test_commitment_count_is_accurate(): void
    {
        $builder = User::factory()->create();
        ProblemBuilder::factory()->for($builder)->count(3)->create();

        $response = $this->getJson('/api/v1/builders');

        $row = collect($response->json('data'))->firstWhere('id', $builder->id);
        $this->assertSame(3, $row['commitment_count']);
    }

    public function test_list_paginates(): void
    {
        User::factory()->count(25)->create()->each(function (User $user) {
            ProblemBuilder::factory()->for($user)->create();
        });

        $response = $this->getJson('/api/v1/builders?per_page=10');

        $response->assertOk();
        $this->assertCount(10, $response->json('data'));
        $this->assertSame(10, $response->json('meta.per_page'));
        $this->assertSame(25, $response->json('meta.total'));
    }

    public function test_list_never_exposes_email_or_other_fields(): void
    {
        $builder = User::factory()->create();
        ProblemBuilder::factory()->for($builder)->create();

        $response = $this->getJson('/api/v1/builders');

        $row = collect($response->json('data'))->firstWhere('id', $builder->id);
        // The list shape omits `problems` entirely (JsonResource::when()
        // drops an absent conditional field rather than nulling it) —
        // only {id, name, commitment_count} are ever present here.
        $this->assertSame(['id', 'name', 'commitment_count'], array_keys($row));
        $this->assertArrayNotHasKey('email', $row);
    }

    public function test_list_does_not_require_authentication(): void
    {
        $builder = User::factory()->create();
        ProblemBuilder::factory()->for($builder)->create();

        $this->getJson('/api/v1/builders')->assertOk();
    }

    // --- Detail ---

    public function test_detail_shows_only_published_problems(): void
    {
        $builder = User::factory()->create();
        $category = Category::factory()->create();

        $published1 = Problem::factory()->published()->create(['category_id' => $category->id]);
        $published2 = Problem::factory()->published()->create(['category_id' => $category->id]);
        $draft = Problem::factory()->create(); // still draft

        ProblemBuilder::factory()->for($builder)->for($published1)->create();
        ProblemBuilder::factory()->for($builder)->for($published2)->create();
        ProblemBuilder::factory()->for($builder)->for($draft)->create();

        $response = $this->getJson("/api/v1/builders/{$builder->id}");

        $response->assertOk();
        $this->assertSame(3, $response->json('data.commitment_count'));
        $problemIds = collect($response->json('data.problems'))->pluck('id');
        $this->assertCount(2, $problemIds);
        $this->assertTrue($problemIds->contains($published1->id));
        $this->assertTrue($problemIds->contains($published2->id));
        $this->assertFalse($problemIds->contains($draft->id));
    }

    public function test_detail_for_user_with_zero_commitments_404s(): void
    {
        $user = User::factory()->create();

        $this->getJson("/api/v1/builders/{$user->id}")->assertStatus(404);
    }

    public function test_detail_for_nonexistent_user_404s(): void
    {
        $this->getJson('/api/v1/builders/999999')->assertStatus(404);
    }

    public function test_detail_never_exposes_email_or_other_fields(): void
    {
        $builder = User::factory()->create();
        $problem = Problem::factory()->published()->create();
        ProblemBuilder::factory()->for($builder)->for($problem)->create();

        $response = $this->getJson("/api/v1/builders/{$builder->id}");

        $data = $response->json('data');
        $this->assertSame(['id', 'name', 'commitment_count', 'problems'], array_keys($data));
        $this->assertArrayNotHasKey('email', $data);
    }

    public function test_detail_problem_entries_have_the_expected_shape(): void
    {
        $builder = User::factory()->create();
        $category = Category::factory()->create();
        $problem = Problem::factory()->published()->create(['category_id' => $category->id]);
        ProblemBuilder::factory()->for($builder)->for($problem)->create();

        $response = $this->getJson("/api/v1/builders/{$builder->id}");

        $row = $response->json('data.problems.0');
        $this->assertSame(['id', 'title', 'slug', 'category', 'published_at'], array_keys($row));
        $this->assertSame($category->id, $row['category']['id']);
    }

    public function test_detail_does_not_require_authentication(): void
    {
        $builder = User::factory()->create();
        $problem = Problem::factory()->published()->create();
        ProblemBuilder::factory()->for($builder)->for($problem)->create();

        $this->getJson("/api/v1/builders/{$builder->id}")->assertOk();
    }
}

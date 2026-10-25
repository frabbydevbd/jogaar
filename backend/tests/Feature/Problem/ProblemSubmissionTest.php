<?php

namespace Tests\Feature\Problem;

use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_submit_a_problem(): void
    {
        $this->postJson('/api/v1/problems', [
            'title' => 'Stock runs out unexpectedly',
            'raw_submission' => 'My shop keeps running out of stock unexpectedly.',
        ])->assertStatus(401);
    }

    public function test_submission_goes_straight_to_pending_review_in_one_step(): void
    {
        $user = User::factory()->create();

        $raw = 'Amar dokane proti mashe stock kokhon shesh hobe bujhte partechi na.';

        $response = $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Shop stock runs out without warning',
            'raw_submission' => $raw,
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);
        $this->assertSame($raw, $response->json('data.raw_submission'));
        $this->assertSame(Problem::STATUS_PENDING_REVIEW, $response->json('data.status'));

        $this->assertDatabaseHas('problems', [
            'user_id' => $user->id,
            'raw_submission' => $raw,
            'title' => 'Shop stock runs out without warning',
            'slug' => 'shop-stock-runs-out-without-warning',
            'description' => $raw,
            'status' => Problem::STATUS_PENDING_REVIEW,
        ]);
    }

    public function test_submission_accepts_optional_category_and_location(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Delivery tracking is unreliable',
            'raw_submission' => 'Customers keep calling because they cannot see where the parcel is.',
            'category_id' => $category->id,
            'location_id' => $location->id,
        ])->assertCreated();

        $problem = Problem::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($category->id, $problem->category_id);
        $this->assertSame($location->id, $problem->location_id);
        $this->assertNull($problem->industry_id);
    }

    public function test_submission_notifies_the_owner_that_it_is_pending_review(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Billing takes hours every week',
            'raw_submission' => 'We still write every invoice by hand at the end of the week.',
        ])->assertCreated();

        $notification = $user->notifications()->firstOrFail();

        $this->assertSame('problem_status_changed', $notification->data['event']);
        $this->assertSame(Problem::STATUS_PENDING_REVIEW, $notification->data['status']);
    }

    public function test_title_and_raw_submission_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [])
            ->assertStatus(422)->assertJsonValidationErrors(['title', 'raw_submission']);

        $this->actingAs($user)->postJson('/api/v1/problems', ['title' => 'abc', 'raw_submission' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors(['title', 'raw_submission']);
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Some valid title',
            'raw_submission' => 'A long enough description of the problem.',
            'category_id' => 999999,
        ])->assertStatus(422)->assertJsonValidationErrors('category_id');
    }
}

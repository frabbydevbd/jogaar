<?php

namespace Tests\Feature\Solution;

use App\Models\Solution;
use App\Models\SolutionSignal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.6 — the authenticated Solution signal API. Model/DB-level
 * behavior (unique constraint, FK integrity, cascade delete) is already
 * covered by SolutionSignalTest (Phase 5.5) — not duplicated here.
 */
class SolutionSignalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Solution
    {
        return Solution::factory()->published()->create($attributes);
    }

    public function test_authenticated_user_can_signal_on_a_published_solution(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_INTERESTED,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.signal_type', SolutionSignal::SIGNAL_INTERESTED);
        $this->assertDatabaseHas('solution_signals', ['solution_id' => $solution->id, 'user_id' => $user->id]);
    }

    public function test_guest_cannot_signal(): void
    {
        $solution = $this->published();

        $this->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(401);
    }

    public function test_cannot_signal_on_a_draft_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(404);
    }

    public function test_cannot_signal_on_a_pending_review_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(404);
    }

    public function test_cannot_signal_on_an_archived_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->archived()->create();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(404);
    }

    public function test_solution_owner_is_blocked_from_signaling(): void
    {
        $owner = User::factory()->create();
        $solution = $this->published(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(403);
        $this->assertDatabaseCount('solution_signals', 0);
    }

    public function test_each_signal_type_can_be_recorded(): void
    {
        $solution = $this->published();

        foreach (SolutionSignal::SIGNAL_TYPES as $type) {
            $user = User::factory()->create();
            $data = ['signal_type' => $type];
            if ($type === SolutionSignal::SIGNAL_WOULD_PAY) {
                $data['expected_price'] = 500;
            }

            $response = $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", $data);

            $response->assertStatus(201)->assertJsonPath('data.signal_type', $type);
        }

        $this->assertSame(4, SolutionSignal::where('solution_id', $solution->id)->count());
    }

    public function test_expected_price_is_recorded_for_would_pay(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY,
            'expected_price' => 1500,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.expected_price', 1500);
    }

    public function test_expected_price_is_ignored_for_non_would_pay_signals(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_INTERESTED,
            'expected_price' => 1500,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.expected_price', null);
        $this->assertDatabaseHas('solution_signals', [
            'solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED, 'expected_price' => null,
        ]);
    }

    public function test_expected_price_must_be_a_positive_integer(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY,
            'expected_price' => -5,
        ])->assertStatus(422)->assertJsonValidationErrors('expected_price');
    }

    public function test_invalid_signal_type_is_rejected(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => 'not_a_real_type'])
            ->assertStatus(422)->assertJsonValidationErrors('signal_type');
    }

    public function test_duplicate_signal_returns_a_domain_level_422(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(201);

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED])
            ->assertStatus(422)->assertJsonValidationErrors('signal_type');
    }

    public function test_owner_can_update_expected_price_on_would_pay(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY,
            'expected_price' => 500,
        ]);

        $response = $this->actingAs($user)->putJson("/api/v1/solutions/{$solution->id}/signals/would_pay", ['expected_price' => 999]);

        $response->assertOk()->assertJsonPath('data.expected_price', 999);
    }

    public function test_updating_a_non_would_pay_signal_is_rejected(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $this->actingAs($user)->putJson("/api/v1/solutions/{$solution->id}/signals/interested", ['expected_price' => 100])
            ->assertStatus(422);
    }

    public function test_updating_a_nonexistent_signal_is_404(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->putJson("/api/v1/solutions/{$solution->id}/signals/would_pay", ['expected_price' => 100])
            ->assertStatus(404);
    }

    public function test_user_can_retract_their_own_signal(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $this->actingAs($user)->deleteJson("/api/v1/solutions/{$solution->id}/signals/interested")->assertOk();

        $this->assertDatabaseMissing('solution_signals', ['solution_id' => $solution->id, 'user_id' => $user->id]);
    }

    public function test_retracting_a_nonexistent_signal_is_idempotent(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->deleteJson("/api/v1/solutions/{$solution->id}/signals/interested")->assertOk();
    }

    public function test_signal_summary_and_my_signals_appear_on_solution_detail(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);
        $this->actingAs(User::factory()->create())->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $response = $this->actingAs($user)->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()
            ->assertJsonPath('data.signal_summary.interested', 2)
            ->assertJsonPath('data.signal_summary.would_use', 0)
            ->assertJsonPath('data.my_signals', ['interested']);
    }

    public function test_guest_solution_detail_has_no_my_signals_key_but_has_summary(): void
    {
        $solution = $this->published();

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()->assertJsonPath('data.signal_summary.interested', 0);
        $this->assertArrayNotHasKey('my_signals', $response->json('data'));
    }

    public function test_no_per_user_signal_identity_is_ever_exposed_publicly(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $data = $response->json('data');
        $this->assertArrayNotHasKey('signals', $data);
        $this->assertIsInt($data['signal_summary']['interested']);
    }

    public function test_no_per_user_signal_identity_is_exposed_to_admin_either(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/signals", [
            'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY,
            'expected_price' => 750,
        ]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}");

        $response->assertOk()
            ->assertJsonPath('data.signal_summary.would_pay', 1)
            ->assertJsonPath('data.would_pay_prices', [750]);
        $this->assertArrayNotHasKey('signals', $response->json('data'));
    }
}

<?php

namespace Tests\Feature\Solution;

use App\Models\Solution;
use App\Models\SolutionSignal;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Phase 5.5 — database/model foundation only. See
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§16. No service/API/
 * authorization behavior is tested here — that's a later phase.
 */
class SolutionSignalTest extends TestCase
{
    use RefreshDatabase;

    public function test_solution_signals_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('solution_signals'));
    }

    public function test_a_valid_signal_can_be_created(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        $signal = SolutionSignal::create([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'signal_type' => SolutionSignal::SIGNAL_INTERESTED,
        ]);

        $this->assertDatabaseHas('solution_signals', [
            'id' => $signal->id,
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'signal_type' => SolutionSignal::SIGNAL_INTERESTED,
        ]);
    }

    public function test_a_signal_belongs_to_a_solution(): void
    {
        $solution = Solution::factory()->published()->create();
        $signal = SolutionSignal::factory()->create(['solution_id' => $solution->id]);

        $this->assertTrue($signal->solution->is($solution));
    }

    public function test_a_signal_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $signal = SolutionSignal::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($signal->user->is($user));
    }

    public function test_each_signal_type_can_be_stored(): void
    {
        $solution = Solution::factory()->published()->create();

        foreach (SolutionSignal::SIGNAL_TYPES as $type) {
            $signal = SolutionSignal::create([
                'solution_id' => $solution->id,
                'user_id' => User::factory()->create()->id,
                'signal_type' => $type,
            ]);

            $this->assertSame($type, $signal->signal_type);
        }
    }

    public function test_expected_price_is_nullable(): void
    {
        $signal = SolutionSignal::factory()->interested()->create();

        $this->assertNull($signal->expected_price);
    }

    public function test_expected_price_can_be_stored_for_would_pay(): void
    {
        $signal = SolutionSignal::factory()->wouldPay()->create();

        $this->assertNotNull($signal->expected_price);
        $this->assertSame(SolutionSignal::SIGNAL_WOULD_PAY, $signal->signal_type);
    }

    public function test_duplicate_signal_type_for_same_solution_and_user_is_rejected(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $this->expectException(QueryException::class);

        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED]);
    }

    public function test_different_signal_types_for_the_same_solution_and_user_are_allowed(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED]);
        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_WOULD_USE]);
        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_USED]);
        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $user->id, 'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY]);

        $this->assertSame(4, SolutionSignal::where('solution_id', $solution->id)->where('user_id', $user->id)->count());
    }

    public function test_different_users_can_hold_the_same_signal_type_for_one_solution(): void
    {
        $solution = Solution::factory()->published()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $first->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED]);
        SolutionSignal::create(['solution_id' => $solution->id, 'user_id' => $second->id, 'signal_type' => SolutionSignal::SIGNAL_INTERESTED]);

        $this->assertSame(2, SolutionSignal::where('solution_id', $solution->id)->where('signal_type', SolutionSignal::SIGNAL_INTERESTED)->count());
    }

    public function test_required_fields_are_enforced_at_the_database_level(): void
    {
        $solution = Solution::factory()->published()->create();
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('solution_signals')->insert([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_deleting_a_solution_cascades_to_its_signals(): void
    {
        $solution = Solution::factory()->published()->create();
        $signal = SolutionSignal::factory()->create(['solution_id' => $solution->id]);

        $solution->forceDelete();

        $this->assertDatabaseMissing('solution_signals', ['id' => $signal->id]);
    }

    public function test_foreign_key_integrity_is_enforced_for_solution_id(): void
    {
        $this->expectException(QueryException::class);

        SolutionSignal::factory()->create(['solution_id' => 999999]);
    }

    public function test_foreign_key_integrity_is_enforced_for_user_id(): void
    {
        $this->expectException(QueryException::class);

        SolutionSignal::factory()->create(['user_id' => 999999]);
    }

    public function test_retracting_a_signal_hard_deletes_it(): void
    {
        $signal = SolutionSignal::factory()->create();

        $signal->delete();

        $this->assertDatabaseMissing('solution_signals', ['id' => $signal->id]);
        $this->assertSame(0, SolutionSignal::count());
    }

    public function test_the_factory_creates_a_valid_signal_record(): void
    {
        $signal = SolutionSignal::factory()->create();

        $this->assertDatabaseHas('solution_signals', ['id' => $signal->id]);
        $this->assertContains($signal->signal_type, SolutionSignal::SIGNAL_TYPES);
    }

    public function test_the_would_pay_factory_state_populates_expected_price_and_type(): void
    {
        $signal = SolutionSignal::factory()->wouldPay()->create();

        $this->assertSame(SolutionSignal::SIGNAL_WOULD_PAY, $signal->signal_type);
        $this->assertNotNull($signal->expected_price);
    }

    public function test_solution_has_many_signals(): void
    {
        $solution = Solution::factory()->published()->create();
        $signal = SolutionSignal::factory()->create(['solution_id' => $solution->id]);

        $this->assertTrue($solution->signals()->get()->contains($signal));
    }
}

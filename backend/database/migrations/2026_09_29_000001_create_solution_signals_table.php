<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foundation only — see docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§16.
 * Independent structured signals about a specific Solution — not a
 * progressive lifecycle; a user may hold any subset of the four types
 * simultaneously. No status column, no history — a retracted signal is
 * deleted outright, same discipline as problem_validations/problem_builders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solution_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solution_id')->constrained('solutions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            // Plain string, not a DB enum — see SolutionSignal::SIGNAL_TYPES.
            $table->string('signal_type');
            // Meaningful only when signal_type = would_pay; whole BDT —
            // same convention as problem_validations.expected_budget.
            $table->unsignedInteger('expected_price')->nullable();
            $table->timestamps();

            $table->unique(['solution_id', 'user_id', 'signal_type']);
            $table->index(['solution_id', 'signal_type']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solution_signals');
    }
};

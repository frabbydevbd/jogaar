<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Community demand signals — see docs/PROBLEM_VALIDATION_DESIGN.md §3.
 * One row per (problem, user, signal_type); no status column — a retracted
 * signal is simply deleted (§5 of that document), no history is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            // Plain string, not a DB enum — see ProblemValidation::SIGNAL_TYPES.
            $table->string('signal_type');
            // Meaningful only when signal_type = willing_to_pay; whole BDT.
            $table->unsignedInteger('expected_budget')->nullable();
            $table->timestamps();

            $table->unique(['problem_id', 'user_id', 'signal_type']);
            $table->index(['problem_id', 'signal_type']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_validations');
    }
};

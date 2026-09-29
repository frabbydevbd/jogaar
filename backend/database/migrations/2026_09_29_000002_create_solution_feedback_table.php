<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foundation only — see docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§16.
 * One qualitative feedback record per (solution, user) — edited in place,
 * not accumulated as history. `status` mirrors problem_evidence's exact
 * visible/hidden post-hoc moderation pattern; no separate history/version/
 * reply/thread table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solution_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solution_id')->constrained('solutions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->text('feedback_text');
            // Plain string, not a DB enum — see SolutionFeedback::STATUS_*.
            // No delete endpoint planned beyond the author's own removal —
            // same deactivate/hide-instead-of-delete convention as
            // problem_evidence's own status column.
            $table->string('status')->default('visible');
            $table->timestamps();

            $table->unique(['solution_id', 'user_id']);
            $table->index('solution_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solution_feedback');
    }
};
